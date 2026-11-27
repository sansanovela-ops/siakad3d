<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/upload.php';
requireRole(['guru']);
$self = 'izin_saya.php';
$idg = current_guru_id();
if (!$idg) {
    set_flash_message('error', 'Akun Anda belum terhubung dengan data guru. Hubungi admin.');
    redirectToDashboard();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $op = $_POST['op'] ?? '';
    if ($op === 'ajukan') {
        $jenis = in_array($_POST['jenis'] ?? '', ['Izin', 'Sakit', 'Cuti', 'Dinas'], true) ? $_POST['jenis'] : 'Izin';
        $m = $_POST['tgl_mulai'] ?? '';
        $s = $_POST['tgl_selesai'] ?? '';
        $alasan = post_str('alasan', 500);
        if (!valid_date($m) || !valid_date($s) || $s < $m || $alasan === '') {
            set_flash_message('error', 'Lengkapi tanggal (selesai tidak boleh sebelum mulai) dan alasan.');
        } elseif ($m < date('Y-m-d', strtotime('-7 days'))) {
            set_flash_message('error', 'Pengajuan paling lambat 7 hari setelah tanggal izin. Hubungi admin untuk kasus khusus.');
        } elseif (hitung_hari_kerja_izin($m, $s) === 0) {
            set_flash_message('error', 'Rentang tanggal tersebut tidak mengandung hari kerja.');
        } elseif ((int)db_val("SELECT COUNT(*) FROM pengajuan_izin WHERE id_guru = ? AND status IN ('Menunggu','Disetujui') AND tgl_mulai <= ? AND tgl_selesai >= ?", [$idg, $s, $m]) > 0) {
            set_flash_message('error', 'Anda sudah punya pengajuan pada rentang tanggal tersebut.');
        } else {
            $lamp = null;
            if (!empty($_FILES['lampiran']) && $_FILES['lampiran']['error'] !== UPLOAD_ERR_NO_FILE) {
                $res = upload_simpan('lampiran', 'izin');
                if (is_string($res)) {
                    set_flash_message('error', $res);
                    header('Location: ' . $self);
                    exit;
                }
                $lamp = $res['path'];
            }
            db_exec('INSERT INTO pengajuan_izin (id_guru, jenis, tgl_mulai, tgl_selesai, jumlah_hari, alasan, lampiran) VALUES (?,?,?,?,?,?,?)', [$idg, $jenis, $m, $s, hitung_hari_kerja_izin($m, $s), $alasan, $lamp]);
            audit_log('ajukan_izin', 'pengajuan_izin', db_insert_id());
            set_flash_message('success', 'Pengajuan dikirim dan menunggu persetujuan.');
        }
    } elseif ($op === 'batal') {
        $n = db_exec("UPDATE pengajuan_izin SET status='Dibatalkan' WHERE id = ? AND id_guru = ? AND status = 'Menunggu'", [(int)($_POST['rid'] ?? 0), $idg]);
        set_flash_message($n ? 'success' : 'error', $n ? 'Pengajuan dibatalkan.' : 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.');
    }
    header('Location: ' . $self);
    exit;
}

$rows = db_all('SELECT * FROM pengajuan_izin WHERE id_guru = ? ORDER BY created_at DESC LIMIT 100', [$idg]);
ui_begin('Pengajuan Izin, Sakit & Cuti', 'Pengajuan yang disetujui otomatis tercatat di presensi Anda.');
ui_card_open('Ajukan Baru');
ui_form_open($self, '', 'multipart/form-data');
echo '<input type="hidden" name="op" value="ajukan"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
ui_field('jenis', 'Jenis', 'Izin', ['type' => 'select', 'required' => true, 'options' => ['Izin' => 'Izin', 'Sakit' => 'Sakit', 'Cuti' => 'Cuti', 'Dinas' => 'Dinas']]);
ui_field('tgl_mulai', 'Mulai', date('Y-m-d'), ['type' => 'date', 'required' => true]);
ui_field('tgl_selesai', 'Selesai', date('Y-m-d'), ['type' => 'date', 'required' => true]);
ui_field('alasan', 'Alasan', '', ['type' => 'textarea', 'required' => true, 'col' => 'sm:col-span-2', 'rows' => 2]);
ui_field('lampiran', 'Lampiran (surat dokter/undangan, opsional)', '', ['type' => 'file', 'attr' => ' accept=".pdf,.jpg,.jpeg,.png"']);
echo '</div><div class="mt-4">' . ui_submit('Kirim Pengajuan', 'primary', 'fa-paper-plane') . '</div>';
ui_form_close();
ui_card_close();
ui_card_open('Riwayat Pengajuan');
ui_table_open(['Jenis', 'Tanggal', 'Hari kerja', 'Alasan', 'Status', '']);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2">' . ui_status_badge($r['jenis']) . '</td><td class="px-3 py-2 whitespace-nowrap">' . e(tgl_indo($r['tgl_mulai'])) . ($r['tgl_selesai'] !== $r['tgl_mulai'] ? ' – ' . e(tgl_indo($r['tgl_selesai'])) : '') . '</td><td class="px-3 py-2">' . (int)$r['jumlah_hari']
        . '</td><td class="px-3 py-2">' . e($r['alasan']) . ($r['catatan_keputusan'] ? '<div class="text-xs text-gray-500">Catatan: ' . e($r['catatan_keputusan']) . '</div>' : '') . '</td><td class="px-3 py-2">' . ui_status_badge($r['status']) . '</td><td class="px-3 py-2 text-right">'
        . ($r['status'] === 'Menunggu' ? ui_post_button($self, ['op' => 'batal', 'rid' => $r['id']], 'Batalkan', 'danger', 'Batalkan pengajuan?') : '') . '</td></tr>';
}
ui_table_close(6, !$rows, 'Belum ada pengajuan.');
ui_card_close();
ui_end();
