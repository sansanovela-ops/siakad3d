<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ppdb_ui.php';

if (!empty($_SESSION['ppdb_id'])) {
    header('Location: portal.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (validate_csrf_token()) {
        $err = null;
        $id = ppdb_login(mb_substr(trim((string)($_POST['no'] ?? '')), 0, 40), (string)($_POST['password'] ?? ''), $err);
        if ($id) {
            session_regenerate_id(true);
            $_SESSION['ppdb_id'] = $id;
            header('Location: portal.php');
            exit;
        }
        set_flash_message('error', $err ?: 'Gagal masuk.');
    }
    header('Location: masuk.php');
    exit;
}
ppdb_head('Masuk Pendaftar');
?>
<main class="mx-auto flex min-h-[70vh] max-w-md items-center px-4 py-10">
  <div class="w-full rounded-3xl bg-white p-8 shadow-[0_1px_0_#E9E5DB]">
    <div class="text-center"><span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-green-100 text-2xl text-green-600"><i class="fa-solid fa-user-graduate"></i></span>
      <h1 class="mt-4 font-serif text-3xl font-bold">Masuk Pendaftar</h1><p class="mt-1 text-sm text-gray-600">Lanjutkan pengisian atau cek status pendaftaran Anda.</p></div>
    <div class="mt-5"><?php display_flash_message(); ?></div>
    <form method="post" class="space-y-4" autocomplete="on">
      <?php csrf_input(); ?>
      <div><label class="mb-1 block text-sm font-semibold">No. Pendaftaran / NISN</label><input name="no" required autofocus placeholder="PPDB-2027-0001" class="inp"></div>
      <div><label class="mb-1 block text-sm font-semibold">Password</label><input type="password" name="password" required class="inp"></div>
      <button class="w-full rounded-full bg-green-600 py-3 font-extrabold text-white hover:bg-green-700">Masuk</button>
    </form>
    <p class="mt-5 text-center text-sm text-gray-600">Belum punya akun? <a href="<?= e(ppdb_url('daftar.php')) ?>" class="font-bold text-green-700 hover:underline">Daftar sekarang</a></p>
    <p class="mt-2 text-center text-xs text-gray-500">Lupa password? Hubungi panitia untuk reset.</p>
  </div>
</main>
<?php ppdb_foot();
