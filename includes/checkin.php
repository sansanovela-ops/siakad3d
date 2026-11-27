<?php
/**
 * Check-in kelas per jam pelajaran (JP): guru memotret suasana kelas di dalam area sekolah.
 * Dipakai oleh halaman/API guru dan oleh Monitoring Kelas (admin & kepala sekolah).
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/siakad.php';

function checkin_aktif(): bool
{
    return setting('checkin_aktif', '1') === '1';
}

function checkin_cfg(): array
{
    return [
        'awal' => max(0, min(30, (int)setting('checkin_awal_menit', 10))),
        'toleransi' => max(0, min(60, (int)setting('checkin_toleransi_menit', 10))),
        'butuh_presensi' => setting('checkin_butuh_presensi', '1') === '1',
        'pengganti' => setting('checkin_pengganti', '1') === '1',
    ];
}

/** Detik sejak tengah malam untuk jam "HH:MM[:SS]". */
function checkin_detik(string $jam): int
{
    $p = array_map('intval', explode(':', $jam) + [0, 0, 0]);
    return $p[0] * 3600 + $p[1] * 60 + $p[2];
}

/**
 * Semua slot jadwal pada tanggal tertentu (semua kelas), lengkap dengan guru terjadwal, mapel,
 * dan check-in bila ada.
 * @return list<array<string,mixed>>
 */
function checkin_slot_hari(string $tgl): array
{
    $sem = semester_aktif();
    if (!$sem) {
        return [];
    }
    return db_all(
        'SELECT jp.id AS id_jadwal, jp.id_kelas, jp.jam_ke, jp.jam_mulai, jp.jam_selesai,
                k.nama_kelas, k.tingkat, k.ruang, m.id_mapel, m.nama_mapel,
                pm.id_guru AS id_guru_jadwal, g.nama_guru AS nama_guru_jadwal,
                c.id AS id_checkin, c.id_guru AS id_guru_checkin, c.is_pengganti, c.waktu AS waktu_checkin,
                c.menit_terlambat, c.foto AS foto_checkin, gc.nama_guru AS nama_guru_checkin
         FROM jadwal_pelajaran jp
         JOIN penugasan_mengajar pm ON pm.id = jp.id_penugasan
         JOIN kelas k ON k.id_kelas = jp.id_kelas
         JOIN mapel m ON m.id_mapel = pm.id_mapel
         JOIN guru g ON g.id_guru = pm.id_guru
         LEFT JOIN checkin_kelas c ON c.tanggal = ? AND c.id_kelas = jp.id_kelas AND c.jam_ke = jp.jam_ke
         LEFT JOIN guru gc ON gc.id_guru = c.id_guru
         WHERE jp.id_semester = ? AND jp.hari = ?
         ORDER BY jp.jam_ke, k.tingkat, k.nama_kelas',
        [$tgl, $sem['id_semester'], (int)date('N', strtotime($tgl))]
    );
}

/** Apakah slot sedang dalam jendela check-in pada waktu $ts? */
function checkin_dalam_jendela(array $slot, int $ts): bool
{
    $c = checkin_cfg();
    $now = checkin_detik(date('H:i:s', $ts));
    return $now >= checkin_detik($slot['jam_mulai']) - $c['awal'] * 60 && $now < checkin_detik($slot['jam_selesai']);
}

/** Teks jendela check-in, mis. "06:50–07:35". */
function checkin_jendela_teks(array $slot): string
{
    $buka = checkin_detik($slot['jam_mulai']) - checkin_cfg()['awal'] * 60;
    return sprintf('%02d:%02d', intdiv($buka, 3600), intdiv($buka % 3600, 60)) . '–' . substr($slot['jam_selesai'], 0, 5);
}

/** Menit keterlambatan check-in dihitung dari jam mulai; 0 bila masih dalam toleransi. */
function checkin_menit_terlambat(array $slot, int $ts): int
{
    $telat = (int)floor((checkin_detik(date('H:i:s', $ts)) - checkin_detik($slot['jam_mulai'])) / 60);
    return $telat > checkin_cfg()['toleransi'] ? $telat : 0;
}

/** Slot yang sedang berlangsung (jam_mulai <= sekarang < jam_selesai) pada $ts, tanpa jendela awal. */
function checkin_slot_berlangsung(array $slots, int $ts): array
{
    $now = checkin_detik(date('H:i:s', $ts));
    return array_values(array_filter($slots, fn($s) => $now >= checkin_detik($s['jam_mulai']) && $now < checkin_detik($s['jam_selesai'])));
}

/**
 * JP yang menjadi fokus monitoring: JP yang sedang berlangsung; bila sedang istirahat/di luar JP,
 * JP berikutnya yang akan dimulai (null bila tidak ada).
 * status: berlangsung | berikutnya | selesai (JP terakhir hari ini); null bila tidak ada jadwal.
 * @return array{jam_ke:int,mulai:string,selesai:string,status:string}|null
 */
function checkin_jp_fokus(array $slots, int $ts): ?array
{
    $now = checkin_detik(date('H:i:s', $ts));
    $jp = [];
    foreach ($slots as $s) {
        $jp[(int)$s['jam_ke']] = ['jam_ke' => (int)$s['jam_ke'], 'mulai' => substr($s['jam_mulai'], 0, 5), 'selesai' => substr($s['jam_selesai'], 0, 5), 'm' => checkin_detik($s['jam_mulai']), 's' => checkin_detik($s['jam_selesai'])];
    }
    ksort($jp);
    foreach ($jp as $x) {
        if ($now >= $x['m'] && $now < $x['s']) {
            return ['jam_ke' => $x['jam_ke'], 'mulai' => $x['mulai'], 'selesai' => $x['selesai'], 'status' => 'berlangsung'];
        }
    }
    foreach ($jp as $x) {
        if ($x['m'] > $now) {
            return ['jam_ke' => $x['jam_ke'], 'mulai' => $x['mulai'], 'selesai' => $x['selesai'], 'status' => 'berikutnya'];
        }
    }
    if ($jp) {
        $x = end($jp);
        return ['jam_ke' => $x['jam_ke'], 'mulai' => $x['mulai'], 'selesai' => $x['selesai'], 'status' => 'selesai'];
    }
    return null;
}

/**
 * Kelas yang bisa di-check-in guru sekarang: kelasnya sendiri (terjadwal) + (bila diizinkan)
 * kelas lain yang belum check-in sebagai pengganti.
 * @return array{sendiri:list<array>,pengganti:list<array>}
 */
function checkin_pilihan_guru(string $idg, ?int $ts = null): array
{
    $ts = $ts ?? time();
    $tgl = date('Y-m-d', $ts);
    $cfg = checkin_cfg();
    $sendiri = [];
    $peng = [];
    foreach (checkin_slot_hari($tgl) as $s) {
        if (!checkin_dalam_jendela($s, $ts)) {
            continue;
        }
        if ($s['id_guru_jadwal'] === $idg) {
            $sendiri[] = $s;
        } elseif ($cfg['pengganti'] && !$s['id_checkin']) {
            $peng[] = $s;
        }
    }
    return ['sendiri' => $sendiri, 'pengganti' => $peng];
}

/** Alasan guru belum boleh check-in (null = boleh). */
function checkin_syarat_guru(string $idg, ?int $ts = null): ?string
{
    $ts = $ts ?? time();
    $tgl = date('Y-m-d', $ts);
    if (!checkin_aktif()) {
        return 'Check-in kelas dinonaktifkan oleh admin.';
    }
    if (!semester_aktif()) {
        return 'Belum ada semester aktif.';
    }
    if (checkin_cfg()['butuh_presensi']) {
        $p = db_one('SELECT status, jam_masuk, jam_pulang FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$idg, $tgl]);
        if (!$p || $p['status'] !== 'Hadir' || !$p['jam_masuk']) {
            return 'Anda belum presensi masuk hari ini. Lakukan presensi masuk terlebih dahulu.';
        }
        if ($p['jam_pulang']) {
            return 'Presensi pulang sudah tercatat, check-in kelas ditutup.';
        }
    }
    return null;
}

/** Folder foto check-in tidak boleh dibaca publik; dilayani lewat pages/sdm/checkin_foto.php. */
function checkin_foto_url(int $id): string
{
    return BASE_URL . '/pages/sdm/checkin_foto.php?id=' . $id;
}

/**
 * Fase hari pada $ts berdasarkan bel JP (gabungan semua kelas):
 * kbm | pergantian (jeda < 10 mnt) | istirahat (jeda >= 10 mnt) | sebelum (belum JP pertama) | pulang (setelah JP terakhir) | tanpa_jadwal.
 * @return array{kode:string,label:string,kelas:array<int,array{m:int,s:int}>}
 */
function checkin_fase(array $slots, int $ts): array
{
    $now = checkin_detik(date('H:i:s', $ts));
    $bel = [];
    $kls = [];
    foreach ($slots as $s) {
        $m = checkin_detik($s['jam_mulai']);
        $e = checkin_detik($s['jam_selesai']);
        $bel[(int)$s['jam_ke']] = [$m, $e];
        $id = (int)$s['id_kelas'];
        $kls[$id] = ['m' => min($kls[$id]['m'] ?? $m, $m), 's' => max($kls[$id]['s'] ?? $e, $e)];
    }
    $hasil = static fn(string $kode, string $label) => ['kode' => $kode, 'label' => $label, 'kelas' => $kls];
    if (!$bel) {
        return $hasil('tanpa_jadwal', 'Tidak ada jadwal pelajaran hari ini');
    }
    ksort($bel);
    $bel = array_values($bel);
    $hm = static fn(int $d) => sprintf('%02d:%02d', intdiv($d, 3600), intdiv($d % 3600, 60));
    if ($now < $bel[0][0]) {
        return $hasil('sebelum', 'Belum mulai · jam pelajaran pertama ' . $hm($bel[0][0]));
    }
    $akhir = $bel[count($bel) - 1][1];
    if ($now >= $akhir) {
        return $hasil('pulang', 'Waktu pulang · KBM selesai ' . $hm($akhir));
    }
    foreach ($bel as $i => $b) {
        if ($now >= $b[0] && $now < $b[1]) {
            return $hasil('kbm', 'KBM berlangsung');
        }
        if (isset($bel[$i + 1]) && $now >= $b[1] && $now < $bel[$i + 1][0]) {
            $jeda = $bel[$i + 1][0] - $b[1];
            return $jeda >= 600
                ? $hasil('istirahat', 'Istirahat ' . $hm($b[1]) . '–' . $hm($bel[$i + 1][0]))
                : $hasil('pergantian', 'Pergantian jam pelajaran');
        }
    }
    return $hasil('kbm', 'KBM berlangsung');
}

/**
 * Data untuk dashboard Monitoring Kelas (admin & kepala sekolah).
 * @return array<string,mixed>
 */
function monitor_kelas_data(?int $ts = null): array
{
    $ts = $ts ?? time();
    $tgl = date('Y-m-d', $ts);
    $sem = semester_aktif();
    $hari = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][(int)date('N', $ts)];
    $out = [
        'ok' => true, 'waktu' => date('H:i:s', $ts), 'tanggal' => $tgl, 'hari' => $hari, 'tgl_teks' => tgl_indo($tgl, true),
        'aktif' => checkin_aktif(), 'fase' => 'tanpa_jadwal', 'fase_label' => '', 'jp' => null, 'ringkas' => ['kelas' => 0, 'checkin' => 0, 'belum' => 0, 'pengganti' => 0, 'siswa_hadir' => 0, 'siswa_total' => 0],
        'kelas' => [], 'kantor' => [], 'semester' => $sem ? ($sem['ta_nama'] . ' · ' . $sem['nama']) : null,
    ];
    if (!$sem) {
        return $out;
    }
    $slots = checkin_slot_hari($tgl);
    $jp = checkin_jp_fokus($slots, $ts);
    $out['jp'] = $jp;
    $fase = checkin_fase($slots, $ts);
    $out['fase'] = $fase['kode'];
    $out['fase_label'] = $fase['label'];
    $kbm = $fase['kode'] === 'kbm';
    $nowD = checkin_detik(date('H:i:s', $ts));
    $batasPulang = checkin_detik((string)setting('jam_pulang', '14:00') . ':00');
    $per = [];
    foreach ($slots as $s) {
        // guru hanya "ada di kelas" selama JP-nya berlangsung; di luar itu kembali ke ruang guru
        if ($kbm && $jp && (int)$s['jam_ke'] === $jp['jam_ke']) {
            $per[(int)$s['id_kelas']] = $s;
        }
    }
    $kelas = db_all(
        'SELECT k.id_kelas, k.nama_kelas, k.tingkat, k.ruang, g.nama_guru AS wali FROM kelas k LEFT JOIN guru g ON g.id_guru = k.id_wali
         WHERE k.id_ta = ? ORDER BY k.tingkat, k.nama_kelas', [$sem['id_ta']]
    );
    // Presensi siswa hari ini (barcode/manual) per kelas
    $sis = [];
    foreach (db_all(
        "SELECT sk.id_kelas, s.nama_siswa, p.status, p.jam_masuk
         FROM siswa_kelas sk JOIN siswa s ON s.id_siswa = sk.id_siswa AND s.status = 'Aktif'
         LEFT JOIN presensi_siswa p ON p.id_siswa = s.id_siswa AND p.tanggal = ?
         WHERE sk.id_ta = ? ORDER BY sk.id_kelas, sk.no_absen, s.nama_siswa", [$tgl, $sem['id_ta']]
    ) as $r) {
        $x = &$sis[(int)$r['id_kelas']];
        $x = $x ?? ['total' => 0, 'hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alfa' => 0, 'nama' => []];
        $x['total']++;
        $st = $r['status'];
        if ($st === 'Hadir') {
            $x['hadir']++;
            $w = preg_split('/\s+/', trim((string)$r['nama_siswa']));
            $x['nama'][] = mb_substr($w[0] ?? '', 0, 14);
        } elseif ($st === 'Sakit') {
            $x['sakit']++;
        } elseif ($st === 'Izin') {
            $x['izin']++;
        } elseif ($st === 'Alfa') {
            $x['alfa']++;
        }
        unset($x);
    }
    $dalamKelas = [];
    foreach ($kelas as $k) {
        $s = $per[(int)$k['id_kelas']] ?? null;
        $row = [
            'id' => (int)$k['id_kelas'], 'nama' => $k['nama_kelas'], 'tingkat' => (int)$k['tingkat'], 'ruang' => $k['ruang'], 'wali' => $k['wali'],
            'status' => 'kosong', 'mapel' => null, 'guru' => null, 'guru_jadwal' => null, 'pengganti' => false, 'waktu' => null, 'telat' => 0, 'foto' => null,
            'siswa' => $sis[(int)$k['id_kelas']] ?? ['total' => 0, 'hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alfa' => 0, 'nama' => []],
        ];
        // lokasi siswa: kelas | halaman (istirahat) | pulang
        $kd = $fase['kode'];
        $akhirKelas = $fase['kelas'][(int)$k['id_kelas']]['s'] ?? null;
        if ($kd === 'pulang' || ($kd === 'tanpa_jadwal' && $nowD >= $batasPulang) || ($kd !== 'sebelum' && $akhirKelas !== null && $nowD >= $akhirKelas)) {
            $lok = 'pulang';
        } elseif ($kd === 'istirahat') {
            $lok = 'halaman';
        } else {
            $lok = 'kelas';
        }
        $row['siswa']['lokasi'] = $lok;
        if (!$kbm || $lok === 'pulang') {
            $row['status'] = $lok === 'pulang' ? 'selesai' : ($kd === 'istirahat' ? 'istirahat' : ($kd === 'tanpa_jadwal' ? 'kosong' : 'jeda'));
        }
        $out['ringkas']['siswa_hadir'] += $row['siswa']['hadir'];
        $out['ringkas']['siswa_total'] += $row['siswa']['total'];
        if ($s) {
            $row['mapel'] = $s['nama_mapel'];
            $row['guru_jadwal'] = $s['nama_guru_jadwal'];
            $row['guru'] = $s['nama_guru_jadwal'];
            if ($s['id_checkin']) {
                $row['status'] = 'mengajar';
                $row['guru'] = $s['nama_guru_checkin'];
                $row['pengganti'] = (bool)$s['is_pengganti'];
                $row['waktu'] = substr($s['waktu_checkin'], 11, 5);
                $row['telat'] = (int)$s['menit_terlambat'];
                $row['foto'] = checkin_foto_url((int)$s['id_checkin']);
                $dalamKelas[$s['id_guru_checkin']] = true;
                $out['ringkas']['checkin']++;
                if ($row['pengganti']) {
                    $out['ringkas']['pengganti']++;
                }
            } else {
                $row['status'] = 'belum';
                $out['ringkas']['belum']++;
            }
            $out['ringkas']['kelas']++;
        }
        $out['kelas'][] = $row;
    }
    // guru yang hadir hari ini tetapi tidak sedang di kelas -> ruang guru
    foreach (db_all(
        "SELECT g.id_guru, g.nama_guru FROM presensi_guru p JOIN guru g ON g.id_guru = p.id_guru
         WHERE p.tanggal = ? AND p.status = 'Hadir' AND p.jam_masuk IS NOT NULL AND p.jam_pulang IS NULL ORDER BY g.nama_guru", [$tgl]
    ) as $g) {
        if (empty($dalamKelas[$g['id_guru']])) {
            $out['kantor'][] = ['nama' => $g['nama_guru']];
        }
    }
    return $out;
}
