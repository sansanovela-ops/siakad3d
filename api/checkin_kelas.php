<?php
/**
 * Check-in kelas per jam pelajaran. Semua syarat diperiksa di server:
 * guru login & sudah presensi masuk, lokasi dalam radius sekolah (akurasi GPS dibatasi), jam pelajaran sedang
 * dalam jendela check-in, kelas milik guru (atau pengganti bila diizinkan), belum pernah check-in, foto bukti valid.
 */
require_once __DIR__ . '/_json.php';
require_once __DIR__ . '/../includes/checkin.php';

$j = api_post_masuk(['guru']);
$idg = current_guru_id();
if (!$idg) {
    api_out(['ok' => false, 'error' => 'Akun Anda belum terhubung dengan data guru.'], 403);
}
if (!presensi_nonce_cek((string)($j['nonce'] ?? ''))) {
    api_out(['ok' => false, 'error' => 'Permintaan kedaluwarsa. Muat ulang halaman lalu coba lagi.', 'muat_ulang' => true], 409);
}
if (presensi_terlalu_banyak_gagal()) {
    api_out(['ok' => false, 'error' => 'Terlalu banyak percobaan gagal. Tunggu 10 menit atau hubungi admin.']);
}

$ts = time();
$today = date('Y-m-d', $ts);
$idJadwal = (int)($j['id_jadwal'] ?? 0);
$lat = api_num($j['lat'] ?? null);
$lng = api_num($j['lng'] ?? null);
$akurasi = api_num($j['akurasi'] ?? null);
$catatan = mb_substr(trim((string)($j['catatan'] ?? '')), 0, 150);

$err = checkin_syarat_guru($idg, $ts);
$slot = null;
if (!$err) {
    foreach (checkin_slot_hari($today) as $s) {
        if ((int)$s['id_jadwal'] === $idJadwal) {
            $slot = $s;
            break;
        }
    }
    if (!$slot) {
        $err = 'Jam pelajaran tidak ditemukan pada jadwal hari ini.';
    }
}
if (!$err && !checkin_dalam_jendela($slot, $ts)) {
    $err = 'Check-in untuk kelas ' . $slot['nama_kelas'] . ' jam ke-' . (int)$slot['jam_ke'] . ' hanya dapat dilakukan pukul ' . checkin_jendela_teks($slot) . '.';
}
$pengganti = 0;
if (!$err) {
    if ($slot['id_guru_jadwal'] !== $idg) {
        if (!checkin_cfg()['pengganti']) {
            $err = 'Kelas ini bukan jadwal Anda dan check-in guru pengganti tidak diizinkan.';
        } else {
            $pengganti = 1;
        }
    }
}
if (!$err && $slot['id_checkin']) {
    $err = 'Kelas ini sudah check-in oleh ' . $slot['nama_guru_checkin'] . ' pukul ' . substr($slot['waktu_checkin'], 11, 5) . '.';
}
$jarak = null;
if (!$err) {
    $err = presensi_mandiri_cek($lat, $lng, $akurasi, $jarak);
}
if ($err) {
    presensi_gagal_catat();
    audit_log('checkin_kelas_ditolak', 'checkin_kelas', $idg, $err . ($jarak !== null ? ' (' . round($jarak) . ' m)' : ''));
    api_out(['ok' => false, 'error' => $err]);
}

$foto = face_foto_simpan((string)($j['foto'] ?? ''), 'checkin');
if (is_string($foto)) {
    api_out(['ok' => false, 'error' => $foto]);
}

$tel = checkin_menit_terlambat($slot, $ts);

try {
    db_exec(
        'INSERT INTO checkin_kelas (tanggal, id_kelas, jam_ke, id_jadwal, id_mapel, id_guru, id_guru_jadwal, is_pengganti, waktu, menit_terlambat, foto, lat, lng, akurasi_m, jarak_m, catatan)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$today, $slot['id_kelas'], $slot['jam_ke'], $slot['id_jadwal'], $slot['id_mapel'], $idg, $slot['id_guru_jadwal'], $pengganti, date('Y-m-d H:i:s', $ts), $tel,
         $foto['path'], $lat, $lng, (int)round($akurasi), (int)round($jarak), $catatan !== '' ? $catatan : null]
    );
} catch (Throwable $e) {
    // bentrok kunci unik: guru lain check-in lebih dulu pada detik yang sama
    @unlink(rtrim(STORAGE_PATH, '/\\') . '/' . $foto['path']);
    api_out(['ok' => false, 'error' => 'Kelas ini baru saja di-check-in oleh guru lain.']);
}
presensi_nonce_hapus();
audit_log('checkin_kelas', 'checkin_kelas', $idg, 'kelas=' . $slot['nama_kelas'] . ' jp=' . $slot['jam_ke'] . ($pengganti ? ' pengganti' : '') . ' jarak=' . round($jarak) . 'm');
$msg = 'Check-in kelas ' . $slot['nama_kelas'] . ' (' . $slot['nama_mapel'] . ', jam ke-' . (int)$slot['jam_ke'] . ') tercatat pukul ' . date('H:i', $ts)
    . ($pengganti ? ' sebagai guru pengganti.' : ($tel > 0 ? " (terlambat $tel menit)." : '.'));
set_flash_message('success', $msg);
api_out(['ok' => true, 'pesan' => $msg]);
