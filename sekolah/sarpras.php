<?php
require_once __DIR__ . '/../includes/web_ui.php';

$sek = web_nama();
$items = db_all("SELECT * FROM web_item WHERE jenis = 'sarpras' AND status = 'terbit' ORDER BY urutan, id");
$grup = [];
foreach ($items as $r) {
    $grup[$r['kategori'] ?: 'Lainnya'][] = $r;
}
$totalUnit = array_sum(array_column($items, 'jumlah'));
$baik = array_sum(array_map(fn($r) => $r['extra'] === 'Baik' ? (int)$r['jumlah'] : 0, $items));
$warna = ['Baik' => 'bg-green-100 text-green-800', 'Rusak Ringan' => 'bg-yellow-100 text-yellow-800', 'Rusak Berat' => 'bg-red-100 text-red-800'];
web_head('Sarana & Prasarana', 'sarpras', 'Fasilitas dan sarana prasarana ' . $sek);
web_judul_halaman('Sarana & Prasarana', 'Fasilitas yang mendukung kegiatan belajar, ibadah, dan pengembangan diri peserta didik.', 'fa-building-columns');
?>
<main class="mx-auto max-w-6xl px-4 pt-12">
  <div class="grid gap-4 sm:grid-cols-3">
    <?php foreach ([['fa-layer-group', count($items), 'Jenis fasilitas'], ['fa-cubes', $totalUnit, 'Total unit'], ['fa-circle-check', $baik, 'Unit kondisi baik']] as [$ic, $n, $lb]): ?>
      <div class="kartu flex items-center gap-4 p-5"><span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-green-100 text-green-600"><i class="fa-solid <?= e($ic) ?>"></i></span><div><div class="font-serif text-3xl font-bold leading-none"><?= (int)$n ?></div><div class="mt-1 text-sm text-gray-600"><?= e($lb) ?></div></div></div>
    <?php endforeach; ?>
  </div>
  <?php foreach ($grup as $nama => $rows): ?>
    <section class="mt-10"><h2 class="mb-4 font-serif text-2xl font-bold"><?= e($nama) ?></h2>
      <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($rows as $r): ?>
          <div class="kartu overflow-hidden"><?= web_sampul($r['gambar'], 'fa-building', 'h-40') ?>
            <div class="p-5"><div class="flex items-start justify-between gap-2"><h3 class="font-serif text-lg font-bold leading-snug"><?= e($r['judul']) ?></h3><?php if ((int)$r['jumlah'] > 0): ?><span class="shrink-0 rounded-full bg-green-600 px-2.5 py-0.5 text-xs font-bold text-white"><?= (int)$r['jumlah'] ?> unit</span><?php endif; ?></div>
              <?php if ($r['ringkas']): ?><p class="mt-2 text-sm text-gray-600"><?= e($r['ringkas']) ?></p><?php endif; ?>
              <?php if ($r['extra']): ?><span class="mt-3 inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold <?= $warna[$r['extra']] ?? 'bg-gray-100 text-gray-700' ?>">Kondisi: <?= e($r['extra']) ?></span><?php endif; ?></div></div>
        <?php endforeach; ?>
      </div></section>
  <?php endforeach; ?>
  <?php if (!$items): ?><div class="kartu mt-8 p-10 text-center text-gray-500">Data sarana prasarana belum diisi.</div><?php endif; ?>
</main>
<?php web_foot();
