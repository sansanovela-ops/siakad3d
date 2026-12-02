<?php
require_once __DIR__ . '/../includes/web_ui.php';

$hal = max(1, (int)($_GET['hal'] ?? 1));
$per = 12;
$w = "jenis = 'pengumuman' AND status = 'terbit' AND (tgl IS NULL OR tgl <= NOW())";
$total = (int)db_val("SELECT COUNT(*) FROM web_item WHERE $w");
$hal = min($hal, max(1, (int)ceil($total / $per)));
$rows = db_all("SELECT * FROM web_item WHERE $w ORDER BY tgl DESC, id DESC LIMIT $per OFFSET " . (($hal - 1) * $per));
web_head('Pengumuman', 'pengumuman', 'Pengumuman resmi ' . web_nama());
web_judul_halaman('Pengumuman', 'Informasi resmi untuk siswa, orang tua, dan masyarakat.', 'fa-bullhorn');
?>
<main class="mx-auto max-w-4xl px-4 pt-10">
  <div class="space-y-4">
    <?php foreach ($rows as $r): ?>
      <a href="<?= e(web_url('baca.php?j=pengumuman&s=' . $r['slug'])) ?>" class="kartu kartu-hover flex gap-4 p-5">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gold-400/20 text-gold-500"><i class="fa-solid fa-bullhorn"></i></span>
        <div class="min-w-0"><h2 class="font-serif text-lg font-bold leading-snug"><?= e($r['judul']) ?></h2><div class="mt-1 text-xs font-semibold text-gray-500"><?= e(web_tgl_jam($r['tgl'])) ?><?= $r['extra'] ? ' · untuk ' . e($r['extra']) : '' ?><?= $r['berkas'] ? ' · <i class="fa-solid fa-paperclip"></i> ada lampiran' : '' ?></div><p class="mt-2 text-sm text-gray-600"><?= e(web_ringkas((string)$r['isi'], 160)) ?></p></div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$rows): ?><div class="kartu p-12 text-center text-gray-500">Belum ada pengumuman.</div><?php endif; ?>
  <?php web_pager($hal, (int)ceil($total / $per)); ?>
</main>
<?php web_foot();
