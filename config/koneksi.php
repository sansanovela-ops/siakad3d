<?php
/**
 * Konfigurasi aplikasi.
 *
 * Nilai di bawah adalah default. Untuk mengubahnya TANPA mengedit file ini
 * (disarankan, agar tidak ikut ter-commit), salin config/local.example.php
 * menjadi config/local.php lalu isi nilai yang berbeda.
 */

// Override lokal (kredensial DB, mode produksi, dll.) — file ini tidak ikut git.
if (file_exists(__DIR__ . '/local.php')) {
    require_once __DIR__ . '/local.php';
}

// 1. PENGATURAN DATABASE
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');
defined('DB_NAME') || define('DB_NAME', 'gaji_guru');
defined('DB_PORT') || define('DB_PORT', 3306);
defined('DB_SOCKET') || define('DB_SOCKET', null);

// 2. PENGATURAN APLIKASI
defined('APP_NAME') || define('APP_NAME', 'Sistem Penggajian & SIAKAD Guru');
// 'production' menyembunyikan detail error dari pengguna. Gunakan 'development' saat debugging.
defined('APP_ENV') || define('APP_ENV', 'production');

// Deteksi HTTPS yang tahan terhadap reverse proxy / nginx aaPanel / Cloudflare.
// Bisa dipaksa lewat config/local.php: define('FORCE_HTTPS', true);
if (!function_exists('request_is_https')) {
    function request_is_https(): bool
    {
        if (defined('FORCE_HTTPS')) {
            return (bool) FORCE_HTTPS;
        }
        $s = $_SERVER;
        if (!empty($s['HTTPS']) && strtolower((string) $s['HTTPS']) !== 'off') {
            return true;
        }
        if ((string) ($s['SERVER_PORT'] ?? '') === '443' || (string) ($s['HTTP_X_FORWARDED_PORT'] ?? '') === '443') {
            return true;
        }
        if (strtolower((string) ($s['REQUEST_SCHEME'] ?? '')) === 'https') {
            return true;
        }
        foreach (['HTTP_X_FORWARDED_PROTO', 'HTTP_X_FORWARDED_PROTOCOL', 'HTTP_X_FORWARDED_SCHEME', 'HTTP_X_URL_SCHEME'] as $k) {
            if (isset($s[$k]) && stripos((string) $s[$k], 'https') !== false) {
                return true;
            }
        }
        if (strtolower((string) ($s['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on' || strtolower((string) ($s['HTTP_FRONT_END_HTTPS'] ?? '')) === 'on') {
            return true;
        }
        if (!empty($s['HTTP_CF_VISITOR']) && strpos((string) $s['HTTP_CF_VISITOR'], 'https') !== false) {
            return true;
        }
        return false;
    }
}

// BASE_URL dideteksi otomatis dari lokasi folder proyek di dalam document root,
// sehingga tetap benar walau folder diganti nama. Bisa di-override di local.php.
if (!defined('BASE_URL')) {
    $root = str_replace('\\', '/', dirname(__DIR__));
    $docroot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $path = ($docroot !== '' && stripos($root, $docroot) === 0) ? substr($root, strlen($docroot)) : '';
    $https = request_is_https();
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('BASE_URL', ($https ? 'https' : 'http') . '://' . $host . rtrim($path, '/'));
}

// BASE_PATH = bagian path saja dari BASE_URL ('' bila aplikasi di root domain/subdomain).
// Dipakai untuk memuat aset JS/CSS lokal sehingga selalu same-origin: tidak diblokir sebagai
// "mixed content" ketika situs HTTPS berada di balik proxy/Cloudflare yang meneruskan sebagai HTTP.
defined('BASE_PATH') || define('BASE_PATH', rtrim((string) (parse_url(BASE_URL, PHP_URL_PATH) ?? ''), '/'));

// Folder penyimpanan file unggahan (di luar akses web langsung; dilayani lewat PHP + cek login).
defined('STORAGE_PATH') || define('STORAGE_PATH', dirname(__DIR__) . '/storage');

// 3. PENGATURAN KEAMANAN & SESI
defined('SESSION_TIMEOUT') || define('SESSION_TIMEOUT', 3600);   // detik tanpa aktivitas sebelum otomatis logout
defined('LOGIN_MAX_ATTEMPTS') || define('LOGIN_MAX_ATTEMPTS', 5);     // gagal login berturut-turut...
defined('LOGIN_LOCK_MINUTES') || define('LOGIN_LOCK_MINUTES', 15);    // ...dikunci selama menit ini

// 4. ZONA WAKTU
date_default_timezone_set('Asia/Jakarta');

// 5. ERROR REPORTING — detail error hanya tampil di mode development
error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'development' ? '1' : '0');
ini_set('log_errors', '1');
