<?php
require_once __DIR__ . '/../includes/web_ui.php';

$tingkat = trim((string)($_GET['tingkat'] ?? ''));
$w = "jenis = 'prestasi' AND status = 'terbit'";
$p = [];
if ($tingkat !== '') {
    $w .= ' AND kategori = ?';
    $p[] = $tingkat;
}
$rows = db_all("SELECT * FROM web_item WHERE $w ORDER BY tgl DESC, id DESC", $p);
$daftar = array_column(db_all("SELECT DISTINCT kategori FROM web_item WHERE jenis = 'prestasi' AND status = 'terbit' AND kategori IS NOT NULL AND kategori <> ''"), 'kategori');
usort($daftar, fn($a, $b) => (array_search($a, WEB_JENIS['prestasi']['f']['kategori'][2]['opsi']) ?: 99) <=> (array_search($b, WEB_JENIS['prestasi']['f']['kategori'][2]['opsi']) ?: 99));
web_head('Prestasi', 'prestasi', 'Prestasi siswa dan sekolah ' . web_nama());
web_judul_halaman('Prestasi', 'Capaian siswa dan sekolah di berbagai bidang dan tingkat.', 'fa-trophy');
?>
<main class="mx-auto max-w-6xl px-4 pt-10">
  <?php if ($daftar): ?><div class="mb-6 flex flex-wrap gap-2 text-sm font-bold"><a href="prestasi.php" class="rounded-full px-4 py-2 <?= $tingkat === '' ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' ?>">Semua tingkat</a><?php foreach ($daftar as $t): ?><a href="?tingkat=<?= e(rawurlencode($t)) ?>" class="rounded-full px-4 py-2 <?= $t === $tingkat ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' ?>"><?= e($t) ?></a><?php endforeach; ?></div><?php endif; ?>
  <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($rows as $r): ?>
      <div class="kartu overflow-hidden"><?php if ($r['gambar']): ?><?= web_sampul($r['gambar'], 'fa-trophy', 'h-44') ?><?php endif; ?>
        <div class="p-6"><div class="flex items-center gap-3"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gold-400/20 text-gold-500"><i class="fa-solid fa-trophy"></i></span><?php if ($r['kategori']): ?><span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">Tingkat <?= e($r['kategori']) ?></span><?php endif; ?></div>
          <h2 class="mt-3 font-serif text-lg font-bold leading-snug"><?= e($r['judul']) ?></h2>
          <?php if ($r['extra']): ?><div class="mt-1 text-sm font-semibold text-gray-800"><i class="fa-solid fa-user mr-1 text-green-600"></i><?= e($r['extra']) ?></div><?php endif; ?>
          <?php if ($r['extra2']): ?><div class="text-sm text-gray-600"><?= e($r['extra2']) ?></div><?php endif; ?>
          <?php if ($r['ringkas']): ?><p class="mt-2 text-sm text-gray-600"><?= e($r['ringkas']) ?></p><?php endif; ?>
          <?php if ($r['tgl']): ?><div class="mt-3 text-xs font-semibold text-gray-500"><i class="fa-regular fa-calendar mr-1"></i><?= e(web_tgl_jam($r['tgl'])) ?></div><?php endif; ?></div></div>
    <?php endforeach; ?>
  </div>
  <?php if (!$rows): ?><div class="kartu p-12 text-center text-gray-500">Belum ada data prestasi<?= $tingkat !== '' ? ' pada tingkat ini' : '' ?>.</div><?php endif; ?>
</main>
<?php web_foot();
