<?php
/** Menampilkan foto check-in kelas. Admin & Kepala Sekolah: semua; guru: hanya check-in miliknya. */
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);

$r = db_one('SELECT id_guru, foto FROM checkin_kelas WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
if ($r && $r['foto'] && (has_role('admin', 'kepala_sekolah') || (has_role('guru') && current_guru_id() === $r['id_guru']))) {
    upload_kirim($r['foto'], 'checkin-kelas.jpg');
}
http_response_code(404);
exit('Foto tidak ditemukan.');
