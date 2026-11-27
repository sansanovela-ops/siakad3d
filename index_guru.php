<?php
require_once __DIR__ . '/includes/dashboard.php';
require_once __DIR__ . '/includes/checkin.php';
requireRole(['guru']);
$idg = current_guru_id();
$g = $idg ? db_one('SELECT g.*, j.nama_jabatan FROM guru g LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan WHERE g.id_guru = ?', [$idg]) : null;
$today = date('Y-m-d');
ui_begin('Beranda Guru', $g ? $g['nama_guru'] . ' · ' . ($g['nama_jabatan'] ?? '') : 'Akun belum terhubung dengan data guru');
if (!$g) {
    ui_card_open();
    echo '<p class="text-sm text-gray-700">Akun Anda belum dihubungkan dengan data guru. Hubungi admin sekolah.</p>';
    ui_card_close();
    ui_end();
    exit;
}
$pres = db_one('SELECT * FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$idg, $today]);
$slip = db_one("SELECT id_penggajian, bulan_penggajian, tahun_penggajian, gaji_bersih, status FROM penggajian WHERE id_guru = ? AND status IN ('Disetujui','Dibayar') ORDER BY tahun_penggajian DESC, bulan_penggajian DESC LIMIT 1", [$idg]);
$izin = (int)db_val("SELECT COUNT(*) FROM pengajuan_izin WHERE id_guru = ? AND status='Menunggu'", [$idg]);
$wali = db_one('SELECT k.nama_kelas FROM kelas k JOIN tahun_ajaran t ON t.id_ta = k.id_ta AND t.aktif = 1 WHERE k.id_wali = ? LIMIT 1', [$idg]);
$sem = dashboard_semester_aktif();
$jadwal = $sem ? db_all('SELECT jp.jam_ke, jp.jam_mulai, jp.jam_selesai, k.nama_kelas, m.nama_mapel FROM jadwal_pelajaran jp JOIN penugasan_mengajar pm ON pm.id = jp.id_penugasan
    JOIN kelas k ON k.id_kelas = jp.id_kelas JOIN mapel m ON m.id_mapel = pm.id_mapel WHERE pm.id_guru = ? AND jp.id_semester = ? AND jp.hari = ? ORDER BY jp.jam_ke', [$idg, $sem['id_semester'], (int)date('N')]) : [];

echo '<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">'
    . ui_stat('Presensi hari ini', $pres ? $pres['status'] . ($pres['jam_masuk'] ? ' ' . substr($pres['jam_masuk'], 0, 5) : '') : (is_hari_kerja($today) ? 'Belum' : 'Libur'), 'fa-fingerprint', $pres ? 'green' : 'orange', BASE_URL . '/pages/guru/presensi_saya.php')
    . ui_stat('Slip terakhir', $slip ? bulan_nama($slip['bulan_penggajian']) . ' ' . $slip['tahun_penggajian'] : '-', 'fa-receipt', 'blue', BASE_URL . '/pages/guru/slip_gaji.php')
    . ui_stat('Izin menunggu', $izin, 'fa-envelope-open-text', 'yellow', BASE_URL . '/pages/guru/izin_saya.php')
    . ui_stat('Wali kelas', $wali['nama_kelas'] ?? '-', 'fa-school', 'purple', BASE_URL . '/pages/siakad/rapor.php') . '</div>';
// Kartu status pelacakan KBM (gaya "Lembut Minimal"): hanya bila fitur aktif.
if (lacak_aktif()) {
    $lay = lacak_layak($idg);
    $dot = $lay['ok'] ? 'bg-green-600' : 'bg-gray-400';
    $judulLacak = $lay['ok'] ? 'Pelacakan KBM siap dijalankan' : 'Pelacakan KBM belum aktif';
    $ket = $lay['ok'] ? 'Buka halaman pelacakan agar lokasi Anda terekam selama jam KBM.' : $lay['alasan'];
    echo '<div class="mb-6 rounded-3xl bg-white p-5 shadow-[0_1px_0_#E9E5DB]"><div class="flex items-start gap-4">'
        . '<div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-green-100"><span class="h-3.5 w-3.5 rounded-full ' . $dot . '"></span></div>'
        . '<div class="min-w-0 flex-1 leading-snug"><div class="font-extrabold text-gray-900">' . e($judulLacak) . '</div><div class="mt-0.5 text-sm text-gray-600">' . e($ket) . '</div></div></div>'
        . ($lay['ok'] ? '<div class="mt-4">' . ui_btn('Buka Pelacakan', BASE_URL . '/pages/guru/lacak_saya.php', 'primary', 'fa-location-dot') . '</div>' : '') . '</div>';
}
// Kartu check-in kelas: muncul bila ada jam pelajaran yang sedang dibuka untuk check-in.
if (checkin_aktif() && !checkin_syarat_guru($idg)) {
    $pc = checkin_pilihan_guru($idg);
    $belum = array_values(array_filter($pc['sendiri'], fn($s) => !$s['id_checkin']));
    if ($belum) {
        $s0 = $belum[0];
        echo '<div class="mb-6 rounded-3xl bg-[#FDE9DC] p-5"><div class="flex items-start gap-4">'
            . '<div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white text-[#5C2208]"><i class="fa-solid fa-camera"></i></div>'
            . '<div class="min-w-0 flex-1 leading-snug"><div class="font-extrabold text-[#5C2208]">Saatnya check-in kelas ' . e($s0['nama_kelas']) . '</div>'
            . '<div class="mt-0.5 text-sm text-[#7A3412]">' . e($s0['nama_mapel']) . ' · jam ke-' . (int)$s0['jam_ke'] . ' (' . e(substr($s0['jam_mulai'], 0, 5)) . '–' . e(substr($s0['jam_selesai'], 0, 5)) . '). Ambil foto suasana kelas.</div></div></div>'
            . '<div class="mt-4">' . ui_btn('Check-in Kelas', BASE_URL . '/pages/guru/checkin_kelas.php', 'primary', 'fa-camera') . '</div></div>';
    }
}
ui_card_open('Jadwal Mengajar Hari Ini (' . NAMA_HARI[(int)date('N')] . ')');
ui_table_open(['Jam ke', 'Waktu', 'Kelas', 'Mata pelajaran']);
foreach ($jadwal as $j) {
    echo '<tr><td class="px-3 py-2">' . (int)$j['jam_ke'] . '</td><td class="px-3 py-2">' . e(substr($j['jam_mulai'], 0, 5) . '–' . substr($j['jam_selesai'], 0, 5)) . '</td><td class="px-3 py-2">' . e($j['nama_kelas']) . '</td><td class="px-3 py-2">' . e($j['nama_mapel']) . '</td></tr>';
}
ui_table_close(4, !$jadwal, 'Tidak ada jadwal mengajar hari ini.');
ui_card_close();
ui_end();
