<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/web.php';
requireRole(['admin']);

if (!web_siap()) {
    ui_begin('Website Sekolah', 'Pembaruan database diperlukan');
    echo '<div class="rounded-3xl bg-yellow-50 p-6 text-yellow-900">Tabel website belum dibuat. Buka <b>Sistem › Pemeliharaan</b> lalu jalankan pembaruan database.</div>';
    ui_end();
    exit;
}

$hit = [];
foreach (db_all("SELECT jenis, COUNT(*) n, SUM(status = 'terbit') t FROM web_item GROUP BY jenis") as $r) {
    $hit[$r['jenis']] = $r;
}
$baru = (int)db_val('SELECT COUNT(*) FROM web_pesan WHERE dibaca = 0');
$st = web_statistik();
$pesan = db_all('SELECT * FROM web_pesan ORDER BY dibuat DESC LIMIT 5');
$populer = db_all("SELECT judul, slug, dilihat FROM web_item WHERE jenis = 'berita' AND status = 'terbit' ORDER BY dilihat DESC LIMIT 5");

ui_begin('Website Sekolah', 'Kelola isi website publik ' . web_nama(), ui_btn('Lihat Website', web_url(), 'secondary', 'fa-arrow-up-right-from-square') . ui_btn('Tulis Berita', 'konten_edit.php?jenis=berita', 'primary', 'fa-plus'));
if ((string)web_s('web_halaman_depan') !== '1') {
    echo '<div class="mb-6 rounded-2xl bg-yellow-50 p-4 text-sm text-yellow-900"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Website belum dijadikan halaman depan domain; pengunjung langsung melihat halaman login. Ubah di <a class="font-bold underline" href="pengaturan.php">Pengaturan Website</a>.</div>';
}
echo '<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">';
echo ui_stat('Murid aktif', $st['murid'], 'fa-children', 'green', BASE_PATH . '/pages/siakad/siswa.php');
echo ui_stat('Guru aktif', $st['guru'], 'fa-chalkboard-user', 'blue', BASE_PATH . '/pages/guru.php');
echo ui_stat('Pesan baru', $baru, 'fa-envelope', $baru ? 'orange' : 'gray', 'pesan.php');
echo ui_stat('Rombel', $st['rombel'], 'fa-school', 'purple');
echo '</div>';
echo '<p class="mb-6 -mt-3 text-xs text-gray-500"><i class="fa-solid fa-rotate mr-1"></i>Jumlah murid dan guru di website otomatis mengikuti data SIAKAD; tidak perlu diinput ulang.</p>';

echo '<div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">';
foreach (WEB_JENIS as $k => $j) {
    $n = (int)($hit[$k]['n'] ?? 0);
    $t = (int)($hit[$k]['t'] ?? 0);
    echo '<a href="konten.php?jenis=' . e($k) . '" class="block rounded-3xl bg-white p-4 shadow-[0_1px_0_#E9E5DB] transition hover:shadow-md"><div class="flex items-center justify-between"><span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-green-100 text-green-600"><i class="fa-solid ' . e($j['ikon']) . '"></i></span><span class="text-2xl font-extrabold">' . $n . '</span></div><div class="mt-3 font-bold">' . e($j['label']) . '</div><div class="text-xs text-gray-500">' . $t . ' tayang · ' . ($n - $t) . ' draf</div></a>';
}
echo '</div>';

echo '<div class="grid gap-6 lg:grid-cols-2">';
ui_card_open('Pesan terbaru dari pengunjung');
if (!$pesan) {
    echo '<p class="py-4 text-center text-sm text-gray-500">Belum ada pesan.</p>';
}
foreach ($pesan as $p) {
    echo '<div class="border-b border-gray-100 py-3 last:border-0"><div class="flex items-center justify-between gap-2"><span class="font-bold">' . e($p['nama']) . ($p['dibaca'] ? '' : ' ' . ui_badge('baru', 'orange')) . '</span><span class="text-xs text-gray-500">' . e(tgl_indo(substr($p['dibuat'], 0, 10))) . '</span></div><div class="text-sm text-gray-600">' . e(web_ringkas((string)$p['pesan'], 110)) . '</div></div>';
}
echo '<div class="mt-3">' . ui_btn('Buka kotak pesan', 'pesan.php', 'secondary', 'fa-inbox') . '</div>';
ui_card_close();
ui_card_open('Berita paling banyak dibaca');
if (!$populer) {
    echo '<p class="py-4 text-center text-sm text-gray-500">Belum ada berita.</p>';
}
foreach ($populer as $b) {
    echo '<a target="_blank" href="' . e(web_url('baca.php?j=berita&s=' . $b['slug'])) . '" class="flex items-center justify-between gap-3 border-b border-gray-100 py-3 last:border-0 hover:text-green-700"><span class="font-semibold">' . e($b['judul']) . '</span><span class="shrink-0 text-xs text-gray-500">' . (int)$b['dilihat'] . 'x dibaca</span></a>';
}
ui_card_close();
echo '</div>';
ui_end();
