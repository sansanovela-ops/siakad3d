<?php
/** Menyajikan gambar website (publik, dari storage/web; hanya nama acak yang valid). */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/db.php';

$f = (string)($_GET['f'] ?? '');
if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $f)) {
    http_response_code(404);
    exit;
}
$full = rtrim(STORAGE_PATH, '/\\') . '/web/' . $f;
if (!is_file($full)) {
    http_response_code(404);
    exit;
}
$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($f, PATHINFO_EXTENSION)];
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'");
header('Cache-Control: public, max-age=604800, immutable');
readfile($full);
