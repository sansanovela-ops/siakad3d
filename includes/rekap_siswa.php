<?php
/** Rekap presensi siswa (harian / mingguan) dan rekap mutasi: data untuk tampilan layar dan unduhan Excel. */

const REKAP_STATUS = ['Hadir', 'Sakit', 'Izin', 'Alfa'];

/** Awal (Senin) dan akhir (Minggu) pekan yang memuat tanggal $tgl. */
function rekap_pekan(string $tgl): array
{
    $n = (int)date('N', strtotime($tgl));
    return [date('Y-m-d', strtotime($tgl . ' -' . ($n - 1) . ' days')), date('Y-m-d', strtotime($tgl . ' +' . (7 - $n) . ' days'))];
}

/**
 * Rekap presensi siswa pada rentang tanggal untuk kelas-kelas tertentu.
 * Mengembalikan ['hari' => [tgl => label|null(libur)], 'kelas' => [id => nama], 'siswa' => [baris...], 'ringkas' => [baris...]].
 * Setiap baris siswa: kelas, id_kelas, no, nis, nama, per (tgl => [status, jam, ket]), jumlah per status, tercatat, pct.
 */
function rekap_presensi_siswa(string $awal, string $akhir, array $idKelas, bool $semuaHari = false): array
{
    $libur = libur_map($awal, $akhir);
    $iso = hari_kerja_iso();
    $hari = [];
    for ($d = new DateTime($awal), $e = new DateTime($akhir); $d <= $e; $d->modify('+1 day')) {
        $t = $d->format('Y-m-d');
        if ($semuaHari || in_array((int)$d->format('N'), $iso, true)) {
            $hari[$t] = $semuaHari ? null : ($libur[$t] ?? null);
        }
    }
    $out = ['hari' => $hari, 'kelas' => [], 'siswa' => [], 'ringkas' => []];
    if (!$idKelas) {
        return $out;
    }
    $in = implode(',', array_fill(0, count($idKelas), '?'));
    $kelas = db_all("SELECT id_kelas, nama_kelas FROM kelas WHERE id_kelas IN ($in) ORDER BY tingkat, nama_kelas", $idKelas);
    $ada = [];
    $ids = [];
    $anggota = [];
    foreach ($kelas as $k) {
        $out['kelas'][(int)$k['id_kelas']] = $k['nama_kelas'];
        foreach (siswa_kelas((int)$k['id_kelas']) as $i => $s) {
            $anggota[] = [$k, $s, $i];
            $ids[] = (int)$s['id_siswa'];
        }
    }
    if ($ids) {
        $inS = implode(',', array_fill(0, count($ids), '?'));
        foreach (db_all("SELECT id_siswa, tanggal, status, jam_masuk, keterangan FROM presensi_siswa WHERE id_siswa IN ($inS) AND tanggal BETWEEN ? AND ?", [...$ids, $awal, $akhir]) as $r) {
            $ada[$r['id_siswa']][$r['tanggal']] = [$r['status'], $r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) : '', (string)$r['keterangan']];
        }
    }
    $rk = [];
    foreach ($anggota as [$k, $s, $i]) {
        $row = ['id_kelas' => (int)$k['id_kelas'], 'kelas' => $k['nama_kelas'], 'no' => $s['no_absen'] ?: $i + 1, 'nis' => (string)$s['nis'], 'nama' => $s['nama_siswa'], 'jk' => $s['jenis_kelamin'],
            'per' => [], 'Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Alfa' => 0, 'tercatat' => 0];
        foreach ($hari as $t => $lb) {
            $c = $ada[$s['id_siswa']][$t] ?? null;
            $row['per'][$t] = $c;
            if ($c) {
                $row[$c[0]]++;
                $row['tercatat']++;
            }
        }
        $row['pct'] = $row['tercatat'] > 0 ? round($row['Hadir'] / $row['tercatat'] * 100, 1) : null;
        $out['siswa'][] = $row;
        $rk[$k['id_kelas']] ??= ['kelas' => $k['nama_kelas'], 'siswa' => 0, 'Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Alfa' => 0, 'tercatat' => 0, 'belum' => 0];
        $rk[$k['id_kelas']]['siswa']++;
        foreach (REKAP_STATUS as $st) {
            $rk[$k['id_kelas']][$st] += $row[$st];
        }
        $rk[$k['id_kelas']]['tercatat'] += $row['tercatat'];
        $rk[$k['id_kelas']]['belum'] += max(0, count(array_filter($hari, fn($lb) => $lb === null)) - $row['tercatat']);
    }
    foreach ($kelas as $k) {
        if (!isset($rk[$k['id_kelas']])) {
            $rk[$k['id_kelas']] = ['kelas' => $k['nama_kelas'], 'siswa' => 0, 'Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Alfa' => 0, 'tercatat' => 0, 'belum' => 0];
        }
        $r = &$rk[$k['id_kelas']];
        $r['pct'] = $r['tercatat'] > 0 ? round($r['Hadir'] / $r['tercatat'] * 100, 1) : null;
        unset($r);
        $out['ringkas'][] = $rk[$k['id_kelas']];
    }
    return $out;
}

/** Sheet Excel untuk rekap harian (1 tanggal): Ringkasan per kelas + Detail per siswa. */
function rekap_sheet_harian(array $d, string $tgl): array
{
    $ringkas = [];
    foreach ($d['ringkas'] as $r) {
        $ringkas[] = [$r['kelas'], $r['siswa'], $r['Hadir'], $r['Sakit'], $r['Izin'], $r['Alfa'], $r['belum'], $r['pct'] === null ? '-' : $r['pct'] . '%'];
    }
    $detail = [];
    foreach ($d['siswa'] as $r) {
        $c = $r['per'][$tgl] ?? null;
        $detail[] = [$r['kelas'], (int)$r['no'], $r['nis'], $r['nama'], $r['jk'], $c[0] ?? 'Belum diisi', $c[1] ?? '', $c[2] ?? ''];
    }
    return [
        ['name' => 'Ringkasan ' . $tgl, 'header' => ['Kelas', 'Jumlah siswa', 'Hadir', 'Sakit', 'Izin', 'Alfa', 'Belum diisi', '% Hadir'], 'rows' => $ringkas],
        ['name' => 'Detail Siswa', 'header' => ['Kelas', 'No', 'NIS', 'Nama', 'L/P', 'Status', 'Jam masuk', 'Keterangan'], 'rows' => $detail, 'widths' => [9, 6, 12, 28, 6, 13, 11, 30]],
    ];
}

/** Sheet Excel untuk rekap mingguan: Ringkasan per kelas + Matriks per siswa (kode H/S/I/A per hari). */
function rekap_sheet_mingguan(array $d): array
{
    $kode = ['Hadir' => 'H', 'Sakit' => 'S', 'Izin' => 'I', 'Alfa' => 'A'];
    $ringkas = [];
    foreach ($d['ringkas'] as $r) {
        $ringkas[] = [$r['kelas'], $r['siswa'], $r['Hadir'], $r['Sakit'], $r['Izin'], $r['Alfa'], $r['pct'] === null ? '-' : $r['pct'] . '%'];
    }
    $hdr = ['Kelas', 'No', 'NIS', 'Nama'];
    foreach ($d['hari'] as $t => $lb) {
        $hdr[] = rekap_nama_hari($t) . ' ' . date('d/m', strtotime($t));
    }
    array_push($hdr, 'Hadir', 'Sakit', 'Izin', 'Alfa', '% Hadir');
    $mat = [];
    foreach ($d['siswa'] as $r) {
        $row = [$r['kelas'], (int)$r['no'], $r['nis'], $r['nama']];
        foreach ($d['hari'] as $t => $lb) {
            $row[] = $r['per'][$t] ? $kode[$r['per'][$t][0]] : ($lb !== null ? 'Libur' : '-');
        }
        array_push($row, $r['Hadir'], $r['Sakit'], $r['Izin'], $r['Alfa'], $r['pct'] === null ? '-' : $r['pct'] . '%');
        $mat[] = $row;
    }
    $w = [9, 6, 12, 28];
    foreach ($d['hari'] as $_) {
        $w[] = 10;
    }
    return [
        ['name' => 'Ringkasan Minggu', 'header' => ['Kelas', 'Jumlah siswa', 'Hadir', 'Sakit', 'Izin', 'Alfa', '% Hadir'], 'rows' => $ringkas],
        ['name' => 'Detail Per Siswa', 'header' => $hdr, 'rows' => $mat, 'widths' => $w],
        ['name' => 'Keterangan', 'header' => ['Kode', 'Arti'], 'rows' => [['H', 'Hadir'], ['S', 'Sakit'], ['I', 'Izin'], ['A', 'Alfa'], ['-', 'Belum diisi'], ['Libur', 'Hari libur (kalender akademik)']]],
    ];
}

function rekap_nama_hari(string $tgl): string
{
    return ['', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'][(int)date('N', strtotime($tgl))];
}

/** Rekap mutasi siswa. $f: dari, sampai, jenis. Mengembalikan baris detail dan ringkasan per jenis. */
function rekap_mutasi(array $f, int $batas = 20000): array
{
    $where = '1=1';
    $p = [(int)(ta_aktif()['id_ta'] ?? 0)];
    if (!empty($f['dari'])) {
        $where .= ' AND m.tanggal >= ?';
        $p[] = $f['dari'];
    }
    if (!empty($f['sampai'])) {
        $where .= ' AND m.tanggal <= ?';
        $p[] = $f['sampai'];
    }
    if (!empty($f['jenis'])) {
        $where .= ' AND m.jenis = ?';
        $p[] = $f['jenis'];
    }
    $rows = db_all("SELECT m.*, s.nama_siswa, s.nis, s.jenis_kelamin, k.nama_kelas FROM mutasi_siswa m JOIN siswa s ON s.id_siswa = m.id_siswa
        LEFT JOIN siswa_kelas sk ON sk.id_siswa = s.id_siswa AND sk.id_ta = ? LEFT JOIN kelas k ON k.id_kelas = sk.id_kelas WHERE $where ORDER BY m.tanggal DESC, m.id DESC LIMIT " . (int)$batas, $p);
    $jml = ['Masuk' => 0, 'Pindah' => 0, 'Keluar' => 0, 'Lulus' => 0];
    foreach ($rows as $r) {
        $jml[$r['jenis']]++;
    }
    return ['rows' => $rows, 'jumlah' => $jml];
}

function rekap_sheet_mutasi(array $h, array $f): array
{
    $rows = [];
    foreach ($h['rows'] as $i => $r) {
        $rows[] = [$i + 1, $r['tanggal'], $r['nis'] === null ? '' : (string)$r['nis'], $r['nama_siswa'], $r['jenis_kelamin'], (string)($r['nama_kelas'] ?? ''), $r['jenis'], (string)$r['sekolah_asal_tujuan'], (string)$r['alasan'], (string)$r['no_surat']];
    }
    $ring = [];
    foreach ($h['jumlah'] as $j => $n) {
        $ring[] = [$j, $n];
    }
    $ring[] = ['Total', array_sum($h['jumlah'])];
    $ring[] = ['Periode', ($f['dari'] ?: 'awal') . ' s/d ' . ($f['sampai'] ?: 'sekarang')];
    return [
        ['name' => 'Mutasi Siswa', 'header' => ['No', 'Tanggal', 'NIS', 'Nama', 'L/P', 'Kelas', 'Jenis', 'Asal / tujuan', 'Alasan', 'No. surat'], 'rows' => $rows, 'widths' => [5, 12, 12, 28, 6, 9, 9, 28, 28, 16]],
        ['name' => 'Ringkasan', 'header' => ['Jenis mutasi', 'Jumlah'], 'rows' => $ring, 'widths' => [18, 28]],
    ];
}
