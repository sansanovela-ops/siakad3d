<?php
require_once __DIR__ . '/../includes/web_ui.php';

$rows = db_all("SELECT * FROM web_item WHERE jenis = 'unduhan' AND status = 'terbit' AND berkas IS NOT NULL ORDER BY tgl DESC, id DESC");
$ikon = ['pdf' => ['fa-file-pdf', 'text-red-600 bg-red-50'], 'docx' => ['fa-file-word', 'text-blue-600 bg-blue-50'], 'xlsx' => ['fa-file-excel', 'text-green-600 bg-green-50'], 'pptx' => ['fa-file-powerpoint', 'text-orange-600 bg-orange-50']];
web_head('Unduhan', 'unduhan', 'Dokumen dan formulir ' . web_nama());
web_judul_halaman('Unduhan', 'Formulir, panduan, dan dokumen resmi sekolah.', 'fa-file-arrow-down');
?>
<main class="mx-auto max-w-4xl px-4 pt-10">
  <div class="space-y-3">
    <?php foreach ($rows as $r): $ext = strtolower(pathinfo((string)$r['berkas'], PATHINFO_EXTENSION)); [$ic, $cl] = $ikon[$ext] ?? ['fa-file', 'text-gray-600 bg-gray-50']; ?>
      <div class="kartu flex items-center gap-4 p-5"><span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-xl <?= $cl ?>"><i class="fa-solid <?= $ic ?>"></i></span>
        <div class="min-w-0 flex-1"><h2 class="font-bold leading-snug"><?= e($r['judul']) ?></h2><div class="text-xs text-gray-500"><?= $r['kategori'] ? e($r['kategori']) . ' · ' : '' ?><?= strtoupper(e($ext)) ?> · <?= e(web_tgl_jam($r['tgl'])) ?> · <?= (int)$r['dilihat'] ?>x diunduh</div><?php if ($r['ringkas']): ?><p class="mt-1 text-sm text-gray-600"><?= e($r['ringkas']) ?></p><?php endif; ?></div>
        <a href="<?= e(web_url('unduh.php?id=' . $r['id'])) ?>" class="shrink-0 rounded-full bg-green-600 px-4 py-2 text-sm font-bold text-white hover:bg-green-700"><i class="fa-solid fa-download mr-1"></i>Unduh</a></div>
    <?php endforeach; ?>
  </div>
  <?php if (!$rows): ?><div class="kartu p-12 text-center text-gray-500">Belum ada dokumen untuk diunduh.</div><?php endif; ?>
</main>
<?php web_foot();
