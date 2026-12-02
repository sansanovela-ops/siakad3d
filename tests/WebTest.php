<?php
/** Uji fungsi murni website sekolah (tanpa DB): php tests/WebTest.php */
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/web.php';
$gagal = 0;
$cek = function (bool $ok, string $nama) use (&$gagal) {
    echo ($ok ? 'OK   ' : 'GAGAL') . " $nama\n";
    $gagal += $ok ? 0 : 1;
};
$cek(web_slug('Juara Lomba Cerdas Cermat!! 2026') === 'juara-lomba-cerdas-cermat-2026', 'slug dari judul');
$cek(web_slug('   ') === 'info', 'slug kosong memakai cadangan');
$cek(web_romawi(7) === 'VII' && web_romawi(8) === 'VIII' && web_romawi(9) === 'IX', 'angka romawi tingkat');
$cek(web_url_aman('javascript:alert(1)') === '', 'URL javascript ditolak');
$cek(web_url_aman('data:text/html,x') === '', 'URL data ditolak');
$cek(web_url_aman('https://yayasandarussalam.com/') === 'https://yayasandarussalam.com/', 'URL https diterima');
$cek(web_url_aman('https://a.id/"onmouseover="x') === '', 'URL dengan tanda kutip ditolak');
$cek(web_baris("a\n\n  b  \n") === ['a', 'b'], 'baris kosong dibuang');
$h = web_isi("Halo <b>x</b>\n\n## Judul\n\n- a\n- b");
$cek(!str_contains($h, '<b>') && str_contains($h, '&lt;b&gt;'), 'isi: tag HTML di-escape');
$cek(str_contains($h, '<h3>Judul</h3>') && str_contains($h, '<ul><li>a</li><li>b</li></ul>'), 'isi: subjudul dan daftar');
$cek(str_contains(web_isi('<script>alert(1)</script>'), '<script>') === false, 'isi: script tidak lolos');
$cek(mb_strlen(web_ringkas(str_repeat('kata ', 100), 50)) <= 55, 'ringkasan dipotong');
$cek(web_ringkas_blok("Paragraf satu.\n\n" . str_repeat('x', 50) . "\n\nParagraf tiga.", 40) === 'Paragraf satu.', 'ringkas blok berhenti di batas paragraf');
$cek(web_ringkas_blok(str_repeat('y', 900), 100) === str_repeat('y', 900), 'ringkas blok tidak memotong paragraf pertama');
$cek(count(WEB_JENIS) === 8 && isset(WEB_JENIS['berita']['f']), 'konfigurasi jenis konten');
exit($gagal ? 1 : 0);
