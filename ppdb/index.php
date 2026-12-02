<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ppdb_ui.php';

$sek = ppdb_nama_sekolah();
$g = ppdb_gelombang_aktif();
$terbuka = ppdb_terbuka();
$gelombang = db_all('SELECT * FROM ppdb_gelombang WHERE aktif = 1 ORDER BY tgl_buka');
$program = db_all('SELECT p.*, (SELECT COUNT(*) FROM ppdb_pendaftar d WHERE d.id_program = p.id AND d.status IN (\'Pending\',\'Terverifikasi\',\'Diterima\')) AS terisi FROM ppdb_program p WHERE p.aktif = 1 ORDER BY p.urutan, p.nama');
$syarat = ppdb_lines('ppdb_syarat');
$alur = ppdb_lines('ppdb_alur');
$jalur = ppdb_lines('ppdb_jalur');
$faq = array_map(fn($l) => array_pad(explode('|', $l, 2), 2, ''), ppdb_lines('ppdb_faq'));
$sisaHari = $g ? max(0, (int)((strtotime($g['tgl_tutup']) - strtotime(date('Y-m-d'))) / 86400)) : null;
$wa = preg_replace('/\D/', '', (string)setting('ppdb_wa', ''));
$stat = db_one("SELECT COUNT(*) AS total, SUM(status = 'Diterima') AS diterima FROM ppdb_pendaftar");
$umum = (int)setting('ppdb_pengumuman', '0') === 1;

ppdb_head('Penerimaan Peserta Didik Baru');
?>
<main>
<!-- HERO -->
<section class="relative overflow-hidden bg-green-800 text-white">
  <div class="ppdb-pola absolute inset-0"></div>
  <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-green-600/40 blur-3xl"></div>
  <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 py-14 md:grid-cols-5 md:py-20">
    <div class="md:col-span-3">
      <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-gold-400 ring-1 ring-white/20"><i class="fa-solid fa-bullhorn"></i> PPDB <?= e(setting('ppdb_tahun_ajaran', '')) ?> · <?= $terbuka ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' ?></span>
      <h1 class="mt-5 font-serif text-4xl font-bold leading-tight sm:text-5xl"><?= e(setting('ppdb_judul', 'Penerimaan Peserta Didik Baru')) ?><br><span class="text-gold-400"><?= e($sek) ?></span></h1>
      <p class="mt-5 max-w-xl text-lg text-green-100"><?= e(setting('ppdb_tagline', '')) ?></p>
      <div class="mt-8 flex flex-wrap gap-3">
        <?php if ($terbuka): ?><a href="<?= e(ppdb_url('daftar.php')) ?>" class="inline-flex items-center rounded-full bg-gold-400 px-6 py-3 font-extrabold text-green-900 shadow-lg hover:bg-gold-500"><i class="fa-solid fa-pen-to-square mr-2"></i> Daftar Sekarang</a><?php endif; ?>
        <a href="<?= e(ppdb_url('masuk.php')) ?>" class="inline-flex items-center rounded-full border-2 border-white/40 px-6 py-3 font-bold hover:bg-white/10"><i class="fa-solid fa-magnifying-glass mr-2"></i> Cek Status Pendaftaran</a>
      </div>
      <p class="mt-6 max-w-xl text-sm text-green-200"><?= e(setting('ppdb_deskripsi', '')) ?></p>
    </div>
    <div class="md:col-span-2">
      <div class="rounded-3xl bg-white p-6 text-gray-900 shadow-2xl">
        <div class="text-xs font-bold uppercase tracking-wider text-green-600">Gelombang berjalan</div>
        <?php if ($g): ?>
          <div class="mt-1 font-serif text-2xl font-bold"><?= e($g['nama']) ?></div>
          <div class="mt-4 flex items-end gap-2"><span class="font-serif text-6xl font-bold leading-none text-green-600"><?= $sisaHari ?></span><span class="pb-1 text-sm font-semibold text-gray-600">hari lagi ditutup</span></div>
          <dl class="mt-5 space-y-2 border-t border-gray-100 pt-4 text-sm">
            <div class="flex justify-between"><dt class="text-gray-600">Dibuka</dt><dd class="font-bold"><?= e(tgl_indo($g['tgl_buka'])) ?></dd></div>
            <div class="flex justify-between"><dt class="text-gray-600">Ditutup</dt><dd class="font-bold"><?= e(tgl_indo($g['tgl_tutup'])) ?></dd></div>
            <?php if ($g['tgl_tes']): ?><div class="flex justify-between"><dt class="text-gray-600">Tes / seleksi</dt><dd class="font-bold"><?= e(tgl_indo($g['tgl_tes'])) ?></dd></div><?php endif; ?>
            <?php if ($g['tgl_pengumuman']): ?><div class="flex justify-between"><dt class="text-gray-600">Pengumuman</dt><dd class="font-bold"><?= e(tgl_indo($g['tgl_pengumuman'])) ?></dd></div><?php endif; ?>
            <div class="flex justify-between"><dt class="text-gray-600">Biaya pendaftaran</dt><dd class="font-bold"><?= (float)$g['biaya'] > 0 ? e(ppdb_rp($g['biaya'])) : 'Gratis' ?></dd></div>
          </dl>
        <?php else: ?>
          <div class="mt-2 text-gray-600">Saat ini tidak ada gelombang yang sedang dibuka. Pantau terus halaman ini atau hubungi panitia.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- ANGKA -->
<section class="relative z-10 mx-auto -mt-8 max-w-6xl px-4">
  <div class="grid gap-3 rounded-3xl bg-white p-5 shadow-[0_8px_30px_rgba(0,0,0,.06)] sm:grid-cols-3">
    <?php foreach ([['fa-users', (int)($stat['total'] ?? 0), 'Pendaftar masuk'], ['fa-layer-group', count($program), 'Program tersedia'], ['fa-calendar-check', count($gelombang), 'Gelombang pendaftaran']] as [$ic, $n, $lb]): ?>
      <div class="flex items-center gap-4 rounded-2xl p-3"><span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-green-100 text-green-600"><i class="fa-solid <?= $ic ?>"></i></span><div><div class="font-serif text-3xl font-bold leading-none"><?= (int)$n ?></div><div class="text-sm text-gray-600"><?= e($lb) ?></div></div></div>
    <?php endforeach; ?>
  </div>
</section>

<!-- PROGRAM -->
<section class="mx-auto max-w-6xl px-4 pt-16" id="program">
  <div class="mb-8 max-w-2xl"><div class="text-xs font-bold uppercase tracking-wider text-green-600">Pilihan program</div><h2 class="mt-1 font-serif text-3xl font-bold">Program &amp; kelas yang dibuka</h2></div>
  <div class="grid gap-5 md:grid-cols-2">
    <?php foreach ($program as $p): $sisa = max(0, (int)$p['kuota'] - (int)$p['terisi']); $pct = $p['kuota'] ? min(100, (int)round($p['terisi'] / $p['kuota'] * 100)) : 0; ?>
      <div class="rounded-3xl bg-white p-6 shadow-[0_1px_0_#E9E5DB]">
        <div class="flex items-start justify-between gap-3"><h3 class="font-serif text-xl font-bold"><?= e($p['nama']) ?></h3><span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">Kuota <?= (int)$p['kuota'] ?></span></div>
        <p class="mt-2 text-sm text-gray-600"><?= e($p['keterangan']) ?></p>
        <div class="mt-4 h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-green-600" style="width:<?= $pct ?>%"></div></div>
        <div class="mt-1 text-xs text-gray-500">Sisa kursi sekitar <?= $sisa ?> dari <?= (int)$p['kuota'] ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($jalur): ?>
    <div class="mt-6 flex flex-wrap items-center gap-2"><span class="text-sm font-bold text-gray-700">Jalur pendaftaran:</span><?php foreach ($jalur as $j): ?><span class="rounded-full bg-white px-3 py-1 text-sm font-semibold text-green-700 ring-1 ring-green-200"><?= e($j) ?></span><?php endforeach; ?></div>
  <?php endif; ?>
</section>

<!-- ALUR -->
<section class="mx-auto max-w-6xl px-4 pt-16" id="alur">
  <div class="mb-8 max-w-2xl"><div class="text-xs font-bold uppercase tracking-wider text-green-600">Alur pendaftaran</div><h2 class="mt-1 font-serif text-3xl font-bold">Mudah, cukup dari ponsel</h2></div>
  <ol class="grid gap-4 md:grid-cols-3 lg:grid-cols-6">
    <?php foreach ($alur as $i => $a): ?>
      <li class="relative rounded-3xl bg-white p-5 shadow-[0_1px_0_#E9E5DB]"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-green-600 font-serif text-lg font-bold text-white"><?= $i + 1 ?></span><p class="mt-3 text-sm font-semibold text-gray-800"><?= e($a) ?></p></li>
    <?php endforeach; ?>
  </ol>
</section>

<!-- SYARAT + BIAYA -->
<section class="mx-auto grid max-w-6xl gap-6 px-4 pt-16 md:grid-cols-5" id="syarat">
  <div class="rounded-3xl bg-white p-6 shadow-[0_1px_0_#E9E5DB] md:col-span-3">
    <div class="text-xs font-bold uppercase tracking-wider text-green-600">Persyaratan</div><h2 class="mt-1 font-serif text-2xl font-bold">Siapkan berkas berikut</h2>
    <ul class="mt-5 space-y-3">
      <?php foreach ($syarat as $s): ?><li class="flex gap-3 text-sm"><span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-green-100 text-xs text-green-600"><i class="fa-solid fa-check"></i></span><span><?= e($s) ?></span></li><?php endforeach; ?>
    </ul>
    <p class="mt-5 rounded-2xl bg-green-50 p-3 text-xs text-green-800"><i class="fa-solid fa-circle-info mr-1"></i> Berkas berformat PDF/JPG/PNG, maksimal 3 MB per berkas.</p>
  </div>
  <div class="rounded-3xl bg-green-800 p-6 text-white md:col-span-2">
    <div class="text-xs font-bold uppercase tracking-wider text-gold-400">Biaya &amp; jadwal</div>
    <p class="mt-3 text-sm text-green-100"><?= e(setting('ppdb_biaya_info', '')) ?></p>
    <div class="mt-5 space-y-3">
      <?php foreach ($gelombang as $gl): ?>
        <div class="rounded-2xl bg-white/10 p-3 text-sm"><div class="font-bold"><?= e($gl['nama']) ?></div><div class="text-green-200"><?= e(tgl_indo($gl['tgl_buka'])) ?> – <?= e(tgl_indo($gl['tgl_tutup'])) ?></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="mx-auto max-w-3xl px-4 pt-16" id="faq">
  <div class="mb-6 text-center"><div class="text-xs font-bold uppercase tracking-wider text-green-600">FAQ</div><h2 class="mt-1 font-serif text-3xl font-bold">Pertanyaan yang sering diajukan</h2></div>
  <div class="space-y-3">
    <?php foreach ($faq as [$q, $a]): ?>
      <details class="group rounded-2xl bg-white p-4 shadow-[0_1px_0_#E9E5DB]"><summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-bold"><?= e($q) ?><i class="fa-solid fa-chevron-down text-xs text-green-600 transition group-open:rotate-180"></i></summary><p class="mt-3 text-sm text-gray-600"><?= e($a) ?></p></details>
    <?php endforeach; ?>
  </div>
</section>

<!-- CTA -->
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="relative overflow-hidden rounded-3xl bg-green-600 p-8 text-center text-white md:p-12">
    <div class="ppdb-pola absolute inset-0"></div>
    <div class="relative"><h2 class="font-serif text-3xl font-bold">Siap bergabung bersama <?= e($sek) ?>?</h2>
      <p class="mx-auto mt-2 max-w-xl text-green-100">Daftarkan putra-putri Anda sekarang. Pendaftaran dilakukan online, status dapat dipantau kapan saja.</p>
      <div class="mt-6 flex flex-wrap justify-center gap-3">
        <?php if ($terbuka): ?><a href="<?= e(ppdb_url('daftar.php')) ?>" class="rounded-full bg-white px-6 py-3 font-extrabold text-green-700 hover:bg-green-50">Mulai Pendaftaran</a><?php endif; ?>
        <?php if ($wa): ?><a href="https://wa.me/<?= e($wa) ?>?text=<?= rawurlencode('Assalamualaikum, saya ingin bertanya tentang PPDB ' . $sek) ?>" class="rounded-full border-2 border-white/60 px-6 py-3 font-bold hover:bg-white/10"><i class="fa-brands fa-whatsapp mr-2"></i> Tanya Panitia</a><?php endif; ?>
      </div></div>
  </div>
</section>
</main>
<?php ppdb_foot();
