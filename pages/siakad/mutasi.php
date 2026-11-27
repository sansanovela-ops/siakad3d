<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'mutasi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        redirect_self();
    }
    guard_post($self);
    $idSiswa = (int)($_POST['id_siswa'] ?? 0);
    $jenis = $_POST['jenis'] ?? '';
    $tgl = valid_date($_POST['tanggal'] ?? '') ? $_POST['tanggal'] : date('Y-m-d');
    $s = db_one("SELECT * FROM siswa WHERE id_siswa = ? AND status = 'Aktif'", [$idSiswa]);
    if (!$s || !in_array($jenis, ['Pindah', 'Keluar', 'Lulus'], true)) {
        set_flash_message('error', 'Pilih siswa aktif dan jenis mutasi yang valid.');
        redirect_self();
    }
    db_tx(function () use ($s, $jenis, $tgl, $idSiswa) {
        db_exec('UPDATE siswa SET status = ?, tgl_status = ? WHERE id_siswa = ?', [$jenis, $tgl, $idSiswa]);
        if ($jenis === 'Pindah' || $jenis === 'Lulus') {
            $ta = ta_aktif();
            if ($ta) {
                db_exec("UPDATE siswa_kelas SET hasil = ? WHERE id_siswa = ? AND id_ta = ? AND hasil = 'Berjalan'", [$jenis, $idSiswa, $ta['id_ta']]);
            }
        }
        db_exec('INSERT INTO mutasi_siswa (id_siswa, jenis, tanggal, sekolah_asal_tujuan, alasan, no_surat, dicatat_oleh) VALUES (?,?,?,?,?,?,?)',
            [$idSiswa, $jenis, $tgl, post_str('sekolah', 150) ?: null, post_str('alasan', 255) ?: null, post_str('no_surat', 60) ?: null, current_user_id()]);
    });
    audit_log('mutasi_siswa', 'siswa', $idSiswa, $jenis);
    set_flash_message('success', "Mutasi {$jenis} untuk {$s['nama_siswa']} dicatat.");
    redirect_self();
}

$aktif = [];
foreach (db_all("SELECT s.id_siswa, s.nama_siswa, s.nis, k.nama_kelas FROM siswa s LEFT JOIN siswa_kelas sk ON sk.id_siswa = s.id_siswa AND sk.id_ta = ? LEFT JOIN kelas k ON k.id_kelas = sk.id_kelas WHERE s.status = 'Aktif' ORDER BY s.nama_siswa", [ta_aktif()['id_ta'] ?? 0]) as $r) {
    $aktif[$r['id_siswa']] = $r['nama_siswa'] . ' (' . ($r['nis'] ?: '-') . ') · ' . ($r['nama_kelas'] ?? 'tanpa kelas');
}
$riwayat = db_all('SELECT m.*, s.nama_siswa, s.nis FROM mutasi_siswa m JOIN siswa s ON s.id_siswa = m.id_siswa ORDER BY m.tanggal DESC, m.id DESC LIMIT 100');

ui_begin('Mutasi Siswa', 'Catat siswa pindah, keluar, atau lulus. Status siswa dan riwayat kelas ikut diperbarui.');
if ($admin) {
    ui_card_open('Catat Mutasi Keluar');
    ui_form_open($self);
    echo '<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
    ui_field('id_siswa', 'Siswa', '', ['type' => 'select', 'required' => true, 'options' => $aktif]);
    ui_field('jenis', 'Jenis', '', ['type' => 'select', 'required' => true, 'options' => ['Pindah' => 'Pindah sekolah', 'Keluar' => 'Keluar / berhenti', 'Lulus' => 'Lulus']]);
    ui_field('tanggal', 'Tanggal', date('Y-m-d'), ['type' => 'date', 'required' => true]);
    ui_field('sekolah', 'Sekolah tujuan', '', ['help' => 'Untuk siswa pindah / lulus (melanjutkan ke).']);
    ui_field('no_surat', 'No. surat', '');
    ui_field('alasan', 'Alasan', '');
    echo '</div><div class="mt-4">' . ui_submit('Catat Mutasi', 'primary', 'fa-right-from-bracket') . '</div>';
    ui_form_close();
    ui_card_close();
}
ui_card_open('Riwayat Mutasi (100 terakhir)');
ui_table_open(['Tanggal', 'Siswa', 'Jenis', 'Asal / tujuan', 'Alasan', 'No. surat']);
foreach ($riwayat as $r) {
    echo '<tr><td class="px-3 py-2">' . e(tgl_indo($r['tanggal'])) . '</td><td class="px-3 py-2"><a class="text-green-700 hover:underline" href="siswa_detail.php?id=' . (int)$r['id_siswa'] . '">' . e($r['nama_siswa']) . '</a></td><td class="px-3 py-2">' . ui_status_badge($r['jenis'])
        . '</td><td class="px-3 py-2">' . e($r['sekolah_asal_tujuan']) . '</td><td class="px-3 py-2">' . e($r['alasan']) . '</td><td class="px-3 py-2">' . e($r['no_surat']) . '</td></tr>';
}
ui_table_close(6, !$riwayat, 'Belum ada mutasi.');
ui_card_close();
ui_end();
