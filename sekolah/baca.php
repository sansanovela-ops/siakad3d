<?php
require_once __DIR__ . '/../includes/web_ui.php';

$j = (string)($_GET['j'] ?? 'berita');
$j = in_array($j, ['berita', 'pengumuman'], true) ? $j : 'berita';
$s = (string)($_GET['s'] ?? '');
$r = web_siap() && $s !== '' ? db_one("SELECT * FROM web_item WHERE jenis = ? AND slug = ? AND status = 'terbit' AND (tgl IS NULL OR tgl <= NOW())", [$j, $s]) : null;
if (!$r) {
    http_response_code(404);
    web_head('Tidak ditemukan', $j);
    echo '<main class="mx-auto max-w-xl px-4 py-24 text-center"><div class="text-6xl text-green-600"><i class="fa-solid fa-file-circle-question"></i></div><h1 class="mt-4 font-serif text-3xl font-bold">Halaman tidak ditemukan</h1><p class="mt-2 text-gray-600">Konten yang Anda cari tidak ada atau sudah dihapus.</p><a href="' . e(web_url($j . '.php')) . '" class="mt-6 inline-flex rounded-full bg-green-600 px-6 py-3 font-bold text-white">Kembali ke daftar</a></main>';
    web_foot();
    exit;
}
$kunci = 'web_lihat_' . $r['id'];
if (empty($_SESSION[$kunci])) {
    $_SESSION[$kunci] = 1;
    db_exec('UPDATE web_item SET dilihat = dilihat + 1 WHERE id = ?', [$r['id']]);
    $r['dilihat']++;
}
$lain = db_all("SELECT * FROM web_item WHERE jenis = ? AND status = 'terbit' AND id <> ? AND (tgl IS NULL OR tgl <= NOW()) ORDER BY tgl DESC LIMIT 3", [$j, $r['id']]);
$url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . web_url('baca.php?j=' . $j . '&s=' . $r['slug']);
$gambar = web_media($r['gambar']);
web_head($r['judul'], $j, $r['ringkas'] ?: web_ringkas((string)$r['isi'], 180), $gambar ? (preg_match('#^https?://#', $gambar) ? $gambar : (parse_url($url, PHP_URL_SCHEME) . '://' . parse_url($url, PHP_URL_HOST) . $gambar)) : null);
?>
<main class="mx-auto max-w-6xl px-4 pt-10">
  <nav class="mb-5 text-sm text-gray-500"><a href="<?= e(web_url()) ?>" class="hover:underline">Beranda</a> <i class="fa-solid fa-chevron-right mx-1 text-[10px]"></i> <a href="<?= e(web_url($j . '.php')) ?>" class="hover:underline"><?= e(WEB_JENIS[$j]['label']) ?></a></nav>
  <div class="grid gap-8 lg:grid-cols-3">
    <article class="kartu overflow-hidden lg:col-span-2">
      <?php if ($gambar): ?><img src="<?= e($gambar) ?>" alt="" class="max-h-[26rem] w-full object-cover"><?php endif; ?>
      <div class="p-6 md:p-10">
        <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-green-600"><?php if ($r['kategori']): ?><span class="rounded-full bg-green-100 px-3 py-1"><?= e($r['kategori']) ?></span><?php endif; ?><span class="text-gray-500"><i class="fa-regular fa-calendar mr-1"></i><?= e(tgl_indo(substr((string)$r['tgl'], 0, 10), true)) ?></span><span class="text-gray-500"><i class="fa-regular fa-eye mr-1"></i><?= (int)$r['dilihat'] ?>x dibaca</span></div>
        <h1 class="mt-3 font-serif text-3xl font-bold leading-tight md:text-4xl"><?= e($r['judul']) ?></h1>
        <?php if ($j === 'pengumuman' && $r['extra']): ?><p class="mt-2 text-sm font-semibold text-gray-600">Ditujukan kepada: <?= e($r['extra']) ?></p><?php endif; ?>
        <div class="isi mt-5 text-gray-800"><?= web_isi((string)$r['isi']) ?></div>
        <?php if ($r['berkas']): ?><a href="<?= e(web_url('unduh.php?id=' . $r['id'])) ?>" class="mt-6 inline-flex items-center rounded-full bg-green-600 px-5 py-2.5 font-bold text-white hover:bg-green-700"><i class="fa-solid fa-paperclip mr-2"></i>Unduh lampiran<?= $r['berkas_asli'] ? ' (' . e($r['berkas_asli']) . ')' : '' ?></a><?php endif; ?>
        <div class="mt-8 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-5 text-sm"><span class="font-bold text-gray-600">Bagikan:</span>
          <a target="_blank" rel="noopener noreferrer" href="https://wa.me/?text=<?= e(rawurlencode($r['judul'] . ' ' . $url)) ?>" class="rounded-full bg-green-100 px-4 py-2 font-bold text-green-700 hover:bg-green-200"><i class="fa-brands fa-whatsapp mr-1"></i>WhatsApp</a>
          <a target="_blank" rel="noopener noreferrer" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($url)) ?>" class="rounded-full bg-blue-100 px-4 py-2 font-bold text-blue-700 hover:bg-blue-200"><i class="fa-brands fa-facebook-f mr-1"></i>Facebook</a></div>
      </div>
    </article>
    <aside class="space-y-6">
      <?php if ($lain): ?><section class="kartu p-6"><h2 class="font-serif text-xl font-bold">Lainnya</h2><div class="mt-4 space-y-4"><?php foreach ($lain as $x): ?><a href="<?= e(web_url('baca.php?j=' . $j . '&s=' . $x['slug'])) ?>" class="block hover:text-green-700"><div class="font-bold leading-snug"><?= e($x['judul']) ?></div><div class="mt-0.5 text-xs text-gray-500"><?= e(web_tgl_jam($x['tgl'])) ?></div></a><?php endforeach; ?></div></section><?php endif; ?>
      <a href="<?= e(BASE_PATH . '/ppdb/') ?>" class="kartu kartu-hover block p-6 text-white" style="background:#0B3F3C"><div class="text-xs font-bold uppercase tracking-wider text-gold-400">PPDB Online</div><div class="mt-1 font-serif text-xl font-bold">Daftarkan putra-putri Anda</div><div class="mt-3 text-sm font-bold text-green-100">Buka halaman PPDB <i class="fa-solid fa-arrow-right ml-1"></i></div></a>
    </aside>
  </div>
</main>
<?php web_foot();
