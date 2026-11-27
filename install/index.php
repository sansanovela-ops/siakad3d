<?php
/** Installer web — otomatis terkunci begitu ada akun pengguna. HAPUS folder install/ setelah selesai bila di server publik. */
require_once __DIR__ . '/install.php';

$locked = false;
try {
    $locked = db_table_exists('user') && (int)db_val('SELECT COUNT(*) FROM user') > 0;
} catch (Throwable $e) {
    $locked = false; // database belum ada
}
$result = null;
$error = null;
if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $result = install_run(isset($_POST['demo']), trim($_POST['admin_password'] ?? '') ?: null);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Instalasi</title>
<script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
<div class="bg-white rounded-2xl shadow p-8 max-w-lg w-full space-y-4">
<h1 class="text-2xl font-bold">Instalasi <?= htmlspecialchars(APP_NAME) ?></h1>
<?php if ($locked): ?>
    <p class="text-red-700 bg-red-50 p-3 rounded">Aplikasi sudah terpasang (sudah ada akun pengguna). Installer dikunci. Untuk memperbarui skema setelah update kode, login sebagai Admin lalu buka menu <b>Pemeliharaan</b>.</p>
<?php elseif ($result): ?>
    <p class="text-green-700 bg-green-50 p-3 rounded">Instalasi selesai.</p>
    <?php if ($result['admin']): ?>
        <p class="bg-yellow-50 p-3 rounded">Login pertama: <b><?= htmlspecialchars($result['admin'][0]) ?></b> / <b><?= htmlspecialchars($result['admin'][1]) ?></b><br>Catat sekarang — Anda akan diminta menggantinya.</p>
    <?php endif; ?>
    <pre class="text-xs bg-gray-50 p-3 rounded max-h-64 overflow-auto"><?= htmlspecialchars(implode("\n", $result['log'])) ?></pre>
    <a class="inline-block bg-green-600 text-white px-4 py-2 rounded" href="../auth/login.php">Ke halaman login</a>
<?php else: ?>
    <?php if ($error): ?><p class="text-red-700 bg-red-50 p-3 rounded"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <p class="text-gray-600 text-sm">Database: <b><?= htmlspecialchars(DB_NAME) ?></b> @ <?= htmlspecialchars(DB_HOST) ?> (ubah di <code>config/local.php</code>).</p>
    <form method="post" class="space-y-3">
        <label class="block text-sm">Password admin awal (kosongkan untuk dibuat acak)
            <input type="text" name="admin_password" class="mt-1 w-full border rounded px-3 py-2"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="demo"> Isi data contoh (guru, siswa, kelas) untuk mencoba</label>
        <button class="bg-green-600 text-white px-4 py-2 rounded">Pasang / Perbarui</button>
    </form>
<?php endif; ?>
</div></body></html>
