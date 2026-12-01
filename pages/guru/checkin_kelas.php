<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/checkin.php';
requireRole(['guru']);
$idg = current_guru_id();
if (!$idg) {
    set_flash_message('error', 'Akun Anda belum terhubung dengan data guru. Hubungi admin.');
    redirectToDashboard();
}
$ts = time();
$today = date('Y-m-d', $ts);
$syarat = checkin_syarat_guru($idg, $ts);
$pil = $syarat ? ['sendiri' => [], 'pengganti' => []] : checkin_pilihan_guru($idg, $ts);
$lokasiSet = is_numeric(setting('geofence_lat')) && is_numeric(setting('geofence_lng'));
$semua = checkin_slot_hari($today);
$milikku = array_values(array_filter($semua, fn($s) => $s['id_guru_jadwal'] === $idg));
$riwayat = db_all(
    'SELECT c.*, k.nama_kelas, m.nama_mapel FROM checkin_kelas c JOIN kelas k ON k.id_kelas = c.id_kelas LEFT JOIN mapel m ON m.id_mapel = c.id_mapel
     WHERE c.id_guru = ? AND c.tanggal = ? ORDER BY c.jam_ke', [$idg, $today]
);

ui_begin('Check-in Kelas', tgl_indo($today, true) . ' · foto kelas pada setiap jam pelajaran');

$kartu = function (array $s, bool $pengganti) {
    $label = 'Kelas ' . $s['nama_kelas'] . ' · ' . $s['nama_mapel'] . ' · jam ke-' . (int)$s['jam_ke'] . ($pengganti ? ' (sebagai guru pengganti)' : '');
    echo '<div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-gray-50 p-4">'
        . '<div class="min-w-0"><div class="text-base font-extrabold text-gray-900">Kelas ' . e($s['nama_kelas']) . ' <span class="font-semibold text-gray-600">· ' . e($s['nama_mapel']) . '</span></div>'
        . '<div class="text-sm text-gray-600">Jam ke-' . (int)$s['jam_ke'] . ' · ' . e(substr($s['jam_mulai'], 0, 5)) . '–' . e(substr($s['jam_selesai'], 0, 5))
        . ($pengganti ? ' · guru terjadwal: ' . e($s['nama_guru_jadwal']) : '') . '</div></div>'
        . '<button type="button" class="ck-pilih inline-flex min-h-[44px] items-center rounded-full ' . ($pengganti ? 'bg-[#5C2208] hover:bg-[#451906]' : 'bg-green-600 hover:bg-green-700') . ' px-5 py-2.5 text-sm font-bold text-white" data-jadwal="' . (int)$s['id_jadwal'] . '" data-label="' . e($label) . '">'
        . '<i class="fa-solid fa-camera mr-2"></i>Check-in</button></div>';
};

ui_card_open('Check-in Sekarang');
if ($syarat) {
    echo '<p class="text-sm text-gray-700"><i class="fa-solid fa-circle-info mr-1 text-green-700"></i>' . e($syarat) . '</p>';
    if (stripos($syarat, 'presensi masuk') !== false) {
        echo '<p class="mt-3">' . ui_btn('Ke Presensi Saya', 'presensi_saya.php', 'primary', 'fa-fingerprint') . '</p>';
    }
} elseif (!$lokasiSet) {
    echo '<p class="text-sm text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Titik lokasi sekolah belum diatur admin, check-in belum dapat dilakukan.</p>';
} elseif (!$pil['sendiri'] && !$pil['pengganti']) {
    echo '<p class="text-sm text-gray-700">Tidak ada jam pelajaran yang dapat di-check-in saat ini. Check-in dibuka ' . (int)checkin_cfg()['awal'] . ' menit sebelum jam pelajaran dimulai.</p>';
} else {
    $nonce = presensi_nonce_buat();
    echo '<div class="space-y-3">';
    foreach ($pil['sendiri'] as $s) {
        if ($s['id_checkin']) {
            echo '<div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-green-50 p-4"><div><div class="text-base font-extrabold text-gray-900">Kelas ' . e($s['nama_kelas']) . ' <span class="font-semibold text-gray-600">· ' . e($s['nama_mapel']) . '</span></div>'
                . '<div class="text-sm text-gray-600">Jam ke-' . (int)$s['jam_ke'] . '</div></div>' . ui_badge('Sudah check-in ' . substr($s['waktu_checkin'], 11, 5), 'green') . '</div>';
        } else {
            $kartu($s, false);
        }
    }
    echo '</div>';
    if ($pil['pengganti']) {
        echo '<h3 class="mb-2 mt-5 text-sm font-extrabold text-gray-800">Kelas lain yang belum ada check-in <span class="font-medium text-gray-500">(jika Anda menggantikan guru)</span></h3><div class="space-y-3">';
        foreach ($pil['pengganti'] as $s) {
            $kartu($s, true);
        }
        echo '</div>';
    }
    echo '<div id="ckBox" class="mt-5 hidden rounded-3xl border border-gray-200 bg-white p-4">'
        . '<div id="ckInfo" class="mb-3 text-sm font-bold text-gray-900"></div>'
        . '<div class="relative inline-block overflow-hidden rounded-2xl bg-black"><video id="ckVid" class="block w-full max-w-md" playsinline muted></video></div>'
        . '<p id="ckStatus" class="mt-2 text-sm text-gray-700" role="status" aria-live="polite"></p>'
        . '<div class="mt-3 flex flex-wrap gap-2"><button type="button" id="ckAmbil" disabled class="inline-flex min-h-[44px] items-center rounded-full bg-green-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-green-700 disabled:opacity-50"><i class="fa-solid fa-camera mr-2"></i>Ambil Foto &amp; Check-in</button>'
        . '<button type="button" id="ckGanti" class="inline-flex min-h-[44px] items-center rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50"><i class="fa-solid fa-camera-rotate mr-2"></i>Ganti kamera</button>'
        . '<button type="button" id="ckBatal" class="inline-flex min-h-[44px] items-center rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">Batal</button></div></div>';
    echo '<p class="mt-4 text-xs text-gray-500">Anda akan diminta mengizinkan <b>kamera</b> dan <b>lokasi</b>. Check-in hanya berhasil bila Anda berada di area sekolah (radius ' . (int)setting('geofence_radius', 150) . ' m).</p>';
    echo '<script src="' . BASE_PATH . '/assets/js/checkin.js"></script>';
    echo '<script>window.Checkin.pasang({url:' . json_encode(BASE_PATH . '/api/checkin_kelas.php') . ',csrf:' . json_encode(csrf_token()) . ',nonce:' . json_encode($nonce) . '});</script>';
}
ui_card_close();

ui_card_open('Jadwal Mengajar Hari Ini');
ui_table_open(['Jam ke', 'Waktu', 'Kelas', 'Mapel', 'Status check-in']);
foreach ($milikku as $s) {
    if ($s['id_checkin']) {
        $b = $s['id_guru_checkin'] === $idg
            ? ui_badge('Check-in ' . substr($s['waktu_checkin'], 11, 5), (int)$s['menit_terlambat'] > 0 ? 'orange' : 'green') . ((int)$s['menit_terlambat'] > 0 ? ' <span class="text-xs text-gray-500">terlambat ' . (int)$s['menit_terlambat'] . ' mnt</span>' : '')
            : ui_badge('Digantikan ' . $s['nama_guru_checkin'], 'purple');
    } else {
        $akhir = checkin_detik($s['jam_selesai']);
        $now = checkin_detik(date('H:i:s', $ts));
        $b = $now >= $akhir ? ui_badge('Tidak check-in', 'red') : ($now >= checkin_detik($s['jam_mulai']) ? ui_badge('Belum check-in', 'yellow') : ui_badge('Belum dimulai', 'gray'));
    }
    echo '<tr><td class="px-3 py-2">' . (int)$s['jam_ke'] . '</td><td class="px-3 py-2">' . e(substr($s['jam_mulai'], 0, 5) . '–' . substr($s['jam_selesai'], 0, 5)) . '</td><td class="px-3 py-2">' . e($s['nama_kelas']) . '</td><td class="px-3 py-2">' . e($s['nama_mapel']) . '</td><td class="px-3 py-2">' . $b . '</td></tr>';
}
ui_table_close(5, !$milikku, 'Tidak ada jadwal mengajar hari ini.');
ui_card_close();

if ($riwayat) {
    ui_card_open('Check-in Saya Hari Ini');
    ui_table_open(['Jam ke', 'Kelas', 'Mapel', 'Waktu', 'Keterangan', 'Foto']);
    foreach ($riwayat as $r) {
        echo '<tr><td class="px-3 py-2">' . (int)$r['jam_ke'] . '</td><td class="px-3 py-2">' . e($r['nama_kelas']) . '</td><td class="px-3 py-2">' . e($r['nama_mapel'] ?? '') . '</td><td class="px-3 py-2">' . e(substr($r['waktu'], 11, 5)) . '</td><td class="px-3 py-2">'
            . ($r['is_pengganti'] ? ui_badge('Guru pengganti', 'purple') : ((int)$r['menit_terlambat'] > 0 ? ui_badge('Terlambat ' . (int)$r['menit_terlambat'] . ' mnt', 'orange') : ui_badge('Tepat waktu', 'green')))
            . '</td><td class="px-3 py-2"><a class="text-green-700 hover:underline" target="_blank" href="' . e(checkin_foto_url((int)$r['id'])) . '"><i class="fa-solid fa-image mr-1"></i>Lihat</a></td></tr>';
    }
    ui_table_close(6);
    ui_card_close();
}
ui_end();
