<?php
/**
 * Data contoh (demo) untuk mencoba seluruh alur: SDM, presensi, payroll, SIAKAD.
 * Dipanggil oleh `php install/install.php --demo`. Hanya berjalan pada database yang belum berisi guru.
 * Sandi semua akun demo diberikan lewat parameter / opsi --demo-password, atau diacak bila kosong
 * (tidak ada sandi bawaan di kode). Jangan dipakai di produksi.
 */
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/attendance.php';
require_once dirname(__DIR__) . '/includes/siakad.php';
require_once dirname(__DIR__) . '/includes/siswa.php';

function seed_demo(?string $password = null): array
{
    $log = [];
    if ((int)db_val('SELECT COUNT(*) FROM guru') > 0) {
        return ['  - data demo dilewati: tabel guru sudah berisi data'];
    }
    mt_srand(2026);
    $today = date('Y-m-d');
    $password = $password ?: substr(bin2hex(random_bytes(8)), 0, 12) . 'Aa#1';
    $GLOBALS['SEED_DEMO_PASSWORD'] = $password;
    $pass = password_hash($password, PASSWORD_DEFAULT);

    // ---------- master SDM ----------
    $jab = ['kepsek' => new_id('J', 2), 'kelas' => new_id('J', 2), 'mapel' => new_id('J', 2)];
    db_exec("INSERT INTO jabatan (id_jabatan, nama_jabatan, gaji_awal, kenaikan_pertahun) VALUES (?, 'Kepala Sekolah', 4500000, 150000), (?, 'Guru Kelas', 2800000, 100000), (?, 'Guru Mata Pelajaran', 2500000, 100000)", array_values($jab));
    $tun = ['menikah' => new_id('T', 2), 'lajang' => new_id('T', 2)];
    db_exec("INSERT INTO tunjangan (id_tunjangan, nama_paket, tunjangan_suami_istri, tunjangan_anak, tunjangan_beras, tunjangan_kehadiran) VALUES (?, 'Paket Menikah', 150000, 100000, 75000, 100000), (?, 'Paket Lajang', 0, 0, 75000, 100000)", [$tun['menikah'], $tun['lajang']]);
    $log[] = '  + jabatan & paket tunjangan contoh';

    $bank = ['BRI Syariah', 'BSI', 'Bank Muamalat', 'BPD DIY Syariah'];
    $nama = ['Ahmad Fauzi, M.Pd.', 'Siti Aisyah, S.Pd.', 'Budi Santoso, S.Pd.', 'Dewi Rahmawati, S.Pd.', 'Eko Prasetyo, S.Pd.', 'Fitri Handayani, S.Pd.',
        'Gunawan Wibowo, S.Pd.', 'Hana Nurjanah, S.Pd.I.', 'Irfan Maulana, S.Pd.', 'Joko Susilo, S.Or.', 'Kiki Amalia, S.Pd.'];
    // [indeks nama, jabatan, JK, status kawin, anak, status kepegawaian, sertifikasi, username]
    $def = [
        [0, 'kepsek', 'Laki-laki', 'Kawin', 2, 'GTY', 'Sudah', 'kepsek'],
        [1, 'kelas', 'Perempuan', 'Kawin', 1, 'GTY', 'Sudah', 'guru1'],
        [2, 'kelas', 'Laki-laki', 'Kawin', 2, 'GTY', 'Sudah', 'guru2'],
        [3, 'kelas', 'Perempuan', 'Kawin', 0, 'GTY', 'Belum', 'guru3'],
        [4, 'kelas', 'Laki-laki', 'Kawin', 3, 'GTY', 'Sudah', 'guru4'],
        [5, 'kelas', 'Perempuan', 'Belum Kawin', 0, 'GTT', 'Belum', 'guru5'],
        [6, 'kelas', 'Laki-laki', 'Belum Kawin', 0, 'GTT', 'Belum', 'guru6'],
        [7, 'mapel', 'Perempuan', 'Kawin', 1, 'GTY', 'Belum', 'guru7'],   // PAI
        [8, 'mapel', 'Laki-laki', 'Kawin', 1, 'GTT', 'Belum', 'guru8'],   // PJOK
        [9, 'mapel', 'Laki-laki', 'Belum Kawin', 0, 'GTT', 'Belum', 'guru9'],   // Bahasa Inggris
        [10, 'mapel', 'Perempuan', 'Belum Kawin', 0, 'Honorer', 'Belum', 'guru10'], // cadangan (belum diberi tugas)
    ];
    $guru = [];
    foreach ($def as $i => [$ni, $jb, $jk, $kawin, $anak, $stat, $serti, $uname]) {
        $idU = new_id('U', 2);
        $akses = $uname === 'kepsek' ? 'Kepala Sekolah' : 'Guru';
        db_exec('INSERT INTO user (id_user, username, password, akses, must_change_password) VALUES (?,?,?,?,0)', [$idU, $uname, $pass, $akses]);
        $idG = new_id('G', 2);
        $masuk = date('Y-m-d', strtotime('-' . (3 + ($i * 7) % 14) . ' years -' . (($i * 5) % 11) . ' months'));
        db_exec('INSERT INTO guru (id_guru, id_user, id_jabatan, id_tunjangan, nipm, nama_guru, jenis_kelamin, no_hp, email, tgl_masuk, status_kawin, jml_anak, status_aktif,
                nik, status_kepegawaian, sertifikasi, nama_bank, no_rekening, atas_nama_rekening, pendidikan_terakhir, tugas_tambahan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$idG, $idU, $jab[$jb], $kawin === 'Kawin' ? $tun['menikah'] : $tun['lajang'], '2026' . str_pad((string)($i + 1), 4, '0', STR_PAD_LEFT), $nama[$ni], $jk, '0812' . mt_rand(10000000, 99999999),
                $uname . '@contoh.sch.id', $masuk, $kawin, $anak, 'Aktif', '3402' . mt_rand(100000000000, 999999999999), $stat, $serti, $bank[$i % 4], (string)mt_rand(1000000000, 9999999999), $nama[$ni],
                $jb === 'kepsek' ? 'S2' : 'S1', $jb === 'kepsek' ? 'Kepala Sekolah' : null]);
        $guru[$uname] = $idG;
    }
    setting_set('nama_kepsek', $nama[0], 'sekolah');
    $log[] = '  + ' . count($guru) . ' guru contoh dengan akun (kepsek, guru1..guru10)';

    // komponen: wali kelas & sertifikasi
    $kom = array_column(db_all('SELECT id, kode FROM komponen_gaji'), 'id', 'kode');
    foreach (['guru1', 'guru2', 'guru3', 'guru4', 'guru5', 'guru6'] as $u) {
        if (isset($kom['WALI_KELAS'])) {
            db_exec('INSERT IGNORE INTO guru_komponen (id_guru, id_komponen) VALUES (?,?)', [$guru[$u], $kom['WALI_KELAS']]);
        }
    }
    foreach (['kepsek', 'guru1', 'guru2', 'guru4'] as $u) {
        if (isset($kom['SERTIFIKASI'])) {
            db_exec('INSERT IGNORE INTO guru_komponen (id_guru, id_komponen) VALUES (?,?)', [$guru[$u], $kom['SERTIFIKASI']]);
        }
    }

    // ---------- tahun ajaran, semester, kelas ----------
    $y = (int)date('Y');
    $m = (int)date('n');
    $y0 = $m >= 7 ? $y : $y - 1;
    $taNama = $y0 . '/' . ($y0 + 1);
    db_exec('UPDATE tahun_ajaran SET aktif = 0');
    db_exec('INSERT INTO tahun_ajaran (nama, tgl_mulai, tgl_selesai, aktif) VALUES (?,?,?,1)', [$taNama, "$y0-07-13", ($y0 + 1) . '-06-26']);
    $idTa = db_insert_id();
    $ganjilAktif = $m >= 7;
    db_exec('UPDATE semester SET aktif = 0');
    db_exec("INSERT INTO semester (id_ta, nama, tgl_mulai, tgl_selesai, aktif) VALUES (?, 'Ganjil', ?, ?, ?), (?, 'Genap', ?, ?, ?)",
        [$idTa, "$y0-07-13", "$y0-12-19", $ganjilAktif ? 1 : 0, $idTa, ($y0 + 1) . '-01-05', ($y0 + 1) . '-06-26', $ganjilAktif ? 0 : 1]);
    $idSem = (int)db_val('SELECT id_semester FROM semester WHERE id_ta = ? AND aktif = 1', [$idTa]);
    $kelas = [];
    for ($t = 1; $t <= 6; $t++) {
        db_exec('INSERT INTO kelas (id_ta, tingkat, nama_kelas, id_wali, ruang, kapasitas) VALUES (?,?,?,?,?,28)', [$idTa, $t, $t . 'A', $guru['guru' . $t], 'R' . $t]);
        $kelas[$t] = db_insert_id();
    }
    $log[] = "  + tahun ajaran $taNama, 2 semester, 6 kelas dengan wali";

    // ---------- siswa ----------
    $depanL = ['Muhammad', 'Ahmad', 'Rizky', 'Fajar', 'Bagas', 'Dimas', 'Raka', 'Naufal', 'Zidan', 'Arka', 'Alfi', 'Bima'];
    $depanP = ['Aisyah', 'Nabila', 'Khansa', 'Zahra', 'Salsabila', 'Alya', 'Naura', 'Fatimah', 'Kayla', 'Annisa', 'Syifa', 'Hanum'];
    $belakang = ['Pratama', 'Ramadhan', 'Putri', 'Kusuma', 'Hidayat', 'Saputra', 'Wijaya', 'Lestari', 'Nugroho', 'Maharani', 'Firdaus', 'Anggraini'];
    $nis = 26000;
    $siswaPerKelas = [];
    for ($t = 1; $t <= 6; $t++) {
        for ($i = 1; $i <= 10; $i++) {
            $lk = $i % 2 === 1;
            $nm = ($lk ? $depanL : $depanP)[mt_rand(0, 11)] . ' ' . $belakang[mt_rand(0, 11)];
            $lahir = ($y0 - 6 - $t) . '-' . str_pad((string)mt_rand(1, 12), 2, '0', STR_PAD_LEFT) . '-' . str_pad((string)mt_rand(1, 28), 2, '0', STR_PAD_LEFT);
            db_exec('INSERT INTO siswa (nis, nisn, nama_siswa, jenis_kelamin, tempat_lahir, tgl_lahir, agama, alamat, nama_ayah, nama_ibu, no_hp_ortu, tgl_masuk) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [(string)++$nis, '00' . mt_rand(10000000, 99999999), $nm, $lk ? 'L' : 'P', 'Bantul', $lahir, 'Islam', 'Kretek, Bantul, DIY', 'Bapak ' . $belakang[mt_rand(0, 11)], 'Ibu ' . $depanP[mt_rand(0, 11)], '0813' . mt_rand(10000000, 99999999), ($y0 - $t + 1) . '-07-15']);
            $idS = db_insert_id();
            db_exec('INSERT INTO siswa_kelas (id_siswa, id_kelas, id_ta, no_absen) VALUES (?,?,?,?)', [$idS, $kelas[$t], $idTa, $i]);
            db_exec("INSERT INTO mutasi_siswa (id_siswa, jenis, tanggal, dicatat_oleh) VALUES (?, 'Masuk', ?, NULL)", [$idS, ($y0 - $t + 1) . '-07-15']);
            $siswaPerKelas[$t][] = $idS;
        }
    }
    $log[] = '  + 60 siswa (10 per kelas)';

    // ---------- penugasan & jadwal ----------
    $mp = array_column(db_all('SELECT id_mapel, kode FROM mapel'), 'id_mapel', 'kode');
    $plan = [['BIND', 6, null], ['MTK', 5, null], ['IPAS', 4, null], ['PANCA', 2, null], ['SBDP', 2, null], ['BJAWA', 2, null], ['PAI', 3, 'guru7'], ['PJOK', 3, 'guru8'], ['BING', 2, 'guru9']];
    $pen = [];
    for ($t = 1; $t <= 6; $t++) {
        foreach ($plan as [$kode, $jam, $u]) {
            if (!isset($mp[$kode])) {
                continue;
            }
            db_exec('INSERT INTO penugasan_mengajar (id_semester, id_kelas, id_mapel, id_guru, jam_per_minggu) VALUES (?,?,?,?,?)', [$idSem, $kelas[$t], $mp[$kode], $guru[$u ?? 'guru' . $t], $jam]);
            $pen[] = ['id' => db_insert_id(), 'kelas' => $kelas[$t], 'guru' => $guru[$u ?? 'guru' . $t], 'jam' => $jam, 'siswa' => $siswaPerKelas[$t]];
        }
    }
    $slots = slot_jam();
    $hari = hari_kerja_iso();
    $busyK = [];
    $busyG = [];
    $n = 0;
    foreach ($pen as $p) {
        $ditaruh = 0;
        $harian = [];
        for ($pass2 = 0; $pass2 < 2 && $ditaruh < $p['jam']; $pass2++) {
            foreach ($hari as $h) {
                if ($ditaruh >= $p['jam']) {
                    break;
                }
                if ($pass2 === 0 && ($harian[$h] ?? 0) >= 1) {
                    continue; // pass pertama: maksimal 1 jam/hari agar tersebar
                }
                foreach ($slots as $jam => [$a, $b]) {
                    if (isset($busyK[$p['kelas']][$h][$jam]) || isset($busyG[$p['guru']][$h][$jam])) {
                        continue;
                    }
                    $busyK[$p['kelas']][$h][$jam] = true;
                    $busyG[$p['guru']][$h][$jam] = true;
                    db_exec('INSERT INTO jadwal_pelajaran (id_semester, id_kelas, hari, jam_ke, jam_mulai, jam_selesai, id_penugasan) VALUES (?,?,?,?,?,?,?)', [$idSem, $p['kelas'], $h, $jam, "$a:00", "$b:00", $p['id']]);
                    $harian[$h] = ($harian[$h] ?? 0) + 1;
                    $ditaruh++;
                    $n++;
                    break;
                }
            }
        }
    }
    $log[] = '  + ' . count($pen) . " penugasan mengajar, $n jam jadwal tanpa bentrok";

    // ---------- nilai (tugas & UTS; UAS kosong karena semester berjalan) ----------
    $c = 0;
    foreach ($pen as $p) {
        foreach ($p['siswa'] as $idS) {
            $tg = mt_rand(70, 98);
            $ut = mt_rand(62, 97);
            $na = nilai_akhir($tg, $ut, null);
            db_exec('INSERT INTO nilai_siswa (id_siswa, id_penugasan, nilai_tugas, nilai_uts, nilai_akhir, predikat) VALUES (?,?,?,?,?,?)', [$idS, $p['id'], $tg, $ut, $na, predikat($na)]);
            $c++;
        }
    }
    $log[] = "  + $c nilai siswa";

    // ---------- presensi guru & rekap (bulan lalu + bulan ini) ----------
    $bulanIni = date('Y-m');
    $bulanLalu = date('Y-m', strtotime('first day of last month'));
    $np = 0;
    foreach ([$bulanLalu, $bulanIni] as $bl) {
        $from = $bl . '-01';
        $to = min(date('Y-m-t', strtotime($from)), date('Y-m-d', strtotime('-1 day')));
        if ($to < $from) {
            continue;
        }
        foreach (hari_kerja_rentang($from, $to) as $tgl) {
            foreach ($guru as $u => $idG) {
                $r = mt_rand(1, 100);
                if ($r <= 3) {
                    presensi_simpan($idG, $tgl, 'Sakit', null, null, 'Sakit (contoh)', 'Manual');
                } elseif ($r <= 4) {
                    presensi_simpan($idG, $tgl, 'Izin', null, null, 'Keperluan keluarga (contoh)', 'Manual');
                } else {
                    $masuk = $r <= 12 ? sprintf('07:%02d', mt_rand(6, 40)) : sprintf('06:%02d', mt_rand(25, 58));
                    presensi_simpan($idG, $tgl, 'Hadir', $masuk, '14:' . sprintf('%02d', mt_rand(0, 40)), '', 'Manual');
                }
                $np++;
            }
        }
        rekap_generate(substr($bl, 5, 2), (int)substr($bl, 0, 4), false, false);
    }
    $log[] = "  + $np presensi guru dan rekap bulanan (bulan lalu & bulan ini)";

    // ---------- presensi siswa: 5 hari kerja terakhir ----------
    $hk = array_slice(hari_kerja_rentang(date('Y-m-d', strtotime('-14 days')), date('Y-m-d', strtotime('-1 day'))), -5);
    $ns = 0;
    foreach ($hk as $tgl) {
        for ($t = 1; $t <= 6; $t++) {
            foreach ($siswaPerKelas[$t] as $idS) {
                $r = mt_rand(1, 100);
                $st = $r <= 94 ? 'Hadir' : ($r <= 97 ? 'Sakit' : ($r <= 99 ? 'Izin' : 'Alfa'));
                db_exec('INSERT IGNORE INTO presensi_siswa (id_siswa, id_kelas, tanggal, status) VALUES (?,?,?,?)', [$idS, $kelas[$t], $tgl, $st]);
                $ns++;
            }
        }
    }
    $log[] = "  + $ns presensi siswa";
    // ---------- portal siswa: kode barcode, akun contoh, tugas ----------
    siswa_pastikan_barcode();
    $nAkun = 0;
    foreach ($siswaPerKelas as $t => $ids) {
        foreach (array_slice($ids, 0, 2) as $idS) { // 2 akun contoh per kelas: username = NIS, sandi sama dengan sandi demo
            $s0 = db_one('SELECT id_siswa, nis FROM siswa WHERE id_siswa = ?', [$idS]);
            $u = new_id('U', 2);
            db_exec("INSERT INTO user (id_user, username, password, akses, must_change_password) VALUES (?,?,?, 'Siswa', 0)", [$u, $s0['nis'], $pass]);
            db_exec('UPDATE siswa SET id_user = ? WHERE id_siswa = ?', [$u, $idS]);
            $nAkun++;
        }
    }
    $nTugas = 0;
    foreach ($pen as $i => $p) {
        foreach ([[-3, 4, 'Latihan soal bab 1'], [0, 10, 'Proyek kelompok / portofolio']] as [$d0, $d1, $jd]) {
            db_exec('INSERT INTO tugas (id_penugasan, judul, deskripsi, tgl_diberikan, tenggat) VALUES (?,?,?,?,?)',
                [$p['id'], $jd, 'Kerjakan dengan rapi dan kumpulkan kepada guru sesuai tenggat.', date('Y-m-d', strtotime("$d0 days")), date('Y-m-d', strtotime("$d1 days"))]);
            $nTugas++;
        }
    }
    $log[] = "  + $nAkun akun siswa contoh (username = NIS, sandi sama dengan sandi demo), kode barcode semua siswa, $nTugas tugas";
    $log[] = '  Demo siap: login admin / kepsek / guru1..guru10 / siswa (username = NIS mis. 26001; semuanya memakai sandi demo yang ditampilkan installer). Proses gaji bulan lalu untuk mencoba alur payroll.';
    return $log;
}
