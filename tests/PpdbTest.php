<?php
/** Uji logika PPDB yang murni (tanpa DB): php tests/PpdbTest.php */
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/ppdb.php';
$gagal = 0;
$cek = function (bool $ok, string $nama) use (&$gagal) {
    echo ($ok ? 'OK   ' : 'GAGAL') . " $nama\n";
    $gagal += $ok ? 0 : 1;
};
$cek(ppdb_bersih(['t' => 'text', 'digits' => 1, 'max' => 20], ' 0123-456 789 ') === '0123456789', 'NIK/NISN hanya angka');
$cek(ppdb_bersih(['t' => 'text', 'max' => 5], 'abcdefghij') === 'abcde', 'dipotong sesuai batas');
$cek(ppdb_bersih(['t' => 'date'], '2014-13-45') === null, 'tanggal tidak valid ditolak');
$cek(ppdb_bersih(['t' => 'date'], '2014-05-12') === '2014-05-12', 'tanggal valid');
$cek(ppdb_bersih(['t' => 'select', 'o' => ['WNI' => 'WNI']], 'XXX') === null, 'pilihan di luar daftar ditolak');
$cek(ppdb_bersih(['t' => 'email'], 'bukan-email') === null && ppdb_bersih(['t' => 'email'], 'a@b.id') === 'a@b.id', 'email');
$cek(ppdb_bersih(['t' => 'check'], '1') === '1' && ppdb_bersih(['t' => 'check'], '') === '0', 'kotak centang');
$cek(ppdb_bersih(['t' => 'number'], '500') === '99' && ppdb_bersih(['t' => 'number'], 'x') === null, 'angka dibatasi');
$cek(ppdb_rp(150000) === 'Rp 150.000', 'format rupiah');
$cek(count(PPDB_TAB) === 6 && isset(PPDB_DOK['kk']) && count(PPDB_MAPEL) > 0, 'konstanta tab/dokumen/mapel');
exit($gagal ? 1 : 0);
