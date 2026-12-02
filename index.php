<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/web.php';

// Pengunjung yang belum login melihat website sekolah (bisa dimatikan di Website › Pengaturan).
// Pengguna yang sudah login tetap masuk ke dashboard sesuai perannya.
if (!isLoggedIn() && web_halaman_depan()) {
    require __DIR__ . '/sekolah/index.php';
    exit;
}

require_once __DIR__ . '/includes/dashboard.php';
requireRole(['admin']);
dashboard_render(false);
