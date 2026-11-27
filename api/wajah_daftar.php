<?php
/**
 * Pendaftaran wajah guru.
 * - Guru mendaftarkan wajahnya sendiri, maksimal 3 sampel (pendaftaran awal).
 * - Setelah itu hanya admin yang dapat menambah/mereset (mencegah orang lain mengganti wajah terdaftar
 *   lewat akun yang dipinjam).
 */
require_once __DIR__ . '/_json.php';

$j = api_post_masuk(['guru', 'admin']);
$op = $j['op'] ?? 'tambah';
$bolehAdmin = has_role('admin');

if ($bolehAdmin && !empty($j['id_guru'])) {
    $idg = (string)$j['id_guru'];
    if (!db_val('SELECT COUNT(*) FROM guru WHERE id_guru = ?', [$idg])) {
        api_out(['ok' => false, 'error' => 'Guru tidak ditemukan.'], 404);
    }
} else {
    $idg = current_guru_id();
    if (!$idg) {
        api_out(['ok' => false, 'error' => 'Akun Anda belum terhubung dengan data guru.'], 403);
    }
}

if ($op === 'reset') {
    if (!$bolehAdmin) {
        api_out(['ok' => false, 'error' => 'Hanya admin yang dapat mereset wajah terdaftar.'], 403);
    }
    $fotos = array_column(db_all('SELECT foto FROM guru_wajah WHERE id_guru = ?', [$idg]), 'foto');
    db_exec('DELETE FROM guru_wajah WHERE id_guru = ?', [$idg]);
    foreach ($fotos as $f) {
        upload_hapus($f);
    }
    audit_log('wajah_reset', 'guru_wajah', $idg, 'reset oleh admin');
    api_out(['ok' => true, 'jumlah' => 0]);
}

if ($op !== 'tambah') {
    api_out(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
}
$jml = face_jumlah_template($idg);
$batas = $bolehAdmin ? FACE_MAKS_TEMPLATE : 3;
if ($jml >= $batas) {
    api_out(['ok' => false, 'error' => $bolehAdmin
        ? 'Jumlah sampel wajah sudah maksimal (' . FACE_MAKS_TEMPLATE . '). Reset dulu bila ingin mengganti.'
        : 'Pendaftaran wajah sudah lengkap. Untuk mengganti wajah, hubungi admin.']);
}
if (empty($j['setuju'])) {
    api_out(['ok' => false, 'error' => 'Persetujuan pemrosesan data wajah (biometrik) wajib diberikan.']);
}
$desc = face_descriptor_valid($j['descriptor'] ?? null);
if (!$desc) {
    api_out(['ok' => false, 'error' => 'Wajah tidak terdeteksi. Hadapkan wajah ke kamera.']);
}
// sampel baru harus mirip dengan sampel yang sudah ada (cegah mendaftarkan dua orang berbeda)
foreach (face_templates($idg) as $t) {
    if (face_jarak($desc, $t['desc']) > 0.55) {
        api_out(['ok' => false, 'error' => 'Wajah pada sampel ini berbeda dengan sampel sebelumnya. Pastikan hanya satu orang di depan kamera.']);
    }
}
$foto = face_foto_simpan((string)($j['foto'] ?? ''), 'wajah');
if (is_string($foto)) {
    api_out(['ok' => false, 'error' => $foto]);
}
db_exec(
    'INSERT INTO guru_wajah (id_guru, descriptor, foto, didaftarkan_oleh) VALUES (?,?,?,?)',
    [$idg, json_encode(array_map(fn($x) => round($x, 6), $desc)), $foto['path'], current_user_id()]
);
audit_log('wajah_daftar', 'guru_wajah', $idg, 'sampel ke-' . ($jml + 1));
api_out(['ok' => true, 'jumlah' => $jml + 1, 'batas' => $batas]);
