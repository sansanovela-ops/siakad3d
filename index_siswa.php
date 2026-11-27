<?php
require_once __DIR__ . '/includes/siswa.php';
$s = siswa_wajib();
$today = date('Y-m-d');
$bln = date('Y-m');
ui_begin('Beranda Siswa', $s['nama_siswa'] . ($s['nama_kelas'] ? ' · Kelas ' . $s['nama_kelas'] : '') . ($s['wali'] ? ' · Wali kelas: ' . $s['wali'] : ''));
$pres = db_one('SELECT status, jam_masuk FROM presensi_siswa WHERE id_siswa = ? AND tanggal = ?', [$s['id_siswa'], $today]);
$hitung = array_column(db_all('SELECT status, COUNT(*) n FROM presensi_siswa WHERE id_siswa = ? AND tanggal LIKE ? GROUP BY status', [$s['id_siswa'], $bln . '%']), 'n', 'status');
$sem = semester_aktif();
$tugas = ($s['id_kelas'] && $sem) ? db_all(
    'SELECT t.id, t.judul, t.tenggat, m.nama_mapel FROM tugas t JOIN penugasan_mengajar pm ON pm.id = t.id_penugasan JOIN mapel m ON m.id_mapel = pm.id_mapel
      WHERE pm.id_kelas = ? AND pm.id_semester = ? AND (t.tenggat IS NULL OR t.tenggat >= ?) ORDER BY t.tenggat IS NULL, t.tenggat, t.id DESC LIMIT 5',
    [$s['id_kelas'], $sem['id_semester'], $today]
) : [];
echo '<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">'
    . ui_stat('Presensi hari ini', $pres ? $pres['status'] . ($pres['jam_masuk'] ? ' ' . substr($pres['jam_masuk'], 0, 5) : '') : 'Belum', 'fa-user-check', $pres ? 'green' : 'orange', BASE_URL . '/pages/siswa/presensi_saya.php')
    . ui_stat('Hadir bulan ini', (int)($hitung['Hadir'] ?? 0), 'fa-calendar-check', 'green', BASE_URL . '/pages/siswa/presensi_saya.php')
    . ui_stat('Tugas aktif', count($tugas), 'fa-list-check', 'blue', BASE_URL . '/pages/siswa/tugas_saya.php')
    . ui_stat('Kartu barcode', 'Tampilkan', 'fa-qrcode', 'purple', BASE_URL . '/pages/siswa/kartu_saya.php') . '</div>';
ui_card_open('Tugas Terdekat');
ui_table_open(['Mata pelajaran', 'Tugas', 'Tenggat']);
foreach ($tugas as $t) {
    echo '<tr><td class="px-3 py-2">' . e($t['nama_mapel']) . '</td><td class="px-3 py-2">' . e($t['judul']) . '</td><td class="px-3 py-2">' . e($t['tenggat'] ? tgl_indo($t['tenggat'], true) : '—') . '</td></tr>';
}
ui_table_close(3, !$tugas, 'Tidak ada tugas aktif.');
echo '<div class="mt-3">' . ui_btn('Lihat semua tugas', BASE_URL . '/pages/siswa/tugas_saya.php', 'secondary', 'fa-list-check') . ' ' . ui_btn('Lihat nilai', BASE_URL . '/pages/siswa/nilai_saya.php', 'secondary', 'fa-star') . '</div>';
ui_card_close();
ui_end();
