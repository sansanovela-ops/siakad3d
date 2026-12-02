<?php
require_once __DIR__ . '/../includes/web_ui.php';

$rows = db_all("SELECT * FROM web_item WHERE jenis = 'ekskul' AND status = 'terbit' ORDER BY urutan, id");
web_head('Ekstrakurikuler', 'ekskul', 'Kegiatan ekstrakurikuler ' . web_nama());
web_judul_halaman('Ekstrakurikuler', 'Wadah mengembangkan minat, bakat, dan kepemimpinan peserta didik.', 'fa-futbol');
?>
<main class="mx-auto max-w-6xl px-4 pt-10">
  <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($rows as $r): ?>
      <div class="kartu overflow-hidden"><?php if ($r['gambar']): ?><?= web_sampul($r['gambar'], 'fa-futbol', 'h-44') ?><?php endif; ?>
        <div class="p-6"><?php if (!$r['gambar']): ?><span class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-green-100 text-green-600"><i class="fa-solid fa-medal"></i></span><?php endif; ?>
          <h2 class="font-serif text-xl font-bold"><?= e($r['judul']) ?></h2><p class="mt-2 text-sm text-gray-600"><?= e($r['ringkas']) ?></p>
          <dl class="mt-4 space-y-1.5 border-t border-gray-100 pt-4 text-sm"><?php if ($r['extra']): ?><div class="flex gap-2"><dt class="w-16 shrink-0 text-gray-500"><i class="fa-solid fa-user-tie mr-1"></i>Pembina</dt><dd class="font-semibold"><?= e($r['extra']) ?></dd></div><?php endif; ?><?php if ($r['extra2']): ?><div class="flex gap-2"><dt class="w-16 shrink-0 text-gray-500"><i class="fa-regular fa-clock mr-1"></i>Jadwal</dt><dd class="font-semibold"><?= e($r['extra2']) ?></dd></div><?php endif; ?></dl></div></div>
    <?php endforeach; ?>
  </div>
  <?php if (!$rows): ?><div class="kartu p-12 text-center text-gray-500">Data ekstrakurikuler belum diisi.</div><?php endif; ?>
</main>
<?php web_foot();
