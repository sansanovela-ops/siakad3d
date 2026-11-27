<?php
/** Uji PayrollEngine (CLI): php tests/PayrollEngineTest.php */
require __DIR__ . '/../includes/payroll_engine.php';
// Fungsi legacy untuk uji paritas (diambil langsung dari functions.php tanpa memulai sesi/DB)
$src = file_get_contents(__DIR__ . '/../includes/functions.php');
foreach (['calculate_potongan', 'calculate_potongan_terlambat', 'calculate_tunjangan_kehadiran', 'calculate_tunjangan_anak'] as $fn) {
    if (!function_exists($fn) && preg_match('/function ' . $fn . '\(.*?\n}\n/s', $src, $m)) {
        eval($m[0]);
    }
}

$pass = $fail = 0;
function ok(bool $c, string $msg): void
{
    global $pass, $fail;
    if ($c) { $pass++; } else { $fail++; echo "GAGAL: $msg\n"; }
}
function eq($a, $b, string $msg): void
{
    ok((float)$a === (float)$b, "$msg (dapat " . json_encode($a) . ", harap " . json_encode($b) . ")");
}

// 1. Paritas potongan terlambat dengan fungsi lama untuk 0..20
foreach (range(0, 20) as $n) {
    eq(PayrollEngine::potonganTerlambat($n, PayrollEngine::TIER_DEFAULT), calculate_potongan_terlambat($n), "terlambat $n");
}
// 2. Paritas BPJS & infak, tunjangan anak
foreach ([1500000, 2345678, 3000000] as $gp) {
    $o = PayrollEngine::hitung(['gaji_awal' => $gp]);
    $l = calculate_potongan($gp);
    eq($o['potongan_bpjs'], round($l['potongan_bpjs']), "bpjs $gp");
    eq($o['infak'], round($l['infak']), "infak $gp");
}
foreach ([0, 1, 2, 3, 5] as $a) {
    $o = PayrollEngine::hitung(['gaji_awal' => 1000000, 'jml_anak' => $a, 'tunj_anak_per_anak' => 100000]);
    eq($o['tunjangan_anak'], calculate_tunjangan_anak($a), "anak $a");
}
// 3. Gaji pokok = gaji awal + masa kerja x kenaikan (fallback default bila 0)
eq(PayrollEngine::hitung(['gaji_awal' => 2000000, 'masa_kerja' => 3, 'kenaikan_pertahun' => 100000])['gaji_pokok'], 2300000, 'pokok dengan kenaikan jabatan');
eq(PayrollEngine::hitung(['gaji_awal' => 2000000, 'masa_kerja' => 3, 'kenaikan_pertahun' => 0, 'kenaikan_default' => 50000])['gaji_pokok'], 2150000, 'pokok kenaikan default');
// 4. Tunjangan pasangan hanya bila menikah
eq(PayrollEngine::hitung(['gaji_awal' => 1e6, 'status_kawin' => 'Belum Kawin', 'tunj_suami_istri' => 200000])['tunjangan_suami_istri'], 0, 'pasangan lajang');
eq(PayrollEngine::hitung(['gaji_awal' => 1e6, 'status_kawin' => 'Kawin', 'tunj_suami_istri' => 200000])['tunjangan_suami_istri'], 200000, 'pasangan kawin');
// 5. Mode tunjangan kehadiran
eq(PayrollEngine::tunjanganKehadiran(100000, 'tetap', 5, 20), 100000, 'hadir tetap');
eq(PayrollEngine::tunjanganKehadiran(100000, 'penuh_jika_tanpa_alfa', 1, 20), 0, 'hadir bersyarat ada alfa');
eq(PayrollEngine::tunjanganKehadiran(100000, 'penuh_jika_tanpa_alfa', 0, 20), 100000, 'hadir bersyarat tanpa alfa');
eq(PayrollEngine::tunjanganKehadiran(100000, 'proporsional', 5, 20), 75000, 'hadir proporsional');
eq(PayrollEngine::tunjanganKehadiran(100000, 'proporsional', 30, 20), 0, 'hadir proporsional tak negatif');
// 6. Potongan alfa
eq(PayrollEngine::potonganAlfa(2000000, 'nonaktif', 0, 3, 20), 0, 'alfa nonaktif');
eq(PayrollEngine::potonganAlfa(2000000, 'tetap', 50000, 3, 20), 150000, 'alfa tetap');
eq(PayrollEngine::potonganAlfa(2000000, 'proporsional', 0, 2, 20), 200000, 'alfa proporsional');
// 7. Komponen & penyesuaian
$o = PayrollEngine::hitung([
    'gaji_awal' => 2000000, 'jtm' => 10,
    'komponen' => [
        ['kode' => 'TJM', 'nama' => 'Tunjangan Mengajar', 'jenis' => 'Pendapatan', 'metode' => 'Per_JTM', 'nilai' => 15000],
        ['kode' => 'TJA', 'nama' => 'Tunj. Jabatan', 'jenis' => 'Pendapatan', 'metode' => 'Persen_Pokok', 'nilai' => 10],
        ['kode' => 'KOP', 'nama' => 'Koperasi', 'jenis' => 'Potongan', 'metode' => 'Tetap', 'nilai' => 50000],
    ],
    'penyesuaian' => [['nama' => 'Bonus', 'jenis' => 'Pendapatan', 'nominal' => 100000], ['nama' => 'Kasbon', 'jenis' => 'Potongan', 'nominal' => 25000]],
]);
eq($o['pendapatan_lain'], 150000 + 200000 + 100000, 'pendapatan lain');
eq($o['potongan_lain'], 50000 + 25000, 'potongan lain');
// 8. Konsistensi total terhadap detail
$sumP = $sumD = 0;
foreach ($o['detail'] as $d) { if ($d['jenis'] === 'Pendapatan') $sumP += $d['nominal']; else $sumD += $d['nominal']; }
eq($sumP, $o['gaji_kotor'], 'detail pendapatan = kotor');
eq($sumD, $o['total_potongan'], 'detail potongan = total potongan');
eq($o['gaji_bersih'], $o['gaji_kotor'] - $o['total_potongan'], 'bersih = kotor - potongan');
// 9. Peringatan gaji negatif / pokok nol
ok(count(PayrollEngine::hitung(['gaji_awal' => 0])['peringatan']) >= 1, 'peringatan pokok 0');
ok(count(PayrollEngine::hitung(['gaji_awal' => 100000, 'penyesuaian' => [['nama' => 'X', 'jenis' => 'Potongan', 'nominal' => 500000]]])['peringatan']) >= 1, 'peringatan negatif');
// 10. Pembulatan
eq(PayrollEngine::hitung(['gaji_awal' => 1234567])['potongan_bpjs'], 24691, 'pembulatan bpjs');

echo "Lulus: $pass, Gagal: $fail\n";
exit($fail ? 1 : 0);
