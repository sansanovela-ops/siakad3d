<?php
/**
 * Terima titik lokasi guru selama jam KBM (setelah presensi masuk).
 * Body: {"kirim": <ms jam perangkat>, "titik": [{"t": ms, "lat": .., "lng": .., "akurasi": m}, ...]}
 */
require_once __DIR__ . '/_json.php';

$j = api_post_masuk(['guru'], 60000);
$idg = current_guru_id();
if (!$idg) {
    api_out(['ok' => false, 'error' => 'Akun Anda belum terhubung dengan data guru.'], 403);
}
$lay = lacak_layak($idg);
if (!$lay['ok']) {
    if ($lay['presensi'] && $lay['presensi']['jam_pulang']) {
        lacak_tutup($idg);
    }
    api_out(['ok' => true, 'berhenti' => true, 'alasan' => $lay['alasan']]);
}

$now = time();
$kirim = api_num($j['kirim'] ?? null);
// koreksi jam perangkat yang salah: selisih jam server - jam perangkat saat mengirim
$offset = 0;
if ($kirim !== null) {
    $d = $now - (int)round($kirim / 1000);
    if (abs($d) <= 12 * 3600) {
        $offset = $d;
    }
}
$titik = [];
$ditolak = 0;
foreach (array_slice((array)($j['titik'] ?? []), 0, 100) as $p) {
    if (!is_array($p)) {
        $ditolak++;
        continue;
    }
    $t = api_num($p['t'] ?? null);
    $lat = api_num($p['lat'] ?? null);
    $lng = api_num($p['lng'] ?? null);
    $ak = api_num($p['akurasi'] ?? null);
    if ($t === null || $lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180 || ($lat == 0.0 && $lng == 0.0)) {
        $ditolak++;
        continue;
    }
    $ts = (int)round($t / 1000) + $offset;
    if ($ts > $now + 120 || $ts < $now - 6 * 3600) {
        $ditolak++;
        continue;
    }
    $titik[] = ['t' => $ts, 'lat' => $lat, 'lng' => $lng, 'akurasi' => $ak];
}
if (!$titik) {
    api_out(['ok' => true, 'diterima' => 0, 'ditolak' => $ditolak, 'status' => null, 'alerts' => []]);
}

try {
    $r = lacak_proses($idg, $titik);
} catch (Throwable $e) {
    error_log('[gaji-guru] lacak_proses: ' . $e->getMessage());
    api_out(['ok' => false, 'error' => 'Gagal menyimpan lokasi. Coba lagi.'], 500);
}
lacak_purge();

$st = $r['status'];
$diamMenit = ($st['id_kej_diam'] && $st['jangkar_sejak']) ? (int)floor(($now - strtotime($st['jangkar_sejak'])) / 60) : 0;
api_out([
    'ok' => true,
    'diterima' => $r['diterima'],
    'ditolak' => $ditolak + $r['dilewati'],
    'alerts' => $r['alerts'],
    'kbm' => lacak_dalam_kbm($now),
    'status' => [
        'dalam' => (bool)$st['di_dalam'],
        'jarak' => $st['jarak_m'] !== null ? (int)$st['jarak_m'] : null,
        'akurasi' => $st['akurasi_m'] !== null ? (int)$st['akurasi_m'] : null,
        'waktu' => $st['waktu'] ? substr($st['waktu'], 11, 8) : null,
        'luar_sejak' => $st['luar_sejak'] ? substr($st['luar_sejak'], 11, 5) : null,
        'keluar_tercatat' => (bool)$st['id_kej_keluar'],
        'diam_menit' => $diamMenit,
    ],
]);
