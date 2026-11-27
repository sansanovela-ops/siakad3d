<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/menu.php';

// Login wajib (functions.php sudah memulai sesi). Halaman login/logout tidak memakai header ini.
if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$current_user_level = ucfirst(str_replace('_', ' ', $_SESSION['role'] ?? 'pengguna'));
$current_user_name = $_SESSION['username'] ?? 'Pengguna';
$current_user_email = db_val('SELECT email FROM guru WHERE id_user = ?', [$_SESSION['user_id']]) ?: ($current_user_name . '@' . (parse_url(BASE_URL, PHP_URL_HOST) ?: 'sekolah.local'));

// Judul halaman default
$page_title = $page_title ?? 'Dashboard';

$app_menu = app_menu();
$nama_singkat = fn(string $j) => trim(preg_replace('/\s*\(.*\)/', '', $j));
$inisial_sekolah = strtoupper(substr((string)setting('nama_sekolah', APP_NAME), 0, 1));
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#115E59">
    <?= brand_favicon_tags() ?>
    <title><?= e($page_title) ?> - <?= e(APP_NAME) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Tema "Lembut Minimal": palet hijau diganti teal sehingga semua tombol/badge lama ikut berubah.
        if (window.tailwind) tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Manrope', 'system-ui', 'sans-serif'] },
            colors: { green: { 50: '#F0FAF8', 100: '#DDF0EC', 200: '#B8E0D9', 300: '#86CBC1', 400: '#4DAFA3', 500: '#1E8A7F', 600: '#115E59', 700: '#0F4F4B', 800: '#0B3F3C', 900: '#082F2D' } }
        } } };
    </script>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        html { background-color: #F6F4EF; }
        body { font-family: 'Manrope', system-ui, sans-serif; background-color: #F6F4EF; color: #1F2A2A; }
        .font-poppins { font-family: 'Manrope', system-ui, sans-serif; }
        .notif { padding: 12px 15px; border-radius: 16px; font-size: 15px; color: #444; border-left-width: 5px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .notif-success { background-color: #f0fdf4; border-left-color: #22c55e; color: #15803d; }
        .notif-error { background-color: #fef2f2; border-left-color: #ef4444; color: #b91c1c; }
        [x-cloak] { display: none !important; }
        :focus-visible { outline: 2px solid #115E59; outline-offset: 2px; }
        .leaflet-container { position: relative; z-index: 0; font-family: 'Manrope', system-ui, sans-serif; }

        @media print {
            .no-print { display: none !important; }
            main { padding: 0 !important; }
            body, html { background-color: white !important; }
        }
    </style>
</head>
<body class="h-full">
    <div x-data="{ menuOpen: false }" class="min-h-full" @keydown.escape.window="menuOpen = false">
        <?php if (isset($_SESSION['user_id'])): ?>
            <!-- Panel menu untuk layar kecil -->
            <div x-show="menuOpen" class="relative z-50 lg:hidden no-print" x-cloak>
                <div x-show="menuOpen" x-transition.opacity class="fixed inset-0 bg-gray-900/60" @click="menuOpen = false"></div>
                <div class="fixed inset-0 flex pointer-events-none">
                    <div x-show="menuOpen" x-transition:enter="transition ease-in-out duration-300 transform" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in-out duration-200 transform" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full" class="pointer-events-auto relative mr-14 flex w-full max-w-xs flex-1">
                        <div class="absolute left-full top-0 flex w-14 justify-center pt-5">
                            <button type="button" class="-m-2.5 p-2.5" @click="menuOpen = false">
                                <span class="sr-only">Tutup menu</span>
                                <i class="fa-solid fa-xmark text-xl text-white"></i>
                            </button>
                        </div>
                        <?php include __DIR__ . '/sidebar.php'; ?>
                    </div>
                </div>
            </div>

            <div>
                <!-- Menu atas -->
                <header class="sticky top-0 z-40 bg-[#F6F4EF]/95 px-4 pb-3 pt-3 backdrop-blur no-print sm:px-6 lg:px-8">
                    <div class="mx-auto flex max-w-[1440px] items-center gap-3 rounded-3xl bg-white px-3 py-2.5 shadow-[0_1px_0_#E9E5DB] sm:px-4">
                        <button type="button" class="-ml-1 flex h-11 w-11 items-center justify-center rounded-full text-gray-700 hover:bg-gray-100 lg:hidden" @click="menuOpen = true" aria-label="Buka menu">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                        </button>
                        <a href="<?= BASE_URL ?>/" class="flex min-w-0 items-center gap-2.5 pr-1">
                            <?= brand_logo_kotak() ?>
                            <span class="hidden min-w-0 truncate text-[15px] font-extrabold tracking-tight text-gray-900 sm:block lg:hidden xl:block xl:max-w-[320px]"><?= e(setting('nama_sekolah', APP_NAME)) ?></span>
                        </a>

                        <nav class="ml-2 hidden flex-1 flex-wrap items-center gap-1 lg:flex" aria-label="Navigasi utama">
                            <?php $nGrup = count($app_menu); foreach ($app_menu as $gi => [$judul, $items]):
                                $grupAktif = (bool)array_filter($items, fn($x) => $x['aktif']);
                                $pill = 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-2 text-sm font-semibold transition-colors ';
                                $pillCls = $pill . ($grupAktif ? 'bg-green-600 text-white' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900');
                                if ($judul === ''): $it = $items[0]; ?>
                                    <a href="<?= e($it['href']) ?>" class="<?= $pillCls ?>" <?= $it['aktif'] ? 'aria-current="page"' : '' ?>><?= e($it['nama']) ?></a>
                                <?php else:
                                    $lebar = count($items) > 8 ? 'w-[30rem] max-w-[calc(100vw-2rem)] sm:grid sm:grid-cols-2 sm:gap-x-1' : 'w-72';
                                    $sisi = $gi >= $nGrup - 2 ? 'right-0' : 'left-0'; ?>
                                    <div class="relative" x-data="{ open: false }" @click.away="open = false" @keydown.escape="open = false">
                                        <button type="button" class="<?= $pillCls ?>" @click="open = !open" :aria-expanded="open" aria-haspopup="true">
                                            <?= e($nama_singkat($judul)) ?>
                                            <i class="fa-solid fa-chevron-down text-[10px] opacity-70 transition-transform" :class="{ 'rotate-180': open }"></i>
                                        </button>
                                        <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="absolute <?= $sisi ?> z-50 mt-2 rounded-3xl bg-white p-2 shadow-xl ring-1 ring-black/5 <?= $lebar ?>">
                                            <?php foreach ($items as $it): ?>
                                                <a href="<?= e($it['href']) ?>" <?= $it['aktif'] ? 'aria-current="page"' : '' ?> class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold <?= $it['aktif'] ? 'bg-green-50 text-green-800' : 'text-gray-700 hover:bg-gray-50' ?>">
                                                    <i class="fa-solid <?= e($it['icon']) ?> w-5 text-center <?= $it['aktif'] ? 'text-green-700' : 'text-gray-500' ?>"></i>
                                                    <span class="truncate"><?= e($it['nama']) ?></span>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </nav>
                        <div class="flex-1 lg:hidden"></div>

                        <!-- Pengguna -->
                        <div class="relative" x-data="{ open: false }" @click.away="open = false" @keydown.escape="open = false">
                            <button type="button" class="flex items-center gap-3 rounded-full p-1 pr-2 hover:bg-gray-50" @click="open = !open" :aria-expanded="open" aria-haspopup="true">
                                <span class="sr-only">Buka menu pengguna</span>
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#F6C9B0] text-sm font-extrabold text-[#6B2E12]"><?= e(strtoupper(substr($current_user_name, 0, 1))) ?></span>
                                <span class="hidden text-left leading-tight xl:block">
                                    <span class="block text-sm font-bold text-gray-900"><?= e($current_user_name) ?></span>
                                    <span class="block text-xs text-gray-600"><?= e($current_user_level) ?></span>
                                </span>
                                <i class="fa-solid fa-chevron-down hidden text-[10px] text-gray-500 xl:block"></i>
                            </button>
                            <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="absolute right-0 z-50 mt-2 w-64 rounded-3xl bg-white p-2 shadow-xl ring-1 ring-black/5">
                                <div class="border-b border-gray-100 px-3 pb-3 pt-2">
                                    <p class="text-sm font-bold text-gray-900"><?= e($current_user_name) ?></p>
                                    <p class="truncate text-sm text-gray-600"><?= e($current_user_email) ?></p>
                                </div>
                                <a href="<?= BASE_URL ?>/pages/ganti_password.php" class="mt-1 flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                    <i class="fa-solid fa-key w-5 text-center text-gray-500"></i>Ubah Password
                                </a>
                                <a href="<?= BASE_URL ?>/auth/logout.php" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold text-gray-700 hover:bg-red-50 hover:text-red-700">
                                    <i class="fa-solid fa-right-from-bracket w-5 text-center text-gray-500"></i>Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="pb-28 pt-4 lg:pb-10">
                    <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8">
        <?php else: ?>
             <main>
        <?php endif; ?>
