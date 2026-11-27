<?php
/** Lampiran tugas: siswa kelas terkait, guru pemberi tugas, admin & kepala sekolah. */
require_once __DIR__ . '/../../includes/siswa.php';
requireRole(['siswa', 'guru', 'admin', 'kepala_sekolah']);
$t = db_one('SELECT t.lampiran, t.lampiran_nama, pm.id_kelas, pm.id_guru FROM tugas t JOIN penugasan_mengajar pm ON pm.id = t.id_penugasan WHERE t.id = ?', [(int)($_GET['id'] ?? 0)]);
$boleh = false;
if ($t && $t['lampiran']) {
    if (has_role('admin', 'kepala_sekolah')) {
        $boleh = true;
    } elseif (has_role('guru')) {
        $boleh = $t['id_guru'] === current_guru_id();
    } elseif (has_role('siswa')) {
        $sw = siswa_saya();
        $boleh = $sw && $sw['status'] === 'Aktif' && (int)$sw['id_kelas'] === (int)$t['id_kelas'];
    }
}
if (!$boleh) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
upload_kirim($t['lampiran'], $t['lampiran_nama'] ?: basename($t['lampiran']));
