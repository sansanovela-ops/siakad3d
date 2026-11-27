<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/upload.php';
requireLogin();
$d = db_one('SELECT d.*, g.id_user FROM guru_dokumen d JOIN guru g ON g.id_guru = d.id_guru WHERE d.id = ?', [(int)($_GET['id'] ?? 0)]);
// Admin & kepala sekolah boleh melihat semua; guru hanya miliknya sendiri.
if (!$d || !(has_role('admin', 'kepala_sekolah') || ($d['id_user'] && $d['id_user'] === current_user_id()))) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
audit_log('unduh_dokumen', 'guru_dokumen', $d['id']);
upload_kirim($d['file_path'], $d['file_asli']);
