<?php
require_once __DIR__ . '/../includes/web_ui.php';

$sek = web_nama();
$kepsek = (string)setting('nama_kepsek', '');
$identitas = array_filter([
    'Nama sekolah' => $sek,
    'NPSN' => setting('npsn', ''),
    'Status' => web_s('web_status'),
    'Akreditasi' => web_s('web_akreditasi'),
    'Tahun berdiri' => web_s('web_tahun_berdiri'),
    'Kepala sekolah' => $kepsek,
    'Kurikulum' => web_s('web_kurikulum'),
    'Alamat' => setting('alamat_sekolah', ''),
    'Telepon' => setting('telepon_sekolah', ''),
    'Email' => setting('email_sekolah', ''),
    'Yayasan' => web_s('web_nama_yayasan'),
], fn($v) => trim((string)$v) !== '');
$misi = web_baris((string)web_s('web_misi'));
$tujuan = web_baris((string)web_s('web_tujuan'));
$nilai = web_pasang('web_nilai');
$struktur = web_pasang('web_struktur');
$yay = web_url_aman((string)web_s('web_url_yayasan'));
web_head('Profil Sekolah', 'profil', 'Profil, sejarah, visi, dan misi ' . $sek);
web_judul_halaman('Profil Sekolah', 'Mengenal sejarah, visi, misi, dan identitas ' . $sek . '.', 'fa-school-flag');
?>
<main class="mx-auto max-w-6xl px-4 pt-12">
  <div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
      <section class="kartu p-6 md:p-8"><h2 class="font-serif text-2xl font-bold"><i class="fa-solid fa-clock-rotate-left mr-2 text-gold-500"></i>Sejarah singkat</h2><div class="isi mt-2 text-gray-700"><?= web_isi((string)web_s('web_sejarah')) ?></div></section>
      <section class="kartu p-6 md:p-8"><h2 class="font-serif text-2xl font-bold"><i class="fa-solid fa-eye mr-2 text-gold-500"></i>Visi</h2><p class="mt-3 rounded-2xl bg-green-50 p-5 font-serif text-xl font-semibold leading-relaxed text-green-800"><?= e(web_s('web_visi')) ?></p></section>
      <?php if ($misi): ?><section class="kartu p-6 md:p-8"><h2 class="font-serif text-2xl font-bold"><i class="fa-solid fa-bullseye mr-2 text-gold-500"></i>Misi</h2><ol class="mt-4 space-y-3"><?php foreach ($misi as $i => $m): ?><li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-600 text-sm font-bold text-white"><?= $i + 1 ?></span><span class="pt-1 text-gray-700"><?= e($m) ?></span></li><?php endforeach; ?></ol></section><?php endif; ?>
      <?php if ($tujuan): ?><section class="kartu p-6 md:p-8"><h2 class="font-serif text-2xl font-bold"><i class="fa-solid fa-flag-checkered mr-2 text-gold-500"></i>Tujuan</h2><ul class="mt-4 space-y-2"><?php foreach ($tujuan as $t): ?><li class="flex gap-3 text-gray-700"><i class="fa-solid fa-circle-check mt-1 text-green-600"></i><?= e($t) ?></li><?php endforeach; ?></ul></section><?php endif; ?>
      <?php if ($nilai): ?><section><h2 class="mb-4 font-serif text-2xl font-bold"><i class="fa-solid fa-gem mr-2 text-gold-500"></i>Nilai-nilai kami</h2><div class="grid gap-4 sm:grid-cols-2"><?php foreach ($nilai as [$jd, $pj]): ?><div class="kartu p-5"><h3 class="font-serif text-lg font-bold text-green-800"><?= e($jd) ?></h3><p class="mt-1 text-sm text-gray-600"><?= e($pj) ?></p></div><?php endforeach; ?></div></section><?php endif; ?>
    </div>
    <aside class="space-y-6">
      <section class="kartu p-6"><h2 class="font-serif text-xl font-bold">Identitas sekolah</h2>
        <dl class="mt-4 divide-y divide-gray-100 text-sm"><?php foreach ($identitas as $k => $v): ?><div class="py-2.5"><dt class="text-xs font-bold uppercase tracking-wide text-gray-500"><?= e($k) ?></dt><dd class="mt-0.5 font-semibold text-gray-900"><?= e($v) ?></dd></div><?php endforeach; ?></dl></section>
      <?php if ($struktur): ?><section class="kartu p-6"><h2 class="font-serif text-xl font-bold">Struktur organisasi</h2><ul class="mt-4 space-y-3"><?php foreach ($struktur as [$jab, $nama]): ?><li class="flex items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-600"><i class="fa-solid fa-user-tie"></i></span><div class="min-w-0"><div class="truncate font-bold"><?= e($nama !== '' ? $nama : '—') ?></div><div class="text-xs text-gray-500"><?= e($jab) ?></div></div></li><?php endforeach; ?></ul></section><?php endif; ?>
      <?php if ($yay): ?><a href="<?= e($yay) ?>" class="kartu kartu-hover block bg-green-800 p-6 text-white" style="background:#0B3F3C"><div class="text-xs font-bold uppercase tracking-wider text-gold-400">Di bawah naungan</div><div class="mt-1 font-serif text-xl font-bold"><?= e(web_s('web_nama_yayasan')) ?></div><div class="mt-3 text-sm font-bold text-green-100">Kunjungi website yayasan <i class="fa-solid fa-arrow-up-right-from-square ml-1"></i></div></a><?php endif; ?>
    </aside>
  </div>
</main>
<?php web_foot();
