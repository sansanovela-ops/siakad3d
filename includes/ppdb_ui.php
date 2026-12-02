<?php
/** Tampilan publik PPDB: kerangka halaman, komponen formulir. */
require_once __DIR__ . '/ppdb.php';
require_once __DIR__ . '/branding.php';

function ppdb_url(string $p = ''): string
{
    return BASE_PATH . '/ppdb/' . ltrim($p, '/');
}

function ppdb_head(string $judul, string $body = 'bg-[#F6F4EF]'): void
{
    $sek = ppdb_nama_sekolah();
    $logo = brand_logo_url();
    $ses = $_SESSION['ppdb_id'] ?? null;
    ?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($judul) ?> · PPDB <?= e($sek) ?></title>
<meta name="description" content="<?= e(setting('ppdb_tagline', 'Penerimaan Peserta Didik Baru ' . $sek)) ?>">
<?= brand_favicon_tags() ?>
<script src="https://cdn.tailwindcss.com"></script>
<script>
if (window.tailwind) tailwind.config = { theme: { extend: { fontFamily: { sans: ['Manrope','system-ui','sans-serif'], serif: ['Fraunces','Georgia','serif'] },
  colors: { green: { 50:'#F0FAF8',100:'#DDF0EC',200:'#B8E0D9',300:'#86CBC1',400:'#4DAFA3',500:'#1E8A7F',600:'#115E59',700:'#0F4F4B',800:'#0B3F3C',900:'#082F2D' }, gold: { 400:'#E9B949', 500:'#D79E1F' } } } } };
</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
body{font-family:'Manrope',system-ui,sans-serif;color:#1F2A2A}
.ppdb-pola{background-image:radial-gradient(rgba(255,255,255,.09) 1.5px,transparent 1.5px);background-size:22px 22px}
.inp{display:block;width:100%;border-radius:.75rem;border:0;padding:.55rem .85rem;box-shadow:inset 0 0 0 1px #d1d5db;background:#fff;font-size:.875rem}
.inp:focus{outline:none;box-shadow:inset 0 0 0 2px #115E59}
.inp:disabled{background:#f3f4f6;color:#6b7280}
@media print{.no-print{display:none!important}body{background:#fff!important}}
</style>
</head>
<body class="<?= e($body) ?>">
<header class="no-print sticky top-0 z-30 border-b border-black/5 bg-white/90 backdrop-blur">
  <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
    <a href="<?= e(ppdb_url()) ?>" class="flex min-w-0 items-center gap-3">
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" class="h-10 w-10 object-contain"><?php else: ?><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-600 text-white"><i class="fa-solid fa-graduation-cap"></i></span><?php endif; ?>
      <span class="min-w-0"><span class="block truncate text-sm font-extrabold leading-tight text-gray-900"><?= e($sek) ?></span><span class="block text-xs font-semibold text-green-600">PPDB <?= e(setting('ppdb_tahun_ajaran', '')) ?></span></span>
    </a>
    <nav class="flex items-center gap-2 text-sm font-bold">
      <a href="<?= e(ppdb_url()) ?>#alur" class="hidden rounded-full px-3 py-2 text-gray-700 hover:bg-gray-100 md:inline-block">Alur</a>
      <a href="<?= e(ppdb_url()) ?>#syarat" class="hidden rounded-full px-3 py-2 text-gray-700 hover:bg-gray-100 md:inline-block">Syarat</a>
      <a href="<?= e(ppdb_url()) ?>#faq" class="hidden rounded-full px-3 py-2 text-gray-700 hover:bg-gray-100 md:inline-block">FAQ</a>
      <?php if ($ses): ?>
        <a href="<?= e(ppdb_url('portal.php')) ?>" class="rounded-full bg-green-600 px-4 py-2 text-white hover:bg-green-700"><i class="fa-solid fa-user mr-1"></i> Portal Saya</a>
      <?php else: ?>
        <a href="<?= e(ppdb_url('masuk.php')) ?>" class="rounded-full border-2 border-green-600 px-4 py-1.5 text-green-700 hover:bg-green-50">Masuk</a>
        <?php if (ppdb_terbuka()): ?><a href="<?= e(ppdb_url('daftar.php')) ?>" class="rounded-full bg-green-600 px-4 py-2 text-white hover:bg-green-700">Daftar</a><?php endif; ?>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php
}

function ppdb_foot(): void
{
    $sek = ppdb_nama_sekolah();
    $wa = preg_replace('/\D/', '', (string)setting('ppdb_wa', ''));
    ?>
<footer class="no-print mt-16 bg-green-900 text-green-100">
  <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 md:grid-cols-3">
    <div><div class="font-serif text-xl font-bold text-white"><?= e($sek) ?></div><p class="mt-2 text-sm text-green-200"><?= e(setting('alamat_sekolah', '')) ?></p></div>
    <div class="text-sm"><div class="mb-2 font-bold text-white">Hubungi Panitia</div>
      <?php if ($wa): ?><a class="block hover:text-white" href="https://wa.me/<?= e($wa) ?>"><i class="fa-brands fa-whatsapp mr-2"></i><?= e(setting('ppdb_wa')) ?></a><?php endif; ?>
      <?php if (setting('ppdb_email', '')): ?><a class="mt-1 block hover:text-white" href="mailto:<?= e(setting('ppdb_email')) ?>"><i class="fa-solid fa-envelope mr-2"></i><?= e(setting('ppdb_email')) ?></a><?php endif; ?>
      <?php if (!$wa && !setting('ppdb_email', '')): ?><span class="text-green-300">Kontak panitia belum diisi.</span><?php endif; ?></div>
    <div class="text-sm"><div class="mb-2 font-bold text-white">Tautan</div>
      <a class="block hover:text-white" href="<?= e(ppdb_url('masuk.php')) ?>">Masuk / Cek Status</a>
      <a class="mt-1 block hover:text-white" href="<?= e(BASE_PATH . '/auth/login.php') ?>">Login Guru &amp; Staf</a></div>
  </div>
  <div class="border-t border-white/10 py-4 text-center text-xs text-green-300">© <?= date('Y') ?> <?= e($sek) ?> · Sistem PPDB Online</div>
</footer>
</body>
</html>
<?php
}

/** Render satu isian. $val nilai saat ini. */
function ppdb_input(array $d, $val, bool $off = false): void
{
    $k = $d['k'];
    $name = $d['n'] ?? $k;
    $id = 'f_' . preg_replace('/\W+/', '_', $name);
    $w = ($d['w'] ?? 1) === 2 ? 'md:col-span-2' : '';
    $dis = $off ? ' disabled' : '';
    echo '<div class="' . $w . '">';
    if ($d['t'] === 'check') {
        echo '<label class="mt-6 inline-flex items-center gap-2 text-sm text-gray-700"><input type="hidden" name="' . e($name) . '" value="0"><input type="checkbox" name="' . e($name) . '" value="1"' . ((string)$val === '1' ? ' checked' : '') . $dis . ' class="rounded border-gray-300 text-green-600 focus:ring-green-600"> ' . e($d['l']) . '</label></div>';
        return;
    }
    echo '<label for="' . e($id) . '" class="mb-1 block text-sm font-semibold text-gray-800">' . e($d['l']) . (!empty($d['req']) ? ' <span class="text-red-500">*</span>' : '') . '</label>';
    $req = !empty($d['req']) ? ' required' : '';
    if ($d['t'] === 'select') {
        echo '<select id="' . e($id) . '" name="' . e($name) . '" class="inp"' . $req . $dis . '><option value="">— pilih —</option>';
        foreach ($d['o'] as $ov => $ol) {
            echo '<option value="' . e($ov) . '"' . ((string)$ov === (string)$val ? ' selected' : '') . '>' . e($ol) . '</option>';
        }
        echo '</select>';
    } elseif ($d['t'] === 'radio') {
        echo '<div class="flex flex-wrap gap-x-5 gap-y-2 pt-1.5">';
        foreach ($d['o'] as $ov => $ol) {
            echo '<label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="' . e($name) . '" value="' . e($ov) . '"' . ((string)$ov === (string)$val ? ' checked' : '') . $req . $dis . ' class="border-gray-300 text-green-600 focus:ring-green-600"> ' . e($ol) . '</label>';
        }
        echo '</div>';
    } else {
        $t = in_array($d['t'], ['text', 'number', 'date', 'email', 'tel'], true) ? $d['t'] : 'text';
        $extra = $t === 'number' ? ' min="0" max="99"' : (isset($d['max']) ? ' maxlength="' . (int)$d['max'] . '"' : '');
        if (!empty($d['digits'])) {
            $extra .= ' inputmode="numeric"';
        }
        echo '<input type="' . $t . '" id="' . e($id) . '" name="' . e($name) . '" value="' . e($val) . '" class="inp"' . $extra . $req . $dis . '>';
    }
    echo '</div>';
}
