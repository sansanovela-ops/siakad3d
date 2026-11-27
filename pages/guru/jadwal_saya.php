<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['guru']);
$sem = semester_aktif();
$idGuru = current_guru_id();
$hariNama = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
ui_begin('Jadwal Mengajar Saya', $sem ? $sem['ta_nama'] . ' · ' . $sem['nama'] : '', ui_btn('Cetak', 'javascript:window.print()', 'secondary', 'fa-print'));
if (!$sem || !$idGuru) {
    echo '<p class="text-gray-500">Semester aktif belum diatur atau akun belum terhubung ke data guru.</p>';
    ui_end();
    exit;
}
$rows = db_all('SELECT j.hari, j.jam_ke, j.jam_mulai, j.jam_selesai, k.nama_kelas, m.nama_mapel FROM jadwal_pelajaran j JOIN penugasan_mengajar pm ON pm.id = j.id_penugasan JOIN kelas k ON k.id_kelas = j.id_kelas JOIN mapel m ON m.id_mapel = pm.id_mapel
    WHERE j.id_semester = ? AND pm.id_guru = ? ORDER BY j.hari, j.jam_ke', [$sem['id_semester'], $idGuru]);
$jtm = (int)db_val('SELECT COALESCE(SUM(jam_per_minggu),0) FROM penugasan_mengajar WHERE id_semester = ? AND id_guru = ?', [$sem['id_semester'], $idGuru]);
$wali = db_val('SELECT nama_kelas FROM kelas WHERE id_wali = ? AND id_ta = ?', [$idGuru, $sem['id_ta']]);
echo '<div class="grid grid-cols-2 gap-4 mb-4 sm:grid-cols-3">' . ui_stat('Total JTM', $jtm, 'fa-clock') . ui_stat('Wali kelas', $wali ?: '-', 'fa-chalkboard-user', 'blue') . ui_stat('Jam terjadwal', count($rows), 'fa-calendar-days', 'amber') . '</div>';
ui_card_open();
ui_table_open(['Hari', 'Jam ke', 'Waktu', 'Kelas', 'Mapel']);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2">' . e($hariNama[$r['hari']] ?? $r['hari']) . '</td><td class="px-3 py-2">' . (int)$r['jam_ke'] . '</td><td class="px-3 py-2">' . e(substr($r['jam_mulai'], 0, 5) . '–' . substr($r['jam_selesai'], 0, 5)) . '</td><td class="px-3 py-2">' . e($r['nama_kelas']) . '</td><td class="px-3 py-2">' . e($r['nama_mapel']) . '</td></tr>';
}
ui_table_close(5, !$rows, 'Belum ada jadwal untuk Anda pada semester ini.');
ui_card_close();
ui_end();
