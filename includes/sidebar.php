<?php
/**
 * Panel menu untuk layar kecil (dibuka dari tombol menu di header.php). Di desktop navigasi memakai menu atas.
 * Struktur menu ada di includes/menu.php.
 */
require_once __DIR__ . '/menu.php';
$user_role = strtolower($_SESSION['role'] ?? '');
$menu = app_menu();
?>
<div class="flex h-full w-full flex-col rounded-r-3xl bg-white shadow-xl">
    <div class="flex items-center gap-3 px-5 py-5">
        <?= brand_logo_kotak() ?>
        <div class="min-w-0">
            <div class="truncate font-extrabold leading-tight text-gray-900"><?= e(setting('nama_sekolah', APP_NAME)) ?></div>
            <span class="mt-1 inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800"><?= e(ucfirst(str_replace('_', ' ', $user_role))) ?></span>
        </div>
    </div>
    <nav class="flex-1 overflow-y-auto px-3 pb-4" aria-label="Navigasi utama">
        <?php foreach ($menu as [$judul, $items]): ?>
            <?php if ($judul !== ''): ?>
                <div class="mb-1 mt-4 px-3 text-[11px] font-bold uppercase tracking-wider text-gray-500"><?= e($judul) ?></div>
            <?php endif; ?>
            <ul class="space-y-0.5">
                <?php foreach ($items as $it): ?>
                    <li>
                        <a href="<?= e($it['href']) ?>" <?= $it['aktif'] ? 'aria-current="page"' : '' ?>
                           class="flex items-center gap-3 rounded-full px-4 py-2.5 text-sm font-semibold transition-colors <?= $it['aktif'] ? 'bg-green-600 text-white' : 'text-gray-700 hover:bg-green-50 hover:text-green-700' ?>">
                            <i class="fa-solid <?= e($it['icon']) ?> w-5 text-center <?= $it['aktif'] ? '' : 'text-gray-500' ?>"></i>
                            <span class="truncate"><?= e($it['nama']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </nav>
</div>
