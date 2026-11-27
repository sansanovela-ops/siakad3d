<?php
/**
 * PayrollEngine — perhitungan gaji MURNI (tanpa database), sehingga mudah diuji dan
 * satu-satunya sumber rumus. Dipakai oleh proses gaji, pratinjau, dan API.
 *
 * Perilaku bawaan sengaja identik dengan program lama (lihat tests/PayrollEngineTest.php):
 *  - gaji pokok = gaji awal jabatan + masa kerja (tahun penuh) x kenaikan per tahun
 *  - BPJS & infak = persen x gaji pokok; tunjangan anak maks. 2 anak
 *  - potongan terlambat bertingkat; tunjangan kehadiran tetap
 * Fitur baru (potongan alfa, tunjangan kehadiran bersyarat, komponen & penyesuaian) default MATI
 * atau netral sampai diaktifkan di Pengaturan.
 */
final class PayrollEngine
{
    public const TIER_DEFAULT = [
        ['min' => 1, 'max' => 3, 'tipe' => 'per_kali', 'nilai' => 5000],
        ['min' => 4, 'max' => 4, 'tipe' => 'tetap', 'nilai' => 20000],
        ['min' => 5, 'max' => 5, 'tipe' => 'tetap', 'nilai' => 25000],
        ['min' => 6, 'max' => 999, 'tipe' => 'tetap', 'nilai' => 100000],
    ];

    private static function r($v): float
    {
        return (float)round((float)$v, 0, PHP_ROUND_HALF_UP);
    }

    public static function potonganTerlambat(int $n, array $tiers): float
    {
        if ($n <= 0 || !$tiers) {
            return 0.0;
        }
        $pick = null;
        foreach ($tiers as $t) {
            if ($n >= (int)$t['min'] && $n <= (int)$t['max']) {
                $pick = $t;
                break;
            }
        }
        $pick = $pick ?? end($tiers); // melebihi semua batas -> tingkat tertinggi
        return self::r($pick['tipe'] === 'per_kali' ? $n * (float)$pick['nilai'] : (float)$pick['nilai']);
    }

    public static function tunjanganKehadiran(float $nominal, string $mode, int $alfa, int $hariKerja): float
    {
        switch ($mode) {
            case 'penuh_jika_tanpa_alfa':
                return $alfa > 0 ? 0.0 : self::r($nominal);
            case 'proporsional':
                if ($hariKerja <= 0) {
                    return self::r($nominal);
                }
                return self::r($nominal * max(0, $hariKerja - $alfa) / $hariKerja);
            default: // 'tetap' (perilaku lama)
                return self::r($nominal);
        }
    }

    public static function potonganAlfa(float $gajiPokok, string $mode, float $nominal, int $alfa, int $hariKerja): float
    {
        if ($alfa <= 0) {
            return 0.0;
        }
        switch ($mode) {
            case 'tetap':
                return self::r($alfa * $nominal);
            case 'proporsional':
                return $hariKerja > 0 ? self::r($alfa * ($gajiPokok / $hariKerja)) : 0.0;
            default:
                return 0.0;
        }
    }

    /**
     * @param array $in lihat nilai bawaan di bawah
     */
    public static function hitung(array $in): array
    {
        $in += [
            'masa_kerja' => 0, 'gaji_awal' => 0, 'kenaikan_pertahun' => 0, 'kenaikan_default' => 50000,
            'tunj_beras' => 0, 'tunj_kehadiran' => 100000, 'tunj_suami_istri' => 0, 'tunj_anak_per_anak' => 0,
            'status_kawin' => '', 'jml_anak' => 0, 'maks_anak' => 2,
            'terlambat' => 0, 'alfa' => 0, 'hari_kerja' => 0,
            'persen_bpjs' => 2.0, 'persen_infak' => 2.0,
            'mode_tunj_kehadiran' => 'tetap', 'mode_potongan_alfa' => 'nonaktif', 'potongan_alfa_nominal' => 0,
            'tier_terlambat' => self::TIER_DEFAULT,
            'komponen' => [], 'jtm' => 0, 'penyesuaian' => [], 'pph21' => 0,
        ];

        $kenaikan = (float)$in['kenaikan_pertahun'] > 0 ? (float)$in['kenaikan_pertahun'] : (float)$in['kenaikan_default'];
        $masa = max(0, (int)$in['masa_kerja']);
        $pokok = self::r((float)$in['gaji_awal'] + $masa * $kenaikan);

        $beras = self::r($in['tunj_beras']);
        $hadir = self::tunjanganKehadiran((float)$in['tunj_kehadiran'], (string)$in['mode_tunj_kehadiran'], (int)$in['alfa'], (int)$in['hari_kerja']);
        $menikah = in_array(strtolower(trim((string)$in['status_kawin'])), ['kawin', 'menikah'], true);
        $pasangan = $menikah ? self::r($in['tunj_suami_istri']) : 0.0;
        $anakDihitung = min(max(0, (int)$in['jml_anak']), max(0, (int)$in['maks_anak']));
        $anak = self::r($anakDihitung * (float)$in['tunj_anak_per_anak']);

        $bpjs = self::r($pokok * ((float)$in['persen_bpjs'] / 100));
        $infak = self::r($pokok * ((float)$in['persen_infak'] / 100));
        $terlambat = self::potonganTerlambat((int)$in['terlambat'], (array)$in['tier_terlambat']);
        $alfa = self::potonganAlfa($pokok, (string)$in['mode_potongan_alfa'], (float)$in['potongan_alfa_nominal'], (int)$in['alfa'], (int)$in['hari_kerja']);

        $detail = [];
        $add = function (string $kode, string $nama, string $jenis, float $nominal, string $ket = '', int $urut = 100) use (&$detail) {
            $detail[] = ['kode' => $kode, 'nama' => $nama, 'jenis' => $jenis, 'nominal' => $nominal, 'keterangan' => $ket, 'urutan' => $urut];
        };

        $add('GAJI_POKOK', 'Gaji Pokok', 'Pendapatan', $pokok, "Gaji awal jabatan + masa kerja $masa th", 1);
        if ($beras > 0) $add('TUNJ_BERAS', 'Tunjangan Beras', 'Pendapatan', $beras, '', 2);
        if ($hadir > 0) $add('TUNJ_KEHADIRAN', 'Tunjangan Kehadiran', 'Pendapatan', $hadir, $in['mode_tunj_kehadiran'] === 'tetap' ? '' : 'Bersyarat kehadiran', 3);
        if ($pasangan > 0) $add('TUNJ_PASANGAN', 'Tunjangan Suami/Istri', 'Pendapatan', $pasangan, '', 4);
        if ($anak > 0) $add('TUNJ_ANAK', 'Tunjangan Anak', 'Pendapatan', $anak, "$anakDihitung anak", 5);

        $pendLain = 0.0;
        $potLain = 0.0;
        foreach ((array)$in['komponen'] as $k) {
            $metode = $k['metode'] ?? 'Tetap';
            $nilai = (float)($k['nilai'] ?? 0);
            if ($metode === 'Persen_Pokok') {
                $nom = self::r($pokok * $nilai / 100);
                $ket = rtrim(rtrim(number_format($nilai, 2, '.', ''), '0'), '.') . '% gaji pokok';
            } elseif ($metode === 'Per_JTM') {
                $nom = self::r($nilai * (float)$in['jtm']);
                $ket = (float)$in['jtm'] . ' JTM';
            } else {
                $nom = self::r($nilai);
                $ket = '';
            }
            if ($nom == 0.0) continue;
            if (($k['jenis'] ?? 'Pendapatan') === 'Potongan') {
                $potLain += $nom;
                $add($k['kode'] ?? 'POT', $k['nama'] ?? 'Potongan', 'Potongan', $nom, $ket, 50);
            } else {
                $pendLain += $nom;
                $add($k['kode'] ?? 'PEND', $k['nama'] ?? 'Pendapatan', 'Pendapatan', $nom, $ket, 10);
            }
        }
        foreach ((array)$in['penyesuaian'] as $p) {
            $nom = self::r($p['nominal'] ?? 0);
            if ($nom == 0.0) continue;
            if (($p['jenis'] ?? 'Pendapatan') === 'Potongan') {
                $potLain += $nom;
                $add('ADJ', $p['nama'] ?? 'Penyesuaian', 'Potongan', $nom, $p['catatan'] ?? '', 60);
            } else {
                $pendLain += $nom;
                $add('ADJ', $p['nama'] ?? 'Penyesuaian', 'Pendapatan', $nom, $p['catatan'] ?? '', 20);
            }
        }

        $pph = self::r($in['pph21']);
        if ($bpjs > 0) $add('BPJS', 'Potongan BPJS', 'Potongan', $bpjs, $in['persen_bpjs'] . '% gaji pokok', 40);
        if ($infak > 0) $add('INFAK', 'Infak', 'Potongan', $infak, $in['persen_infak'] . '% gaji pokok', 41);
        if ($terlambat > 0) $add('TERLAMBAT', 'Potongan Keterlambatan', 'Potongan', $terlambat, (int)$in['terlambat'] . 'x terlambat', 42);
        if ($alfa > 0) $add('ALFA', 'Potongan Tidak Hadir (Alfa)', 'Potongan', $alfa, (int)$in['alfa'] . ' hari alfa', 43);
        if ($pph > 0) $add('PPH21', 'PPh Pasal 21', 'Potongan', $pph, '', 70);

        usort($detail, fn($a, $b) => [$a['jenis'] === 'Potongan' ? 1 : 0, $a['urutan']] <=> [$b['jenis'] === 'Potongan' ? 1 : 0, $b['urutan']]);

        $kotor = $pokok + $beras + $hadir + $pasangan + $anak + $pendLain;
        $totalPot = $bpjs + $infak + $terlambat + $alfa + $potLain + $pph;
        $bersih = $kotor - $totalPot;

        $warn = [];
        if ($bersih < 0) $warn[] = 'Total potongan melebihi pendapatan (gaji bersih negatif). Periksa potongan/penyesuaian.';
        if ($pokok <= 0) $warn[] = 'Gaji pokok 0: gaji awal jabatan belum diisi.';

        return [
            'masa_kerja' => $masa,
            'gaji_pokok' => $pokok,
            'tunjangan_beras' => $beras,
            'tunjangan_kehadiran' => $hadir,
            'tunjangan_suami_istri' => $pasangan,
            'tunjangan_anak' => $anak,
            'pendapatan_lain' => $pendLain,
            'potongan_bpjs' => $bpjs,
            'infak' => $infak,
            'potongan_terlambat' => $terlambat,
            'potongan_alfa' => $alfa,
            'potongan_lain' => $potLain,
            'pph21' => $pph,
            'potongan_bpjs_persen' => (float)$in['persen_bpjs'],
            'infak_persen' => (float)$in['persen_infak'],
            'gaji_kotor' => $kotor,
            'total_potongan' => $totalPot,
            'gaji_bersih' => $bersih,
            'detail' => $detail,
            'peringatan' => $warn,
        ];
    }
}
