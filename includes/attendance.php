<?php
/**
 * Kehadiran guru: kalender kerja, presensi harian, rekap bulanan, dan penerapan izin.
 */

const STATUS_PRESENSI = ['Hadir', 'Izin', 'Sakit', 'Cuti', 'Dinas', 'Alfa'];

function hari_kerja_iso(): array
{
    $v = array_filter(array_map('intval', explode(',', (string)setting('hari_kerja', '1,2,3,4,5'))), fn($x) => $x >= 1 && $x <= 7);
    return $v ?: [1, 2, 3, 4, 5];
}

/** Tanggal libur dalam rentang (map 'Y-m-d' => nama). */
function libur_map(string $from, string $to): array
{
    $map = [];
    $rows = db_all(
        'SELECT tgl_mulai, tgl_selesai, nama FROM kalender_akademik WHERE libur = 1 AND tgl_selesai >= ? AND tgl_mulai <= ?',
        [$from, $to]
    );
    foreach ($rows as $r) {
        $d = new DateTime(max($r['tgl_mulai'], $from));
        $end = new DateTime(min($r['tgl_selesai'], $to));
        while ($d <= $end) {
            $map[$d->format('Y-m-d')] = $r['nama'];
            $d->modify('+1 day');
        }
    }
    return $map;
}

/** Daftar tanggal hari kerja efektif dalam rentang (hari kerja mingguan dikurangi libur). */
function hari_kerja_rentang(string $from, string $to): array
{
    $iso = hari_kerja_iso();
    $libur = libur_map($from, $to);
    $out = [];
    $d = new DateTime($from);
    $end = new DateTime($to);
    while ($d <= $end) {
        $s = $d->format('Y-m-d');
        if (in_array((int)$d->format('N'), $iso, true) && !isset($libur[$s])) {
            $out[] = $s;
        }
        $d->modify('+1 day');
    }
    return $out;
}

function hari_kerja_bulan(string $bulan, int $tahun): array
{
    $from = sprintf('%04d-%02d-01', $tahun, (int)$bulan);
    return hari_kerja_rentang($from, date('Y-m-t', strtotime($from)));
}

function is_hari_kerja(string $tanggal): bool
{
    return (bool)hari_kerja_rentang($tanggal, $tanggal);
}

/** Menit keterlambatan untuk jam masuk 'HH:MM[:SS]' (0 jika tepat waktu/dalam toleransi). */
function menit_terlambat(string $jamMasuk): int
{
    $batas = strtotime('1970-01-01 ' . setting('jam_masuk', '07:00')) + 60 * (int)setting('toleransi_menit', 0);
    $masuk = strtotime('1970-01-01 ' . $jamMasuk);
    if ($masuk === false || $batas === false) {
        return 0;
    }
    return max(0, (int)floor(($masuk - $batas) / 60));
}

/** Simpan/ubah presensi satu guru pada satu tanggal. */
function presensi_simpan(string $idGuru, string $tanggal, string $status, ?string $jamMasuk, ?string $jamPulang, string $ket, string $sumber = 'Manual', ?int $idIzin = null, array $geo = []): void
{
    $terlambat = ($status === 'Hadir' && $jamMasuk) ? menit_terlambat($jamMasuk) : 0;
    if ($status !== 'Hadir') {
        $jamMasuk = $jamPulang = null;
    }
    db_exec(
        'INSERT INTO presensi_guru (id_guru, tanggal, status, jam_masuk, jam_pulang, menit_terlambat, keterangan, sumber, id_izin, lat, lng, ip, dicatat_oleh)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE status = VALUES(status), jam_masuk = VALUES(jam_masuk), jam_pulang = VALUES(jam_pulang),
             menit_terlambat = VALUES(menit_terlambat), keterangan = VALUES(keterangan), sumber = VALUES(sumber),
             id_izin = VALUES(id_izin), dicatat_oleh = VALUES(dicatat_oleh)',
        [$idGuru, $tanggal, $status, $jamMasuk ?: null, $jamPulang ?: null, $terlambat, $ket ?: null, $sumber, $idIzin,
            $geo['lat'] ?? null, $geo['lng'] ?? null, $geo['ip'] ?? ($_SERVER['REMOTE_ADDR'] ?? null), current_user_id()]
    );
    if ($status === 'Hadir' && $jamPulang) {
        require_once __DIR__ . '/lacak.php';
        lacak_tutup($idGuru);
    }
}

function rekap_terkunci(string $idGuru, string $bulan, int $tahun): bool
{
    return (bool)db_val(
        "SELECT COUNT(*) FROM penggajian WHERE id_guru = ? AND bulan_penggajian = ? AND tahun_penggajian = ? AND status <> 'Draft'",
        [$idGuru, $bulan, $tahun]
    );
}

/**
 * Hitung ulang rekap_kehadiran bulan ini dari presensi_guru untuk semua guru aktif.
 * Baris rekap dengan sumber 'Manual' ditimpa hanya jika $timpaManual = true.
 * Rekap yang periode gajinya sudah disetujui/dibayar tidak disentuh.
 *
 * @return array{diproses:int, dilewati:array, belum_diisi:int}
 */
function rekap_generate(string $bulan, int $tahun, bool $isiAlfaKosong = false, bool $timpaManual = false): array
{
    $bulan = str_pad((string)(int)$bulan, 2, '0', STR_PAD_LEFT);
    $from = sprintf('%04d-%s-01', $tahun, $bulan);
    $to = date('Y-m-t', strtotime($from));
    $hariKerja = hari_kerja_rentang($from, $to);
    $today = date('Y-m-d');
    $hariLalu = array_values(array_filter($hariKerja, fn($d) => $d <= $today));

    $gurus = db_all("SELECT id_guru, nama_guru FROM guru WHERE status_aktif = 'Aktif' AND tgl_masuk <= ?", [$to]);
    $res = ['diproses' => 0, 'dilewati' => [], 'belum_diisi' => 0];

    foreach ($gurus as $g) {
        $id = $g['id_guru'];
        if (rekap_terkunci($id, $bulan, $tahun)) {
            $res['dilewati'][] = $g['nama_guru'] . ' (gaji sudah disetujui)';
            continue;
        }
        $existing = db_one('SELECT id_kehadiran, sumber FROM rekap_kehadiran WHERE id_guru = ? AND bulan = ? AND tahun = ?', [$id, $bulan, $tahun]);
        if ($existing && $existing['sumber'] === 'Manual' && !$timpaManual) {
            $res['dilewati'][] = $g['nama_guru'] . ' (rekap manual dipertahankan)';
            continue;
        }

        $rows = db_all('SELECT tanggal, status, menit_terlambat FROM presensi_guru WHERE id_guru = ? AND tanggal BETWEEN ? AND ?', [$id, $from, $to]);
        $byDate = [];
        foreach ($rows as $r) {
            $byDate[$r['tanggal']] = $r;
        }
        $kosong = array_values(array_filter($hariLalu, fn($d) => !isset($byDate[$d])));
        if ($isiAlfaKosong) {
            foreach ($kosong as $d) {
                presensi_simpan($id, $d, 'Alfa', null, null, 'Otomatis: tidak ada presensi', 'Manual');
                $byDate[$d] = ['tanggal' => $d, 'status' => 'Alfa', 'menit_terlambat' => 0];
            }
            $kosong = [];
        }

        $c = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Cuti' => 0, 'Dinas' => 0, 'Alfa' => 0];
        $terlambat = 0;
        $menit = 0;
        foreach ($byDate as $r) {
            $c[$r['status']]++;
            if ($r['status'] === 'Hadir' && (int)$r['menit_terlambat'] > 0) {
                $terlambat++;
                $menit += (int)$r['menit_terlambat'];
            }
        }
        $vals = [$c['Hadir'], $terlambat, $c['Alfa'], $c['Izin'], $c['Sakit'], $c['Cuti'], $c['Dinas'], count($hariKerja), $menit, count($kosong)];
        if ($existing) {
            db_exec(
                "UPDATE rekap_kehadiran SET jml_hadir=?, jml_terlambat=?, jml_alfa=?, jml_izin=?, jml_sakit=?, jml_cuti=?, jml_dinas=?,
                        hari_kerja=?, menit_terlambat=?, belum_diisi=?, sumber='Otomatis' WHERE id_kehadiran = ?",
                [...$vals, $existing['id_kehadiran']]
            );
        } else {
            db_exec(
                "INSERT INTO rekap_kehadiran (jml_hadir, jml_terlambat, jml_alfa, jml_izin, jml_sakit, jml_cuti, jml_dinas,
                        hari_kerja, menit_terlambat, belum_diisi, sumber, id_kehadiran, id_guru, bulan, tahun)
                 VALUES (?,?,?,?,?,?,?,?,?,?,'Otomatis',?,?,?,?)",
                [...$vals, new_id('KH', 3), $id, $bulan, $tahun]
            );
        }
        $res['diproses']++;
        $res['belum_diisi'] += count($kosong);
    }
    return $res;
}

/** Terapkan izin yang disetujui menjadi baris presensi pada hari kerja dalam rentang. */
function izin_terapkan(array $izin): int
{
    $map = ['Izin' => 'Izin', 'Sakit' => 'Sakit', 'Cuti' => 'Cuti', 'Dinas' => 'Dinas'];
    $status = $map[$izin['jenis']] ?? 'Izin';
    $n = 0;
    foreach (hari_kerja_rentang($izin['tgl_mulai'], $izin['tgl_selesai']) as $d) {
        $ada = db_one('SELECT id, sumber FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$izin['id_guru'], $d]);
        if ($ada && $ada['sumber'] === 'Mandiri') {
            continue; // guru sudah check-in sendiri pada hari itu: jangan timpa
        }
        presensi_simpan($izin['id_guru'], $d, $status, null, null, 'Pengajuan #' . $izin['id'] . ': ' . mb_strimwidth($izin['alasan'], 0, 80, '…'), 'Izin', (int)$izin['id']);
        $n++;
    }
    return $n;
}

function izin_cabut(int $idIzin): int
{
    return db_exec("DELETE FROM presensi_guru WHERE id_izin = ? AND sumber = 'Izin'", [$idIzin]);
}

function hitung_hari_kerja_izin(string $mulai, string $selesai): int
{
    return count(hari_kerja_rentang($mulai, $selesai));
}

function jarak_meter(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000;
    $p1 = deg2rad($lat1);
    $p2 = deg2rad($lat2);
    $a = sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
}

/**
 * Cek presensi mandiri: fitur aktif, batas IP (opsional), dan lokasi di area sekolah (WAJIB).
 * Presensi di luar radius sekolah selalu ditolak. Mengembalikan pesan error atau null jika diizinkan.
 *
 * @param float|null $jarak diisi jarak (meter) ke titik sekolah bila lokasi tersedia
 */
function presensi_mandiri_cek(?float $lat, ?float $lng, ?float $akurasi = null, ?float &$jarak = null): ?string
{
    if (setting('presensi_mandiri', '1') !== '1') {
        return 'Presensi mandiri dinonaktifkan. Hubungi admin.';
    }
    $batas = array_filter(array_map('trim', explode(',', (string)setting('batas_ip', ''))));
    if ($batas) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ok = false;
        foreach ($batas as $b) {
            if ($ip === $b || (substr($b, -1) === '.' && strpos($ip, $b) === 0)) {
                $ok = true;
                break;
            }
        }
        if (!$ok) {
            return 'Presensi hanya dapat dilakukan dari jaringan sekolah.';
        }
    }
    $sLat = setting('geofence_lat');
    $sLng = setting('geofence_lng');
    if ($sLat === null || $sLng === null || !is_numeric($sLat) || !is_numeric($sLng)) {
        return 'Titik lokasi sekolah belum diatur oleh admin (Pengaturan > Kehadiran). Presensi belum dapat dilakukan.';
    }
    if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180 || ($lat == 0.0 && $lng == 0.0)) {
        return 'Lokasi perangkat diperlukan. Izinkan akses lokasi pada browser, lalu coba lagi.';
    }
    $maks = max(20, (int)setting('geofence_akurasi_maks', 100));
    if ($akurasi === null || $akurasi < 0) {
        return 'Akurasi lokasi tidak diketahui. Aktifkan GPS/lokasi presisi tinggi lalu coba lagi.';
    }
    if ($akurasi > $maks) {
        return 'Akurasi lokasi terlalu rendah (' . round($akurasi) . ' m, maksimal ' . $maks . ' m). Pindah ke area terbuka atau aktifkan GPS lalu coba lagi.';
    }
    $rad = max(10, (int)setting('geofence_radius', 150));
    $jarak = jarak_meter($lat, $lng, (float)$sLat, (float)$sLng);
    if ($jarak > $rad) {
        return 'Presensi ditolak: Anda berada di luar area sekolah (' . round($jarak) . ' m dari titik sekolah, batas ' . $rad . ' m).';
    }
    return null;
}
