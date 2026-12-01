<?php
require_once __DIR__ . '/../../includes/siakad.php';
require_once __DIR__ . '/../../includes/rekap_siswa.php';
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
$fl = [
    'dari' => valid_date($_GET['dari'] ?? '') ? $_GET['dari'] : '',
    'sampai' => valid_date($_GET['sampai'] ?? '') ? $_GET['sampai'] : '',
    'jenis' => in_array($_GET['jenis'] ?? '', ['Masuk', 'Pindah', 'Keluar', 'Lulus'], true) ? $_GET['jenis'] : '',
];
if (($_GET['export'] ?? '') === 'xlsx') {
    audit_log('ekspor_rekap_mutasi', 'mutasi_siswa', '', json_encode($fl));
    xlsx_kirim('rekap-mutasi-siswa-' . date('Ymd'), rekap_sheet_mutasi(rekap_mutasi($fl), $fl));
}
$rm = rekap_mutasi($fl, 300);
$riwayat = $rm['rows'];

ui_begin('Mutasi Siswa', 'Catat siswa pindah, keluar, atau lulus. Status siswa dan riwayat kelas ikut diperbarui.',
    ui_btn('Unduh Rekap Excel', 'mutasi.php?' . http_build_query(array_filter($fl) + ['export' => 'xlsx']), 'primary', 'fa-file-excel'));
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
ui_card_open('Rekap & Riwayat Mutasi');
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('dari', 'Dari tanggal', $fl['dari'], ['type' => 'date']);
ui_field('sampai', 'Sampai tanggal', $fl['sampai'], ['type' => 'date']);
ui_field('jenis', 'Jenis', $fl['jenis'], ['type' => 'select', 'options' => ['' => 'Semua', 'Masuk' => 'Masuk', 'Pindah' => 'Pindah', 'Keluar' => 'Keluar', 'Lulus' => 'Lulus']]);
echo ui_submit('Filter', 'secondary', 'fa-filter') . '</form>';
echo '<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">';
foreach ([['Masuk', 'fa-right-to-bracket', 'green'], ['Pindah', 'fa-right-left', 'blue'], ['Keluar', 'fa-right-from-bracket', 'orange'], ['Lulus', 'fa-graduation-cap', 'purple']] as [$j, $ic, $wr]) {
    echo ui_stat($j, (int)$rm['jumlah'][$j], $ic, $wr);
}
echo '</div>';
ui_table_open(['Tanggal', 'Siswa', 'Kelas', 'Jenis', 'Asal / tujuan', 'Alasan', 'No. surat']);
foreach ($riwayat as $r) {
    echo '<tr><td class="px-3 py-2">' . e(tgl_indo($r['tanggal'])) . '</td><td class="px-3 py-2"><a class="text-green-700 hover:underline" href="siswa_detail.php?id=' . (int)$r['id_siswa'] . '">' . e($r['nama_siswa']) . '</a></td><td class="px-3 py-2">' . e($r['nama_kelas'] ?? '—') . '</td><td class="px-3 py-2">' . ui_status_badge($r['jenis'])
        . '</td><td class="px-3 py-2">' . e($r['sekolah_asal_tujuan']) . '</td><td class="px-3 py-2">' . e($r['alasan']) . '</td><td class="px-3 py-2">' . e($r['no_surat']) . '</td></tr>';
}
ui_table_close(7, !$riwayat, 'Belum ada mutasi.');
echo '<p class="mt-3 text-xs text-gray-500">Menampilkan maks. 300 baris terbaru; unduhan Excel memuat semua data sesuai filter.</p>';
ui_card_close();
ui_end();
