<?php
/**
 * Struktur menu aplikasi per role. Dipakai oleh menu atas (desktop), panel geser (HP) dan tab bawah (guru/siswa).
 * Mengembalikan [[judul grup, [item...]], ...]; item: nama, href, icon, aktif.
 */
require_once __DIR__ . '/functions.php';

function app_menu(): array
{
    $user_role = strtolower($_SESSION['role'] ?? '');
    $path = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');

    $isActive = function (string $rel) use ($path): bool {
        return substr($path, -strlen($rel)) === $rel;
    };
    $item = fn(string $nama, string $rel, string $icon, array $alt = []) => [
        'nama' => $nama, 'href' => BASE_URL . '/' . $rel, 'icon' => $icon,
        'aktif' => $isActive($rel) || array_reduce($alt, fn($c, $a) => $c || $isActive($a), false),
    ];

    $menu = [];
    if ($user_role === 'admin') {
        $menu = [
            ['', [$item('Dashboard', 'index.php', 'fa-gauge')]],
            ['Kepegawaian', [
                $item('Data Guru', 'pages/guru.php', 'fa-chalkboard-user', ['pages/sdm/profil.php']),
                $item('Jabatan', 'pages/jabatan.php', 'fa-id-badge'),
                $item('Tunjangan', 'pages/tunjangan.php', 'fa-hand-holding-dollar'),
                $item('Dokumen & Kontrak', 'pages/sdm/dokumen_kadaluarsa.php', 'fa-file-contract'),
            ]],
            ['Kehadiran Guru', [
                $item('Monitoring Kelas 3D', 'pages/sdm/monitoring_kelas.php', 'fa-cube'),
                $item('Presensi Harian', 'pages/sdm/presensi_harian.php', 'fa-calendar-check'),
                $item('Izin & Cuti', 'pages/sdm/izin.php', 'fa-envelope-open-text'),
                $item('Rekap Bulanan', 'pages/sdm/rekap.php', 'fa-table-list', ['pages/presensi.php']),
                $item('Kelola Wajah', 'pages/sdm/wajah.php', 'fa-face-smile'),
                $item('Live Tracking', 'pages/sdm/lacak_live.php', 'fa-location-crosshairs'),
                $item('Riwayat Lokasi', 'pages/sdm/lacak_riwayat.php', 'fa-route'),
                $item('Zona Lokasi', 'pages/sdm/lacak_zona.php', 'fa-map-pin'),
            ]],
            ['Penggajian', [
                $item('Proses Gaji', 'pages/proses_gaji.php', 'fa-money-check-dollar'),
                $item('Komponen Gaji', 'pages/komponen_gaji.php', 'fa-layer-group'),
                $item('Penyesuaian', 'pages/penyesuaian.php', 'fa-sliders'),
                $item('Laporan Gaji', 'pages/laporan_admin.php', 'fa-chart-column', ['pages/detail_gaji_guru.php']),
            ]],
            ['Akademik (SIAKAD)', [
                $item('Tahun Ajaran', 'pages/siakad/tahun_ajaran.php', 'fa-calendar-days'),
                $item('Kelas', 'pages/siakad/kelas.php', 'fa-school'),
                $item('Siswa', 'pages/siakad/siswa.php', 'fa-children', ['pages/siakad/siswa_detail.php']),
                $item('Mata Pelajaran', 'pages/siakad/mapel.php', 'fa-book'),
                $item('Penugasan Mengajar', 'pages/siakad/penugasan.php', 'fa-person-chalkboard'),
                $item('Jadwal Pelajaran', 'pages/siakad/jadwal.php', 'fa-table-cells'),
                $item('Presensi Siswa', 'pages/siakad/presensi_siswa.php', 'fa-user-check'),
                $item('Rekap Presensi Siswa', 'pages/siakad/rekap_presensi.php', 'fa-table-list'),
                $item('Scan Barcode Siswa', 'pages/siakad/scan_presensi.php', 'fa-barcode'),
                $item('Kartu Siswa', 'pages/siakad/kartu_siswa.php', 'fa-id-card'),
                $item('Akun Siswa', 'pages/siakad/akun_siswa.php', 'fa-user-graduate'),
                $item('Tugas', 'pages/siakad/tugas.php', 'fa-list-check'),
                $item('Nilai', 'pages/siakad/nilai.php', 'fa-pen-to-square'),
                $item('Rapor', 'pages/siakad/rapor.php', 'fa-file-lines', ['pages/siakad/rapor_cetak.php']),
                $item('Naik Kelas', 'pages/siakad/naik_kelas.php', 'fa-arrow-up-right-dots'),
                $item('Mutasi Siswa', 'pages/siakad/mutasi.php', 'fa-right-left'),
                $item('Kalender Akademik', 'pages/siakad/kalender.php', 'fa-calendar'),
                $item('Laporan Akademik', 'pages/siakad/laporan.php', 'fa-chart-pie'),
            ]],
            ['PPDB', [
                $item('Dashboard PPDB', 'pages/ppdb/index.php', 'fa-bullhorn'),
                $item('Data Pendaftar', 'pages/ppdb/pendaftar.php', 'fa-users-viewfinder', ['pages/ppdb/detail.php']),
                $item('Pengaturan PPDB', 'pages/ppdb/pengaturan.php', 'fa-sliders'),
            ]],
            ['Website Sekolah', [
                $item('Dashboard Website', 'pages/web/index.php', 'fa-globe'),
                $item('Kelola Konten', 'pages/web/konten.php', 'fa-pen-ruler', ['pages/web/konten_edit.php']),
                $item('Pesan Masuk', 'pages/web/pesan.php', 'fa-inbox'),
                $item('Pengaturan Website', 'pages/web/pengaturan.php', 'fa-sliders'),
            ]],
            ['Sistem', [
                $item('Akun Pengguna', 'pages/users.php', 'fa-users-gear'),
                $item('Pengaturan', 'pages/pengaturan.php', 'fa-gear'),
                $item('Log Aktivitas', 'pages/audit.php', 'fa-clock-rotate-left'),
                $item('Pemeliharaan', 'pages/pemeliharaan.php', 'fa-screwdriver-wrench'),
            ]],
        ];
    } elseif ($user_role === 'kepala_sekolah') {
        $menu = [
            ['', [$item('Dashboard', 'index_kepsek.php', 'fa-gauge')]],
            ['Kepegawaian', [
                $item('Data Guru', 'pages/guru.php', 'fa-chalkboard-user', ['pages/sdm/profil.php']),
                $item('Jabatan', 'pages/jabatan.php', 'fa-id-badge'),
                $item('Dokumen & Kontrak', 'pages/sdm/dokumen_kadaluarsa.php', 'fa-file-contract'),
            ]],
            ['Kehadiran Guru', [
                $item('Monitoring Kelas 3D', 'pages/sdm/monitoring_kelas.php', 'fa-cube'),
                $item('Presensi Harian', 'pages/sdm/presensi_harian.php', 'fa-calendar-check'),
                $item('Izin & Cuti', 'pages/sdm/izin.php', 'fa-envelope-open-text'),
                $item('Rekap Bulanan', 'pages/sdm/rekap.php', 'fa-table-list'),
                $item('Live Tracking', 'pages/sdm/lacak_live.php', 'fa-location-crosshairs'),
                $item('Riwayat Lokasi', 'pages/sdm/lacak_riwayat.php', 'fa-route'),
            ]],
            ['Penggajian', [
                $item('Persetujuan Gaji', 'pages/proses_gaji.php', 'fa-stamp'),
                $item('Laporan Gaji', 'pages/kepala_sekolah/laporan.php', 'fa-chart-column', ['pages/laporan_admin.php', 'pages/detail_gaji_guru.php']),
            ]],
            ['Akademik (SIAKAD)', [
                $item('Siswa', 'pages/siakad/siswa.php', 'fa-children', ['pages/siakad/siswa_detail.php']),
                $item('Kelas', 'pages/siakad/kelas.php', 'fa-school'),
                $item('Jadwal Pelajaran', 'pages/siakad/jadwal.php', 'fa-table-cells'),
                $item('Rekap Presensi Siswa', 'pages/siakad/rekap_presensi.php', 'fa-table-list'),
                $item('Mutasi Siswa', 'pages/siakad/mutasi.php', 'fa-right-left'),
                $item('Tugas', 'pages/siakad/tugas.php', 'fa-list-check'),
                $item('Rapor', 'pages/siakad/rapor.php', 'fa-file-lines', ['pages/siakad/rapor_cetak.php']),
                $item('Laporan Akademik', 'pages/siakad/laporan.php', 'fa-chart-pie'),
            ]],
            ['PPDB', [
                $item('Dashboard PPDB', 'pages/ppdb/index.php', 'fa-bullhorn'),
                $item('Data Pendaftar', 'pages/ppdb/pendaftar.php', 'fa-users-viewfinder', ['pages/ppdb/detail.php']),
            ]],
            ['Akun', [$item('Ubah Password', 'pages/ganti_password.php', 'fa-key', ['pages/kepala_sekolah/ubah_password.php'])]],
        ];
    } elseif ($user_role === 'guru') {
        $menu = [
            ['', [$item('Dashboard', 'index_guru.php', 'fa-gauge')]],
            ['Kepegawaian', [
                $item('Profil Saya', 'pages/guru/profil_saya.php', 'fa-address-card'),
                $item('Slip Gaji', 'pages/guru/slip_gaji.php', 'fa-receipt'),
            ]],
            ['Kehadiran', [
                $item('Presensi Saya', 'pages/guru/presensi_saya.php', 'fa-fingerprint'),
                $item('Check-in Kelas', 'pages/guru/checkin_kelas.php', 'fa-camera'),
                $item('Pelacakan KBM', 'pages/guru/lacak_saya.php', 'fa-location-dot'),
                $item('Wajah Saya', 'pages/guru/wajah_saya.php', 'fa-face-smile'),
                $item('Pengajuan Izin', 'pages/guru/izin_saya.php', 'fa-envelope-open-text'),
            ]],
            ['Akademik', [
                $item('Jadwal Mengajar', 'pages/guru/jadwal_saya.php', 'fa-table-cells'),
                $item('Presensi Siswa', 'pages/siakad/presensi_siswa.php', 'fa-user-check'),
                $item('Rekap Presensi Siswa', 'pages/siakad/rekap_presensi.php', 'fa-table-list'),
                $item('Scan Barcode Siswa', 'pages/siakad/scan_presensi.php', 'fa-barcode'),
                $item('Kartu Siswa', 'pages/siakad/kartu_siswa.php', 'fa-id-card'),
                $item('Tugas', 'pages/siakad/tugas.php', 'fa-list-check'),
                $item('Input Nilai', 'pages/siakad/nilai.php', 'fa-pen-to-square'),
                $item('Rapor Kelas Saya', 'pages/siakad/rapor.php', 'fa-file-lines', ['pages/siakad/rapor_cetak.php']),
            ]],
            ['Akun', [$item('Ubah Password', 'pages/ganti_password.php', 'fa-key')]],
        ];
    } elseif ($user_role === 'siswa') {
        $menu = [
            ['', [$item('Beranda', 'index_siswa.php', 'fa-gauge')]],
            ['Akademik', [
                $item('Nilai Saya', 'pages/siswa/nilai_saya.php', 'fa-star'),
                $item('Tugas Saya', 'pages/siswa/tugas_saya.php', 'fa-list-check'),
            ]],
            ['Presensi', [
                $item('Kartu Barcode', 'pages/siswa/kartu_saya.php', 'fa-qrcode'),
                $item('Riwayat Presensi', 'pages/siswa/presensi_saya.php', 'fa-user-check'),
            ]],
            ['Akun', [$item('Ubah Password', 'pages/ganti_password.php', 'fa-key')]],
        ];
    }
    return $menu;
}

/** Tab bawah untuk HP (guru & siswa): [label, href, ikon, rel-aktif[]]. */
function app_tab_bawah(): array
{
    $r = strtolower($_SESSION['role'] ?? '');
    if ($r === 'guru') {
        return [
            ['Beranda', 'index_guru.php', 'fa-house', []],
            ['Presensi', 'pages/guru/presensi_saya.php', 'fa-fingerprint', []],
            ['Lacak', 'pages/guru/lacak_saya.php', 'fa-location-dot', []],
            ['Jadwal', 'pages/guru/jadwal_saya.php', 'fa-table-cells', []],
            ['Profil', 'pages/guru/profil_saya.php', 'fa-user', ['pages/guru/slip_gaji.php', 'pages/guru/wajah_saya.php', 'pages/ganti_password.php']],
        ];
    }
    if ($r === 'siswa') {
        return [
            ['Beranda', 'index_siswa.php', 'fa-house', []],
            ['Nilai', 'pages/siswa/nilai_saya.php', 'fa-star', []],
            ['Tugas', 'pages/siswa/tugas_saya.php', 'fa-list-check', []],
            ['Kartu', 'pages/siswa/kartu_saya.php', 'fa-qrcode', []],
            ['Presensi', 'pages/siswa/presensi_saya.php', 'fa-user-check', []],
        ];
    }
    return [];
}

function app_tab_bawah_html(): string
{
    $tabs = app_tab_bawah();
    if (!$tabs) {
        return '';
    }
    $path = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
    $cek = fn(string $rel) => substr($path, -strlen($rel)) === $rel;
    $h = '<nav class="no-print fixed inset-x-0 bottom-0 z-40 rounded-t-3xl bg-white px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-2 shadow-[0_-1px_0_#E9E5DB] lg:hidden" aria-label="Navigasi bawah"><ul class="mx-auto flex max-w-md items-stretch gap-1">';
    foreach ($tabs as [$nama, $rel, $ikon, $alt]) {
        $aktif = $cek($rel) || array_reduce($alt, fn($c, $a) => $c || $cek($a), false);
        $h .= '<li class="flex-1"><a href="' . e(BASE_URL . '/' . $rel) . '"' . ($aktif ? ' aria-current="page"' : '') . ' class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-full px-1 py-1.5 text-[11px] font-semibold '
            . ($aktif ? 'bg-green-600 text-white' : 'text-gray-600') . '"><i class="fa-solid ' . e($ikon) . ' text-base"></i><span>' . e($nama) . '</span></a></li>';
    }
    return $h . '</ul></nav>';
}
