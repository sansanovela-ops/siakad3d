<?php
require_once __DIR__ . '/../includes/web_ui.php';

$st = web_statistik();
$sek = web_nama();
$tot = max(1, $st['murid']);
$pl = (int)round($st['murid_l'] / $tot * 100);
$maks = max([1] + array_column($st['tingkat'], 'total'));
web_head('Jumlah Murid', 'murid', 'Data jumlah murid ' . $sek . ' tahun ajaran ' . $st['ta']);
web_judul_halaman('Jumlah Murid', 'Data peserta didik aktif' . ($st['ta'] ? ' tahun ajaran ' . $st['ta'] : '') . ', diperbarui otomatis dari sistem akademik.', 'fa-children');
?>
<main class="mx-auto max-w-6xl px-4 pt-12">
  <div class="grid gap-5 md:grid-cols-3">
    <div class="kartu p-6 md:col-span-1"><div class="text-xs font-bold uppercase tracking-wider text-green-600">Total murid aktif</div><div class="mt-2 font-serif text-7xl font-bold leading-none text-green-700"><?= (int)$st['murid'] ?></div><p class="mt-2 text-sm text-gray-600">dalam <?= (int)$st['rombel'] ?> rombongan belajar</p></div>
    <div class="kartu p-6 md:col-span-2">
      <div class="text-xs font-bold uppercase tracking-wider text-green-600">Komposisi jenis kelamin</div>
      <div class="mt-4 flex h-5 overflow-hidden rounded-full bg-gray-100"><div class="bg-green-600" style="width:<?= $st['murid'] ? $pl : 50 ?>%"></div><div class="bg-gold-400" style="width:<?= $st['murid'] ? 100 - $pl : 50 ?>%"></div></div>
      <div class="mt-4 grid grid-cols-2 gap-4"><div class="flex items-center gap-3"><span class="h-3 w-3 rounded-full bg-green-600"></span><div><div class="font-serif text-3xl font-bold leading-none"><?= (int)$st['murid_l'] ?></div><div class="text-sm text-gray-600">Laki-laki</div></div></div><div class="flex items-center gap-3"><span class="h-3 w-3 rounded-full bg-gold-400"></span><div><div class="font-serif text-3xl font-bold leading-none"><?= (int)$st['murid_p'] ?></div><div class="text-sm text-gray-600">Perempuan</div></div></div></div>
    </div>
  </div>

  <?php if ($st['tingkat']): ?>
  <section class="mt-8"><h2 class="mb-4 font-serif text-2xl font-bold">Jumlah murid per tingkat</h2>
    <div class="grid gap-4 md:grid-cols-3">
      <?php foreach ($st['tingkat'] as $t): ?>
        <div class="kartu p-6"><div class="flex items-center justify-between"><h3 class="font-serif text-xl font-bold">Kelas <?= e(web_romawi((int)$t['tingkat'])) ?></h3><span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700"><?= (int)$t['rombel'] ?> rombel</span></div>
          <div class="mt-3 font-serif text-5xl font-bold leading-none text-green-700"><?= (int)$t['total'] ?></div>
          <div class="mt-4 h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-green-600" style="width:<?= (int)round($t['total'] / $maks * 100) ?>%"></div></div>
          <div class="mt-3 flex justify-between text-sm text-gray-600"><span><i class="fa-solid fa-mars mr-1 text-green-600"></i><?= (int)$t['l'] ?> laki-laki</span><span><i class="fa-solid fa-venus mr-1 text-gold-500"></i><?= (int)$t['p'] ?> perempuan</span></div></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="mt-8"><h2 class="mb-4 font-serif text-2xl font-bold">Rincian per kelas</h2>
    <div class="kartu overflow-hidden"><div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-green-50 text-left text-xs font-bold uppercase tracking-wide text-green-800"><tr><th class="px-5 py-3">Kelas</th><th class="px-5 py-3">Wali kelas</th><th class="px-5 py-3 text-right">Laki-laki</th><th class="px-5 py-3 text-right">Perempuan</th><th class="px-5 py-3 text-right">Jumlah</th></tr></thead><tbody class="divide-y divide-gray-100">
      <?php foreach ($st['kelas'] as $k): ?><tr class="hover:bg-green-50/50"><td class="px-5 py-3 font-bold"><?= e($k['nama_kelas']) ?></td><td class="px-5 py-3 text-gray-600"><?= e($k['wali'] ?: '—') ?></td><td class="px-5 py-3 text-right"><?= (int)$k['l'] ?></td><td class="px-5 py-3 text-right"><?= (int)$k['p'] ?></td><td class="px-5 py-3 text-right font-extrabold text-green-700"><?= (int)$k['total'] ?></td></tr><?php endforeach; ?>
      <tr class="bg-green-50 font-extrabold"><td class="px-5 py-3" colspan="2">Total</td><td class="px-5 py-3 text-right"><?= array_sum(array_column($st['kelas'], 'l')) ?></td><td class="px-5 py-3 text-right"><?= array_sum(array_column($st['kelas'], 'p')) ?></td><td class="px-5 py-3 text-right text-green-700"><?= array_sum(array_column($st['kelas'], 'total')) ?></td></tr>
    </tbody></table></div></div>
  </section>
  <?php else: ?>
  <div class="kartu mt-8 p-10 text-center text-gray-500">Data kelas untuk tahun ajaran aktif belum tersedia.</div>
  <?php endif; ?>
  <p class="mt-6 text-center text-xs text-gray-500"><i class="fa-solid fa-rotate mr-1"></i>Angka dihitung langsung dari data siswa berstatus aktif pada sistem akademik sekolah.</p>
</main>
<?php web_foot();
