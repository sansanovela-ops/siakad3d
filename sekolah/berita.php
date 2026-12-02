<?php
require_once __DIR__ . '/../includes/web_ui.php';

$q = trim((string)($_GET['q'] ?? ''));
$kat = trim((string)($_GET['kat'] ?? ''));
$hal = max(1, (int)($_GET['hal'] ?? 1));
$per = 9;
$w = "jenis = 'berita' AND status = 'terbit' AND (tgl IS NULL OR tgl <= NOW())";
$p = [];
if ($q !== '') {
    $w .= ' AND (judul LIKE ? OR ringkas LIKE ? OR isi LIKE ?)';
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    array_push($p, $like, $like, $like);
}
if ($kat !== '') {
    $w .= ' AND kategori = ?';
    $p[] = $kat;
}
$total = (int)db_val("SELECT COUNT(*) FROM web_item WHERE $w", $p);
$hal = min($hal, max(1, (int)ceil($total / $per)));
$rows = db_all("SELECT * FROM web_item WHERE $w ORDER BY tgl DESC, id DESC LIMIT $per OFFSET " . (($hal - 1) * $per), $p);
$kats = array_column(db_all("SELECT DISTINCT kategori FROM web_item WHERE jenis = 'berita' AND status = 'terbit' AND kategori IS NOT NULL AND kategori <> '' ORDER BY kategori"), 'kategori');
web_head('Berita', 'berita', 'Berita dan kabar terbaru ' . web_nama());
web_judul_halaman('Berita Sekolah', 'Kabar terbaru kegiatan dan informasi dari ' . web_nama() . '.', 'fa-newspaper');
?>
<main class="mx-auto max-w-6xl px-4 pt-10">
  <form method="get" class="mb-8 flex flex-wrap items-center gap-3">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari berita…" class="inp max-w-xs">
    <select name="kat" class="inp max-w-[12rem]" onchange="this.form.submit()"><option value="">Semua kategori</option><?php foreach ($kats as $k): ?><option value="<?= e($k) ?>" <?= $k === $kat ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select>
    <button class="rounded-full bg-green-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-green-700"><i class="fa-solid fa-magnifying-glass mr-2"></i>Cari</button>
    <?php if ($q !== '' || $kat !== ''): ?><a href="berita.php" class="text-sm font-bold text-gray-500 hover:underline">Reset</a><?php endif; ?>
  </form>
  <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3"><?php foreach ($rows as $r) { web_kartu_berita($r); } ?></div>
  <?php if (!$rows): ?><div class="kartu p-12 text-center text-gray-500">Belum ada berita<?= $q !== '' || $kat !== '' ? ' yang cocok dengan pencarian.' : '.' ?></div><?php endif; ?>
  <?php web_pager($hal, (int)ceil($total / $per), array_filter(['q' => $q, 'kat' => $kat])); ?>
</main>
<?php web_foot();
