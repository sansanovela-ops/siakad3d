<?php
/** Dashboard admin & kepala sekolah: ringkasan angka + daftar "perlu tindakan". */
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/payroll.php';
require_once __DIR__ . '/migrator.php';

function dashboard_ta_aktif(): ?array
{
    return db_one('SELECT * FROM tahun_ajaran WHERE aktif = 1 LIMIT 1');
}

function dashboard_semester_aktif(): ?array
{
    return db_one('SELECT s.*, t.nama AS ta_nama FROM semester s JOIN tahun_ajaran t ON t.id_ta = s.id_ta WHERE s.aktif = 1 LIMIT 1');
}

function dashboard_tugas(): array
{
    $b = date('m');
    $t = (int)date('Y');
    $bl = date('m', strtotime('first day of last month'));
    $tl = (int)date('Y', strtotime('first day of last month'));
    $todo = [];
    $add = function (int $n, string $teks, string $href, string $warna = 'yellow') use (&$todo) {
        if ($n > 0) {
            $todo[] = ['n' => $n, 'teks' => $teks, 'href' => BASE_URL . '/' . $href, 'warna' => $warna];
        }
    };
    $add((int)db_val("SELECT COUNT(*) FROM pengajuan_izin WHERE status='Menunggu'"), 'pengajuan izin/cuti menunggu persetujuan', 'pages/sdm/izin.php?status=Menunggu');
    require_once __DIR__ . '/lacak.php';
    $add(lacak_belum_dibaca(), 'peringatan guru keluar area sekolah saat KBM (hari ini) belum dibaca', 'pages/sdm/lacak_live.php', 'red');
    $add((int)db_val("SELECT COUNT(*) FROM penggajian WHERE status='Draft' AND bulan_penggajian=? AND tahun_penggajian=?", [$b, $t]), 'draft gaji bulan ini belum disetujui', "pages/proses_gaji.php?bulan=$b&tahun=$t");
    $add((int)db_val("SELECT COUNT(*) FROM penggajian WHERE status='Disetujui'"), 'slip gaji disetujui, belum ditandai dibayar', "pages/proses_gaji.php?bulan=$b&tahun=$t", 'blue');
    $guruAktif = (int)db_val("SELECT COUNT(*) FROM guru WHERE status_aktif='Aktif'");
    $rekapLalu = (int)db_val('SELECT COUNT(*) FROM rekap_kehadiran WHERE bulan=? AND tahun=?', [$bl, $tl]);
    $gajiLalu = (int)db_val("SELECT COUNT(*) FROM penggajian WHERE bulan_penggajian=? AND tahun_penggajian=?", [$bl, $tl]);
    if ($guruAktif > 0 && $gajiLalu === 0) {
        $add($guruAktif, 'guru belum digaji untuk ' . bulan_nama($bl) . ' ' . $tl . ($rekapLalu === 0 ? ' (rekap kehadiran juga belum ada)' : ''), "pages/proses_gaji.php?bulan=$bl&tahun=$tl", 'red');
    }
    $add((int)db_val("SELECT COUNT(*) FROM guru WHERE status_aktif='Aktif' AND tgl_akhir_kontrak IS NOT NULL AND tgl_akhir_kontrak <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)"), 'kontrak guru berakhir ≤ 60 hari', 'pages/sdm/dokumen_kadaluarsa.php', 'orange');
    $add((int)db_val("SELECT COUNT(*) FROM guru_dokumen d JOIN guru g ON g.id_guru=d.id_guru WHERE g.status_aktif='Aktif' AND d.berlaku_sampai IS NOT NULL AND d.berlaku_sampai <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)"), 'dokumen guru kedaluwarsa/segera habis', 'pages/sdm/dokumen_kadaluarsa.php', 'orange');
    $add((int)db_val("SELECT COUNT(*) FROM guru WHERE status_aktif='Aktif' AND (id_jabatan IS NULL OR id_tunjangan IS NULL)"), 'guru aktif belum punya jabatan/paket tunjangan (gaji tidak lengkap)', 'pages/guru.php', 'red');
    $add((int)db_val("SELECT COUNT(*) FROM guru WHERE status_aktif='Aktif' AND id_user IS NULL"), 'guru aktif belum punya akun login', 'pages/guru.php', 'gray');
    if (!dashboard_ta_aktif()) {
        $add(1, 'belum ada Tahun Ajaran aktif', 'pages/siakad/tahun_ajaran.php', 'red');
    } elseif (!dashboard_semester_aktif()) {
        $add(1, 'belum ada Semester aktif', 'pages/siakad/tahun_ajaran.php', 'red');
    }
    $add(migrate_pending(), 'pembaruan skema database menunggu dijalankan', 'pages/pemeliharaan.php', 'red');
    return $todo;
}

function dashboard_render(bool $kepsek): void
{
    $b = date('m');
    $t = (int)date('Y');
    $today = date('Y-m-d');
    $guruAktif = (int)db_val("SELECT COUNT(*) FROM guru WHERE status_aktif='Aktif'");
    $hadir = (int)db_val("SELECT COUNT(*) FROM presensi_guru p JOIN guru g ON g.id_guru=p.id_guru WHERE p.tanggal=? AND p.status='Hadir' AND g.status_aktif='Aktif'", [$today]);
    $izinHariIni = (int)db_val("SELECT COUNT(*) FROM presensi_guru p JOIN guru g ON g.id_guru=p.id_guru WHERE p.tanggal=? AND p.status IN ('Izin','Sakit','Cuti','Dinas') AND g.status_aktif='Aktif'", [$today]);
    $siswa = (int)db_val("SELECT COUNT(*) FROM siswa WHERE status='Aktif'");
    $ta = dashboard_ta_aktif();
    $kelas = $ta ? (int)db_val('SELECT COUNT(*) FROM kelas WHERE id_ta = ?', [$ta['id_ta']]) : 0;
    $gajiBulan = db_one("SELECT COUNT(*) n, COALESCE(SUM(gaji_bersih),0) total FROM penggajian WHERE bulan_penggajian=? AND tahun_penggajian=?", [$b, $t]);

    $terlambat = (int)db_val("SELECT COUNT(*) FROM presensi_guru p JOIN guru g ON g.id_guru=p.id_guru WHERE p.tanggal=? AND p.status='Hadir' AND p.menit_terlambat > 0 AND g.status_aktif='Aktif'", [$today]);
    $tepat = max(0, $hadir - $terlambat);
    $belum = is_hari_kerja($today) ? max(0, $guruAktif - $hadir - $izinHariIni) : 0;
    $slipSah = (int)db_val("SELECT COUNT(*) FROM penggajian WHERE bulan_penggajian=? AND tahun_penggajian=? AND status IN ('Disetujui','Dibayar')", [$b, $t]);
    $izinTunggu = (int)db_val("SELECT COUNT(*) FROM pengajuan_izin WHERE status='Menunggu'");
    $keluarBelumBaca = lacak_belum_dibaca();

    // Donat kehadiran (conic-gradient). Tanpa data -> cincin abu-abu.
    $pct = fn(int $n) => $guruAktif > 0 ? $n / $guruAktif * 100 : 0;
    $p1 = $pct($tepat);
    $p2 = $p1 + $pct($terlambat);
    $p3 = $p2 + $pct($izinHariIni);
    $donat = $guruAktif > 0
        ? sprintf('conic-gradient(#115E59 0 %.2f%%,#F6C9B0 %.2f%% %.2f%%,#C9C4B6 %.2f%% %.2f%%,#E4E0D6 %.2f%% 100%%)', $p1, $p1, $p2, $p2, $p3, $p3)
        : 'conic-gradient(#E4E0D6 0 100%)';

    // Pelacakan langsung (data nyata dari lacak_live), yang perlu perhatian lebih dulu.
    $live = [];
    $liveAktif = false;
    try {
        $liveAktif = lacak_aktif();
        $live = $liveAktif ? lacak_live() : [];
    } catch (Throwable $e) {
        $live = [];
    }
    $urut = ['luar' => 0, 'tidak_ada_data' => 1, 'belum_melacak' => 2, 'dalam' => 3];
    $tampil = array_values(array_filter($live, fn($x) => isset($urut[$x['kondisi']])));
    usort($tampil, fn($x, $y) => [$urut[$x['kondisi']], $x['nama']] <=> [$urut[$y['kondisi']], $y['nama']]);
    $nLuar = count(array_filter($live, fn($x) => $x['kondisi'] === 'luar'));
    $nDalam = count(array_filter($live, fn($x) => $x['kondisi'] === 'dalam'));
    $label = [
        'dalam' => ['Di area', 'bg-green-600', 'text-green-800'], 'luar' => ['Keluar', 'bg-orange-600', 'text-orange-800'],
        'tidak_ada_data' => ['Terputus', 'bg-amber-500', 'text-amber-800'], 'belum_melacak' => ['Belum mulai', 'bg-gray-400', 'text-gray-700'],
    ];

    ui_begin('Hari ini di sekolah', setting('nama_sekolah', APP_NAME) . ' · ' . tgl_indo($today, true) . ($nLuar > 0 ? ' · ' . $nLuar . ' guru keluar dari area sekolah' : ''));

    echo '<section class="mb-6 grid gap-5 lg:grid-cols-5">';
    // Kartu kehadiran
    echo '<div class="rounded-3xl bg-white p-6 shadow-[0_1px_0_#E9E5DB] lg:col-span-2"><div class="font-bold text-gray-900">Kehadiran guru</div>'
        . '<div class="mt-5 flex flex-wrap items-center gap-6">'
        . '<div class="flex h-40 w-40 shrink-0 items-center justify-center rounded-full" style="background:' . $donat . '" role="img" aria-label="Hadir ' . $hadir . ' dari ' . $guruAktif . ' guru">'
        . '<div class="flex h-[7.5rem] w-[7.5rem] flex-col items-center justify-center rounded-full bg-white"><div class="text-4xl font-extrabold leading-none text-gray-900">' . $hadir . '</div><div class="mt-1 text-xs text-gray-600">dari ' . $guruAktif . ' guru</div></div></div>'
        . '<ul class="space-y-2.5 text-sm text-gray-800">'
        . '<li class="flex items-center gap-2.5"><span class="h-3 w-3 rounded bg-green-600"></span>Tepat waktu · ' . $tepat . '</li>'
        . '<li class="flex items-center gap-2.5"><span class="h-3 w-3 rounded bg-[#F6C9B0]"></span>Terlambat · ' . $terlambat . '</li>'
        . '<li class="flex items-center gap-2.5"><span class="h-3 w-3 rounded bg-[#C9C4B6]"></span>Izin/sakit/cuti · ' . $izinHariIni . '</li>'
        . '<li class="flex items-center gap-2.5"><span class="h-3 w-3 rounded border-2 border-gray-500"></span>Belum presensi · ' . $belum . '</li></ul></div>'
        . '<a href="' . e(BASE_URL . '/pages/sdm/presensi_harian.php') . '" class="mt-5 inline-block text-sm font-bold text-green-700 hover:underline">Lihat presensi harian →</a></div>';
    // Kartu pelacakan
    echo '<div class="rounded-3xl bg-white p-6 shadow-[0_1px_0_#E9E5DB] lg:col-span-3"><div class="flex flex-wrap items-center justify-between gap-2"><div class="font-bold text-gray-900">Pelacakan lokasi guru</div>';
    if ($liveAktif) {
        echo '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-800">' . $nDalam . ' di area · ' . $nLuar . ' keluar</span>';
    }
    echo '</div>';
    if (!$liveAktif) {
        echo '<p class="mt-4 text-sm text-gray-600">Fitur pelacakan dinonaktifkan. Aktifkan di Pengaturan, tab Pelacakan.</p>';
    } elseif (!$tampil) {
        echo '<p class="mt-4 text-sm text-gray-600">Belum ada guru yang sedang dilacak. Pelacakan dimulai setelah guru presensi masuk.</p>';
    } else {
        echo '<ul class="mt-2 divide-y divide-[#F0EDE5]">';
        foreach (array_slice($tampil, 0, 6) as $x) {
            [$lb, $dot, $tx] = $label[$x['kondisi']];
            echo '<li class="flex items-center gap-3 py-3"><span class="h-2.5 w-2.5 shrink-0 rounded-full ' . $dot . '"></span><div class="min-w-0 flex-1 leading-snug"><div class="truncate text-sm font-bold text-gray-900">' . e($x['nama']) . '</div>'
                . '<div class="truncate text-xs text-gray-600">' . e($x['info'] !== '' ? $x['info'] : ($x['terakhir'] ? 'Terakhir ' . substr($x['terakhir'], 0, 5) : 'Masuk ' . ($x['masuk'] ?? '-'))) . '</div></div>'
                . '<span class="text-xs font-bold ' . $tx . '">' . $lb . '</span></li>';
        }
        echo '</ul>';
    }
    echo '<a href="' . e(BASE_URL . '/pages/sdm/lacak_live.php') . '" class="mt-3 inline-block text-sm font-bold text-green-700 hover:underline">Buka peta live tracking →</a></div>';
    echo '</section>';

    echo '<section class="mb-6 grid gap-5 sm:grid-cols-3">'
        . '<a href="' . e(BASE_URL . '/pages/proses_gaji.php') . '" class="block rounded-3xl bg-green-600 p-6 text-white hover:bg-green-700"><div class="text-sm text-green-100">Penggajian ' . e(bulan_nama($b)) . '</div>'
        . '<div class="mt-2 text-4xl font-extrabold">' . $slipSah . ' / ' . $guruAktif . '</div><div class="mt-1 text-sm text-green-100">slip sudah disetujui/dibayar</div>'
        . '<span class="mt-4 inline-block rounded-full bg-[#F6C9B0] px-4 py-2 text-sm font-bold text-[#4A1D08]">Buka penggajian</span></a>'
        . '<a href="' . e(BASE_URL . '/pages/sdm/izin.php?status=Menunggu') . '" class="block rounded-3xl bg-white p-6 shadow-[0_1px_0_#E9E5DB] hover:shadow-md"><div class="text-sm text-gray-600">Pengajuan izin</div>'
        . '<div class="mt-2 text-4xl font-extrabold text-gray-900">' . $izinTunggu . '</div><div class="mt-1 text-sm text-gray-600">menunggu persetujuan</div>'
        . '<span class="mt-4 inline-block rounded-full border-2 border-green-600 px-4 py-1.5 text-sm font-bold text-green-700">Tinjau</span></a>'
        . '<a href="' . e(BASE_URL . '/pages/sdm/lacak_live.php') . '" class="block rounded-3xl p-6 hover:shadow-md ' . ($keluarBelumBaca > 0 ? 'bg-[#FDE9DC]' : 'bg-white shadow-[0_1px_0_#E9E5DB]') . '"><div class="text-sm font-semibold ' . ($keluarBelumBaca > 0 ? 'text-[#7A3412]' : 'text-gray-600') . '">Notifikasi keluar radius</div>'
        . '<div class="mt-2 text-4xl font-extrabold ' . ($keluarBelumBaca > 0 ? 'text-[#5C2208]' : 'text-gray-900') . '">' . $keluarBelumBaca . '</div><div class="mt-1 text-sm ' . ($keluarBelumBaca > 0 ? 'text-[#7A3412]' : 'text-gray-600') . '">belum dibaca hari ini</div>'
        . '<span class="mt-4 inline-block rounded-full px-4 py-2 text-sm font-bold ' . ($keluarBelumBaca > 0 ? 'bg-[#5C2208] text-white' : 'border-2 border-green-600 text-green-700') . '">Buka detail</span></a>'
        . '</section>';

    echo '<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">'
        . ui_stat('Guru & tendik aktif', $guruAktif, 'fa-chalkboard-user', 'green', BASE_URL . '/pages/guru.php')
        . ui_stat('Hadir hari ini', $hadir . ' / ' . $guruAktif, 'fa-calendar-check', 'blue', BASE_URL . '/pages/sdm/presensi_harian.php')
        . ui_stat('Izin/sakit/cuti hari ini', $izinHariIni, 'fa-envelope-open-text', 'orange', BASE_URL . '/pages/sdm/izin.php')
        . ui_stat('Siswa aktif', $siswa, 'fa-children', 'purple', BASE_URL . '/pages/siakad/siswa.php')
        . ui_stat('Rombel TA ' . ($ta['nama'] ?? '-'), $kelas, 'fa-school', 'green', BASE_URL . '/pages/siakad/kelas.php')
        . ui_stat('Gaji ' . bulan_nama($b), rupiah($gajiBulan['total']), 'fa-wallet', 'blue', BASE_URL . '/pages/proses_gaji.php') . '</div>';

    $todo = dashboard_tugas();
    ui_card_open('Perlu Tindakan');
    if (!$todo) {
        echo '<p class="text-sm text-green-700"><i class="fa-solid fa-circle-check mr-1"></i>Tidak ada yang perlu ditindaklanjuti. Semua beres.</p>';
    }
    echo '<ul class="divide-y divide-gray-100">';
    foreach ($todo as $x) {
        echo '<li class="flex items-center justify-between py-2"><span class="text-sm text-gray-800">' . ui_badge((string)$x['n'], $x['warna']) . ' ' . e($x['teks']) . '</span><a class="text-sm font-medium text-green-700 hover:underline" href="' . e($x['href']) . '">Buka →</a></li>';
    }
    echo '</ul>';
    ui_card_close();

    // gaji bersih 6 bulan terakhir (batang CSS, tanpa pustaka luar)
    $seri = [];
    for ($i = 5; $i >= 0; $i--) {
        $d = strtotime("first day of -$i month");
        $seri[] = [bulan_nama(date('m', $d)) . ' ' . date('y', $d), (float)db_val("SELECT COALESCE(SUM(gaji_bersih),0) FROM penggajian WHERE bulan_penggajian=? AND tahun_penggajian=? AND status IN ('Disetujui','Dibayar')", [date('m', $d), (int)date('Y', $d)])];
    }
    $maks = max(1, max(array_column($seri, 1)));
    ui_card_open('Total Gaji Bersih 6 Bulan Terakhir (slip disetujui/dibayar)');
    echo '<div class="flex items-end gap-3 h-40">';
    foreach ($seri as [$lbl, $val]) {
        echo '<div class="flex-1 text-center"><div class="text-xs text-gray-500 mb-1">' . e($val > 0 ? number_format($val / 1000000, 1, ',', '.') . ' jt' : '-') . '</div><div class="mx-auto w-full max-w-[48px] rounded-t bg-green-500" style="height:' . max(2, (int)round($val / $maks * 110)) . 'px"></div><div class="mt-1 text-xs text-gray-600">' . e($lbl) . '</div></div>';
    }
    echo '</div>';
    ui_card_close();

    $jab = db_all("SELECT j.nama_jabatan, COUNT(g.id_guru) n FROM jabatan j LEFT JOIN guru g ON g.id_jabatan = j.id_jabatan AND g.status_aktif='Aktif' GROUP BY j.id_jabatan, j.nama_jabatan ORDER BY n DESC, j.nama_jabatan");
    ui_card_open('Komposisi Guru per Jabatan');
    ui_table_open(['Jabatan', ['t' => 'Jumlah', 'right' => true]]);
    foreach ($jab as $j) {
        echo '<tr><td class="px-3 py-2">' . e($j['nama_jabatan']) . '</td><td class="px-3 py-2 text-right">' . (int)$j['n'] . '</td></tr>';
    }
    ui_table_close(2, !$jab);
    ui_card_close();
    ui_end();
}
