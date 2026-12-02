<?php
/** Mengunduh lampiran/dokumen website: hanya berkas milik item terbit. */
require_once __DIR__ . '/../includes/web.php';

$id = (int)($_GET['id'] ?? 0);
$r = $id && web_siap() ? db_one("SELECT * FROM web_item WHERE id = ? AND status = 'terbit' AND berkas IS NOT NULL AND jenis IN ('unduhan','pengumuman')", [$id]) : null;
$nama = (string)($r['berkas'] ?? '');
$full = web_dir() . '/' . $nama;
if (!$r || !preg_match('/^[a-f0-9]{24}\.(pdf|docx|xlsx|pptx)$/', $nama) || !is_file($full)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
if ($r['jenis'] === 'unduhan') {
    db_exec('UPDATE web_item SET dilihat = dilihat + 1 WHERE id = ?', [$id]);
}
$ext = pathinfo($nama, PATHINFO_EXTENSION);
$mime = ['pdf' => 'application/pdf', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'][$ext];
$unduh = preg_replace('/[^\p{L}\p{N}\.\-_ ]/u', '', (string)($r['berkas_asli'] ?: ($r['judul'] . '.' . $ext))) ?: ('dokumen.' . $ext);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: attachment; filename="' . addcslashes($unduh, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($unduh));
header('X-Content-Type-Options: nosniff');
readfile($full);
