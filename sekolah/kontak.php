<?php
require_once __DIR__ . '/../includes/web_ui.php';

$galat = '';
$ok = !empty($_SESSION['web_terkirim']);
unset($_SESSION['web_terkirim']);
$isi = ['nama' => '', 'kontak' => '', 'subjek' => '', 'pesan' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && web_siap()) {
    foreach ($isi as $k => $_) {
        $isi[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    if (!validate_csrf_token()) {
        $galat = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (trim((string)($_POST['website'] ?? '')) !== '') {
        $ok = true; // jebakan bot: pura-pura berhasil
        $isi = array_map(fn() => '', $isi);
    } elseif ($isi['nama'] === '' || mb_strlen($isi['pesan']) < 10) {
        $galat = 'Nama wajib diisi dan pesan minimal 10 karakter.';
    } elseif ($isi['kontak'] !== '' && !filter_var($isi['kontak'], FILTER_VALIDATE_EMAIL) && !preg_match('/^[0-9+\-\s()]{6,20}$/', $isi['kontak'])) {
        $galat = 'Isi kontak dengan email atau nomor telepon/WhatsApp yang valid.';
    } elseif ((int)db_val('SELECT COUNT(*) FROM web_pesan WHERE ip = ? AND dibuat > (NOW() - INTERVAL 1 HOUR)', [$ip]) >= 5) {
        $galat = 'Terlalu banyak pesan dari alamat Anda. Coba lagi satu jam lagi.';
    } else {
        db_exec('INSERT INTO web_pesan (nama, kontak, subjek, pesan, ip) VALUES (?,?,?,?,?)', [mb_substr($isi['nama'], 0, 100), mb_substr($isi['kontak'], 0, 100) ?: null, mb_substr($isi['subjek'], 0, 150) ?: null, mb_substr($isi['pesan'], 0, 3000), $ip]);
        $_SESSION['web_terkirim'] = 1;
        header('Location: ' . web_url('kontak.php') . '#form');
        exit;
    }
}
$maps = web_maps_src();
web_head('Kontak', 'kontak', 'Hubungi ' . web_nama());
web_judul_halaman('Hubungi Kami', 'Punya pertanyaan? Kirim pesan atau kunjungi sekolah kami.', 'fa-envelope-open-text');
$info = array_filter([
    ['fa-location-dot', 'Alamat', (string)setting('alamat_sekolah', '')],
    ['fa-phone', 'Telepon', setting('telepon_sekolah', '')],
    ['fa-envelope', 'Email', setting('email_sekolah', '')],
    ['fa-regular fa-clock', 'Jam layanan', web_s('web_jam')],
], fn($x) => trim((string)$x[2]) !== '');
?>
<main class="mx-auto max-w-6xl px-4 pt-12">
  <div class="grid gap-6 lg:grid-cols-5">
    <section class="kartu p-6 md:p-8 lg:col-span-2"><h2 class="font-serif text-2xl font-bold">Informasi kontak</h2>
      <ul class="mt-5 space-y-4"><?php foreach ($info as [$ic, $lb, $v]): ?><li class="flex gap-4"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-green-100 text-green-600"><i class="<?= str_contains($ic, ' ') ? e($ic) : 'fa-solid ' . e($ic) ?>"></i></span><div><div class="text-xs font-bold uppercase tracking-wide text-gray-500"><?= e($lb) ?></div><div class="font-semibold"><?= e($v) ?></div></div></li><?php endforeach; ?></ul>
      <?php if (web_wa()): ?><a href="https://wa.me/<?= e(web_wa()) ?>" class="mt-6 inline-flex items-center rounded-full bg-green-600 px-5 py-2.5 font-bold text-white hover:bg-green-700"><i class="fa-brands fa-whatsapp mr-2"></i>Chat WhatsApp</a><?php endif; ?></section>
    <section id="form" class="kartu p-6 md:p-8 lg:col-span-3"><h2 class="font-serif text-2xl font-bold">Kirim pesan</h2>
      <?php if ($ok): ?><div class="mt-4 rounded-2xl bg-green-50 p-4 text-sm font-semibold text-green-800"><i class="fa-solid fa-circle-check mr-2"></i>Terima kasih! Pesan Anda sudah kami terima dan akan segera dibalas.</div><?php endif; ?>
      <?php if ($galat): ?><div class="mt-4 rounded-2xl bg-red-50 p-4 text-sm font-semibold text-red-700"><i class="fa-solid fa-circle-exclamation mr-2"></i><?= e($galat) ?></div><?php endif; ?>
      <form method="post" class="mt-4 grid gap-4 md:grid-cols-2"><?php csrf_input(); ?>
        <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
        <div><label class="mb-1 block text-sm font-semibold">Nama <span class="text-red-500">*</span></label><input name="nama" value="<?= e($isi['nama']) ?>" required maxlength="100" class="inp"></div>
        <div><label class="mb-1 block text-sm font-semibold">Email / No. WhatsApp</label><input name="kontak" value="<?= e($isi['kontak']) ?>" maxlength="100" class="inp" placeholder="Agar kami bisa membalas"></div>
        <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold">Subjek</label><input name="subjek" value="<?= e($isi['subjek']) ?>" maxlength="150" class="inp"></div>
        <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold">Pesan <span class="text-red-500">*</span></label><textarea name="pesan" rows="5" required minlength="10" maxlength="3000" class="inp"><?= e($isi['pesan']) ?></textarea></div>
        <div class="md:col-span-2"><button class="rounded-full bg-green-600 px-6 py-3 font-bold text-white hover:bg-green-700"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim pesan</button></div>
      </form></section>
  </div>
  <?php if ($maps): ?><section class="kartu mt-6 overflow-hidden"><iframe src="<?= e($maps) ?>" class="h-96 w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi sekolah"></iframe></section><?php endif; ?>
</main>
<?php web_foot();
