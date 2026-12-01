<?php
/**
 * Fungsi inti aplikasi: sesi, autentikasi, CSRF, flash message, helper umum.
 * (Helper database/pengaturan/audit ada di includes/db.php)
 */

// Konfigurasi harus dimuat sebelum sesi dimulai.
require_once dirname(__DIR__) . '/config/koneksi.php';

// Cadangan: normalnya fungsi ini sudah ada dari config/koneksi.php. Deteksi HTTPS yang tahan terhadap reverse proxy / nginx aaPanel / Cloudflare.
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

// ---------------------------------------------------------------------
// SESI (cookie aman + timeout tidak aktif)
// ---------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $https = request_is_https();
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Timeout karena tidak ada aktivitas
    if (!empty($_SESSION['user_id'])) {
        $now = time();
        if (isset($_SESSION['last_activity']) && ($now - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash_message'] = ['type' => 'info', 'message' => 'Sesi berakhir karena tidak ada aktivitas. Silakan login kembali.'];
        } else {
            $_SESSION['last_activity'] = $now;
        }
    }
} elseif (session_status() === PHP_SESSION_NONE) {
    $_SESSION = []; // CLI (uji/instalasi)
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/branding.php';
require_once __DIR__ . '/xlsx.php';

// Tangani exception yang tidak tertangkap: log detail, tampilkan pesan ramah di produksi.
set_exception_handler(function (Throwable $e) {
    error_log('[gaji-guru] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    if (APP_ENV === 'development') {
        echo '<pre style="padding:16px;white-space:pre-wrap">' . htmlspecialchars((string)$e) . '</pre>';
    } else {
        echo '<div style="font-family:sans-serif;max-width:560px;margin:15vh auto;text-align:center">'
            . '<h2>Terjadi kesalahan pada sistem</h2><p>Silakan coba lagi. Jika berulang, hubungi administrator.</p></div>';
    }
    exit;
});

/**
 * URL absolut ke path relatif dari root aplikasi.
 */
function url($path = '')
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect($path)
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Redirect dengan validasi role (dipertahankan untuk kompatibilitas).
 */
function redirect_with_role($path, $required_role = null)
{
    if ($required_role && (!isset($_SESSION['role']) || $_SESSION['role'] !== $required_role)) {
        $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman tersebut.';
        redirect('auth/login.php');
    }
    redirect($path);
}

/**
 * Koneksi PDO (dipertahankan untuk kompatibilitas).
 */
class Database
{
    public function getConnection()
    {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        if (DB_SOCKET) {
            $dsn = 'mysql:unix_socket=' . DB_SOCKET . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        }
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    }
}

// ---------------------------------------------------------------------
// AUTENTIKASI & OTORISASI
// ---------------------------------------------------------------------

function isLoggedIn()
{
    return !empty($_SESSION['user_id']);
}

function current_role()
{
    return strtolower($_SESSION['role'] ?? '');
}

function current_user_id()
{
    return $_SESSION['user_id'] ?? null;
}

/** id_guru milik akun yang sedang login (null jika bukan guru / belum terhubung). */
function current_guru_id()
{
    static $cache = false;
    if ($cache === false) {
        $cache = isLoggedIn() ? db_val('SELECT id_guru FROM guru WHERE id_user = ?', [current_user_id()]) : null;
        $cache = $cache ?: null;
    }
    return $cache;
}

/** id_siswa milik akun siswa yang sedang login (null jika bukan siswa). */
function current_siswa_id(): ?int
{
    static $cache = false;
    if ($cache === false) {
        $cache = (isLoggedIn() && current_role() === 'siswa') ? db_val('SELECT id_siswa FROM siswa WHERE id_user = ?', [current_user_id()]) : null;
        $cache = $cache ? (int)$cache : null;
    }
    return $cache;
}

function has_role(...$roles)
{
    $roles = is_array($roles[0] ?? null) ? $roles[0] : $roles;
    return in_array(current_role(), array_map('strtolower', $roles), true);
}

function requireLogin($requiredRole = null, bool $izinSiswa = false)
{
    if (!isLoggedIn()) {
        redirect('auth/login.php');
    }
    // Akun siswa hanya boleh membuka halaman yang secara eksplisit mengizinkan role siswa
    // (requireRole(['siswa']) atau requireLogin(null, true)); semua halaman lain tertutup.
    if (current_role() === 'siswa' && !$izinSiswa && !in_array(basename($_SERVER['PHP_SELF'] ?? ''), ['logout.php'], true)) {
        redirect('index_siswa.php');
    }
    // Akun dengan password bawaan wajib menggantinya sebelum memakai fitur lain.
    if (!empty($_SESSION['must_change_password']) && !in_array(basename($_SERVER['PHP_SELF'] ?? ''), ['ganti_password.php', 'logout.php'], true)) {
        redirect('pages/ganti_password.php');
    }
    if ($requiredRole !== null && current_role() !== strtolower($requiredRole)) {
        redirectToDashboard(current_role());
    }
}

function redirectToDashboard($userRole = null)
{
    $userRole = $userRole ?? current_role();
    switch ($userRole) {
        case 'admin':
            redirect('index.php');
        case 'kepala_sekolah':
            redirect('index_kepsek.php');
        case 'guru':
            redirect('index_guru.php');
        case 'siswa':
            redirect('index_siswa.php');
        default:
            redirect('auth/logout.php');
    }
}

function logout()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    redirect('auth/login.php');
}

/**
 * Batasi halaman untuk role tertentu. Menerima string atau array role.
 */
function requireRole($role)
{
    $allowed = array_map('strtolower', (array)$role);
    requireLogin(null, in_array('siswa', $allowed, true));
    if (!in_array(current_role(), $allowed, true)) {
        set_flash_message('error', 'Anda tidak memiliki hak akses ke halaman ini.');
        redirectToDashboard(current_role());
    }
}

function requireAnyRole($roles)
{
    requireRole($roles);
}

// ---------------------------------------------------------------------
// FLASH MESSAGE, ESCAPING, CSRF
// ---------------------------------------------------------------------

function set_flash_message($type, $message)
{
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
}

function display_flash_message()
{
    if (!isset($_SESSION['flash_message'])) {
        return;
    }
    $type = $_SESSION['flash_message']['type'];
    $message = htmlspecialchars($_SESSION['flash_message']['message'], ENT_QUOTES, 'UTF-8');
    $icons = ['success' => 'fa-check-circle', 'error' => 'fa-times-circle', 'warning' => 'fa-triangle-exclamation', 'info' => 'fa-circle-info'];
    $colors = [
        'success' => 'bg-green-50 border-green-400 text-green-800',
        'error'   => 'bg-red-50 border-red-400 text-red-800',
        'warning' => 'bg-yellow-50 border-yellow-400 text-yellow-800',
        'info'    => 'bg-blue-50 border-blue-400 text-blue-800',
    ];
    $icon = '<i class="fa-solid ' . ($icons[$type] ?? $icons['info']) . ' mr-3"></i>';
    $cls = $colors[$type] ?? $colors['info'];
    echo "<div class='notif flex items-center p-4 mb-4 text-sm rounded-lg border-l-4 {$cls}'>{$icon}<span>{$message}</span></div>";
    unset($_SESSION['flash_message']);
}

/** Escape HTML. */
function e($string)
{
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

function generate_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_token()
{
    return generate_csrf_token();
}

function csrf_input()
{
    echo '<input type="hidden" name="csrf_token" value="' . e(generate_csrf_token()) . '">';
}

/**
 * Validasi token CSRF untuk request POST. Token WAJIB ada (versi lama meloloskan
 * request tanpa token sehingga proteksi CSRF tidak berfungsi).
 */
function validate_csrf_token()
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $known = $_SESSION['csrf_token'] ?? '';
    if ($sent === '' || $known === '' || !hash_equals($known, (string)$sent)) {
        set_flash_message('error', 'Sesi tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.');
        return false;
    }
    return true;
}

/** Validasi token CSRF pada link aksi GET (mis. hapus lama). */
function validate_csrf_get()
{
    $known = $_SESSION['csrf_token'] ?? '';
    $sent = $_GET['token'] ?? '';
    return $known !== '' && $sent !== '' && hash_equals($known, (string)$sent);
}

/** Hentikan request jika bukan POST yang valid. */
function require_post_csrf($backUrl = null)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Metode tidak diizinkan.');
    }
    if (!validate_csrf_token()) {
        redirect($backUrl ?: ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    }
}

/**
 * Menghasilkan HTML untuk link pagination.
 * @param int $current_page Halaman aktif.
 * @param int $total_pages Jumlah total halaman.
 * @param string $base_url URL dasar.
 * @param array $params Parameter query tambahan.
 * @return string
 */
function generate_pagination_links($current_page, $total_pages, $base_url, $params = [])
{
    if ($total_pages <= 1) {
        return '';
    }

    $query_string = http_build_query($params);
    $base_url .= '?' . $query_string;

    $html = '<nav class="flex items-center justify-between mt-6">';
    $html .= '<span class="text-sm text-gray-500">Halaman <strong>' . $current_page . '</strong> dari <strong>' . $total_pages . '</strong></span>';
    $html .= '<ul class="inline-flex items-center -space-x-px">';

    // Tombol Previous
    $prev_class = ($current_page > 1)
        ? 'text-gray-500 bg-white hover:bg-gray-100 hover:text-gray-700'
        : 'text-gray-400 bg-gray-50 cursor-not-allowed';
    $prev_href = ($current_page > 1) ? 'href="' . $base_url . '&page=' . ($current_page - 1) . '"' : '';
    $html .= '<li><a ' . $prev_href . ' class="px-3 py-2 ml-0 leading-tight border border-gray-300 rounded-l-lg ' . $prev_class . '"><i class="fa-solid fa-chevron-left text-xs"></i></a></li>';

    // Nomor halaman
    $window = 2;
    if ($total_pages <= (2 * $window) + 3) {
        for ($i = 1; $i <= $total_pages; $i++) {
            $html .= render_page_number($i, $current_page, $base_url);
        }
    } else {
        $html .= render_page_number(1, $current_page, $base_url);

        if ($current_page > $window + 2) {
            $html .= '<li><span class="px-3 py-2 leading-tight text-gray-500 bg-white border border-gray-300">...</span></li>';
        }

        for ($i = max(2, $current_page - $window); $i <= min($total_pages - 1, $current_page + $window); $i++) {
            $html .= render_page_number($i, $current_page, $base_url);
        }

        if ($current_page < $total_pages - $window - 1) {
            $html .= '<li><span class="px-3 py-2 leading-tight text-gray-500 bg-white border border-gray-300">...</span></li>';
        }

        $html .= render_page_number($total_pages, $current_page, $base_url);
    }

    // Tombol Next
    $next_class = ($current_page < $total_pages)
        ? 'text-gray-500 bg-white hover:bg-gray-100 hover:text-gray-700'
        : 'text-gray-400 bg-gray-50 cursor-not-allowed';
    $next_href = ($current_page < $total_pages) ? 'href="' . $base_url . '&page=' . ($current_page + 1) . '"' : '';
    $html .= '<li><a ' . $next_href . ' class="px-3 py-2 leading-tight border border-gray-300 rounded-r-lg ' . $next_class . '"><i class="fa-solid fa-chevron-right text-xs"></i></a></li>';

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Merender satu tombol nomor halaman.
 * @param int $page_num Nomor halaman.
 * @param int $current_page Halaman aktif.
 * @param string $base_url URL dasar.
 * @return string
 */
function render_page_number($page_num, $current_page, $base_url)
{
    if ($page_num == $current_page) {
        return '<li><span aria-current="page" class="z-10 px-3 py-2 leading-tight text-white bg-green-600 border border-green-600">' . $page_num . '</span></li>';
    } else {
        return '<li><a href="' . $base_url . '&page=' . $page_num . '" class="px-3 py-2 leading-tight text-gray-500 bg-white border border-gray-300 hover:bg-gray-100 hover:text-gray-700">' . $page_num . '</a></li>';
    }
}

/**
 * ----------------------------------------------------------------
 * FUNGSI PERHITUNGAN GAJI
 * ----------------------------------------------------------------
 */

/**
 * Menghitung potongan berdasarkan persentase dari gaji pokok.
 * @param float $gaji_pokok Gaji pokok
 * @param float $persentase_bpjs Persentase BPJS (default: 2)
 * @param float $persentase_infak Persentase Infak (default: 2)
 * @return array Array berisi potongan_bpjs dan infak
 */
function calculate_potongan($gaji_pokok, $persentase_bpjs = 2, $persentase_infak = 2)
{
    return [
        'potongan_bpjs' => $gaji_pokok * ($persentase_bpjs / 100),
        'infak' => $gaji_pokok * ($persentase_infak / 100)
    ];
}

/**
 * Menghitung potongan terlambat berdasarkan jumlah keterlambatan.
 * @param int $jml_terlambat Jumlah keterlambatan
 * @return float Potongan terlambat
 */
function calculate_potongan_terlambat($jml_terlambat)
{
    if ($jml_terlambat <= 0) {
        return 0;
    } elseif ($jml_terlambat <= 3) {
        return $jml_terlambat * 5000; // 1-3 kali: 5000 per kali
    } elseif ($jml_terlambat == 4) {
        return 20000; // 4 kali: 20000
    } elseif ($jml_terlambat == 5) {
        return 25000; // 5 kali: 25000
    } else {
        return 100000; // 6+ kali: 100000
    }
}

/**
 * Menghitung tunjangan kehadiran berdasarkan jumlah keterlambatan.
 * @param int $jml_terlambat Jumlah keterlambatan
 * @return float Tunjangan kehadiran
 */
function calculate_tunjangan_kehadiran($jml_terlambat)
{
    return 100000; // Tunjangan kehadiran tetap 100000, potongan terlambat dihitung terpisah
}

/**
 * Menghitung tunjangan anak berdasarkan jumlah anak.
 * @param int $jml_anak Jumlah anak
 * @param int $max_anak Maksimal anak yang mendapat tunjangan (default: 2)
 * @param float $tunjangan_per_anak Tunjangan per anak (default: 100000)
 * @return float Tunjangan anak
 */
function calculate_tunjangan_anak($jml_anak, $max_anak = 2, $tunjangan_per_anak = 100000)
{
    $jml_anak_tunjangan = min((int)$jml_anak, $max_anak);
    return $jml_anak_tunjangan * $tunjangan_per_anak;
}
