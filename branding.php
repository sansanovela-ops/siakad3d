<?php
/** Menyajikan logo/favicon aplikasi (publik, tanpa sesi agar bisa di-cache dan tampil di halaman login). */
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/branding.php';

$jenis = $_GET['f'] ?? '';
$rel = isset(BRAND_JENIS[$jenis]) ? (string)setting($jenis . '_file', '') : '';
if (!$rel && $jenis === 'favicon') {
    $rel = (string)setting('logo_file', '');
}
$full = brand_path_aman($rel);
if (!$full) {
    http_response_code(404);
    exit;
}
$mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'ico' => 'image/x-icon'][pathinfo($full, PATHINFO_EXTENSION)] ?? 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'");
header('Cache-Control: public, max-age=86400');
readfile($full);
