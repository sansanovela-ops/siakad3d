<?php
require_once __DIR__ . '/../includes/web_ui.php';

$semua = db_all("SELECT * FROM web_item WHERE jenis = 'agenda' AND status = 'terbit' ORDER BY tgl");
$akan = [];
$lalu = [];
$hari = date('Y-m-d');
foreach ($semua as $r) {
    $akhir = $r['tgl2'] ?: substr((string)$r['tgl'], 0, 10);
    if ($akhir >= $hari) {
        $akan[] = $r;
    } else {
        $lalu[] = $r;
    }
}
$lalu = array_slice(array_reverse($lalu), 0, 10);
$baris = function (array $r, bool $lampau): void {
    $t = strtotime($r['tgl']);
    $rentang = $r['tgl2'] && $r['tgl2'] !== date('Y-m-d', $t) ? tgl_indo(date('Y-m-d', $t)) . ' – ' . tgl_indo($r['tgl2']) : tgl_indo(date('Y-m-d', $t), true);
    $jam = date('H:i', $t) !== '00:00' ? ' · ' . date('H.i', $t) . ' WIB' : '';
    ?>
    <div class="kartu flex gap-4 p-5 <?= $lampau ? 'opacity-70' : '' ?>"><div class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-2xl <?= $lampau ? 'bg-gray-400' : 'bg-green-600' ?> text-white"><span class="font-serif text-2xl font-bold leading-none"><?= date('j', $t) ?></span><span class="text-[11px] font-bold uppercase"><?= e(substr(bulan_nama(date('m', $t)), 0, 3)) ?></span></div>
      <div class="min-w-0"><h3 class="font-serif text-lg font-bold leading-snug"><?= e($r['judul']) ?></h3><div class="mt-1 text-sm text-gray-600"><i class="fa-regular fa-calendar mr-1"></i><?= e($rentang . $jam) ?></div><?php if ($r['extra']): ?><div class="text-sm text-gray-600"><i class="fa-solid fa-location-dot mr-1"></i><?= e($r['extra']) ?></div><?php endif; ?><?php if ($r['ringkas']): ?><p class="mt-2 text-sm text-gray-600"><?= e($r['ringkas']) ?></p><?php endif; ?></div></div>
    <?php
};
web_head('Agenda', 'agenda', 'Agenda kegiatan ' . web_nama());
web_judul_halaman('Agenda Kegiatan', 'Jadwal kegiatan akademik dan non-akademik sekolah.', 'fa-calendar-days');
?>
<main class="mx-auto max-w-4xl px-4 pt-10">
  <h2 class="mb-4 font-serif text-2xl font-bold">Akan datang</h2>
  <div class="space-y-4"><?php foreach ($akan as $r) { $baris($r, false); } ?></div>
  <?php if (!$akan): ?><div class="kartu p-10 text-center text-gray-500">Belum ada agenda mendatang.</div><?php endif; ?>
  <?php if ($lalu): ?><h2 class="mb-4 mt-12 font-serif text-2xl font-bold text-gray-500">Telah berlalu</h2><div class="space-y-4"><?php foreach ($lalu as $r) { $baris($r, true); } ?></div><?php endif; ?>
</main>
<?php web_foot();
