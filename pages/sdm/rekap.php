<?php
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'rekap.php';
$bln = str_pad((string)clamp_int($_REQUEST['bulan'] ?? date('n'), 1, 12, (int)date('n')), 2, '0', STR_PAD_LEFT);
$thn = clamp_int($_REQUEST['tahun'] ?? date('Y'), 2000, 2100, (int)date('Y'));
$qs = '?bulan=' . $bln . '&tahun=' . $thn;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        header('Location: ' . $self . $qs);
        exit;
    }
    guard_post($self . $qs);
    $op = $_POST['op'] ?? '';
    if ($op === 'generate') {
        $r = rekap_generate($bln, $thn, ($_POST['isi_alfa'] ?? '') === '1', ($_POST['timpa_manual'] ?? '') === '1');
        audit_log('generate_rekap', 'rekap_kehadiran', "$thn-$bln", json_encode($r, JSON_UNESCAPED_UNICODE));
        $msg = $r['diproses'] . ' guru direkap dari presensi harian.';
        if ($r['belum_diisi'] > 0) {
            $msg .= ' Ada ' . $r['belum_diisi'] . ' hari kerja belum terisi presensinya (tidak dihitung alfa).';
        }
        if ($r['dilewati']) {
            $msg .= ' Dilewati: ' . implode('; ', array_slice($r['dilewati'], 0, 5)) . (count($r['dilewati']) > 5 ? '…' : '') . '.';
        }
        set_flash_message($r['belum_diisi'] || $r['dilewati'] ? 'warning' : 'success', $msg);
    } elseif ($op === 'manual') {
        $idg = post_str('id_guru', 15);
        if (!db_val('SELECT 1 FROM guru WHERE id_guru = ?', [$idg])) {
            set_flash_message('error', 'Guru tidak valid.');
        } elseif (rekap_terkunci($idg, $bln, $thn)) {
            set_flash_message('error', 'Gaji periode ini sudah disetujui/dibayar. Buka kembali (reopen) gaji terlebih dahulu bila perlu mengoreksi.');
        } else {
            $v = fn($k, $max = 31) => clamp_int($_POST[$k] ?? 0, 0, $max, 0);
            $cols = [$v('jml_hadir'), $v('jml_terlambat'), $v('jml_alfa'), $v('jml_izin'), $v('jml_sakit'), $v('jml_cuti'), $v('jml_dinas'), $v('hari_kerja')];
            $ex = db_val('SELECT id_kehadiran FROM rekap_kehadiran WHERE id_guru = ? AND bulan = ? AND tahun = ?', [$idg, $bln, $thn]);
            if ($ex) {
                db_exec("UPDATE rekap_kehadiran SET jml_hadir=?, jml_terlambat=?, jml_alfa=?, jml_izin=?, jml_sakit=?, jml_cuti=?, jml_dinas=?, hari_kerja=?, sumber='Manual' WHERE id_kehadiran=?", [...$cols, $ex]);
            } else {
                db_exec("INSERT INTO rekap_kehadiran (jml_hadir, jml_terlambat, jml_alfa, jml_izin, jml_sakit, jml_cuti, jml_dinas, hari_kerja, sumber, id_kehadiran, id_guru, bulan, tahun) VALUES (?,?,?,?,?,?,?,?,'Manual',?,?,?,?)", [...$cols, new_id('KH', 3), $idg, $bln, $thn]);
            }
            audit_log('rekap_manual', 'rekap_kehadiran', $idg, "$thn-$bln");
            set_flash_message('success', 'Rekap manual disimpan.');
        }
    }
    header('Location: ' . $self . $qs);
    exit;
}

if (($_GET['export'] ?? '') === 'csv') {
    $rows = db_all("SELECT r.*, g.nipm, g.nama_guru FROM guru g LEFT JOIN rekap_kehadiran r ON r.id_guru = g.id_guru AND r.bulan = ? AND r.tahun = ? WHERE g.status_aktif = 'Aktif' ORDER BY g.nama_guru", [$bln, $thn]);
    export_bersih();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap-kehadiran-' . $thn . '-' . $bln . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['NIPM', 'Nama', 'Hari kerja', 'Hadir', 'Terlambat', 'Alfa', 'Izin', 'Sakit', 'Cuti', 'Dinas', 'Sumber'], ',', '"', '');
    foreach ($rows as $r) {
        fputcsv($o, [$r['nipm'], $r['nama_guru'], $r['hari_kerja'], $r['jml_hadir'], $r['jml_terlambat'], $r['jml_alfa'], $r['jml_izin'], $r['jml_sakit'], $r['jml_cuti'], $r['jml_dinas'], $r['sumber']], ',', '"', '');
    }
    exit;
}

$rows = db_all("SELECT r.*, g.id_guru, g.nipm, g.nama_guru, (SELECT COUNT(*) FROM penggajian p WHERE p.id_guru = g.id_guru AND p.bulan_penggajian = ? AND p.tahun_penggajian = ? AND p.status <> 'Draft') AS terkunci
    FROM guru g LEFT JOIN rekap_kehadiran r ON r.id_guru = g.id_guru AND r.bulan = ? AND r.tahun = ?
    WHERE g.status_aktif = 'Aktif' ORDER BY g.nama_guru", [$bln, $thn, $bln, $thn]);
$edit = $_GET['edit'] ?? '';
$hk = count(hari_kerja_bulan($bln, $thn));

ui_begin('Rekap Kehadiran Bulanan', bulan_nama($bln) . ' ' . $thn . ' · ' . $hk . ' hari kerja efektif',
    ui_btn('Ekspor CSV', 'rekap.php' . $qs . '&export=csv', 'secondary', 'fa-file-csv'));
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('bulan', 'Bulan', $bln, ['type' => 'select', 'required' => true, 'options' => opsi_bulan()]);
ui_field('tahun', 'Tahun', $thn, ['type' => 'select', 'required' => true, 'options' => opsi_tahun()]);
echo ui_submit('Tampilkan', 'secondary', 'fa-calendar') . '</form>';

if ($admin) {
    ui_card_open('Hasilkan Rekap dari Presensi Harian');
    ui_form_open($self . $qs, 'class="flex flex-wrap items-end gap-4"');
    echo '<input type="hidden" name="op" value="generate">';
    echo '<label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="isi_alfa" value="1" class="rounded border-gray-300"> Hari kerja yang belum terisi dianggap <b>Alfa</b></label>';
    echo '<label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="timpa_manual" value="1" class="rounded border-gray-300"> Timpa rekap yang diinput manual</label>';
    echo ui_submit('Hasilkan Rekap', 'primary', 'fa-rotate');
    ui_form_close();
    echo '<p class="mt-2 text-xs text-gray-500">Rekap Otomatis dihitung dari presensi harian (termasuk izin yang disetujui). Rekap yang gajinya sudah disetujui tidak diubah. Hari kerja yang kosong tidak otomatis dianggap alfa kecuali Anda mencentangnya.</p>';
    ui_card_close();
}

ui_card_open();
ui_table_open(['Guru', 'Hari kerja', 'Hadir', 'Terlambat', 'Alfa', 'Izin', 'Sakit', 'Cuti', 'Dinas', 'Belum diisi', 'Sumber', ['t' => 'Aksi', 'right' => true]]);
foreach ($rows as $r) {
    if ($edit === $r['id_guru'] && $admin) {
        echo '<tr class="bg-green-50"><td class="px-3 py-2 font-medium">' . e($r['nama_guru']) . '</td>';
        foreach (['hari_kerja' => $hk, 'jml_hadir' => 0, 'jml_terlambat' => 0, 'jml_alfa' => 0, 'jml_izin' => 0, 'jml_sakit' => 0, 'jml_cuti' => 0, 'jml_dinas' => 0] as $k => $def) {
            echo '<td class="px-1 py-2"><input form="fm" type="number" min="0" max="31" name="' . $k . '" value="' . (int)($r[$k] ?? $def) . '" class="' . UI_INPUT_CLS . ' !py-1 w-16"></td>';
        }
        echo '<td></td><td></td><td class="px-3 py-2 text-right whitespace-nowrap"><input form="fm" type="hidden" name="csrf_token" value="' . e(csrf_token()) . '"><input form="fm" type="hidden" name="op" value="manual"><input form="fm" type="hidden" name="id_guru" value="' . e($r['id_guru']) . '">'
            . '<button form="fm" class="rounded bg-green-600 px-2 py-1 text-xs font-medium text-white">Simpan</button> <a class="text-xs text-gray-600 underline ml-2" href="' . e($self . $qs) . '">Batal</a></td></tr>';
        continue;
    }
    $adaRekap = $r['id_kehadiran'] !== null;
    echo '<tr class="hover:bg-gray-50"><td class="px-3 py-2"><div class="font-medium">' . e($r['nama_guru']) . '</div><div class="text-xs text-gray-500">' . e($r['nipm']) . '</div></td>';
    if ($adaRekap) {
        foreach (['hari_kerja', 'jml_hadir', 'jml_terlambat', 'jml_alfa', 'jml_izin', 'jml_sakit', 'jml_cuti', 'jml_dinas'] as $k) {
            echo '<td class="px-3 py-2">' . (int)$r[$k] . '</td>';
        }
        echo '<td class="px-3 py-2">' . ((int)$r['belum_diisi'] > 0 ? ui_badge((string)$r['belum_diisi'], 'yellow') : '0') . '</td><td class="px-3 py-2">' . ui_badge($r['sumber'], $r['sumber'] === 'Manual' ? 'gray' : 'blue') . '</td>';
    } else {
        echo '<td colspan="10" class="px-3 py-2 text-gray-400">Belum ada rekap bulan ini</td>';
    }
    echo '<td class="px-3 py-2 text-right whitespace-nowrap">' . ($r['terkunci'] ? ui_badge('Terkunci', 'orange') : ($admin ? '<a class="text-sm text-green-700 hover:underline" href="' . e($self . $qs . '&edit=' . urlencode($r['id_guru'])) . '">' . ($adaRekap ? 'Koreksi' : 'Isi manual') . '</a>' : '')) . '</td></tr>';
}
ui_table_close(12, !$rows, 'Tidak ada guru aktif.');
echo '<form id="fm" method="post" action="' . e($self . $qs) . '"></form>';
ui_card_close();
ui_end();
