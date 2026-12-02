<?php
/** Kerangka tampilan website publik sekolah (header, navigasi, footer). */
require_once __DIR__ . '/web.php';

const WEB_NAV = [
    ['beranda', 'Beranda', ''],
    ['profil', 'Profil', 'profil.php'],
    ['Data Sekolah', null, [
        ['murid', 'Jumlah Murid', 'murid.php', 'fa-children'],
        ['guru', 'Guru & Staf', 'guru.php', 'fa-chalkboard-user'],
        ['sarpras', 'Sarana Prasarana', 'sarpras.php', 'fa-building-columns'],
        ['ekskul', 'Ekstrakurikuler', 'ekskul.php', 'fa-futbol'],
        ['prestasi', 'Prestasi', 'prestasi.php', 'fa-trophy'],
    ]],
    ['Informasi', null, [
        ['berita', 'Berita', 'berita.php', 'fa-newspaper'],
        ['pengumuman', 'Pengumuman', 'pengumuman.php', 'fa-bullhorn'],
        ['agenda', 'Agenda', 'agenda.php', 'fa-calendar-days'],
        ['galeri', 'Galeri', 'galeri.php', 'fa-images'],
        ['unduhan', 'Unduhan', 'unduhan.php', 'fa-file-arrow-down'],
    ]],
    ['kontak', 'Kontak', 'kontak.php'],
];

function web_head(string $judul, string $aktif = '', string $deskripsi = '', ?string $gambarOg = null): void
{
    if (!web_siap()) {
        http_response_code(503);
        echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;padding:3rem;max-width:36rem;margin:auto"><h1>Website belum aktif</h1><p>Admin perlu menjalankan pembaruan database: masuk ke aplikasi, buka <b>Sistem › Pemeliharaan</b>, lalu klik <b>Jalankan Pembaruan</b>.</p><p><a href="' . e(BASE_PATH . '/auth/login.php') . '">Masuk ke portal</a></p>';
        exit;
    }
    $sek = web_nama();
    $logo = brand_logo_url();
    $masuk = isLoggedIn();
    $deskripsi = $deskripsi !== '' ? $deskripsi : (string)web_s('web_tagline');
    $ppdbBuka = (string)setting('ppdb_buka', '1') === '1';
    ?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($judul) ?> · <?= e($sek) ?></title>
<meta name="description" content="<?= e(web_ringkas($deskripsi, 200)) ?>">
<meta property="og:type" content="website"><meta property="og:title" content="<?= e($judul . ' · ' . $sek) ?>"><meta property="og:description" content="<?= e(web_ringkas($deskripsi, 200)) ?>">
<?php if ($gambarOg): ?><meta property="og:image" content="<?= e($gambarOg) ?>"><?php endif; ?>
<?= brand_favicon_tags() ?>
<script src="https://cdn.tailwindcss.com"></script>
<script>
if (window.tailwind) tailwind.config = { theme: { extend: { fontFamily: { sans: ['Manrope','system-ui','sans-serif'], serif: ['Fraunces','Georgia','serif'] },
  colors: { green: { 50:'#F0FAF8',100:'#DDF0EC',200:'#B8E0D9',300:'#86CBC1',400:'#4DAFA3',500:'#1E8A7F',600:'#115E59',700:'#0F4F4B',800:'#0B3F3C',900:'#082F2D' }, gold: { 400:'#E9B949',500:'#D79E1F' } } } } };
</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
body{font-family:'Manrope',system-ui,sans-serif;color:#1F2A2A;background:#F6F4EF}
.web-pola{background-image:radial-gradient(rgba(255,255,255,.09) 1.5px,transparent 1.5px);background-size:22px 22px}
.isi h3{font-family:'Fraunces',Georgia,serif;font-size:1.35rem;font-weight:700;margin:1.6rem 0 .5rem;color:#0B3F3C}
.isi p{margin:.85rem 0;line-height:1.85}
.isi ul{margin:.85rem 0;padding-left:1.4rem;list-style:disc}.isi li{margin:.3rem 0;line-height:1.7}
.nav-dd{display:none}.group:hover>.nav-dd,.group:focus-within>.nav-dd{display:block}
.kartu{background:#fff;border-radius:1.5rem;box-shadow:0 1px 0 #E9E5DB}
.kartu-hover{transition:transform .15s,box-shadow .15s}.kartu-hover:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(8,47,45,.10)}
.inp{display:block;width:100%;border-radius:.75rem;border:0;padding:.6rem .9rem;box-shadow:inset 0 0 0 1px #d1d5db;background:#fff;font-size:.9rem}
.inp:focus{outline:none;box-shadow:inset 0 0 0 2px #115E59}
@media print{.no-print{display:none!important}}
</style>
</head>
<body>
<header class="no-print sticky top-0 z-40 border-b border-black/5 bg-white/95 backdrop-blur">
  <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2.5">
    <a href="<?= e(web_url()) ?>" class="flex min-w-0 items-center gap-3">
      <?= brand_logo_kotak('h-11 w-11 rounded-xl') ?>
      <span class="min-w-0"><span class="block truncate font-serif text-base font-bold leading-tight text-green-800 sm:text-lg"><?= e($sek) ?></span><span class="block truncate text-[11px] font-bold uppercase tracking-wider text-gold-500"><?= e(web_s('web_nama_yayasan')) ?></span></span>
    </a>
    <nav class="hidden items-center gap-0.5 text-sm font-bold lg:flex">
      <?php foreach (WEB_NAV as $m): ?>
        <?php if ($m[1] === null): $akt = in_array($aktif, array_column($m[2], 0), true); ?>
          <div class="group relative">
            <button type="button" class="rounded-full px-3 py-2 <?= $akt ? 'bg-green-50 text-green-700' : 'text-gray-700 hover:bg-gray-100' ?>"><?= e($m[0]) ?> <i class="fa-solid fa-chevron-down ml-0.5 text-[9px]"></i></button>
            <div class="nav-dd absolute left-0 top-full z-50 pt-2"><div class="w-56 rounded-2xl bg-white p-2 shadow-xl ring-1 ring-black/5">
              <?php foreach ($m[2] as $s): ?><a href="<?= e(web_url($s[2])) ?>" class="flex items-center gap-3 rounded-xl px-3 py-2 <?= $aktif === $s[0] ? 'bg-green-50 text-green-700' : 'text-gray-700 hover:bg-gray-50' ?>"><i class="fa-solid <?= e($s[3]) ?> w-4 text-center text-green-600"></i><?= e($s[1]) ?></a><?php endforeach; ?>
            </div></div>
          </div>
        <?php else: ?>
          <a href="<?= e(web_url($m[2])) ?>" class="rounded-full px-3 py-2 <?= $aktif === $m[0] ? 'bg-green-50 text-green-700' : 'text-gray-700 hover:bg-gray-100' ?>"><?= e($m[1]) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="flex items-center gap-2 text-sm font-bold">
      <?php if ($ppdbBuka): ?><a href="<?= e(BASE_PATH . '/ppdb/') ?>" class="hidden rounded-full bg-gold-400 px-4 py-2 text-green-900 hover:bg-gold-500 sm:inline-flex"><i class="fa-solid fa-user-graduate mr-2 mt-0.5"></i>PPDB</a><?php endif; ?>
      <a href="<?= e(BASE_PATH . '/auth/login.php') ?>" class="inline-flex items-center whitespace-nowrap rounded-full bg-green-600 px-3.5 py-2 text-white hover:bg-green-700 sm:px-4"><i class="fa-solid fa-right-to-bracket mr-2"></i><?= $masuk ? 'Buka Portal' : 'Portal<span class="hidden sm:inline">&nbsp;Sekolah</span>' ?></a>
      <button type="button" id="web-burger" class="flex h-10 w-10 items-center justify-center rounded-full text-gray-700 hover:bg-gray-100 lg:hidden" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
    </div>
  </div>
  <div id="web-mobile" class="hidden border-t border-gray-100 bg-white px-4 pb-4 lg:hidden">
    <?php foreach (WEB_NAV as $m): ?>
      <?php if ($m[1] === null): ?>
        <div class="mt-3 text-[11px] font-extrabold uppercase tracking-wider text-gray-400"><?= e($m[0]) ?></div>
        <div class="grid grid-cols-2 gap-1"><?php foreach ($m[2] as $s): ?><a href="<?= e(web_url($s[2])) ?>" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-bold <?= $aktif === $s[0] ? 'bg-green-50 text-green-700' : 'text-gray-700' ?>"><i class="fa-solid <?= e($s[3]) ?> w-4 text-center text-green-600"></i><?= e($s[1]) ?></a><?php endforeach; ?></div>
      <?php else: ?>
        <a href="<?= e(web_url($m[2])) ?>" class="mt-2 block rounded-xl px-3 py-2 text-sm font-bold <?= $aktif === $m[0] ? 'bg-green-50 text-green-700' : 'text-gray-700' ?>"><?= e($m[1]) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($ppdbBuka): ?><a href="<?= e(BASE_PATH . '/ppdb/') ?>" class="mt-3 flex items-center justify-center rounded-full bg-gold-400 px-4 py-2.5 text-sm font-extrabold text-green-900"><i class="fa-solid fa-user-graduate mr-2"></i>Daftar PPDB Online</a><?php endif; ?>
  </div>
</header>
<script>document.getElementById('web-burger').addEventListener('click',function(){document.getElementById('web-mobile').classList.toggle('hidden')});</script>
<?php
}

/** Judul halaman dalam (pita hijau). */
function web_judul_halaman(string $judul, string $sub = '', string $ikon = 'fa-school'): void
{
    ?>
<section class="relative overflow-hidden bg-green-800 text-white">
  <div class="web-pola absolute inset-0"></div>
  <div class="absolute -right-16 -top-20 h-72 w-72 rounded-full bg-green-600/40 blur-3xl"></div>
  <div class="relative mx-auto flex max-w-6xl items-center gap-5 px-4 py-10 md:py-14">
    <span class="hidden h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-3xl text-gold-400 ring-1 ring-white/20 sm:flex"><i class="fa-solid <?= e($ikon) ?>"></i></span>
    <div><h1 class="font-serif text-3xl font-bold md:text-4xl"><?= e($judul) ?></h1><?php if ($sub !== ''): ?><p class="mt-2 max-w-2xl text-green-100"><?= e($sub) ?></p><?php endif; ?></div>
  </div>
</section>
<?php
}

function web_foot(): void
{
    $sek = web_nama();
    $wa = web_wa();
    $sos = ['web_fb' => ['fa-facebook-f', 'Facebook'], 'web_ig' => ['fa-instagram', 'Instagram'], 'web_yt' => ['fa-youtube', 'YouTube'], 'web_tiktok' => ['fa-tiktok', 'TikTok']];
    $yay = web_url_aman((string)web_s('web_url_yayasan'));
    ?>
<footer class="no-print mt-20 bg-green-900 text-green-100">
  <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-[1.1fr_.8fr_.8fr_1.4fr]">
    <div class="md:col-span-1">
      <div class="flex items-center gap-3"><?= brand_logo_kotak('h-11 w-11 rounded-xl') ?><div class="font-serif text-lg font-bold leading-tight text-white"><?= e($sek) ?></div></div>
      <p class="mt-3 text-sm text-green-200"><?= e(web_s('web_tagline')) ?></p>
      <div class="mt-4 flex gap-2">
        <?php foreach ($sos as $k => [$ic, $nm]): $u = web_url_aman((string)web_s($k)); if ($u === '') { continue; } ?>
          <a href="<?= e($u) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($nm) ?>" class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 hover:bg-white/20"><i class="fa-brands <?= e($ic) ?>"></i></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="text-sm"><div class="mb-3 font-bold text-white">Tautan Cepat</div>
      <?php foreach ([['profil.php', 'Profil Sekolah'], ['murid.php', 'Jumlah Murid'], ['guru.php', 'Guru & Staf'], ['sarpras.php', 'Sarana Prasarana'], ['prestasi.php', 'Prestasi']] as [$h, $l]): ?><a class="mb-1.5 block hover:text-white" href="<?= e(web_url($h)) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
    <div class="text-sm"><div class="mb-3 font-bold text-white">Informasi</div>
      <?php foreach ([['berita.php', 'Berita'], ['pengumuman.php', 'Pengumuman'], ['agenda.php', 'Agenda'], ['galeri.php', 'Galeri'], ['unduhan.php', 'Unduhan']] as [$h, $l]): ?><a class="mb-1.5 block hover:text-white" href="<?= e(web_url($h)) ?>"><?= e($l) ?></a><?php endforeach; ?>
      <a class="mb-1.5 block hover:text-white" href="<?= e(BASE_PATH . '/ppdb/') ?>">PPDB Online</a>
      <a class="block hover:text-white" href="<?= e(BASE_PATH . '/auth/login.php') ?>">Portal Sekolah</a></div>
    <div class="text-sm"><div class="mb-3 font-bold text-white">Hubungi Kami</div>
      <?php if ((string)setting('alamat_sekolah', '') !== ''): ?><p class="mb-2 flex gap-2"><i class="fa-solid fa-location-dot mt-1 w-4 text-gold-400"></i><span><?= e(setting('alamat_sekolah')) ?></span></p><?php endif; ?>
      <?php if (setting('telepon_sekolah', '') !== ''): ?><p class="mb-2"><i class="fa-solid fa-phone mr-2 w-4 text-gold-400"></i><?= e(setting('telepon_sekolah', '')) ?></p><?php endif; ?>
      <?php if ($wa): ?><a class="mb-2 block hover:text-white" href="https://wa.me/<?= e($wa) ?>"><i class="fa-brands fa-whatsapp mr-2 w-4 text-gold-400"></i><?= e(web_s('web_wa')) ?></a><?php endif; ?>
      <?php if (setting('email_sekolah', '') !== ''): ?><a class="mb-2 flex gap-2 hover:text-white" href="mailto:<?= e(setting('email_sekolah', '')) ?>"><i class="fa-solid fa-envelope mt-1 w-4 shrink-0 text-gold-400"></i><span class="min-w-0 [overflow-wrap:anywhere]"><?= e(setting('email_sekolah', '')) ?></span></a><?php endif; ?>
      <p class="text-green-300"><i class="fa-regular fa-clock mr-2 w-4 text-gold-400"></i><?= e(web_s('web_jam')) ?></p></div>
  </div>
  <div class="border-t border-white/10 py-4 text-center text-xs text-green-300">© <?= date('Y') ?> <?= e($sek) ?><?php if ($yay): ?> · Di bawah naungan <a class="font-bold text-gold-400 hover:underline" href="<?= e($yay) ?>"><?= e(web_s('web_nama_yayasan')) ?></a><?php endif; ?></div>
</footer>
</body>
</html>
<?php
}

/** Kartu berita/pengumuman. */
function web_kartu_berita(array $r): void
{
    $href = web_url('baca.php?j=' . $r['jenis'] . '&s=' . $r['slug']);
    ?>
<a href="<?= e($href) ?>" class="kartu kartu-hover block overflow-hidden">
  <div class="overflow-hidden"><?= web_sampul($r['gambar'], WEB_JENIS[$r['jenis']]['ikon'] ?? 'fa-newspaper') ?></div>
  <div class="p-5">
    <div class="flex items-center gap-2 text-xs font-bold text-green-600"><?php if ($r['kategori']): ?><span class="rounded-full bg-green-100 px-2.5 py-0.5"><?= e($r['kategori']) ?></span><?php endif; ?><span class="text-gray-500"><?= e(web_tgl_jam($r['tgl'])) ?></span></div>
    <h3 class="mt-2 font-serif text-lg font-bold leading-snug text-gray-900"><?= e($r['judul']) ?></h3>
    <p class="mt-2 text-sm text-gray-600"><?= e($r['ringkas'] ?: web_ringkas((string)$r['isi'], 120)) ?></p>
  </div>
</a>
<?php
}

/** Pagination sederhana untuk halaman publik. */
function web_pager(int $hal, int $total, array $q = []): void
{
    if ($total <= 1) {
        return;
    }
    echo '<nav class="mt-10 flex flex-wrap justify-center gap-1.5">';
    for ($i = 1; $i <= $total; $i++) {
        $href = '?' . http_build_query($q + ['hal' => $i]);
        echo '<a href="' . e($href) . '" class="flex h-10 min-w-[2.5rem] items-center justify-center rounded-full px-3 text-sm font-bold ' . ($i === $hal ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50') . '">' . $i . '</a>';
    }
    echo '</nav>';
}
