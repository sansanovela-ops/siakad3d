<?php
/**
 * Live tracking guru selama jam KBM.
 *
 * Alur: setelah presensi masuk (wajah + lokasi di sekolah), peramban guru mengirim titik lokasi
 * secara berkala. Server menyimpan titik, mendeteksi:
 *   - "diam"          : guru bertahan dalam radius kecil >= N menit (lengkap dengan nama zona),
 *   - "keluar"        : guru berada di luar radius sekolah >= toleransi (peringatan bila dalam jam KBM),
 *   - "sinyal_hilang" : data terputus >= N menit (mis. halaman ditutup / GPS mati).
 *
 * Batasan jujur: aplikasi web hanya dapat membaca lokasi saat halaman aplikasi terbuka di
 * peramban (iOS menghentikan halaman yang di latar belakang). Karena itu "tidak ada data"
 * ditampilkan apa adanya dan dicatat sebagai kejadian, bukan dianggap berada di sekolah.
 */

require_once __DIR__ . '/attendance.php';
require_once __DIR__ . '/siakad.php';

function lacak_aktif(): bool
{
    return setting('lacak_aktif', '1') === '1';
}

/** Konfigurasi bernilai angka, sudah dibatasi agar masuk akal. */
function lacak_cfg(): array
{
    return [
        'interval' => min(300, max(10, (int)setting('lacak_interval_detik', 30))),
        'toleransi' => min(900, max(15, (int)setting('lacak_toleransi_keluar_detik', 60))),
        'diam_menit' => min(120, max(2, (int)setting('lacak_diam_menit', 5))),
        'diam_radius' => min(200, max(10, (int)setting('lacak_diam_radius', 25))),
        'hilang_menit' => min(60, max(2, (int)setting('lacak_hilang_menit', 3))),
        'simpan_hari' => min(730, max(7, (int)setting('lacak_simpan_hari', 90))),
        'akurasi_maks' => max(20, (int)setting('geofence_akurasi_maks', 100)),
    ];
}

/** Titik & radius sekolah, atau null bila belum diatur. */
function lacak_sekolah(): ?array
{
    $la = setting('geofence_lat');
    $lo = setting('geofence_lng');
    if (!is_numeric($la) || !is_numeric($lo)) {
        return null;
    }
    return ['lat' => (float)$la, 'lng' => (float)$lo, 'radius' => max(10, (int)setting('geofence_radius', 150))];
}

/** Jendela KBM pada suatu tanggal: [mulaiTs, selesaiTs]. */
function lacak_jendela_kbm(string $tanggal): array
{
    $m = preg_match('/^\d{2}:\d{2}$/', (string)setting('kbm_mulai', '07:00')) ? setting('kbm_mulai', '07:00') : '07:00';
    $s = preg_match('/^\d{2}:\d{2}$/', (string)setting('kbm_selesai', '13:00')) ? setting('kbm_selesai', '13:00') : '13:00';
    $a = strtotime("$tanggal $m:00");
    $b = strtotime("$tanggal $s:00");
    if ($b <= $a) {
        $b = strtotime("$tanggal 23:59:59");
    }
    return [$a, $b];
}

function lacak_dalam_kbm(int $ts): bool
{
    [$a, $b] = lacak_jendela_kbm(date('Y-m-d', $ts));
    return $ts >= $a && $ts <= $b;
}

/**
 * Apakah guru boleh/perlu dilacak sekarang? Syarat: sudah presensi masuk (Hadir) hari ini,
 * belum presensi pulang, dan belum melewati akhir jam KBM.
 *
 * @return array{ok:bool, alasan:string, presensi:?array}
 */
function lacak_layak(string $idg, ?int $now = null): array
{
    $now = $now ?? time();
    $tgl = date('Y-m-d', $now);
    if (!lacak_aktif()) {
        return ['ok' => false, 'alasan' => 'Fitur pelacakan dinonaktifkan admin.', 'presensi' => null];
    }
    if (!lacak_sekolah()) {
        return ['ok' => false, 'alasan' => 'Titik lokasi sekolah belum diatur admin.', 'presensi' => null];
    }
    $p = db_one('SELECT * FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$idg, $tgl]);
    if (!$p || $p['status'] !== 'Hadir' || !$p['jam_masuk']) {
        return ['ok' => false, 'alasan' => 'Belum presensi masuk hari ini. Pelacakan dimulai setelah presensi masuk.', 'presensi' => $p];
    }
    if ($p['jam_pulang']) {
        return ['ok' => false, 'alasan' => 'Presensi pulang sudah tercatat. Pelacakan selesai.', 'presensi' => $p];
    }
    [, $akhir] = lacak_jendela_kbm($tgl);
    if ($now > $akhir + 300) {
        return ['ok' => false, 'alasan' => 'Jam KBM sudah selesai. Pelacakan berhenti.', 'presensi' => $p];
    }
    return ['ok' => true, 'alasan' => '', 'presensi' => $p];
}

/** Zona bernama terdekat yang memuat titik; fallback "Area sekolah" / "Di luar area sekolah". */
function lacak_zona_nama(float $lat, float $lng): string
{
    $best = null;
    $bestD = PHP_FLOAT_MAX;
    foreach (db_all('SELECT nama, lat, lng, radius_m FROM lacak_zona WHERE aktif = 1') as $z) {
        $d = jarak_meter($lat, $lng, (float)$z['lat'], (float)$z['lng']);
        if ($d <= (int)$z['radius_m'] && $d < $bestD) {
            $best = $z['nama'];
            $bestD = $d;
        }
    }
    if ($best !== null) {
        return $best;
    }
    $s = lacak_sekolah();
    if ($s && jarak_meter($lat, $lng, $s['lat'], $s['lng']) <= $s['radius']) {
        return 'Area sekolah';
    }
    return 'Di luar area sekolah';
}

/** Jadwal mengajar guru pada saat tertentu, mis. "Mengajar Matematika di 4A (jam ke-3)". */
function lacak_jadwal_pada(string $idg, int $ts): ?string
{
    $sem = semester_aktif();
    if (!$sem) {
        return null;
    }
    $r = db_one(
        'SELECT jp.jam_ke, k.nama_kelas, m.nama_mapel FROM jadwal_pelajaran jp
         JOIN penugasan_mengajar pm ON pm.id = jp.id_penugasan
         JOIN kelas k ON k.id_kelas = jp.id_kelas JOIN mapel m ON m.id_mapel = pm.id_mapel
         WHERE pm.id_guru = ? AND jp.id_semester = ? AND jp.hari = ? AND jp.jam_mulai <= ? AND jp.jam_selesai > ? LIMIT 1',
        [$idg, $sem['id_semester'], (int)date('N', $ts), date('H:i:s', $ts), date('H:i:s', $ts)]
    );
    return $r ? 'Jadwal: ' . $r['nama_mapel'] . ' di kelas ' . $r['nama_kelas'] . ' (jam ke-' . (int)$r['jam_ke'] . ')' : null;
}

function lacak_status_muat(string $idg, string $tgl): array
{
    $st = db_one('SELECT * FROM lacak_status WHERE id_guru = ? FOR UPDATE', [$idg]);
    if ($st && $st['tanggal'] !== $tgl) {
        // hari baru: tutup sisa kejadian kemarin lalu mulai dari nol
        db_exec('UPDATE lacak_kejadian SET berlangsung = 0 WHERE id_guru = ? AND berlangsung = 1', [$idg]);
        db_exec('DELETE FROM lacak_status WHERE id_guru = ?', [$idg]);
        $st = null;
    }
    if (!$st) {
        db_exec('INSERT INTO lacak_status (id_guru, tanggal) VALUES (?, ?)', [$idg, $tgl]);
        $st = db_one('SELECT * FROM lacak_status WHERE id_guru = ? FOR UPDATE', [$idg]);
    }
    return $st;
}

/**
 * Proses sekumpulan titik (urut waktu) milik satu guru.
 * $titik: [['t' => epoch detik, 'lat' => float, 'lng' => float, 'akurasi' => float|null], ...]
 *
 * @return array{status:array, alerts:array, diterima:int, dilewati:int}
 */
function lacak_proses(string $idg, array $titik): array
{
    $cfg = lacak_cfg();
    $sch = lacak_sekolah();
    $tgl = date('Y-m-d');
    usort($titik, fn($a, $b) => $a['t'] <=> $b['t']);
    $mulaiOk = 0;
    $p = db_one('SELECT jam_masuk FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$idg, $tgl]);
    if ($p && $p['jam_masuk']) {
        $mulaiOk = strtotime("$tgl {$p['jam_masuk']}") - 60;
    }
    [, $kbmAkhir] = lacak_jendela_kbm($tgl);

    return db_tx(function () use ($idg, $titik, $cfg, $sch, $tgl, $mulaiOk, $kbmAkhir) {
        $st = lacak_status_muat($idg, $tgl);
        $alerts = [];
        $diterima = 0;
        $dilewati = 0;

        foreach ($titik as $pt) {
            $t = $pt['t'];
            $dt = date('Y-m-d H:i:s', $t);
            if (date('Y-m-d', $t) !== $tgl || $t < $mulaiOk || $t > $kbmAkhir + 300
                || ($st['waktu_terima'] && $t <= strtotime($st['waktu_terima']))) {
                $dilewati++;
                continue;
            }
            $lat = $pt['lat'];
            $lng = $pt['lng'];
            $ak = $pt['akurasi'];
            $valid = $ak !== null && $ak >= 0 && $ak <= $cfg['akurasi_maks'];
            // lompatan tidak masuk akal (> ~200 km/jam dan > 150 m) dianggap tidak valid
            if ($valid && $st['waktu'] && $st['lat'] !== null) {
                $dd = jarak_meter((float)$st['lat'], (float)$st['lng'], $lat, $lng);
                $dtSec = max(1, $t - strtotime($st['waktu']));
                if ($dd > 150 && $dd / $dtSec > 55) {
                    $valid = false;
                }
            }
            $jarak = jarak_meter($lat, $lng, $sch['lat'], $sch['lng']);
            $dalam = $jarak <= $sch['radius'];
            db_exec(
                'INSERT INTO lacak_lokasi (id_guru, tanggal, waktu, lat, lng, akurasi_m, jarak_m, di_dalam, valid) VALUES (?,?,?,?,?,?,?,?,?)',
                [$idg, $tgl, $dt, round($lat, 7), round($lng, 7), $ak !== null ? (int)round(min($ak, 65000)) : null, (int)round($jarak), $dalam ? 1 : 0, $valid ? 1 : 0]
            );
            $diterima++;
            $st['waktu_terima'] = $dt;
            if (!$valid) {
                continue;
            }

            // --- data terputus ---
            if ($st['waktu']) {
                $gap = $t - strtotime($st['waktu']);
                if ($gap >= $cfg['hilang_menit'] * 60) {
                    $kbm = lacak_dalam_kbm(strtotime($st['waktu']));
                    db_exec(
                        "INSERT INTO lacak_kejadian (id_guru, tanggal, jenis, mulai, selesai, berlangsung, lat, lng, dalam_kbm, keterangan, dibaca)
                         VALUES (?,?,'sinyal_hilang',?,?,0,?,?,?,?,1)",
                        [$idg, $tgl, $st['waktu'], $dt, $st['lat'], $st['lng'], $kbm ? 1 : 0, 'Data lokasi terputus ' . (int)round($gap / 60) . ' menit (halaman ditutup, GPS/internet mati, atau layar terkunci).']
                    );
                    if ($st['id_kej_diam']) {
                        db_exec('UPDATE lacak_kejadian SET berlangsung = 0 WHERE id = ?', [$st['id_kej_diam']]);
                        $st['id_kej_diam'] = null;
                    }
                    $st['jangkar_lat'] = null;
                }
            }

            // --- keluar / kembali ke radius sekolah ---
            if (!$dalam) {
                if (!$st['luar_sejak']) {
                    $st['luar_sejak'] = $dt;
                }
                $luarDetik = $t - strtotime($st['luar_sejak']);
                if (!$st['id_kej_keluar'] && $luarDetik >= $cfg['toleransi']) {
                    $tsMulai = strtotime($st['luar_sejak']);
                    $kbm = lacak_dalam_kbm($tsMulai);
                    $ket = lacak_jadwal_pada($idg, $tsMulai);
                    db_exec(
                        "INSERT INTO lacak_kejadian (id_guru, tanggal, jenis, mulai, selesai, berlangsung, lat, lng, jarak_m, zona, dalam_kbm, keterangan, dibaca)
                         VALUES (?,?,'keluar',?,?,1,?,?,?,?,?,?,?)",
                        [$idg, $tgl, $st['luar_sejak'], $dt, $lat, $lng, (int)round($jarak), lacak_zona_nama($lat, $lng), $kbm ? 1 : 0, $ket, $kbm ? 0 : 1]
                    );
                    $st['id_kej_keluar'] = db_insert_id();
                    if ($kbm) {
                        $alerts[] = ['jenis' => 'keluar', 'id' => (int)$st['id_kej_keluar'], 'jarak' => (int)round($jarak), 'sejak' => substr($st['luar_sejak'], 11, 5), 'jadwal' => $ket];
                    }
                } elseif ($st['id_kej_keluar']) {
                    db_exec('UPDATE lacak_kejadian SET selesai = ?, jarak_m = GREATEST(COALESCE(jarak_m,0), ?) WHERE id = ?', [$dt, (int)round($jarak), $st['id_kej_keluar']]);
                }
            } else {
                if ($st['id_kej_keluar']) {
                    $kj = db_one('SELECT mulai, dalam_kbm FROM lacak_kejadian WHERE id = ?', [$st['id_kej_keluar']]);
                    db_exec('UPDATE lacak_kejadian SET selesai = ?, berlangsung = 0 WHERE id = ?', [$dt, $st['id_kej_keluar']]);
                    if ($kj && $kj['dalam_kbm']) {
                        $alerts[] = ['jenis' => 'kembali', 'id' => (int)$st['id_kej_keluar'], 'durasi_menit' => max(1, (int)round(($t - strtotime($kj['mulai'])) / 60))];
                    }
                    $st['id_kej_keluar'] = null;
                }
                $st['luar_sejak'] = null;
            }

            // --- diam di satu tempat ---
            if ($st['jangkar_lat'] === null) {
                $st['jangkar_lat'] = $lat;
                $st['jangkar_lng'] = $lng;
                $st['jangkar_sejak'] = $dt;
            } else {
                $dj = jarak_meter((float)$st['jangkar_lat'], (float)$st['jangkar_lng'], $lat, $lng);
                if ($dj <= $cfg['diam_radius']) {
                    $lama = $t - strtotime($st['jangkar_sejak']);
                    if ($lama >= $cfg['diam_menit'] * 60) {
                        if (!$st['id_kej_diam']) {
                            $tsMulai = strtotime($st['jangkar_sejak']);
                            $jl = (float)$st['jangkar_lat'];
                            $jg = (float)$st['jangkar_lng'];
                            db_exec(
                                "INSERT INTO lacak_kejadian (id_guru, tanggal, jenis, mulai, selesai, berlangsung, lat, lng, jarak_m, zona, dalam_kbm, keterangan, dibaca)
                                 VALUES (?,?,'diam',?,?,1,?,?,?,?,?,?,1)",
                                [$idg, $tgl, $st['jangkar_sejak'], $dt, $jl, $jg, (int)round(jarak_meter($jl, $jg, $sch['lat'], $sch['lng'])),
                                    lacak_zona_nama($jl, $jg), lacak_dalam_kbm($tsMulai) ? 1 : 0, lacak_jadwal_pada($idg, $tsMulai)]
                            );
                            $st['id_kej_diam'] = db_insert_id();
                        } else {
                            db_exec('UPDATE lacak_kejadian SET selesai = ? WHERE id = ?', [$dt, $st['id_kej_diam']]);
                        }
                    }
                } else {
                    if ($st['id_kej_diam']) {
                        db_exec('UPDATE lacak_kejadian SET berlangsung = 0 WHERE id = ?', [$st['id_kej_diam']]);
                        $st['id_kej_diam'] = null;
                    }
                    $st['jangkar_lat'] = $lat;
                    $st['jangkar_lng'] = $lng;
                    $st['jangkar_sejak'] = $dt;
                }
            }

            $st['waktu'] = $dt;
            $st['lat'] = $lat;
            $st['lng'] = $lng;
            $st['akurasi_m'] = $ak !== null ? (int)round(min($ak, 65000)) : null;
            $st['jarak_m'] = (int)round($jarak);
            $st['di_dalam'] = $dalam ? 1 : 0;
        }

        db_exec(
            'UPDATE lacak_status SET waktu = ?, waktu_terima = ?, lat = ?, lng = ?, akurasi_m = ?, jarak_m = ?, di_dalam = ?, luar_sejak = ?, id_kej_keluar = ?,
                jangkar_lat = ?, jangkar_lng = ?, jangkar_sejak = ?, id_kej_diam = ?, berhenti = 0 WHERE id_guru = ?',
            [$st['waktu'], $st['waktu_terima'], $st['lat'], $st['lng'], $st['akurasi_m'], $st['jarak_m'], $st['di_dalam'], $st['luar_sejak'], $st['id_kej_keluar'],
                $st['jangkar_lat'], $st['jangkar_lng'], $st['jangkar_sejak'], $st['id_kej_diam'], $idg]
        );
        return ['status' => $st, 'alerts' => $alerts, 'diterima' => $diterima, 'dilewati' => $dilewati];
    });
}

/** Dipanggil saat presensi pulang tercatat: tutup kejadian yang masih berlangsung. */
function lacak_tutup(string $idg): void
{
    try {
        db_exec('UPDATE lacak_kejadian SET berlangsung = 0 WHERE id_guru = ? AND berlangsung = 1', [$idg]);
        db_exec('UPDATE lacak_status SET berhenti = 1, id_kej_keluar = NULL, id_kej_diam = NULL, luar_sejak = NULL, jangkar_lat = NULL WHERE id_guru = ?', [$idg]);
    } catch (Throwable $e) {
        error_log('[gaji-guru] lacak_tutup: ' . $e->getMessage()); // tabel belum dimigrasi
    }
}

/** Hapus data lama sesuai masa simpan. Dipanggil sesekali (maks 1x/hari). */
function lacak_purge(bool $paksa = false): int
{
    $hari = date('Y-m-d');
    if (!$paksa && setting('lacak_purge_terakhir', '') === $hari) {
        return 0;
    }
    setting_set('lacak_purge_terakhir', $hari, 'lacak');
    $batas = date('Y-m-d', strtotime('-' . lacak_cfg()['simpan_hari'] . ' days'));
    $n = db_exec('DELETE FROM lacak_lokasi WHERE tanggal < ?', [$batas]);
    $n += db_exec('DELETE FROM lacak_kejadian WHERE tanggal < ?', [$batas]);
    return $n;
}

/** Jumlah peringatan "keluar radius saat KBM" yang belum dibaca hari ini. */
function lacak_belum_dibaca(?string $tgl = null): int
{
    try {
        return (int)db_val("SELECT COUNT(*) FROM lacak_kejadian WHERE tanggal = ? AND jenis = 'keluar' AND dalam_kbm = 1 AND dibaca = 0", [$tgl ?? date('Y-m-d')]);
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Gambaran langsung semua guru yang hadir hari ini.
 * Kunci 'kondisi': dalam | luar | tidak_ada_data | belum_melacak | belum_presensi | pulang | non_hadir | di_luar_kbm
 */
function lacak_live(): array
{
    $tgl = date('Y-m-d');
    $now = time();
    $cfg = lacak_cfg();
    [$kbmA, $kbmB] = lacak_jendela_kbm($tgl);
    $rows = db_all(
        "SELECT g.id_guru, g.nama_guru, pg.status AS pstatus, pg.jam_masuk, pg.jam_pulang,
                ls.waktu, ls.lat, ls.lng, ls.akurasi_m, ls.jarak_m, ls.di_dalam, ls.id_kej_keluar, ls.luar_sejak, ls.id_kej_diam, ls.jangkar_sejak, ls.tanggal AS ls_tgl,
                kd.zona AS diam_zona
         FROM guru g
         LEFT JOIN presensi_guru pg ON pg.id_guru = g.id_guru AND pg.tanggal = ?
         LEFT JOIN lacak_status ls ON ls.id_guru = g.id_guru AND ls.tanggal = ?
         LEFT JOIN lacak_kejadian kd ON kd.id = ls.id_kej_diam
         WHERE g.status_aktif = 'Aktif' ORDER BY g.nama_guru",
        [$tgl, $tgl]
    );
    $out = [];
    foreach ($rows as $r) {
        $k = 'belum_presensi';
        $info = '';
        $umur = $r['waktu'] ? $now - strtotime($r['waktu']) : null;
        if ($r['pstatus'] && $r['pstatus'] !== 'Hadir') {
            $k = 'non_hadir';
            $info = $r['pstatus'];
        } elseif ($r['pstatus'] === 'Hadir' && $r['jam_pulang']) {
            $k = 'pulang';
        } elseif ($r['pstatus'] === 'Hadir') {
            if ($now > $kbmB + 300) {
                $k = 'di_luar_kbm';
            } elseif ($r['waktu'] === null) {
                $k = 'belum_melacak';
            } elseif ($umur > $cfg['hilang_menit'] * 60) {
                $k = 'tidak_ada_data';
                $info = (int)round($umur / 60) . ' menit tanpa data';
            } elseif ($r['id_kej_keluar'] || !$r['di_dalam']) {
                $k = 'luar';
                $info = $r['luar_sejak'] ? 'sejak ' . substr($r['luar_sejak'], 11, 5) : '';
            } else {
                $k = 'dalam';
            }
            if ($r['id_kej_diam'] && in_array($k, ['dalam', 'luar'], true)) {
                $info = trim($info . ' · diam di ' . ($r['diam_zona'] ?: 'lokasi ini') . ' ' . (int)round(($now - strtotime($r['jangkar_sejak'])) / 60) . ' mnt', ' ·');
            }
        }
        $out[] = [
            'id_guru' => $r['id_guru'], 'nama' => $r['nama_guru'], 'kondisi' => $k, 'info' => $info,
            'masuk' => $r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) : null,
            'lat' => $r['lat'] !== null ? (float)$r['lat'] : null, 'lng' => $r['lng'] !== null ? (float)$r['lng'] : null,
            'jarak' => $r['jarak_m'] !== null ? (int)$r['jarak_m'] : null, 'akurasi' => $r['akurasi_m'] !== null ? (int)$r['akurasi_m'] : null,
            'terakhir' => $r['waktu'] ? substr($r['waktu'], 11, 8) : null, 'umur_detik' => $umur,
        ];
    }
    return $out;
}

/** Kejadian pada tanggal tertentu untuk satu guru, urut waktu. */
function lacak_kejadian(string $idg, string $tgl): array
{
    return db_all('SELECT * FROM lacak_kejadian WHERE id_guru = ? AND tanggal = ? ORDER BY mulai, id', [$idg, $tgl]);
}

/** Titik valid pada tanggal tertentu (maks $limit, disampel merata bila lebih banyak). */
function lacak_jalur(string $idg, string $tgl, int $limit = 1500): array
{
    $n = (int)db_val('SELECT COUNT(*) FROM lacak_lokasi WHERE id_guru = ? AND tanggal = ? AND valid = 1', [$idg, $tgl]);
    $rows = db_all('SELECT waktu, lat, lng, akurasi_m, jarak_m, di_dalam FROM lacak_lokasi WHERE id_guru = ? AND tanggal = ? AND valid = 1 ORDER BY waktu', [$idg, $tgl]);
    if ($n > $limit) {
        $step = (int)ceil($n / $limit);
        $rows = array_values(array_filter($rows, fn($r, $i) => $i % $step === 0, ARRAY_FILTER_USE_BOTH));
    }
    return $rows;
}

/** Format durasi menit -> "1 j 05 mnt". */
function lacak_durasi(int $menit): string
{
    if ($menit < 60) {
        return max(0, $menit) . ' mnt';
    }
    return intdiv($menit, 60) . ' j ' . str_pad((string)($menit % 60), 2, '0', STR_PAD_LEFT) . ' mnt';
}

/**
 * Skrip pelacak "ambien": disisipkan di footer halaman guru supaya pelacakan tetap berjalan
 * ketika guru berpindah halaman (hanya bila guru sudah menekan "Mulai Pelacakan" di perangkat ini).
 */
function lacak_ambient_html(): string
{
    if (!has_role('guru') || defined('LACAK_HALAMAN_UTAMA')) {
        return '';
    }
    $idg = current_guru_id();
    if (!$idg || !lacak_layak($idg)['ok']) {
        return '';
    }
    return '<script src="' . BASE_PATH . '/assets/js/lacak.js" data-base="' . e(BASE_PATH) . '"></script>'
        . '<script>window.Lacak&&window.Lacak.mulaiAmbien(' . json_encode(lacak_konfig_js($idg), JSON_UNESCAPED_UNICODE) . ');</script>';
}

/** Konfigurasi yang diberikan ke lacak.js. */
function lacak_konfig_js(string $idg): array
{
    $cfg = lacak_cfg();
    $sch = lacak_sekolah() ?? ['lat' => 0, 'lng' => 0, 'radius' => 150];
    [$a, $b] = lacak_jendela_kbm(date('Y-m-d'));
    return [
        'url' => BASE_PATH . '/api/lacak_titik.php',
        'csrf' => csrf_token(),
        'sekolah' => $sch,
        'interval' => $cfg['interval'],
        'toleransi' => $cfg['toleransi'],
        'akurasiMaks' => $cfg['akurasi_maks'],
        'kbmMulai' => $a * 1000,
        'kbmSelesai' => $b * 1000,
        'serverNow' => time() * 1000,
        'idGuru' => $idg,
        'hari' => date('Y-m-d'),
        'halaman' => BASE_PATH . '/pages/guru/lacak_saya.php',
    ];
}
