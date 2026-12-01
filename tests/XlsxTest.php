<?php
/** Uji pembuat/pembaca .xlsx: php tests/XlsxTest.php */
require_once dirname(__DIR__) . '/includes/xlsx.php';
if (!xlsx_tersedia()) {
    echo "SKIP: ext-zip tidak tersedia\n";
    exit(0);
}
$p = tempnam(sys_get_temp_dir(), 'xt');
$data = [['name' => 'Data', 'header' => ['nis', 'nisn', 'nama'], 'rows' => [['26010', '0030345224', 'A & <B> "C"'], ['26011', '081300000001', 'Zahra'], ['1', '2', 3.5]]]];
$ok = xlsx_tulis($p, $data);
$r = xlsx_baca($p);
@unlink($p);
$gagal = 0;
$cek = function (bool $ok, string $nama) use (&$gagal) {
    echo ($ok ? 'OK   ' : 'GAGAL') . " $nama\n";
    $gagal += $ok ? 0 : 1;
};
$cek($ok && $r !== null && count($r) === 4, 'jumlah baris');
$cek(($r[1][1] ?? '') === '0030345224', 'angka nol di depan terjaga');
$cek(($r[1][2] ?? '') === 'A & <B> "C"', 'karakter khusus XML');
$cek(($r[3][2] ?? '') === '3.5', 'angka desimal');
$cek(xlsx_kol(0) === 'A' && xlsx_kol(25) === 'Z' && xlsx_kol(26) === 'AA', 'huruf kolom');
exit($gagal ? 1 : 0);
