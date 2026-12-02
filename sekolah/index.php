<?php
require_once __DIR__ . '/../includes/web_ui.php';
require_once __DIR__ . '/../includes/ppdb.php';

$st = web_statistik();
$sek = web_nama();
$ppdbBuka = (string)setting('ppdb_buka', '1') === '1';
$g = $ppdbBuka ? ppdb_gelombang_aktif() : null;
$heroImg = web_media((string)web_s('web_hero_gambar'));
$kepsekFoto = web_media((string)web_s('web_kepsek_foto'));
$kepsek = (string)setting('nama_kepsek', '');
$ber = db_all("SELECT * FROM web_item WHERE jenis = 'berita' AND status = 'terbit' AND tgl <= NOW() ORDER BY tgl DESC LIMIT 3");
$umum = db_all("SELECT * FROM web_item WHERE jenis = 'pengumuman' AND status = 'terbit' AND tgl <= NOW() ORDER BY tgl DESC LIMIT 4");
$agenda = db_all("SELECT * FROM web_item WHERE jenis = 'agenda' AND status = 'terbit' AND COALESCE(tgl2, DATE(tgl)) >= CURDATE() ORDER BY tgl LIMIT 4");
$ekskul = db_all("SELECT * FROM web_item WHERE jenis = 'ekskul' AND status = 'terbit' ORDER BY urutan, id LIMIT 6");
$prestasi = db_all("SELECT * FROM web_item WHERE jenis = 'prestasi' AND status = 'terbit' ORDER BY tgl DESC, id DESC LIMIT 3");
$galeri = db_all("SELECT * FROM web_item WHERE jenis = 'galeri' AND status = 'terbit' AND gambar IS NOT NULL ORDER BY tgl DESC, id DESC LIMIT 8");
$keunggulan = web_pasang('web_keunggulan');
$maps = web_maps_src();

web_head('Beranda', 'beranda', (string)web_s('web_tagline'));
$angka = [
    ['fa-children', $st['murid'], 'Murid aktif', 'murid.php'],
    ['fa-chalkboard-user', $st['guru'], 'Guru & pendidik', 'guru.php'],
    ['fa-school', $st['rombel'], 'Rombongan belajar', 'murid.php'],
    ['fa-calendar-check', $st['ta'] ?: '-', 'Tahun ajaran', 'profil.php'],
];
$tiles = [
    ['fa-right-to-bracket', 'Portal Sekolah', 'Login guru, siswa & staf', BASE_PATH . '/auth/login.php', true],
    ['fa-school-flag', 'Profil Sekolah', 'Sejarah, visi & misi', web_url('profil.php'), false],
    ['fa-children', 'Jumlah Murid', ($st['murid'] ?: '0') . ' murid aktif', web_url('murid.php'), false],
    ['fa-chalkboard-user', 'Jumlah Guru', ($st['guru'] ?: '0') . ' guru & pendidik', web_url('guru.php'), false],
    ['fa-building-columns', 'Sarana Prasarana', 'Fasilitas belajar', web_url('sarpras.php'), false],
    ['fa-user-graduate', 'PPDB Online', $g ? 'Pendaftaran dibuka' : 'Info penerimaan', BASE_PATH . '/ppdb/', false],
    ['fa-newspaper', 'Berita', 'Kabar terbaru sekolah', web_url('berita.php'), false],
    ['fa-images', 'Galeri', 'Foto kegiatan', web_url('galeri.php'), false],
];
?>
<main>
<!-- HERO -->
<section class="relative overflow-hidden bg-green-800 text-white">
  <?php if ($heroImg): ?><img src="<?= e($heroImg) ?>" alt="" class="absolute inset-0 h-full w-full object-cover opacity-30"><?php endif; ?>
  <div class="web-pola absolute inset-0"></div>
  <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-green-600/40 blur-3xl"></div>
  <div class="relative mx-auto max-w-6xl px-4 pb-24 pt-14 md:pb-32 md:pt-20">
    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-gold-400 ring-1 ring-white/20"><i class="fa-solid fa-star-and-crescent"></i> Selamat datang di website resmi</span>
    <h1 class="mt-5 max-w-3xl font-serif text-4xl font-bold leading-tight sm:text-5xl md:text-6xl"><?= e($sek) ?></h1>
    <p class="mt-5 max-w-2xl text-lg text-green-100"><?= e(web_s('web_tagline')) ?></p>
    <div class="mt-8 flex flex-wrap gap-3">
      <a href="<?= e(BASE_PATH . '/auth/login.php') ?>" class="inline-flex items-center rounded-full bg-white px-6 py-3 font-extrabold text-green-800 shadow-lg hover:bg-green-50"><i class="fa-solid fa-right-to-bracket mr-2"></i> Portal Sekolah</a>
      <?php if ($ppdbBuka): ?><a href="<?= e(BASE_PATH . '/ppdb/') ?>" class="inline-flex items-center rounded-full bg-gold-400 px-6 py-3 font-extrabold text-green-900 shadow-lg hover:bg-gold-500"><i class="fa-solid fa-user-graduate mr-2"></i> Daftar PPDB Online</a><?php endif; ?>
      <a href="<?= e(web_url('profil.php')) ?>" class="inline-flex items-center rounded-full border-2 border-white/40 px-6 py-3 font-bold hover:bg-white/10">Profil Sekolah <i class="fa-solid fa-arrow-right ml-2"></i></a>
    </div>
  </div>
</section>

<!-- ANGKA -->
<section class="relative z-10 mx-auto -mt-14 max-w-6xl px-4">
  <div class="grid grid-cols-2 gap-3 rounded-3xl bg-white p-4 shadow-[0_8px_30px_rgba(0,0,0,.08)] md:grid-cols-4">
    <?php foreach ($angka as [$ic, $n, $lb, $h]): ?>
      <a href="<?= e(web_url($h)) ?>" class="flex items-center gap-3 rounded-2xl p-3 hover:bg-green-50"><span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-green-100 text-green-600"><i class="fa-solid <?= e($ic) ?>"></i></span><div><div class="font-serif text-2xl font-bold leading-none"><?= e($n) ?></div><div class="mt-1 text-xs font-semibold text-gray-600"><?= e($lb) ?></div></div></a>
    <?php endforeach; ?>
  </div>
</section>

<!-- AKSES CEPAT -->
<section class="mx-auto max-w-6xl px-4 pt-14">
  <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
    <?php foreach ($tiles as [$ic, $jd, $sub, $href, $utama]): ?>
      <a href="<?= e($href) ?>" class="kartu kartu-hover group flex flex-col items-start p-5 <?= $utama ? 'bg-green-600 text-white' : '' ?>" <?= $utama ? 'style="background:#115E59"' : '' ?>>
        <span class="flex h-12 w-12 items-center justify-center rounded-2xl text-xl <?= $utama ? 'bg-white/15 text-gold-400' : 'bg-green-100 text-green-600 group-hover:bg-green-600 group-hover:text-white' ?>"><i class="fa-solid <?= e($ic) ?>"></i></span>
        <div class="mt-4 font-serif text-lg font-bold leading-tight <?= $utama ? 'text-white' : 'text-gray-900' ?>"><?= e($jd) ?></div>
        <div class="mt-1 text-xs <?= $utama ? 'text-green-100' : 'text-gray-500' ?>"><?= e($sub) ?></div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- SAMBUTAN -->
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="kartu grid gap-8 overflow-hidden p-6 md:grid-cols-5 md:p-10">
    <div class="md:col-span-2">
      <div class="web-pola relative flex aspect-[4/5] items-end overflow-hidden rounded-3xl bg-green-700">
        <?php if ($kepsekFoto): ?><img src="<?= e($kepsekFoto) ?>" alt="<?= e($kepsek) ?>" class="absolute inset-0 h-full w-full object-cover"><?php else: ?><i class="fa-solid fa-user-tie absolute inset-0 flex items-center justify-center text-8xl text-green-300/60"></i><?php endif; ?>
        <div class="relative w-full bg-gradient-to-t from-green-900/90 to-transparent p-5 pt-16 text-white"><div class="font-serif text-xl font-bold"><?= e($kepsek ?: 'Kepala Sekolah') ?></div><div class="text-sm text-green-100">Kepala <?= e($sek) ?></div></div>
      </div>
    </div>
    <div class="md:col-span-3">
      <div class="text-xs font-bold uppercase tracking-wider text-green-600">Sambutan kepala sekolah</div>
      <h2 class="mt-1 font-serif text-3xl font-bold">Pendidikan yang berpijak pada iman dan ilmu</h2>
      <div class="isi mt-3 text-gray-700"><?= web_isi(web_ringkas_blok((string)web_s('web_sambutan'), 900)) ?></div>
      <a href="<?= e(web_url('profil.php')) ?>" class="mt-4 inline-flex items-center font-bold text-green-700 hover:underline">Baca profil lengkap <i class="fa-solid fa-arrow-right ml-2"></i></a>
    </div>
  </div>
</section>

<!-- KEUNGGULAN -->
<?php if ($keunggulan): ?>
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="mb-8 max-w-2xl"><div class="text-xs font-bold uppercase tracking-wider text-green-600">Mengapa memilih kami</div><h2 class="mt-1 font-serif text-3xl font-bold">Keunggulan sekolah</h2></div>
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <?php foreach ($keunggulan as $i => [$jd, $pj]): ?>
      <div class="kartu p-6"><span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gold-400/20 font-serif text-lg font-bold text-gold-500"><?= $i + 1 ?></span><h3 class="mt-4 font-serif text-lg font-bold"><?= e($jd) ?></h3><p class="mt-1 text-sm text-gray-600"><?= e($pj) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- PENGUMUMAN & AGENDA -->
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="grid gap-6 lg:grid-cols-5">
    <div class="kartu p-6 lg:col-span-3">
      <div class="flex items-center justify-between"><h2 class="font-serif text-2xl font-bold"><i class="fa-solid fa-bullhorn mr-2 text-gold-500"></i>Pengumuman</h2><a href="<?= e(web_url('pengumuman.php')) ?>" class="text-sm font-bold text-green-700 hover:underline">Semua</a></div>
      <div class="mt-4 divide-y divide-gray-100">
        <?php foreach ($umum as $r): ?>
          <a href="<?= e(web_url('baca.php?j=pengumuman&s=' . $r['slug'])) ?>" class="block py-3 hover:text-green-700"><div class="font-bold"><?= e($r['judul']) ?></div><div class="mt-0.5 text-xs text-gray-500"><?= e(web_tgl_jam($r['tgl'])) ?><?= $r['extra'] ? ' · ' . e($r['extra']) : '' ?></div></a>
        <?php endforeach; ?>
        <?php if (!$umum): ?><p class="py-6 text-center text-sm text-gray-500">Belum ada pengumuman.</p><?php endif; ?>
      </div>
    </div>
    <div class="kartu p-6 lg:col-span-2">
      <div class="flex items-center justify-between"><h2 class="font-serif text-2xl font-bold"><i class="fa-solid fa-calendar-days mr-2 text-gold-500"></i>Agenda</h2><a href="<?= e(web_url('agenda.php')) ?>" class="text-sm font-bold text-green-700 hover:underline">Semua</a></div>
      <div class="mt-4 space-y-3">
        <?php foreach ($agenda as $r): $t = strtotime($r['tgl']); ?>
          <div class="flex gap-3"><div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-green-600 text-white"><span class="font-serif text-xl font-bold leading-none"><?= date('j', $t) ?></span><span class="text-[10px] font-bold uppercase"><?= e(substr(bulan_nama(date('m', $t)), 0, 3)) ?></span></div><div class="min-w-0"><div class="font-bold leading-snug"><?= e($r['judul']) ?></div><div class="text-xs text-gray-500"><?= $r['extra'] ? e($r['extra']) : e(tgl_indo(date('Y-m-d', $t), true)) ?></div></div></div>
        <?php endforeach; ?>
        <?php if (!$agenda): ?><p class="py-6 text-center text-sm text-gray-500">Belum ada agenda mendatang.</p><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- BERITA -->
<?php if ($ber): ?>
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="mb-8 flex items-end justify-between gap-4"><div><div class="text-xs font-bold uppercase tracking-wider text-green-600">Kabar sekolah</div><h2 class="mt-1 font-serif text-3xl font-bold">Berita terbaru</h2></div><a href="<?= e(web_url('berita.php')) ?>" class="font-bold text-green-700 hover:underline">Semua berita <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
  <div class="grid gap-5 md:grid-cols-3"><?php foreach ($ber as $r) { web_kartu_berita($r); } ?></div>
</section>
<?php endif; ?>

<!-- PPDB -->
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="relative overflow-hidden rounded-3xl bg-green-800 p-8 text-white md:p-12">
    <div class="web-pola absolute inset-0"></div><div class="absolute -bottom-20 -right-10 h-72 w-72 rounded-full bg-gold-400/20 blur-3xl"></div>
    <div class="relative grid items-center gap-6 md:grid-cols-3">
      <div class="md:col-span-2"><div class="text-xs font-bold uppercase tracking-wider text-gold-400">Penerimaan peserta didik baru</div>
        <h2 class="mt-2 font-serif text-3xl font-bold md:text-4xl">PPDB <?= e(setting('ppdb_tahun_ajaran', '')) ?> · Daftar online dari rumah</h2>
        <p class="mt-3 max-w-xl text-green-100"><?= $g ? 'Gelombang berjalan: ' . e($g['nama']) . ', ditutup ' . e(tgl_indo($g['tgl_tutup'])) . '.' : e(setting('ppdb_tagline', 'Pantau terus informasi penerimaan peserta didik baru.')) ?></p></div>
      <div class="flex flex-wrap gap-3 md:justify-end"><a href="<?= e(BASE_PATH . '/ppdb/') ?>" class="inline-flex items-center rounded-full bg-gold-400 px-6 py-3 font-extrabold text-green-900 hover:bg-gold-500">Buka halaman PPDB <i class="fa-solid fa-arrow-right ml-2"></i></a></div>
    </div>
  </div>
</section>

<!-- EKSKUL -->
<?php if ($ekskul): ?>
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="mb-8 flex items-end justify-between gap-4"><div><div class="text-xs font-bold uppercase tracking-wider text-green-600">Minat & bakat</div><h2 class="mt-1 font-serif text-3xl font-bold">Ekstrakurikuler</h2></div><a href="<?= e(web_url('ekskul.php')) ?>" class="font-bold text-green-700 hover:underline">Selengkapnya <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($ekskul as $r): ?>
      <div class="kartu flex gap-4 p-5"><span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-green-100 text-green-600"><i class="fa-solid fa-medal"></i></span><div><h3 class="font-serif text-lg font-bold"><?= e($r['judul']) ?></h3><p class="mt-1 text-sm text-gray-600"><?= e($r['ringkas']) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- PRESTASI -->
<?php if ($prestasi): ?>
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="mb-8 flex items-end justify-between gap-4"><div><div class="text-xs font-bold uppercase tracking-wider text-green-600">Kebanggaan kami</div><h2 class="mt-1 font-serif text-3xl font-bold">Prestasi terbaru</h2></div><a href="<?= e(web_url('prestasi.php')) ?>" class="font-bold text-green-700 hover:underline">Semua prestasi <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
  <div class="grid gap-4 md:grid-cols-3">
    <?php foreach ($prestasi as $r): ?>
      <div class="kartu p-6"><span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gold-400/20 text-xl text-gold-500"><i class="fa-solid fa-trophy"></i></span><?php if ($r['kategori']): ?><div class="mt-4 text-xs font-bold uppercase tracking-wider text-green-600">Tingkat <?= e($r['kategori']) ?></div><?php endif; ?><h3 class="mt-1 font-serif text-lg font-bold leading-snug"><?= e($r['judul']) ?></h3><div class="mt-1 text-sm text-gray-600"><?= e($r['extra']) ?></div></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- GALERI -->
<?php if ($galeri): ?>
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="mb-8 flex items-end justify-between gap-4"><div><div class="text-xs font-bold uppercase tracking-wider text-green-600">Dokumentasi</div><h2 class="mt-1 font-serif text-3xl font-bold">Galeri kegiatan</h2></div><a href="<?= e(web_url('galeri.php')) ?>" class="font-bold text-green-700 hover:underline">Lihat semua <i class="fa-solid fa-arrow-right ml-1"></i></a></div>
  <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
    <?php foreach ($galeri as $r): ?><a href="<?= e(web_url('galeri.php')) ?>" class="group relative block aspect-square overflow-hidden rounded-2xl bg-green-100"><img src="<?= e(web_media($r['gambar'])) ?>" alt="<?= e($r['judul']) ?>" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-105"><span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent p-3 pt-8 text-xs font-bold text-white"><?= e($r['judul']) ?></span></a><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- KONTAK -->
<section class="mx-auto max-w-6xl px-4 pt-16">
  <div class="kartu grid overflow-hidden md:grid-cols-2">
    <div class="p-6 md:p-10">
      <div class="text-xs font-bold uppercase tracking-wider text-green-600">Kunjungi & hubungi kami</div>
      <h2 class="mt-1 font-serif text-3xl font-bold">Kontak sekolah</h2>
      <dl class="mt-5 space-y-3 text-sm">
        <?php if ((string)setting('alamat_sekolah', '') !== ''): ?><div class="flex gap-3"><i class="fa-solid fa-location-dot mt-1 w-5 text-green-600"></i><dd><?= e(setting('alamat_sekolah')) ?></dd></div><?php endif; ?>
        <?php if (setting('telepon_sekolah', '') !== ''): ?><div class="flex gap-3"><i class="fa-solid fa-phone mt-1 w-5 text-green-600"></i><dd><?= e(setting('telepon_sekolah', '')) ?></dd></div><?php endif; ?>
        <?php if (setting('email_sekolah', '') !== ''): ?><div class="flex gap-3"><i class="fa-solid fa-envelope mt-1 w-5 text-green-600"></i><dd><?= e(setting('email_sekolah', '')) ?></dd></div><?php endif; ?>
        <div class="flex gap-3"><i class="fa-regular fa-clock mt-1 w-5 text-green-600"></i><dd><?= e(web_s('web_jam')) ?></dd></div>
      </dl>
      <div class="mt-6 flex flex-wrap gap-3"><a href="<?= e(web_url('kontak.php')) ?>" class="inline-flex items-center rounded-full bg-green-600 px-5 py-2.5 font-bold text-white hover:bg-green-700"><i class="fa-solid fa-paper-plane mr-2"></i> Kirim pesan</a><?php if (web_wa()): ?><a href="https://wa.me/<?= e(web_wa()) ?>" class="inline-flex items-center rounded-full border-2 border-green-600 px-5 py-2 font-bold text-green-700 hover:bg-green-50"><i class="fa-brands fa-whatsapp mr-2"></i> WhatsApp</a><?php endif; ?></div>
    </div>
    <div class="min-h-[18rem] bg-green-50"><?php if ($maps): ?><iframe src="<?= e($maps) ?>" class="h-full min-h-[18rem] w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi sekolah"></iframe><?php else: ?><div class="web-pola flex h-full min-h-[18rem] items-center justify-center bg-green-700 text-green-200"><div class="text-center"><i class="fa-solid fa-map-location-dot text-5xl opacity-70"></i><p class="mt-3 text-sm">Peta lokasi belum diatur.</p></div></div><?php endif; ?></div>
  </div>
</section>
</main>
<?php web_foot();
