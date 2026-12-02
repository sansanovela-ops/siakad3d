<?php
require_once __DIR__ . '/../includes/functions.php';

function login_redirect_url(string $role): string
{
    return $role === 'kepala_sekolah' ? '../index_kepsek.php' : ($role === 'guru' ? '../index_guru.php' : ($role === 'siswa' ? '../index_siswa.php' : '../index.php'));
}

// Sudah login -> ke dashboard
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    header('Location: ' . login_redirect_url($_SESSION['role']));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $username = mb_substr(trim($_POST['username'] ?? ''), 0, 50);
    $password = (string)($_POST['password'] ?? '');

    if (!validate_csrf_token()) {
        // pesan sudah di-set
    } elseif ($username === '' || $password === '') {
        set_flash_message('error', 'Username dan password wajib diisi.');
    } else {
        // Pembatasan percobaan gagal per username dan per IP
        $window = LOGIN_LOCK_MINUTES;
        $failUser = (int)db_val("SELECT COUNT(*) FROM login_attempt WHERE username = ? AND sukses = 0 AND waktu > (NOW() - INTERVAL $window MINUTE)", [$username]);
        $failIp = (int)db_val("SELECT COUNT(*) FROM login_attempt WHERE ip = ? AND sukses = 0 AND waktu > (NOW() - INTERVAL $window MINUTE)", [$ip]);
        if ($failUser >= LOGIN_MAX_ATTEMPTS || $failIp >= LOGIN_MAX_ATTEMPTS * 4) {
            set_flash_message('error', "Terlalu banyak percobaan gagal. Coba lagi dalam {$window} menit.");
        } else {
            $user = db_one('SELECT id_user, username, password, akses, aktif, must_change_password FROM user WHERE username = ?', [$username]);
            // verifikasi dummy agar waktu respons tidak membedakan username ada/tidak
            $hash = $user['password'] ?? '$2y$10$usesomesillystringforsaltuHfM9b4xG0Uv3Qk0e8dD3x0m1Vd8y1QWm';
            $okPass = password_verify($password, $hash);
            if ($user && $okPass && (int)$user['aktif'] === 1) {
                db_exec('INSERT INTO login_attempt (username, ip, sukses) VALUES (?,?,1)', [$username, $ip]);
                db_exec('DELETE FROM login_attempt WHERE username = ? AND sukses = 0', [$username]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = strtolower(str_replace(' ', '_', $user['akses']));
                $_SESSION['must_change_password'] = (int)$user['must_change_password'];
                $_SESSION['last_activity'] = time();
                db_exec('UPDATE user SET last_login = NOW() WHERE id_user = ?', [$user['id_user']]);
                if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                    db_exec('UPDATE user SET password = ? WHERE id_user = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id_user']]);
                }
                audit_log('login', 'user', $user['id_user']);
                if ($_SESSION['must_change_password']) {
                    set_flash_message('warning', 'Demi keamanan, silakan ganti password bawaan Anda sekarang.');
                    header('Location: ../pages/ganti_password.php');
                } else {
                    header('Location: ' . login_redirect_url($_SESSION['role']));
                }
                exit;
            }
            db_exec('INSERT INTO login_attempt (username, ip, sukses) VALUES (?,?,0)', [$username, $ip]);
            audit_log('login_gagal', 'user', $username);
            set_flash_message('error', ($user && !$user['aktif'] && $okPass) ? 'Akun dinonaktifkan. Hubungi administrator.' : 'Username atau password salah.');
        }
    }
    header('Location: login.php');
    exit;
}

// Persiapan untuk menampilkan halaman
$page_title = 'Login';
// Fungsi CSRF asli Anda tetap dipanggil, karena ini tidak menyebabkan error
generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - <?= htmlspecialchars(setting('nama_sekolah', APP_NAME)) ?></title>
    <?= brand_favicon_tags() ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        if (window.tailwind) tailwind.config = { theme: { extend: { fontFamily: { sans: ['Manrope', 'system-ui', 'sans-serif'] },
            colors: { green: { 50: '#F0FAF8', 100: '#DDF0EC', 200: '#B8E0D9', 300: '#86CBC1', 400: '#4DAFA3', 500: '#1E8A7F', 600: '#115E59', 700: '#0F4F4B', 800: '#0B3F3C', 900: '#082F2D' } } } } };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Menggunakan font Inter yang lebih modern untuk UI */
        body { font-family: 'Manrope', system-ui, sans-serif; color: #1F2A2A; }
    </style>
</head>
<body class="bg-[#F6F4EF]">

    <div class="flex items-center justify-center min-h-screen bg-[#F6F4EF] p-4">
        
        <div class="w-full max-w-md bg-white rounded-3xl shadow-[0_1px_0_#E9E5DB] p-8 space-y-6">
            
            <div class="text-center space-y-4">
                <?php if ($logoUrl = brand_logo_url()): ?><img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo <?= htmlspecialchars(setting('nama_sekolah', APP_NAME)) ?>" class="w-20 h-20 mx-auto object-contain"><?php endif; ?>
                <div>
                    <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">Selamat Datang</h1>
                    <p class="text-gray-600"><?= htmlspecialchars(setting('nama_sekolah', APP_NAME)) ?></p>
                </div>
            </div>

            <?php if(function_exists('display_flash_message')) { display_flash_message(); } ?>
            
            <form method="POST" action="login.php" autocomplete="on" class="space-y-6">
                <?php if(function_exists('csrf_input')) { csrf_input(); } ?>
                
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                    </div>
                    <input type="text" name="username" placeholder="Username" required autofocus class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition-shadow">
                </div>
                
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 0 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                    </div>
                    <input id="password" type="password" name="password" placeholder="Password" required class="w-full pl-10 pr-10 py-3 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-green-600 transition-shadow">
                    <button type="button" id="password-toggle" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-600 hover:text-gray-800" aria-label="Tampilkan atau sembunyikan password">
                        <svg id="eye-icon" class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639l4.43-4.44a1.013 1.013 0 0 1 1.436 0l4.43 4.44a1.013 1.013 0 0 1 0 .639l-4.43 4.44a1.013 1.013 0 0 1-1.436 0l-4.43-4.44Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                        <svg id="eye-slash-icon" class="w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.243 4.243L6.228 6.228" /></svg>
                    </button>
                </div>
                
                <button type="submit" class="w-full bg-green-600 text-white font-bold py-3 px-4 rounded-full hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600 transition-all duration-300 ease-in-out">
                    Login
                </button>
            </form>

            <?php if (setting('ppdb_buka', '1') === '1'): ?>
            <div class="border-t border-gray-100 pt-4 text-center text-sm text-gray-600">
                Orang tua calon siswa baru?
                <a href="../ppdb/" class="font-bold text-green-700 hover:underline">Buka PPDB Online <span aria-hidden="true">&rarr;</span></a>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('password-toggle');
        const eyeIcon = document.getElementById('eye-icon');
        const eyeSlashIcon = document.getElementById('eye-slash-icon');

        passwordToggle.addEventListener('click', () => {
            // Cek tipe input saat ini
            const isPassword = passwordInput.type === 'password';
            
            // Ubah tipe input
            passwordInput.type = isPassword ? 'text' : 'password';
            
            // Tukar ikon yang ditampilkan
            eyeIcon.classList.toggle('hidden', isPassword);
            eyeSlashIcon.classList.toggle('hidden', !isPassword);
        });
    </script>

</body>
</html>