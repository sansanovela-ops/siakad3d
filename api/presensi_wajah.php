<?php
/**
 * Presensi guru dengan wajah + lokasi. Setiap syarat diperiksa di server:
 * token sekali pakai, hari kerja, lokasi dalam radius sekolah (akurasi GPS dibatasi),
 * wajah cocok dengan template terdaftar, foto bukti tersimpan.
 */
require_once __DIR__ . '/_json.php';

$j = api_post_masuk(['guru']);
$idg = current_guru_id();
if (!$idg) {
    api_out(['ok' => false, 'error' => 'Akun Anda belum terhubung dengan data guru.'], 403);
}
$op = $j['op'] ?? '';
if (!in_array($op, ['masuk', 'pulang'], true)) {
    api_out(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
}
if (!presensi_nonce_cek((string)($j['nonce'] ?? ''))) {
    api_out(['ok' => false, 'error' => 'Permintaan kedaluwarsa. Muat ulang halaman lalu coba lagi.', 'muat_ulang' => true], 409);
}

if (presensi_terlalu_banyak_gagal()) {
    api_out(['ok' => false, 'error' => 'Terlalu banyak percobaan gagal. Tunggu 10 menit atau hubungi admin.']);
}
$today = date('Y-m-d');
$now = date('H:i:s');
$lat = api_num($j['lat'] ?? null);
$lng = api_num($j['lng'] ?? null);
$akurasi = api_num($j['akurasi'] ?? null);

// 1) aturan umum
$jarak = null;
$err = presensi_mandiri_cek($lat, $lng, $akurasi, $jarak);
if (!$err && !is_hari_kerja($today)) {
    $err = 'Hari ini bukan hari kerja.';
}
if (!$err && rekap_terkunci($idg, date('m'), (int)date('Y'))) {
    $err = 'Gaji periode ini sudah disetujui; hubungi admin untuk koreksi presensi.';
}
$ex = db_one('SELECT * FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$idg, $today]);
if (!$err) {
    if ($op === 'masuk') {
        if ($ex && in_array($ex['status'], ['Izin', 'Sakit', 'Cuti', 'Dinas'], true)) {
            $err = 'Hari ini tercatat ' . $ex['status'] . ' (pengajuan disetujui).';
        } elseif ($ex && $ex['jam_masuk']) {
            $err = 'Anda sudah presensi masuk pukul ' . substr($ex['jam_masuk'], 0, 5) . '.';
        }
    } else {
        if (!$ex || !$ex['jam_masuk'] || $ex['status'] !== 'Hadir') {
            $err = 'Anda belum presensi masuk hari ini.';
        } elseif ($ex['jam_pulang']) {
            $err = 'Presensi pulang sudah tercatat.';
        }
    }
}
if ($err) {
    presensi_gagal_catat();
    audit_log('presensi_ditolak', 'presensi_guru', $idg, $op . ': ' . $err . ($jarak !== null ? ' (' . round($jarak) . ' m)' : ''));
    api_out(['ok' => false, 'error' => $err]);
}

// 2) wajah
$desc = face_descriptor_valid($j['descriptor'] ?? null);
if (!$desc) {
    api_out(['ok' => false, 'error' => 'Wajah tidak terdeteksi. Hadapkan wajah ke kamera.']);
}
$cocok = face_cocok($idg, $desc);
if (!$cocok['ok']) {
    presensi_gagal_catat();
    audit_log('presensi_wajah_ditolak', 'presensi_guru', $idg, $op . ' jarak=' . ($cocok['jarak'] !== null ? round($cocok['jarak'], 3) : '-'));
    api_out(['ok' => false, 'error' => $cocok['err']]);
}

// 3) foto bukti
$foto = face_foto_simpan((string)($j['foto'] ?? ''), 'presensi');
if (is_string($foto)) {
    api_out(['ok' => false, 'error' => $foto]);
}
$skor = round(face_skor($cocok['jarak']), 4);
$geo = ['lat' => $lat, 'lng' => $lng];

if ($op === 'masuk') {
    presensi_simpan($idg, $today, 'Hadir', $now, null, '', 'Wajah', null, $geo);
    db_exec(
        'UPDATE presensi_guru SET lat = ?, lng = ?, skor_wajah = ?, foto_masuk = ?, akurasi_m = ?, jarak_m = ? WHERE id_guru = ? AND tanggal = ?',
        [$lat, $lng, $skor, $foto['path'], (int)round($akurasi), (int)round($jarak), $idg, $today]
    );
    $tel = menit_terlambat($now);
    $msg = 'Presensi masuk tercatat pukul ' . substr($now, 0, 5) . ($tel > 0 ? " (terlambat $tel menit)." : '.');
} else {
    db_exec(
        'UPDATE presensi_guru SET jam_pulang = ?, foto_pulang = ?, lat_pulang = ?, lng_pulang = ?, skor_pulang = ? WHERE id = ?',
        [$now, $foto['path'], $lat, $lng, $skor, $ex['id']]
    );
    lacak_tutup($idg);
    $msg = 'Presensi pulang tercatat pukul ' . substr($now, 0, 5) . '.';
}
presensi_nonce_hapus();
audit_log('presensi_wajah', 'presensi_guru', $idg, $op . ' skor=' . $skor . ' jarak=' . round($jarak) . 'm');
set_flash_message('success', $msg);
$lanjut = ($op === 'masuk' && lacak_aktif()) ? BASE_URL . '/pages/guru/lacak_saya.php?auto=1' : null;
api_out(['ok' => true, 'pesan' => $msg, 'lanjut' => $lanjut]);
