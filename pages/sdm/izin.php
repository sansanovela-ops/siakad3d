<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/upload.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'izin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $op = $_POST['op'] ?? '';
    $rid = (int)($_POST['rid'] ?? 0);
    $iz = $rid ? db_one('SELECT i.*, g.nama_guru FROM pengajuan_izin i JOIN guru g ON g.id_guru = i.id_guru WHERE i.id = ?', [$rid]) : null;

    if ($op === 'setuju' && $iz && $iz['status'] === 'Menunggu') {
        $n = db_tx(function () use ($iz) {
            db_exec("UPDATE pengajuan_izin SET status='Disetujui', diputuskan_oleh=?, tgl_keputusan=NOW(), catatan_keputusan=? WHERE id=?", [current_user_id(), post_str('catatan', 300) ?: null, $iz['id']]);
            return izin_terapkan($iz);
        });
        audit_log('setujui_izin', 'pengajuan_izin', $rid, $iz['nama_guru']);
        set_flash_message('success', "Izin {$iz['nama_guru']} disetujui; $n hari kerja otomatis tercatat di presensi.");
    } elseif ($op === 'tolak' && $iz && $iz['status'] === 'Menunggu') {
        db_exec("UPDATE pengajuan_izin SET status='Ditolak', diputuskan_oleh=?, tgl_keputusan=NOW(), catatan_keputusan=? WHERE id=?", [current_user_id(), post_str('catatan', 300) ?: null, $rid]);
        audit_log('tolak_izin', 'pengajuan_izin', $rid);
        set_flash_message('success', 'Pengajuan ditolak.');
    } elseif ($op === 'batal' && $iz && $iz['status'] === 'Disetujui' && $admin) {
        db_tx(function () use ($rid) {
            izin_cabut($rid);
            db_exec("UPDATE pengajuan_izin SET status='Dibatalkan', catatan_keputusan=CONCAT(COALESCE(catatan_keputusan,''),' [dibatalkan admin]') WHERE id=?", [$rid]);
        });
        audit_log('batalkan_izin', 'pengajuan_izin', $rid);
        set_flash_message('success', 'Izin dibatalkan dan presensi terkait dihapus.');
    } elseif ($op === 'buat' && $admin) {
        $idg = post_str('id_guru', 15);
        $jenis = in_array($_POST['jenis'] ?? '', ['Izin', 'Sakit', 'Cuti', 'Dinas'], true) ? $_POST['jenis'] : 'Izin';
        $m = $_POST['tgl_mulai'] ?? '';
        $s = $_POST['tgl_selesai'] ?? '';
        $alasan = post_str('alasan', 500);
        if (!db_val("SELECT 1 FROM guru WHERE id_guru = ? AND status_aktif = 'Aktif'", [$idg]) || !valid_date($m) || !valid_date($s) || $s < $m || $alasan === '') {
            set_flash_message('error', 'Lengkapi guru, tanggal (selesai ≥ mulai), dan alasan.');
        } elseif ((int)db_val("SELECT COUNT(*) FROM pengajuan_izin WHERE id_guru = ? AND status IN ('Menunggu','Disetujui') AND tgl_mulai <= ? AND tgl_selesai >= ?", [$idg, $s, $m]) > 0) {
            set_flash_message('error', 'Guru tersebut sudah punya pengajuan yang bertumpang tindih pada rentang tanggal ini.');
        } else {
            $hari = hitung_hari_kerja_izin($m, $s);
            db_exec('INSERT INTO pengajuan_izin (id_guru, jenis, tgl_mulai, tgl_selesai, jumlah_hari, alasan) VALUES (?,?,?,?,?,?)', [$idg, $jenis, $m, $s, $hari, $alasan]);
            set_flash_message('success', 'Pengajuan dicatat (menunggu persetujuan).');
        }
    }
    header('Location: ' . $self . '?status=' . urlencode($_GET['status'] ?? 'Menunggu'));
    exit;
}

$status = $_GET['status'] ?? 'Menunggu';
$where = in_array($status, ['Menunggu', 'Disetujui', 'Ditolak', 'Dibatalkan'], true) ? 'i.status = ?' : '1=1';
$p = $where === '1=1' ? [] : [$status];
$rows = db_all("SELECT i.*, g.nama_guru, g.nipm FROM pengajuan_izin i JOIN guru g ON g.id_guru = i.id_guru WHERE $where ORDER BY i.created_at DESC LIMIT 200", $p);
$cnt = array_column(db_all('SELECT status, COUNT(*) c FROM pengajuan_izin GROUP BY status'), 'c', 'status');

ui_begin('Izin, Sakit & Cuti Guru', 'Pengajuan guru; yang disetujui otomatis tercatat pada presensi harian.');
echo '<div class="mb-4 flex flex-wrap gap-2 no-print">';
foreach (['Menunggu', 'Disetujui', 'Ditolak', 'Dibatalkan', 'semua' => 'Semua'] as $k => $label) {
    $key = is_int($k) ? $label : $k;
    $c = $key === 'semua' ? array_sum($cnt) : ($cnt[$key] ?? 0);
    echo '<a href="?status=' . e($key) . '" class="rounded-md px-3 py-1.5 text-sm font-medium ' . ($status === $key ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50') . '">' . e($label) . ' (' . (int)$c . ')</a>';
}
echo '</div>';
ui_card_open();
ui_table_open(['Guru', 'Jenis', 'Tanggal', 'Hari kerja', 'Alasan', 'Status', ['t' => 'Aksi', 'right' => true]]);
foreach ($rows as $r) {
    echo '<tr class="align-top"><td class="px-3 py-2"><div class="font-medium">' . e($r['nama_guru']) . '</div><div class="text-xs text-gray-500">' . e($r['nipm']) . '</div></td>'
        . '<td class="px-3 py-2">' . ui_status_badge($r['jenis']) . '</td><td class="px-3 py-2 whitespace-nowrap">' . e(tgl_indo($r['tgl_mulai'])) . ($r['tgl_selesai'] !== $r['tgl_mulai'] ? ' – ' . e(tgl_indo($r['tgl_selesai'])) : '') . '</td>'
        . '<td class="px-3 py-2">' . (int)$r['jumlah_hari'] . '</td><td class="px-3 py-2 max-w-xs">' . e($r['alasan'])
        . ($r['lampiran'] ? ' <a class="text-green-700 underline" target="_blank" rel="noopener" href="izin_lampiran.php?id=' . (int)$r['id'] . '">lampiran</a>' : '')
        . ($r['catatan_keputusan'] ? '<div class="text-xs text-gray-500 mt-1">Catatan: ' . e($r['catatan_keputusan']) . '</div>' : '') . '</td>'
        . '<td class="px-3 py-2">' . ui_status_badge($r['status']) . '</td><td class="px-3 py-2 text-right">';
    if ($r['status'] === 'Menunggu') {
        echo '<form method="post" action="' . e($self . '?status=' . urlencode($status)) . '" class="inline-flex flex-col gap-1 items-end">';
        csrf_input();
        echo '<input type="hidden" name="rid" value="' . (int)$r['id'] . '"><input type="text" name="catatan" placeholder="Catatan (opsional)" class="' . UI_INPUT_CLS . ' !py-1 w-44">'
            . '<span class="flex gap-2"><button name="op" value="setuju" class="rounded bg-green-600 px-2 py-1 text-xs font-medium text-white hover:bg-green-700">Setujui</button>'
            . '<button name="op" value="tolak" class="rounded bg-red-600 px-2 py-1 text-xs font-medium text-white hover:bg-red-700">Tolak</button></span></form>';
    } elseif ($r['status'] === 'Disetujui' && $admin) {
        echo ui_post_button($self . '?status=' . urlencode($status), ['op' => 'batal', 'rid' => $r['id']], 'Batalkan', 'danger', 'Batalkan izin ini? Presensi yang dibuat otomatis akan dihapus.');
    }
    echo '</td></tr>';
}
ui_table_close(7, !$rows, 'Tidak ada pengajuan.');
ui_card_close();

if ($admin) {
    ui_card_open('Catat Pengajuan atas Nama Guru');
    ui_form_open($self);
    echo '<input type="hidden" name="op" value="buat"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
    ui_field('id_guru', 'Guru', '', ['type' => 'select', 'required' => true, 'options' => opsi_guru_aktif()]);
    ui_field('jenis', 'Jenis', 'Izin', ['type' => 'select', 'required' => true, 'options' => ['Izin' => 'Izin', 'Sakit' => 'Sakit', 'Cuti' => 'Cuti', 'Dinas' => 'Dinas']]);
    ui_field('alasan', 'Alasan', '', ['required' => true]);
    ui_field('tgl_mulai', 'Mulai', date('Y-m-d'), ['type' => 'date', 'required' => true]);
    ui_field('tgl_selesai', 'Selesai', date('Y-m-d'), ['type' => 'date', 'required' => true]);
    echo '</div><div class="mt-4">' . ui_submit('Catat', 'primary', 'fa-plus') . '</div>';
    ui_form_close();
    ui_card_close();
}
ui_end();
