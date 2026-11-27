<?php
require_once __DIR__ . '/../includes/ui.php';
require_once __DIR__ . '/../includes/migrator.php';
requireRole(['admin']);
$self = 'pemeliharaan.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    try {
        $log = migrate_run();
        audit_log('migrasi', 'schema_migrations', '', implode("\n", $log));
        set_flash_message('success', 'Pembaruan skema database selesai.');
    } catch (Throwable $ex) {
        error_log('[migrasi] ' . $ex->getMessage());
        set_flash_message('error', 'Pembaruan skema gagal: ' . $ex->getMessage());
    }
    header('Location: ' . $self);
    exit;
}

$pending = migrate_pending();
$storage = is_dir(STORAGE_PATH) ? is_writable(STORAGE_PATH) : @mkdir(STORAGE_PATH, 0750, true);
$cek = [
    ['Versi PHP', PHP_VERSION, version_compare(PHP_VERSION, '8.2.0', '>=')],
    ['Ekstensi mysqli', extension_loaded('mysqli') ? 'ada' : 'tidak ada', extension_loaded('mysqli')],
    ['Ekstensi fileinfo (unggah berkas)', extension_loaded('fileinfo') ? 'ada' : 'tidak ada', extension_loaded('fileinfo')],
    ['Ekstensi mbstring', extension_loaded('mbstring') ? 'ada' : 'tidak ada', extension_loaded('mbstring')],
    ['Ekstensi GD (foto bukti presensi wajah)', extension_loaded('gd') ? 'ada' : 'tidak ada', extension_loaded('gd')],
    ['Koneksi HTTPS (kamera & lokasi)', request_is_https() ? 'aktif' : 'TIDAK aktif', request_is_https()],
    ['Versi database', (string)db_val('SELECT VERSION()'), true],
    ['Folder storage dapat ditulis', STORAGE_PATH, (bool)$storage],
    ['Mode aplikasi', APP_ENV, APP_ENV === 'production'],
];
ui_begin('Pemeliharaan Sistem', 'Pembaruan skema database dan pemeriksaan lingkungan.');
ui_card_open('Pemeriksaan Lingkungan');
ui_table_open(['Item', 'Nilai', 'Status']);
foreach ($cek as [$n, $v, $ok]) {
    echo '<tr><td class="px-3 py-2">' . e($n) . '</td><td class="px-3 py-2">' . e($v) . '</td><td class="px-3 py-2">' . ui_badge($ok ? 'OK' : 'Perhatian', $ok ? 'green' : 'yellow') . '</td></tr>';
}
ui_table_close();
ui_card_close();
ui_card_open('Pembaruan Skema Database');
echo '<p class="mb-3 text-sm text-gray-700">' . ($pending > 0 ? 'Ada <b>' . (int)$pending . '</b> langkah pembaruan yang belum dijalankan. <b>Cadangkan (backup) database terlebih dahulu.</b>' : 'Skema database sudah terbaru.') . '</p>';
ui_form_open($self, 'onsubmit="return confirm(\'Sudah membuat backup database? Lanjutkan pembaruan skema?\')"');
echo ui_submit('Jalankan Pembaruan Skema', $pending > 0 ? 'warn' : 'secondary', 'fa-database');
ui_form_close();
ui_card_close();
ui_end();
