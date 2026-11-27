<?php
/** Helper bersama untuk endpoint JSON (awalan _ = bukan endpoint). */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../includes/face.php';
require_once __DIR__ . '/../includes/lacak.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function api_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Wajib POST + sesi login + CSRF (header X-CSRF-Token) + role. Mengembalikan isi JSON. */
function api_post_masuk(array $roles, int $maxBytes = 800000): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        api_out(['ok' => false, 'error' => 'Metode tidak diizinkan.'], 405);
    }
    if (!isLoggedIn()) {
        api_out(['ok' => false, 'error' => 'Sesi berakhir. Silakan login kembali.'], 401);
    }
    if (!empty($_SESSION['must_change_password'])) {
        api_out(['ok' => false, 'error' => 'Ganti password terlebih dahulu.'], 403);
    }
    if (!has_role($roles)) {
        api_out(['ok' => false, 'error' => 'Tidak berwenang.'], 403);
    }
    if (!validate_csrf_token()) {
        unset($_SESSION['flash_message']);
        api_out(['ok' => false, 'error' => 'Sesi tidak valid. Muat ulang halaman.'], 419);
    }
    $raw = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if ($raw === false || strlen($raw) > $maxBytes) {
        api_out(['ok' => false, 'error' => 'Data terlalu besar.'], 413);
    }
    $j = json_decode($raw, true);
    if (!is_array($j)) {
        api_out(['ok' => false, 'error' => 'Data tidak valid.'], 400);
    }
    return $j;
}

function api_num($v): ?float
{
    return (is_int($v) || is_float($v) || (is_string($v) && is_numeric($v))) && is_finite((float)$v) ? (float)$v : null;
}
