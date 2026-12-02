<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ppdb_ui.php';

if (!empty($_SESSION['ppdb_id'])) {
    header('Location: portal.php');
    exit;
}
$g = ppdb_gelombang_aktif();
$buka = ppdb_terbuka();
$old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (validate_csrf_token()) {
        $err = null;
        $id = ppdb_daftar($_POST, $err);
        if ($id) {
            session_regenerate_id(true);
            $_SESSION['ppdb_id'] = $id;
            $p = ppdb_get($id);
            set_flash_message('success', 'Pendaftaran berhasil! Nomor pendaftaran Anda: ' . $p['no_daftar'] . '. Simpan nomor ini, lalu lengkapi data pada tab di bawah.');
            header('Location: portal.php');
            exit;
        }
        set_flash_message('error', $err ?: 'Pendaftaran gagal.');
    }
}
$prog = array_column(db_all('SELECT id, nama FROM ppdb_program WHERE aktif = 1 ORDER BY urutan, nama'), 'nama', 'id');
$jalur = array_combine(ppdb_lines('ppdb_jalur', 'Reguler'), ppdb_lines('ppdb_jalur', 'Reguler'));
$f = fn(string $k, string $l, string $t = 'text', array $x = []) => ['k' => $k, 'l' => $l, 't' => $t, 'req' => 1] + $x;
$defs = [
    $f('id_program', 'Pilihan Program / Kelas', 'select', ['o' => $prog]),
    $f('jalur', 'Jalur Pendaftaran', 'select', ['o' => $jalur]),
    $f('nama', 'Nama Lengkap Calon Siswa', 'text', ['w' => 2, 'max' => 100]),
    $f('jk', 'Jenis Kelamin', 'radio', ['o' => ppdb_opsi('jk')]),
    $f('tgl_lahir', 'Tanggal Lahir', 'date'),
    $f('tempat_lahir', 'Tempat Lahir', 'text', ['max' => 60]),
    ['k' => 'nisn', 'l' => 'NISN (bila ada)', 't' => 'text', 'digits' => 1, 'max' => 12],
    $f('asal_sekolah', 'Asal Sekolah (SD/MI)', 'text', ['w' => 2, 'max' => 120]),
    $f('no_hp', 'No. HP / WhatsApp Orang Tua', 'tel', ['max' => 20]),
];
ppdb_head('Pendaftaran Akun');
?>
<main class="mx-auto max-w-3xl px-4 py-10">
  <div class="mb-6"><a href="<?= e(ppdb_url()) ?>" class="text-sm font-semibold text-green-700 hover:underline"><i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke beranda</a></div>
  <div class="rounded-3xl bg-white p-6 shadow-[0_1px_0_#E9E5DB] md:p-8">
    <h1 class="font-serif text-3xl font-bold">Buat Akun Pendaftaran</h1>
    <p class="mt-1 text-sm text-gray-600">Isi data awal calon siswa. Data lengkap (orang tua, rapor, dokumen) diisi setelah akun dibuat.</p>
    <?php display_flash_message(); ?>
    <?php if (!$buka): ?>
      <div class="mt-6 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800"><i class="fa-solid fa-lock mr-2"></i> Pendaftaran sedang ditutup. Silakan kembali saat gelombang berikutnya dibuka atau hubungi panitia.</div>
    <?php else: ?>
      <div class="mt-4 inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1 text-xs font-bold text-green-700"><i class="fa-solid fa-calendar-check"></i> <?= e($g['nama']) ?> · ditutup <?= e(tgl_indo($g['tgl_tutup'])) ?></div>
      <form method="post" class="mt-6 grid gap-4 md:grid-cols-2" autocomplete="off">
        <?php csrf_input(); ?>
        <?php foreach ($defs as $d) { ppdb_input($d, $old[$d['k']] ?? ''); } ?>
        <div class="md:col-span-2 mt-2 border-t border-gray-100 pt-4"><div class="text-sm font-bold text-gray-800">Password akun</div><p class="text-xs text-gray-500">Dipakai untuk masuk kembali bersama nomor pendaftaran (atau NISN).</p></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-800">Password <span class="text-red-500">*</span></label><input type="password" name="password" minlength="6" required class="inp" autocomplete="new-password"></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-800">Ulangi Password <span class="text-red-500">*</span></label><input type="password" name="password2" minlength="6" required class="inp" autocomplete="new-password"></div>
        <div class="md:col-span-2 mt-2"><button class="w-full rounded-full bg-green-600 px-6 py-3 font-extrabold text-white hover:bg-green-700 sm:w-auto"><i class="fa-solid fa-paper-plane mr-2"></i> Buat Akun &amp; Lanjutkan</button>
        <p class="mt-3 text-xs text-gray-500">Sudah punya akun? <a href="<?= e(ppdb_url('masuk.php')) ?>" class="font-bold text-green-700 hover:underline">Masuk di sini</a>.</p></div>
      </form>
    <?php endif; ?>
  </div>
</main>
<?php ppdb_foot();
