<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/upload.php';
requireLogin();
$i = db_one('SELECT i.lampiran, g.id_user FROM pengajuan_izin i JOIN guru g ON g.id_guru = i.id_guru WHERE i.id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$i || !$i['lampiran'] || !(has_role('admin', 'kepala_sekolah') || $i['id_user'] === current_user_id())) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
upload_kirim($i['lampiran'], 'lampiran-' . basename($i['lampiran']));
