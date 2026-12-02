<?php
require_once __DIR__ . '/../includes/web_ui.php';

$album = trim((string)($_GET['album'] ?? ''));
$hal = max(1, (int)($_GET['hal'] ?? 1));
$per = 24;
$w = "jenis = 'galeri' AND status = 'terbit' AND gambar IS NOT NULL";
$p = [];
if ($album !== '') {
    $w .= ' AND kategori = ?';
    $p[] = $album;
}
$total = (int)db_val("SELECT COUNT(*) FROM web_item WHERE $w", $p);
$hal = min($hal, max(1, (int)ceil($total / $per)));
$rows = db_all("SELECT * FROM web_item WHERE $w ORDER BY tgl DESC, id DESC LIMIT $per OFFSET " . (($hal - 1) * $per), $p);
$albums = array_column(db_all("SELECT DISTINCT kategori FROM web_item WHERE jenis = 'galeri' AND status = 'terbit' AND kategori IS NOT NULL AND kategori <> '' ORDER BY kategori"), 'kategori');
web_head('Galeri', 'galeri', 'Galeri foto kegiatan ' . web_nama());
web_judul_halaman('Galeri Kegiatan', 'Dokumentasi foto kegiatan belajar, ibadah, dan kegiatan sekolah.', 'fa-images');
?>
<main class="mx-auto max-w-6xl px-4 pt-10">
  <?php if ($albums): ?><div class="mb-6 flex flex-wrap gap-2 text-sm font-bold"><a href="galeri.php" class="rounded-full px-4 py-2 <?= $album === '' ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' ?>">Semua</a><?php foreach ($albums as $a): ?><a href="?album=<?= e(rawurlencode($a)) ?>" class="rounded-full px-4 py-2 <?= $a === $album ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' ?>"><?= e($a) ?></a><?php endforeach; ?></div><?php endif; ?>
  <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
    <?php foreach ($rows as $r): $u = web_media($r['gambar']); ?>
      <button type="button" class="group relative block aspect-square overflow-hidden rounded-2xl bg-green-100 text-left" data-lb="<?= e($u) ?>" data-cap="<?= e($r['judul']) ?>"><img src="<?= e($u) ?>" alt="<?= e($r['judul']) ?>" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-105"><span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-3 pt-10 text-xs font-bold text-white"><?= e($r['judul']) ?></span></button>
    <?php endforeach; ?>
  </div>
  <?php if (!$rows): ?><div class="kartu p-12 text-center text-gray-500">Belum ada foto di galeri.</div><?php endif; ?>
  <?php web_pager($hal, (int)ceil($total / $per), array_filter(['album' => $album])); ?>
</main>
<div id="lb" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/90 p-4" style="display:none"><button type="button" id="lb-x" class="absolute right-4 top-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-xl text-white hover:bg-white/25" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button><figure class="max-h-full max-w-5xl"><img id="lb-img" src="" alt="" class="max-h-[80vh] rounded-xl object-contain"><figcaption id="lb-cap" class="mt-3 text-center text-sm font-semibold text-white"></figcaption></figure></div>
<script>
(function(){var lb=document.getElementById('lb'),im=document.getElementById('lb-img'),cp=document.getElementById('lb-cap');
function tutup(){lb.style.display='none';im.src=''}
document.querySelectorAll('[data-lb]').forEach(function(b){b.addEventListener('click',function(){im.src=b.getAttribute('data-lb');cp.textContent=b.getAttribute('data-cap');lb.style.display='flex'})});
lb.addEventListener('click',function(e){if(e.target!==im)tutup()});document.addEventListener('keydown',function(e){if(e.key==='Escape')tutup()});})();
</script>
<?php web_foot();
