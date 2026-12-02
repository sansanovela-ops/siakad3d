<?php
/**
 * Daftar langkah migrasi (berurutan). Dijalankan oleh includes/migrator.php.
 * Setiap langkah idempoten: aman untuk instalasi baru dan upgrade dari skema lama
 * (database.sql / database_new.sql + migrasi-migrasi parsial yang lama).
 *
 * Catatan kompatibilitas: tidak memakai "ADD COLUMN IF NOT EXISTS" (tidak ada di MySQL 8)
 * dan tidak memakai fitur khusus satu server, sehingga jalan di MySQL 8/9 dan MariaDB (XAMPP).
 */
return [

    // ==================================================================
    '001_inti_legacy' => function (array &$log) {
        // a) Samakan nama tabel ke huruf kecil (Linux case-sensitive).
        foreach (['user', 'jabatan', 'guru', 'tunjangan', 'rekap_kehadiran', 'penggajian', 'potongan'] as $t) {
            $actual = db_val('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND LOWER(table_name) = ?', [$t]);
            if ($actual && $actual !== $t) {
                mg_exec("RENAME TABLE `$actual` TO `$t`");
                $log[] = "  ~ tabel $actual -> $t";
            }
        }

        // b) Buat tabel inti bila belum ada (instalasi baru).
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS user (
    id_user VARCHAR(15) NOT NULL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    akses ENUM('Admin','Kepala Sekolah','Guru') NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    last_login DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS jabatan (
    id_jabatan VARCHAR(15) NOT NULL PRIMARY KEY,
    nama_jabatan VARCHAR(100) NOT NULL,
    gaji_awal DECIMAL(15,2) NOT NULL DEFAULT 0,
    kenaikan_pertahun DECIMAL(15,2) NOT NULL DEFAULT 0,
    status_aktif ENUM('Aktif','Non-Aktif') DEFAULT 'Aktif',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS tunjangan (
    id_tunjangan VARCHAR(15) NOT NULL PRIMARY KEY,
    tunjangan_suami_istri DECIMAL(15,2) DEFAULT 0,
    tunjangan_anak DECIMAL(15,2) DEFAULT 0,
    tunjangan_beras DECIMAL(15,2) DEFAULT 0,
    tunjangan_kehadiran DECIMAL(15,2) DEFAULT 100000,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS guru (
    id_guru VARCHAR(15) NOT NULL PRIMARY KEY,
    id_user VARCHAR(15) NULL,
    id_jabatan VARCHAR(15) NULL,
    id_tunjangan VARCHAR(15) NULL,
    nipm VARCHAR(20) NOT NULL UNIQUE,
    nama_guru VARCHAR(100) NOT NULL,
    jenis_kelamin VARCHAR(15) NULL,
    no_hp VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    tgl_masuk DATE NOT NULL,
    status_kawin VARCHAR(15) DEFAULT 'Belum Kawin',
    jml_anak INT DEFAULT 0,
    status_aktif ENUM('Aktif','Non-Aktif') DEFAULT 'Aktif',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_guru_nama (nama_guru),
    INDEX idx_guru_status (status_aktif)
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS rekap_kehadiran (
    id_kehadiran VARCHAR(30) NOT NULL PRIMARY KEY,
    id_guru VARCHAR(15) NOT NULL,
    tahun SMALLINT UNSIGNED NOT NULL,
    bulan VARCHAR(2) NOT NULL,
    jml_terlambat INT DEFAULT 0,
    jml_alfa INT DEFAULT 0,
    jml_izin INT DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_guru_bulan_tahun (id_guru, bulan, tahun)
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS penggajian (
    id_penggajian VARCHAR(30) NOT NULL PRIMARY KEY,
    id_guru VARCHAR(15) NOT NULL,
    masa_kerja INT DEFAULT 0,
    gaji_pokok DECIMAL(15,2) DEFAULT 0,
    potongan_bpjs DECIMAL(15,2) DEFAULT 0,
    infak DECIMAL(15,2) DEFAULT 0,
    potongan_terlambat DECIMAL(15,2) DEFAULT 0,
    potongan_bpjs_persen DECIMAL(5,2) DEFAULT 2.00,
    infak_persen DECIMAL(5,2) DEFAULT 2.00,
    gaji_kotor DECIMAL(15,2) DEFAULT 0,
    total_potongan DECIMAL(15,2) DEFAULT 0,
    gaji_bersih DECIMAL(15,2) DEFAULT 0,
    tgl_input DATE NOT NULL,
    bulan_penggajian VARCHAR(2) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_penggajian_bulan (bulan_penggajian),
    INDEX idx_penggajian_tgl (tgl_input)
) {ENGINE}
SQL);

        // c) Upgrade skema lama: lengkapi kolom yang mungkin hilang/ketinggalan.
        mg_add_col('user', 'aktif', 'TINYINT(1) NOT NULL DEFAULT 1', $log);
        mg_add_col('user', 'must_change_password', 'TINYINT(1) NOT NULL DEFAULT 0', $log);
        mg_add_col('user', 'last_login', 'DATETIME NULL', $log);
        mg_add_col('jabatan', 'kenaikan_pertahun', 'DECIMAL(15,2) NOT NULL DEFAULT 0', $log);
        mg_add_col('jabatan', 'status_aktif', "ENUM('Aktif','Non-Aktif') DEFAULT 'Aktif'", $log);
        mg_add_col('tunjangan', 'tunjangan_kehadiran', 'DECIMAL(15,2) DEFAULT 100000', $log);
        mg_add_col('guru', 'id_tunjangan', 'VARCHAR(15) NULL', $log);
        mg_add_col('guru', 'status_aktif', "ENUM('Aktif','Non-Aktif') DEFAULT 'Aktif'", $log);

        // Skema v1: rekap_kehadiran.id_rekap -> id_kehadiran
        if (mg_col_exists('rekap_kehadiran', 'id_rekap') && !mg_col_exists('rekap_kehadiran', 'id_kehadiran')) {
            mg_exec('ALTER TABLE rekap_kehadiran CHANGE COLUMN id_rekap id_kehadiran VARCHAR(30) NOT NULL');
            $log[] = '  ~ rekap_kehadiran.id_rekap -> id_kehadiran';
        }
        if (mg_col_exists('rekap_kehadiran', 'id_kehadiran')) {
            mg_exec('ALTER TABLE rekap_kehadiran MODIFY COLUMN id_kehadiran VARCHAR(30) NOT NULL');
        }
        mg_add_col('penggajian', 'potongan_terlambat', 'DECIMAL(15,2) DEFAULT 0', $log);
        mg_add_col('penggajian', 'potongan_bpjs_persen', 'DECIMAL(5,2) DEFAULT 2.00', $log);
        mg_add_col('penggajian', 'infak_persen', 'DECIMAL(5,2) DEFAULT 2.00', $log);
        if (mg_col_exists('penggajian', 'id_penggajian')) {
            mg_exec('ALTER TABLE penggajian MODIFY COLUMN id_penggajian VARCHAR(30) NOT NULL');
        }

        // Skema v1: tunjangan terikat jabatan -> pindahkan ke guru.id_tunjangan lalu lepas kolom id_jabatan.
        if (mg_col_exists('tunjangan', 'id_jabatan')) {
            db_exec('UPDATE guru g JOIN tunjangan t ON t.id_jabatan = g.id_jabatan SET g.id_tunjangan = t.id_tunjangan WHERE g.id_tunjangan IS NULL');
            mg_drop_fks_on_column('tunjangan', 'id_jabatan');
            if (mg_index_exists('tunjangan', 'unique_jabatan_tunjangan')) {
                mg_exec('ALTER TABLE tunjangan DROP INDEX unique_jabatan_tunjangan');
            }
            mg_exec('ALTER TABLE tunjangan DROP COLUMN id_jabatan');
            $log[] = '  ~ tunjangan.id_jabatan dilepas (relasi kini lewat guru.id_tunjangan)';
        }
        // Skema v2 menghapus kolom tunjangan_* dari penggajian; snapshot dikembalikan di langkah 005.

        // d) Foreign key (best effort pada DB lama; pasti pada instalasi baru).
        mg_try_fk('guru', 'fk_guru_user', 'FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE SET NULL ON UPDATE CASCADE', $log);
        mg_try_fk('guru', 'fk_guru_jabatan', 'FOREIGN KEY (id_jabatan) REFERENCES jabatan(id_jabatan) ON DELETE SET NULL ON UPDATE CASCADE', $log);
        mg_try_fk('guru', 'fk_guru_tunjangan', 'FOREIGN KEY (id_tunjangan) REFERENCES tunjangan(id_tunjangan) ON DELETE SET NULL ON UPDATE CASCADE', $log);
        mg_try_fk('rekap_kehadiran', 'fk_rekap_guru', 'FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE', $log);

        // Penggajian: data keuangan TIDAK boleh ikut terhapus saat guru dihapus -> RESTRICT.
        mg_drop_fks_on_column('penggajian', 'id_guru');
        mg_try_fk('penggajian', 'fk_penggajian_guru', 'FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE RESTRICT ON UPDATE CASCADE', $log);
    },

    // ==================================================================
    '002_pengaturan_audit_kalender' => function (array &$log) {
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS pengaturan (
    kunci VARCHAR(60) NOT NULL PRIMARY KEY,
    nilai TEXT NULL,
    kelompok VARCHAR(30) NOT NULL DEFAULT 'umum',
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS audit_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_user VARCHAR(15) NULL,
    username VARCHAR(50) NULL,
    aksi VARCHAR(60) NOT NULL,
    tabel VARCHAR(60) NULL,
    ref VARCHAR(60) NULL,
    detail TEXT NULL,
    ip VARCHAR(45) NULL,
    INDEX idx_audit_waktu (waktu),
    INDEX idx_audit_aksi (aksi)
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS login_attempt (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    sukses TINYINT(1) NOT NULL DEFAULT 0,
    waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_la_user (username, waktu),
    INDEX idx_la_ip (ip, waktu)
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS kalender_akademik (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tgl_mulai DATE NOT NULL,
    tgl_selesai DATE NOT NULL,
    jenis VARCHAR(30) NOT NULL DEFAULT 'Libur Nasional',
    nama VARCHAR(150) NOT NULL,
    libur TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_kal_tgl (tgl_mulai, tgl_selesai)
) {ENGINE}
SQL);

        $defaults = [
            // identitas sekolah
            ['sekolah', 'nama_sekolah', 'SD, SMP, SMA Terbuka'],
            ['sekolah', 'npsn', ''], ['sekolah', 'alamat_sekolah', ''], ['sekolah', 'kota', 'Bantul'],
            ['sekolah', 'telepon_sekolah', ''], ['sekolah', 'email_sekolah', ''],
            ['sekolah', 'nama_kepsek', ''], ['sekolah', 'nipm_kepsek', ''],
            // kehadiran guru
            ['presensi', 'jam_masuk', '07:00'], ['presensi', 'toleransi_menit', '0'], ['presensi', 'jam_pulang', '14:00'],
            ['presensi', 'hari_kerja', '1,2,3,4,5'], ['presensi', 'presensi_mandiri', '1'],
            ['presensi', 'batas_ip', ''], ['presensi', 'geofence_aktif', '0'],
            ['presensi', 'geofence_lat', ''], ['presensi', 'geofence_lng', ''], ['presensi', 'geofence_radius', '150'],
            // payroll (default meniru perilaku program lama agar nominal tidak berubah diam-diam)
            ['payroll', 'persen_bpjs', '2'], ['payroll', 'persen_infak', '2'],
            ['payroll', 'maks_anak_tunjangan', '2'], ['payroll', 'kenaikan_default', '50000'],
            ['payroll', 'mode_tunj_kehadiran', 'tetap'], ['payroll', 'tunj_kehadiran_default', '100000'],
            ['payroll', 'mode_potongan_alfa', 'nonaktif'], ['payroll', 'potongan_alfa_nominal', '0'],
            ['payroll', 'tier_terlambat', json_encode([
                ['min' => 1, 'max' => 3, 'tipe' => 'per_kali', 'nilai' => 5000],
                ['min' => 4, 'max' => 4, 'tipe' => 'tetap', 'nilai' => 20000],
                ['min' => 5, 'max' => 5, 'tipe' => 'tetap', 'nilai' => 25000],
                ['min' => 6, 'max' => 999, 'tipe' => 'tetap', 'nilai' => 100000],
            ])],
            ['payroll', 'admin_boleh_setujui', '0'],
            // akademik
            ['akademik', 'bobot_tugas', '30'], ['akademik', 'bobot_uts', '30'], ['akademik', 'bobot_uas', '40'],
            ['akademik', 'batas_a', '90'], ['akademik', 'batas_b', '80'], ['akademik', 'batas_c', '70'],
            ['akademik', 'kkm_default', '70'], ['akademik', 'kapasitas_kelas', '32'],
        ];
        foreach ($defaults as [$grp, $k, $v]) {
            db_exec('INSERT IGNORE INTO pengaturan (kunci, nilai, kelompok) VALUES (?,?,?)', [$k, $v, $grp]);
        }
        $log[] = '  + pengaturan bawaan';
    },

    // ==================================================================
    '003_administrasi_guru' => function (array &$log) {
        $cols = [
            'nik' => 'VARCHAR(20) NULL', 'nuptk' => 'VARCHAR(20) NULL', 'npwp' => 'VARCHAR(25) NULL',
            'tempat_lahir' => 'VARCHAR(60) NULL', 'tgl_lahir' => 'DATE NULL', 'agama' => 'VARCHAR(20) NULL',
            'alamat' => 'TEXT NULL', 'pendidikan_terakhir' => 'VARCHAR(30) NULL',
            'status_kepegawaian' => "VARCHAR(30) NOT NULL DEFAULT 'GTY'",
            'tgl_akhir_kontrak' => 'DATE NULL', 'tugas_tambahan' => 'VARCHAR(100) NULL',
            'sertifikasi' => "VARCHAR(10) NOT NULL DEFAULT 'Belum'", 'no_sertifikat_pendidik' => 'VARCHAR(50) NULL',
            'nama_bank' => 'VARCHAR(40) NULL', 'no_rekening' => 'VARCHAR(40) NULL', 'atas_nama_rekening' => 'VARCHAR(100) NULL',
            'tgl_nonaktif' => 'DATE NULL', 'alasan_nonaktif' => 'VARCHAR(200) NULL',
        ];
        foreach ($cols as $c => $def) {
            mg_add_col('guru', $c, $def, $log);
        }
        $G = mg_col_spec('guru', 'id_guru');
        $sub = ['{GURU_ID}' => $G];

        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS guru_pendidikan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    jenjang VARCHAR(20) NOT NULL,
    institusi VARCHAR(120) NOT NULL,
    jurusan VARCHAR(100) NULL,
    tahun_lulus SMALLINT UNSIGNED NULL,
    no_ijazah VARCHAR(60) NULL,
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS guru_riwayat_sk (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    jenis VARCHAR(40) NOT NULL DEFAULT 'SK Pengangkatan',
    no_sk VARCHAR(80) NOT NULL,
    tgl_sk DATE NULL,
    tmt DATE NULL,
    keterangan VARCHAR(200) NULL,
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS guru_pelatihan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    nama_pelatihan VARCHAR(150) NOT NULL,
    penyelenggara VARCHAR(120) NULL,
    tahun SMALLINT UNSIGNED NULL,
    jam SMALLINT UNSIGNED NULL,
    no_sertifikat VARCHAR(80) NULL,
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS guru_dokumen (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    jenis VARCHAR(40) NOT NULL,
    nomor VARCHAR(80) NULL,
    tgl_terbit DATE NULL,
    berlaku_sampai DATE NULL,
    file_path VARCHAR(255) NOT NULL,
    file_asli VARCHAR(200) NOT NULL,
    ukuran INT UNSIGNED NOT NULL DEFAULT 0,
    diunggah_oleh VARCHAR(15) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dok_berlaku (berlaku_sampai),
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS pengajuan_izin (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    jenis ENUM('Izin','Sakit','Cuti','Dinas') NOT NULL DEFAULT 'Izin',
    tgl_mulai DATE NOT NULL,
    tgl_selesai DATE NOT NULL,
    jumlah_hari SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    alasan VARCHAR(500) NOT NULL,
    lampiran VARCHAR(255) NULL,
    status ENUM('Menunggu','Disetujui','Ditolak','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
    diputuskan_oleh VARCHAR(15) NULL,
    tgl_keputusan DATETIME NULL,
    catatan_keputusan VARCHAR(300) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_izin_status (status),
    INDEX idx_izin_tgl (tgl_mulai, tgl_selesai),
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);
    },

    // ==================================================================
    '004_presensi_harian_guru' => function (array &$log) {
        $sub = ['{GURU_ID}' => mg_col_spec('guru', 'id_guru')];
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS presensi_guru (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    tanggal DATE NOT NULL,
    status ENUM('Hadir','Izin','Sakit','Cuti','Dinas','Alfa') NOT NULL DEFAULT 'Hadir',
    jam_masuk TIME NULL,
    jam_pulang TIME NULL,
    menit_terlambat SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    keterangan VARCHAR(200) NULL,
    sumber ENUM('Manual','Mandiri','Izin') NOT NULL DEFAULT 'Manual',
    id_izin INT UNSIGNED NULL,
    lat DECIMAL(10,7) NULL,
    lng DECIMAL(10,7) NULL,
    ip VARCHAR(45) NULL,
    dicatat_oleh VARCHAR(15) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_presensi_guru_tgl (id_guru, tanggal),
    INDEX idx_presensi_tgl (tanggal),
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_izin) REFERENCES pengajuan_izin(id) ON DELETE SET NULL ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);

        // rekap bulanan menyimpan lebih banyak rincian (dipakai payroll & laporan)
        foreach ([
            'jml_hadir' => 'INT NOT NULL DEFAULT 0', 'jml_sakit' => 'INT NOT NULL DEFAULT 0',
            'jml_cuti' => 'INT NOT NULL DEFAULT 0', 'jml_dinas' => 'INT NOT NULL DEFAULT 0',
            'hari_kerja' => 'INT NOT NULL DEFAULT 0', 'menit_terlambat' => 'INT NOT NULL DEFAULT 0',
            'belum_diisi' => 'INT NOT NULL DEFAULT 0',
            'sumber' => "VARCHAR(10) NOT NULL DEFAULT 'Manual'",
        ] as $c => $def) {
            mg_add_col('rekap_kehadiran', $c, $def, $log);
        }
    },

    // ==================================================================
    '005_payroll_lengkap' => function (array &$log) {
        $sub = ['{GURU_ID}' => mg_col_spec('guru', 'id_guru')];

        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS komponen_gaji (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis ENUM('Pendapatan','Potongan') NOT NULL DEFAULT 'Pendapatan',
    metode ENUM('Tetap','Persen_Pokok','Per_JTM') NOT NULL DEFAULT 'Tetap',
    nilai DECIMAL(15,2) NOT NULL DEFAULT 0,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    urutan SMALLINT NOT NULL DEFAULT 100
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS guru_komponen (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    id_komponen INT UNSIGNED NOT NULL,
    nilai_override DECIMAL(15,2) NULL,
    berlaku_dari DATE NULL,
    berlaku_sampai DATE NULL,
    catatan VARCHAR(150) NULL,
    UNIQUE KEY uq_guru_komponen (id_guru, id_komponen),
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_komponen) REFERENCES komponen_gaji(id) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS penyesuaian_gaji (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    bulan CHAR(2) NOT NULL,
    tahun SMALLINT UNSIGNED NOT NULL,
    jenis ENUM('Pendapatan','Potongan') NOT NULL DEFAULT 'Pendapatan',
    nama VARCHAR(100) NOT NULL,
    nominal DECIMAL(15,2) NOT NULL DEFAULT 0,
    catatan VARCHAR(200) NULL,
    dibuat_oleh VARCHAR(15) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pen_periode (bulan, tahun),
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);

        $legacyHadStatus = mg_col_exists('penggajian', 'status');
        $cols = [
            'tahun_penggajian' => 'SMALLINT UNSIGNED NULL',
            'tunjangan_beras' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'tunjangan_kehadiran' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'tunjangan_suami_istri' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'tunjangan_anak' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'pendapatan_lain' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'potongan_alfa' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'potongan_lain' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'pph21' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'jml_terlambat' => 'INT NOT NULL DEFAULT 0',
            'jml_alfa' => 'INT NOT NULL DEFAULT 0',
            'hari_kerja' => 'INT NOT NULL DEFAULT 0',
            'status' => "ENUM('Draft','Disetujui','Dibayar') NOT NULL DEFAULT 'Draft'",
            'no_slip' => 'VARCHAR(40) NULL',
            'disetujui_oleh' => 'VARCHAR(15) NULL',
            'tgl_disetujui' => 'DATETIME NULL',
            'tgl_bayar' => 'DATE NULL',
            'dibuat_oleh' => 'VARCHAR(15) NULL',
            'data_lama' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'catatan' => 'VARCHAR(300) NULL',
        ];
        foreach ($cols as $c => $def) {
            mg_add_col('penggajian', $c, $def, $log);
        }

        if (!$legacyHadStatus) {
            // Baris yang sudah ada sebelum migrasi = data historis: tetap terlihat oleh guru (Disetujui)
            // dan komponen tunjangannya dipulihkan dari master (sebelumnya hanya dihitung saat tampil).
            $n = db_exec("UPDATE penggajian SET status = 'Disetujui', data_lama = 1");
            db_exec('UPDATE penggajian SET tahun_penggajian = YEAR(tgl_input) WHERE tahun_penggajian IS NULL');
            db_exec("UPDATE penggajian p JOIN guru g ON g.id_guru = p.id_guru LEFT JOIN tunjangan t ON t.id_tunjangan = g.id_tunjangan
                SET p.tunjangan_beras = COALESCE(t.tunjangan_beras, 0),
                    p.tunjangan_kehadiran = COALESCE(t.tunjangan_kehadiran, 100000),
                    p.tunjangan_suami_istri = IF(g.status_kawin IN ('Kawin','Menikah','menikah'), COALESCE(t.tunjangan_suami_istri, 0), 0),
                    p.tunjangan_anak = LEAST(COALESCE(g.jml_anak,0), 2) * COALESCE(t.tunjangan_anak, 0)
                WHERE p.data_lama = 1");
            db_exec("UPDATE penggajian SET catatan = 'Data sebelum migrasi: rincian tunjangan dipulihkan dari master saat migrasi.' WHERE data_lama = 1 AND catatan IS NULL");
            $log[] = "  ~ $n baris penggajian lama ditandai Disetujui (data historis)";
        }
        db_exec('UPDATE penggajian SET tahun_penggajian = YEAR(tgl_input) WHERE tahun_penggajian IS NULL');

        // Periode gaji kini eksplisit (bulan + tahun), tidak lagi bergantung pada tanggal input.
        if (!mg_index_exists('penggajian', 'uq_penggajian_periode')) {
            $dup = (int)db_val('SELECT COUNT(*) FROM (SELECT 1 FROM penggajian GROUP BY id_guru, bulan_penggajian, tahun_penggajian HAVING COUNT(*) > 1) d');
            if ($dup === 0) {
                mg_exec('ALTER TABLE penggajian ADD UNIQUE KEY uq_penggajian_periode (id_guru, bulan_penggajian, tahun_penggajian)');
                $log[] = '  + unique key periode penggajian';
            } else {
                $log[] = "  ! $dup kombinasi guru/bulan/tahun ganda di penggajian — unique key periode dilewati; rapikan data lalu jalankan ulang.";
            }
        }

        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS penggajian_detail (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_penggajian VARCHAR(30) NOT NULL,
    kode VARCHAR(30) NOT NULL,
    nama VARCHAR(120) NOT NULL,
    jenis ENUM('Pendapatan','Potongan') NOT NULL,
    nominal DECIMAL(15,2) NOT NULL DEFAULT 0,
    keterangan VARCHAR(200) NULL,
    urutan SMALLINT NOT NULL DEFAULT 100,
    INDEX idx_pd_gaji (id_penggajian),
    FOREIGN KEY (id_penggajian) REFERENCES penggajian(id_penggajian) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);

        foreach ([
            ['WALI_KELAS', 'Tunjangan Wali Kelas', 'Pendapatan', 'Tetap', 10],
            ['SERTIFIKASI', 'Tunjangan Sertifikasi/Inpassing', 'Pendapatan', 'Tetap', 20],
            ['HONOR_JTM', 'Honor per JTM', 'Pendapatan', 'Per_JTM', 30],
            ['EKSKUL', 'Honor Ekstrakurikuler', 'Pendapatan', 'Tetap', 40],
            ['POT_KOPERASI', 'Potongan Koperasi', 'Potongan', 'Tetap', 110],
            ['POT_KASBON', 'Cicilan Kasbon', 'Potongan', 'Tetap', 120],
        ] as [$kode, $nama, $jenis, $metode, $urut]) {
            db_exec('INSERT IGNORE INTO komponen_gaji (kode, nama, jenis, metode, nilai, urutan) VALUES (?,?,?,?,0,?)', [$kode, $nama, $jenis, $metode, $urut]);
        }
    },

    // ==================================================================
    '006_siakad' => function (array &$log) {
        $sub = ['{GURU_ID}' => mg_col_spec('guru', 'id_guru')];

        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS tahun_ajaran (
    id_ta INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(20) NOT NULL UNIQUE,
    tgl_mulai DATE NOT NULL,
    tgl_selesai DATE NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 0
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS semester (
    id_semester INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_ta INT UNSIGNED NOT NULL,
    nama ENUM('Ganjil','Genap') NOT NULL,
    tgl_mulai DATE NOT NULL,
    tgl_selesai DATE NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_semester (id_ta, nama),
    FOREIGN KEY (id_ta) REFERENCES tahun_ajaran(id_ta) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS kelas (
    id_kelas INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_ta INT UNSIGNED NOT NULL,
    tingkat TINYINT UNSIGNED NOT NULL,
    nama_kelas VARCHAR(20) NOT NULL,
    id_wali {GURU_ID} NULL,
    ruang VARCHAR(30) NULL,
    kapasitas SMALLINT UNSIGNED NOT NULL DEFAULT 32,
    UNIQUE KEY uq_kelas (id_ta, nama_kelas),
    FOREIGN KEY (id_ta) REFERENCES tahun_ajaran(id_ta) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_wali) REFERENCES guru(id_guru) ON DELETE SET NULL ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS siswa (
    id_siswa INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(20) NULL UNIQUE,
    nisn VARCHAR(20) NULL,
    nik VARCHAR(20) NULL,
    nama_siswa VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L','P') NOT NULL,
    tempat_lahir VARCHAR(60) NULL,
    tgl_lahir DATE NULL,
    agama VARCHAR(20) NULL DEFAULT 'Islam',
    alamat TEXT NULL,
    nama_ayah VARCHAR(100) NULL,
    pekerjaan_ayah VARCHAR(80) NULL,
    nama_ibu VARCHAR(100) NULL,
    pekerjaan_ibu VARCHAR(80) NULL,
    nama_wali VARCHAR(100) NULL,
    no_hp_ortu VARCHAR(20) NULL,
    tgl_masuk DATE NULL,
    status ENUM('Aktif','Lulus','Pindah','Keluar') NOT NULL DEFAULT 'Aktif',
    tgl_status DATE NULL,
    catatan VARCHAR(300) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_siswa_nama (nama_siswa),
    INDEX idx_siswa_status (status)
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS siswa_kelas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    id_ta INT UNSIGNED NOT NULL,
    no_absen SMALLINT UNSIGNED NULL,
    hasil ENUM('Berjalan','Naik','Tinggal','Lulus','Pindah') NOT NULL DEFAULT 'Berjalan',
    UNIQUE KEY uq_siswa_ta (id_siswa, id_ta),
    INDEX idx_sk_kelas (id_kelas),
    FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_ta) REFERENCES tahun_ajaran(id_ta) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS mapel (
    id_mapel INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(15) NOT NULL UNIQUE,
    nama_mapel VARCHAR(80) NOT NULL,
    kelompok VARCHAR(40) NOT NULL DEFAULT 'Umum',
    kkm TINYINT UNSIGNED NOT NULL DEFAULT 70,
    urutan SMALLINT NOT NULL DEFAULT 100,
    aktif TINYINT(1) NOT NULL DEFAULT 1
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS penugasan_mengajar (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_semester INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    id_mapel INT UNSIGNED NOT NULL,
    id_guru {GURU_ID} NOT NULL,
    jam_per_minggu TINYINT UNSIGNED NOT NULL DEFAULT 2,
    UNIQUE KEY uq_penugasan (id_semester, id_kelas, id_mapel),
    INDEX idx_pm_guru (id_guru),
    FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_mapel) REFERENCES mapel(id_mapel) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE RESTRICT ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS jadwal_pelajaran (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_semester INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    hari TINYINT UNSIGNED NOT NULL,
    jam_ke TINYINT UNSIGNED NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    id_penugasan INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_jadwal (id_semester, id_kelas, hari, jam_ke),
    FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_penugasan) REFERENCES penugasan_mengajar(id) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS presensi_siswa (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    status ENUM('Hadir','Sakit','Izin','Alfa') NOT NULL DEFAULT 'Hadir',
    keterangan VARCHAR(150) NULL,
    dicatat_oleh VARCHAR(15) NULL,
    UNIQUE KEY uq_ps (id_siswa, tanggal),
    INDEX idx_ps_kelas_tgl (id_kelas, tanggal),
    FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS nilai_siswa (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT UNSIGNED NOT NULL,
    id_penugasan INT UNSIGNED NOT NULL,
    nilai_tugas DECIMAL(5,2) NULL,
    nilai_uts DECIMAL(5,2) NULL,
    nilai_uas DECIMAL(5,2) NULL,
    nilai_akhir DECIMAL(5,2) NULL,
    predikat CHAR(1) NULL,
    deskripsi VARCHAR(255) NULL,
    dinilai_oleh VARCHAR(15) NULL,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_nilai (id_siswa, id_penugasan),
    FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_penugasan) REFERENCES penugasan_mengajar(id) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS rapor_catatan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_semester INT UNSIGNED NOT NULL,
    id_siswa INT UNSIGNED NOT NULL,
    sikap_spiritual VARCHAR(20) NULL,
    sikap_sosial VARCHAR(20) NULL,
    catatan_wali TEXT NULL,
    keputusan ENUM('','Naik','Tinggal') NOT NULL DEFAULT '',
    UNIQUE KEY uq_rapor (id_semester, id_siswa),
    FOREIGN KEY (id_semester) REFERENCES semester(id_semester) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS mutasi_siswa (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT UNSIGNED NOT NULL,
    jenis ENUM('Masuk','Pindah','Keluar','Lulus') NOT NULL,
    tanggal DATE NOT NULL,
    sekolah_asal_tujuan VARCHAR(150) NULL,
    alasan VARCHAR(255) NULL,
    no_surat VARCHAR(60) NULL,
    dicatat_oleh VARCHAR(15) NULL,
    FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);

        foreach ([
            ['PAI', 'Pendidikan Agama Islam dan Budi Pekerti', 'Umum', 10],
            ['PANCA', 'Pendidikan Pancasila', 'Umum', 20],
            ['BIND', 'Bahasa Indonesia', 'Umum', 30],
            ['MTK', 'Matematika', 'Umum', 40],
            ['IPAS', 'Ilmu Pengetahuan Alam dan Sosial', 'Umum', 50],
            ['PJOK', 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'Umum', 60],
            ['SBDP', 'Seni dan Budaya', 'Umum', 70],
            ['BING', 'Bahasa Inggris', 'Muatan Lokal', 80],
            ['BJAWA', 'Bahasa Jawa', 'Muatan Lokal', 90],
            ['ALISLAM', 'Al-Islam', 'Al-Islam & Kemuhammadiyahan', 100],
            ['KMD', 'Kemuhammadiyahan', 'Al-Islam & Kemuhammadiyahan', 110],
            ['BARAB', 'Bahasa Arab', 'Al-Islam & Kemuhammadiyahan', 120],
        ] as [$kode, $nama, $kel, $urut]) {
            db_exec('INSERT IGNORE INTO mapel (kode, nama_mapel, kelompok, kkm, urutan) VALUES (?,?,?,70,?)', [$kode, $nama, $kel, $urut]);
        }
    },

    // ==================================================================
    '007_nama_paket_tunjangan' => function (array &$log) {
        mg_add_col('tunjangan', 'nama_paket', 'VARCHAR(80) NULL', $log);
        db_exec("UPDATE tunjangan SET nama_paket = CONCAT('Paket ', id_tunjangan) WHERE nama_paket IS NULL OR nama_paket = ''");
    },

    // ==================================================================
    // Presensi guru berbasis wajah + lokasi wajib, akun siswa, barcode siswa, tugas.
    '008_wajah_siswa_tugas' => function (array &$log) {
        // a) Role Siswa pada tabel user
        mg_exec("ALTER TABLE user MODIFY akses ENUM('Admin','Kepala Sekolah','Guru','Siswa') NOT NULL");

        // b) Siswa: akun login + kode barcode kartu
        $uid = mg_col_spec('user', 'id_user');
        mg_add_col('siswa', 'id_user', "$uid NULL", $log);
        mg_add_col('siswa', 'kode_barcode', 'VARCHAR(30) NULL', $log);
        if (!mg_index_exists('siswa', 'uq_siswa_barcode')) {
            mg_exec('ALTER TABLE siswa ADD UNIQUE KEY uq_siswa_barcode (kode_barcode)');
        }
        if (!mg_index_exists('siswa', 'idx_siswa_user')) {
            mg_exec('ALTER TABLE siswa ADD INDEX idx_siswa_user (id_user)');
        }
        mg_try_fk('siswa', 'fk_siswa_user', 'FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE SET NULL ON UPDATE CASCADE', $log);
        // kode barcode acak dibuat otomatis oleh includes/siswa.php (siswa_pastikan_barcode) saat dibutuhkan

        // c) Presensi siswa: jam & sumber (Manual / Barcode)
        mg_add_col('presensi_siswa', 'jam_masuk', 'TIME NULL', $log);
        mg_add_col('presensi_siswa', 'sumber', "ENUM('Manual','Barcode') NOT NULL DEFAULT 'Manual'", $log);

        // d) Wajah guru (template 128 angka dari face-api; BUKAN foto)
        $sub = ['{GURU_ID}' => mg_col_spec('guru', 'id_guru')];
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS guru_wajah (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    descriptor MEDIUMTEXT NOT NULL,
    foto VARCHAR(255) NULL,
    didaftarkan_oleh VARCHAR(15) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_wajah_guru (id_guru),
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);

        // e) Bukti presensi guru: skor wajah, foto, akurasi GPS, jarak ke sekolah
        mg_exec("ALTER TABLE presensi_guru MODIFY sumber ENUM('Manual','Mandiri','Izin','Wajah') NOT NULL DEFAULT 'Manual'");
        foreach ([
            'skor_wajah'  => 'DECIMAL(5,4) NULL',
            'foto_masuk'  => 'VARCHAR(255) NULL',
            'foto_pulang' => 'VARCHAR(255) NULL',
            'akurasi_m'   => 'SMALLINT UNSIGNED NULL',
            'jarak_m'     => 'INT UNSIGNED NULL',
            'lat_pulang'  => 'DECIMAL(10,7) NULL',
            'lng_pulang'  => 'DECIMAL(10,7) NULL',
            'skor_pulang' => 'DECIMAL(5,4) NULL',
        ] as $c => $def) {
            mg_add_col('presensi_guru', $c, $def, $log);
        }

        // f) Tugas dari guru (per penugasan mengajar)
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS tugas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_penugasan INT UNSIGNED NOT NULL,
    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT NULL,
    tgl_diberikan DATE NOT NULL,
    tenggat DATE NULL,
    lampiran VARCHAR(255) NULL,
    lampiran_nama VARCHAR(150) NULL,
    dibuat_oleh VARCHAR(15) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tugas_pen (id_penugasan, tgl_diberikan),
    FOREIGN KEY (id_penugasan) REFERENCES penugasan_mengajar(id) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);

        // g) Pengaturan baru
        foreach ([
            ['presensi', 'wajah_ambang', '0.50'],
            ['presensi', 'geofence_akurasi_maks', '100'],
            ['presensi', 'jam_masuk_siswa', '07:15'],
            ['presensi', 'scan_siswa_aktif', '1'],
        ] as [$grp, $k, $v]) {
            db_exec('INSERT IGNORE INTO pengaturan (kunci, nilai, kelompok) VALUES (?,?,?)', [$k, $v, $grp]);
        }
        $log[] = '  + pengaturan wajah/geofence/scan siswa';
    },
    '009_lacak_lokasi' => function (array &$log) {
        $sub = ['{GURU_ID}' => mg_col_spec('guru', 'id_guru')];

        // Titik lokasi mentah selama jam KBM (setelah presensi masuk)
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS lacak_lokasi (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    tanggal DATE NOT NULL,
    waktu DATETIME NOT NULL,
    lat DECIMAL(10,7) NOT NULL,
    lng DECIMAL(10,7) NOT NULL,
    akurasi_m SMALLINT UNSIGNED NULL,
    jarak_m INT UNSIGNED NULL,
    di_dalam TINYINT(1) NOT NULL DEFAULT 1,
    valid TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_lacak_guru_waktu (id_guru, waktu),
    INDEX idx_lacak_tanggal (tanggal),
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);

        // Kejadian: diam (berhenti di satu tempat), keluar (keluar radius sekolah), sinyal_hilang (data terputus)
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS lacak_kejadian (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_guru {GURU_ID} NOT NULL,
    tanggal DATE NOT NULL,
    jenis ENUM('diam','keluar','sinyal_hilang') NOT NULL,
    mulai DATETIME NOT NULL,
    selesai DATETIME NOT NULL,
    berlangsung TINYINT(1) NOT NULL DEFAULT 1,
    lat DECIMAL(10,7) NULL,
    lng DECIMAL(10,7) NULL,
    jarak_m INT UNSIGNED NULL,
    zona VARCHAR(80) NULL,
    dalam_kbm TINYINT(1) NOT NULL DEFAULT 0,
    keterangan VARCHAR(200) NULL,
    dibaca TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_kej_guru_tgl (id_guru, tanggal),
    INDEX idx_kej_tgl_jenis (tanggal, jenis, dibaca),
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);

        // Status terakhir per guru (mesin keadaan pelacakan hari ini)
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS lacak_status (
    id_guru {GURU_ID} NOT NULL PRIMARY KEY,
    tanggal DATE NOT NULL,
    waktu DATETIME NULL,
    waktu_terima DATETIME NULL,
    lat DECIMAL(10,7) NULL,
    lng DECIMAL(10,7) NULL,
    akurasi_m SMALLINT UNSIGNED NULL,
    jarak_m INT UNSIGNED NULL,
    di_dalam TINYINT(1) NOT NULL DEFAULT 1,
    luar_sejak DATETIME NULL,
    id_kej_keluar INT UNSIGNED NULL,
    jangkar_lat DECIMAL(10,7) NULL,
    jangkar_lng DECIMAL(10,7) NULL,
    jangkar_sejak DATETIME NULL,
    id_kej_diam INT UNSIGNED NULL,
    berhenti TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);

        // Zona bernama (ruang guru, lapangan, kantin, ...) untuk memberi label tempat guru diam
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS lacak_zona (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL,
    lat DECIMAL(10,7) NOT NULL,
    lng DECIMAL(10,7) NOT NULL,
    radius_m SMALLINT UNSIGNED NOT NULL DEFAULT 20,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) {ENGINE}
SQL);

        foreach ([
            ['lacak', 'lacak_aktif', '1'],
            ['lacak', 'kbm_mulai', '07:00'],
            ['lacak', 'kbm_selesai', '13:00'],
            ['lacak', 'lacak_interval_detik', '30'],
            ['lacak', 'lacak_toleransi_keluar_detik', '60'],
            ['lacak', 'lacak_diam_menit', '5'],
            ['lacak', 'lacak_diam_radius', '25'],
            ['lacak', 'lacak_hilang_menit', '3'],
            ['lacak', 'lacak_simpan_hari', '90'],
        ] as [$grp, $k, $v]) {
            db_exec('INSERT IGNORE INTO pengaturan (kunci, nilai, kelompok) VALUES (?,?,?)', [$k, $v, $grp]);
        }
        $log[] = '  + tabel lacak_lokasi/kejadian/status/zona + pengaturan live tracking';
    },

    '010_checkin_kelas' => function (array &$log) {
        $sub = ['{GURU_ID}' => mg_col_spec('guru', 'id_guru')];

        // Check-in guru di kelas per jam pelajaran (foto selfie kelas + lokasi). Satu check-in per kelas per JP per hari.
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS checkin_kelas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    jam_ke TINYINT UNSIGNED NOT NULL,
    id_jadwal INT UNSIGNED NULL,
    id_mapel INT UNSIGNED NULL,
    id_guru {GURU_ID} NOT NULL,
    id_guru_jadwal {GURU_ID} NULL,
    is_pengganti TINYINT(1) NOT NULL DEFAULT 0,
    waktu DATETIME NOT NULL,
    menit_terlambat SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    foto VARCHAR(160) NULL,
    lat DECIMAL(10,7) NULL,
    lng DECIMAL(10,7) NULL,
    akurasi_m SMALLINT UNSIGNED NULL,
    jarak_m INT UNSIGNED NULL,
    catatan VARCHAR(150) NULL,
    UNIQUE KEY uq_checkin (tanggal, id_kelas, jam_ke),
    INDEX idx_checkin_guru (id_guru, tanggal),
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_guru) REFERENCES guru(id_guru) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL, $sub);

        foreach ([
            ['checkin', 'checkin_aktif', '1'],
            ['checkin', 'checkin_awal_menit', '10'],
            ['checkin', 'checkin_toleransi_menit', '10'],
            ['checkin', 'checkin_butuh_presensi', '1'],
            ['checkin', 'checkin_pengganti', '1'],
        ] as [$grp, $k, $v]) {
            db_exec('INSERT IGNORE INTO pengaturan (kunci, nilai, kelompok) VALUES (?,?,?)', [$k, $v, $grp]);
        }
        $log[] = '  + tabel checkin_kelas + pengaturan check-in kelas';
    },

    '011_nama_sekolah_umum' => function (array &$log) {
        // Nama bawaan lama diganti; nama yang sudah diubah admin tidak disentuh.
        $n = db_exec("UPDATE pengaturan SET nilai = 'SD, SMP, SMA Terbuka' WHERE kunci = 'nama_sekolah' AND nilai = 'SD Unggulan Muhammadiyah Kretek'");
        $log[] = '  + nama sekolah bawaan diperbarui menjadi "SD, SMP, SMA Terbuka" (bila belum diubah)';
    },

    '012_ppdb' => function (array &$log) {
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS ppdb_gelombang (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL,
    tgl_buka DATE NOT NULL,
    tgl_tutup DATE NOT NULL,
    tgl_tes DATE NULL,
    tgl_pengumuman DATE NULL,
    kuota INT UNSIGNED NOT NULL DEFAULT 0,
    biaya INT UNSIGNED NOT NULL DEFAULT 0,
    aktif TINYINT(1) NOT NULL DEFAULT 1
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS ppdb_program (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL,
    keterangan VARCHAR(300) NULL,
    kuota INT UNSIGNED NOT NULL DEFAULT 0,
    urutan INT NOT NULL DEFAULT 0,
    aktif TINYINT(1) NOT NULL DEFAULT 1
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS ppdb_pendaftar (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    no_daftar VARCHAR(30) NOT NULL,
    id_gelombang INT UNSIGNED NULL,
    id_program INT UNSIGNED NULL,
    jalur VARCHAR(60) NULL,
    status ENUM('Pending','Terverifikasi','Diterima','Cadangan','Ditolak','Mundur') NOT NULL DEFAULT 'Pending',
    password_hash VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    nisn VARCHAR(20) NULL,
    nis_lokal VARCHAR(20) NULL,
    nik VARCHAR(20) NULL,
    kewarganegaraan VARCHAR(10) NULL,
    jk ENUM('L','P') NOT NULL,
    tempat_lahir VARCHAR(60) NULL,
    tgl_lahir DATE NULL,
    agama VARCHAR(20) NULL,
    no_hp VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    anak_ke TINYINT UNSIGNED NULL,
    jml_saudara TINYINT UNSIGNED NULL,
    asal_sekolah VARCHAR(120) NULL,
    npsn_asal VARCHAR(20) NULL,
    status_tinggal VARCHAR(40) NULL,
    provinsi VARCHAR(60) NULL,
    kabupaten VARCHAR(60) NULL,
    kecamatan VARCHAR(60) NULL,
    desa VARCHAR(60) NULL,
    jalan VARCHAR(200) NULL,
    kode_pos VARCHAR(10) NULL,
    no_kk VARCHAR(20) NULL,
    tambahan MEDIUMTEXT NULL,
    rata_rapor DECIMAL(5,2) NULL,
    catatan_admin VARCHAR(500) NULL,
    diproses_oleh VARCHAR(15) NULL,
    diproses_pada DATETIME NULL,
    id_siswa INT UNSIGNED NULL,
    ip VARCHAR(45) NULL,
    dibuat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diubah TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ppdb_no (no_daftar),
    INDEX idx_ppdb_status (status),
    INDEX idx_ppdb_gel (id_gelombang),
    INDEX idx_ppdb_nisn (nisn),
    INDEX idx_ppdb_ip (ip, dibuat)
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS ppdb_ortu (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_pendaftar INT UNSIGNED NOT NULL,
    jenis ENUM('Ayah','Ibu','Wali') NOT NULL,
    status VARCHAR(30) NULL,
    nama VARCHAR(100) NULL,
    kewarganegaraan VARCHAR(10) NULL,
    nik VARCHAR(20) NULL,
    tempat_lahir VARCHAR(60) NULL,
    tgl_lahir DATE NULL,
    pendidikan VARCHAR(40) NULL,
    pekerjaan VARCHAR(60) NULL,
    penghasilan VARCHAR(40) NULL,
    no_hp VARCHAR(20) NULL,
    domisili VARCHAR(20) NULL,
    status_tinggal VARCHAR(40) NULL,
    provinsi VARCHAR(60) NULL,
    kabupaten VARCHAR(60) NULL,
    kecamatan VARCHAR(60) NULL,
    desa VARCHAR(60) NULL,
    jalan VARCHAR(200) NULL,
    kode_pos VARCHAR(10) NULL,
    UNIQUE KEY uq_ppdb_ortu (id_pendaftar, jenis),
    FOREIGN KEY (id_pendaftar) REFERENCES ppdb_pendaftar(id) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS ppdb_rapor (
    id_pendaftar INT UNSIGNED NOT NULL,
    mapel VARCHAR(40) NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    nilai DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (id_pendaftar, mapel, semester),
    FOREIGN KEY (id_pendaftar) REFERENCES ppdb_pendaftar(id) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS ppdb_dokumen (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_pendaftar INT UNSIGNED NOT NULL,
    jenis VARCHAR(20) NOT NULL,
    path VARCHAR(200) NOT NULL,
    asli VARCHAR(150) NULL,
    ukuran INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('Menunggu','Valid','Tidak valid') NOT NULL DEFAULT 'Menunggu',
    catatan VARCHAR(200) NULL,
    diunggah TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ppdb_dok (id_pendaftar, jenis),
    FOREIGN KEY (id_pendaftar) REFERENCES ppdb_pendaftar(id) ON DELETE CASCADE ON UPDATE CASCADE
) {ENGINE}
SQL);

        $thn = (int)date('Y') + ((int)date('n') >= 7 ? 1 : 0);
        foreach ([
            ['ppdb', 'ppdb_buka', '1'],
            ['ppdb', 'ppdb_tahun_ajaran', $thn . '/' . ($thn + 1)],
            ['ppdb', 'ppdb_prefix', 'PPDB'],
            ['ppdb', 'ppdb_judul', 'Penerimaan Peserta Didik Baru'],
            ['ppdb', 'ppdb_tagline', 'Bergabunglah bersama kami: belajar berkarakter, berilmu, dan berakhlak mulia.'],
            ['ppdb', 'ppdb_deskripsi', "Kami membuka pendaftaran peserta didik baru secara online. Isi formulir, unggah berkas, dan pantau status pendaftaran Anda kapan saja dari rumah."],
            ['ppdb', 'ppdb_syarat', "Fotokopi/scan Kartu Keluarga (KK)\nFotokopi/scan Akta Kelahiran\nIjazah atau Surat Keterangan Lulus (SKL) SD/MI\nPas foto berwarna 3x4 (berseragam sekolah asal)\nRata-rata nilai rapor kelas 5 dan 6 SD/MI\nKartu Indonesia Pintar (KIP) bila ada"],
            ['ppdb', 'ppdb_alur', "Buat akun & isi formulir pendaftaran online\nLengkapi data diri, orang tua, wali, dan nilai rapor\nUnggah berkas persyaratan\nVerifikasi berkas oleh panitia\nTes / wawancara sesuai jadwal gelombang\nPengumuman hasil seleksi dan daftar ulang"],
            ['ppdb', 'ppdb_jalur', "Reguler\nPrestasi\nAfirmasi (KIP/KKS/PKH)\nTahfidz"],
            ['ppdb', 'ppdb_biaya_info', 'Biaya pendaftaran mengikuti ketentuan gelombang. Informasi uang pangkal, SPP, dan perlengkapan akan diumumkan saat daftar ulang.'],
            ['ppdb', 'ppdb_faq', "Apakah pendaftaran bisa dilakukan dari HP?|Bisa. Seluruh proses pendaftaran, unggah berkas, dan pengecekan status dilakukan online dari HP maupun komputer.\nBerkas apa yang wajib diunggah?|KK, Akta Kelahiran, Ijazah/SKL, dan Pas Foto. Berkas lain bersifat opsional.\nBagaimana cara mengetahui hasil seleksi?|Masuk ke portal pendaftar dengan nomor pendaftaran dan password Anda; status tampil di halaman utama portal setelah pengumuman dibuka.\nLupa password?|Hubungi panitia (kontak di bagian bawah halaman) untuk mengatur ulang password."],
            ['ppdb', 'ppdb_pengumuman', '0'],
            ['ppdb', 'ppdb_wa', ''],
            ['ppdb', 'ppdb_email', ''],
        ] as [$grp, $k, $v]) {
            db_exec('INSERT IGNORE INTO pengaturan (kunci, nilai, kelompok) VALUES (?,?,?)', [$k, $v, $grp]);
        }
        if (!(int)db_val('SELECT COUNT(*) FROM ppdb_program')) {
            db_exec("INSERT INTO ppdb_program (nama, keterangan, kuota, urutan) VALUES ('Reguler', 'Kelas reguler dengan kurikulum nasional dan pembinaan karakter.', 96, 1), ('Boarding / Asrama', 'Program asrama dengan pembinaan ibadah, tahfidz, dan belajar terjadwal.', 32, 2)");
        }
        if (!(int)db_val('SELECT COUNT(*) FROM ppdb_gelombang')) {
            $a = date('Y-m-d');
            db_exec("INSERT INTO ppdb_gelombang (nama, tgl_buka, tgl_tutup, tgl_tes, tgl_pengumuman, kuota, biaya) VALUES
                ('Gelombang 1', ?, DATE_ADD(?, INTERVAL 60 DAY), DATE_ADD(?, INTERVAL 70 DAY), DATE_ADD(?, INTERVAL 77 DAY), 64, 150000),
                ('Gelombang 2', DATE_ADD(?, INTERVAL 61 DAY), DATE_ADD(?, INTERVAL 120 DAY), DATE_ADD(?, INTERVAL 130 DAY), DATE_ADD(?, INTERVAL 137 DAY), 64, 200000)", [$a, $a, $a, $a, $a, $a, $a, $a]);
        }
        $log[] = '  + modul PPDB: tabel gelombang, program, pendaftar, orang tua, rapor, dokumen + pengaturan bawaan';
    },

    '013_web_sekolah' => function (array &$log) {
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS web_item (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    jenis VARCHAR(20) NOT NULL,
    judul VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NULL,
    kategori VARCHAR(60) NULL,
    ringkas VARCHAR(400) NULL,
    isi MEDIUMTEXT NULL,
    gambar VARCHAR(60) NULL,
    berkas VARCHAR(60) NULL,
    berkas_asli VARCHAR(150) NULL,
    tgl DATETIME NULL,
    tgl2 DATE NULL,
    extra VARCHAR(160) NULL,
    extra2 VARCHAR(160) NULL,
    jumlah INT NOT NULL DEFAULT 0,
    urutan INT NOT NULL DEFAULT 0,
    status ENUM('terbit','draf') NOT NULL DEFAULT 'terbit',
    dilihat INT UNSIGNED NOT NULL DEFAULT 0,
    dibuat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_web_slug (jenis, slug),
    INDEX idx_web_jenis (jenis, status, tgl)
) {ENGINE}
SQL);
        mg_create(<<<'SQL'
CREATE TABLE IF NOT EXISTS web_pesan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kontak VARCHAR(100) NULL,
    subjek VARCHAR(150) NULL,
    pesan TEXT NOT NULL,
    ip VARCHAR(45) NULL,
    dibaca TINYINT(1) NOT NULL DEFAULT 0,
    dibuat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pesan_dibaca (dibaca, dibuat)
) {ENGINE}
SQL);

        if (!(int)db_val('SELECT COUNT(*) FROM web_item')) {
            $kini = date('Y-m-d H:i:s');
            $ins = fn(array $r) => db_exec(
                'INSERT INTO web_item (jenis, judul, slug, kategori, ringkas, isi, tgl, extra, extra2, jumlah, urutan, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$r[0], $r[1], $r[2] ?? null, $r[3] ?? null, $r[4] ?? null, $r[5] ?? null, $r[6] ?? null, $r[7] ?? null, $r[8] ?? null, $r[9] ?? 0, $r[10] ?? 0, 'terbit']
            );
            $ins(['berita', 'Selamat Datang di Website Resmi Sekolah', 'selamat-datang-di-website-resmi-sekolah', 'Info', 'Website sekolah kini hadir untuk memudahkan orang tua, siswa, dan masyarakat mengakses informasi kegiatan serta layanan sekolah.', "Website sekolah kini hadir untuk memudahkan orang tua, siswa, dan masyarakat mengakses informasi kegiatan serta layanan sekolah.\n\n## Yang bisa Anda temukan\n\n- Profil, visi, dan misi sekolah\n- Data jumlah murid dan guru\n- Sarana dan prasarana\n- Berita, pengumuman, agenda, dan galeri kegiatan\n- Portal sekolah dan pendaftaran PPDB online\n\nBerita ini adalah contoh. Admin dapat menghapus atau menggantinya dari menu Website › Kelola Konten.", $kini]);
            $ins(['pengumuman', 'Pendaftaran Peserta Didik Baru (PPDB) Online', 'pendaftaran-peserta-didik-baru-ppdb-online', null, null, "Pendaftaran peserta didik baru dilakukan secara online melalui menu PPDB di website ini. Silakan membuat akun pendaftaran, melengkapi data, dan mengunggah berkas persyaratan.\n\nPantau status pendaftaran dari portal pendaftar. Hubungi panitia bila ada kendala.", $kini, 'Calon peserta didik & orang tua']);
            foreach ([
                ['Pramuka', 'Melatih kemandirian, kepemimpinan, dan kecintaan pada alam melalui kegiatan kepanduan.', 1],
                ['Tahfidz & Seni Islami', 'Pembinaan hafalan Al-Qur\'an, tilawah, dan seni Islami.', 2],
                ['Olahraga', 'Latihan olahraga prestasi dan kebugaran jasmani.', 3],
                ['Pidato & Literasi', 'Melatih kemampuan berbicara, menulis, dan berpikir kritis.', 4],
            ] as $e) {
                $ins(['ekskul', $e[0], null, null, $e[1], null, null, null, null, 0, $e[2]]);
            }
            foreach ([
                ['Ruang Kelas', 'Ruang Pembelajaran', 'Baik', 'Ruang belajar dengan papan tulis, meja kursi siswa, dan ventilasi baik.', 1],
                ['Laboratorium IPA', 'Ruang Pembelajaran', 'Baik', 'Praktikum sains dengan peralatan dasar IPA.', 2],
                ['Laboratorium Komputer', 'Teknologi', 'Baik', 'Pembelajaran TIK dan asesmen berbasis komputer.', 3],
                ['Perpustakaan', 'Ruang Penunjang', 'Baik', 'Koleksi buku pelajaran, referensi, dan bacaan literasi.', 4],
                ['Masjid / Mushala', 'Ibadah', 'Baik', 'Tempat shalat berjamaah dan kegiatan keagamaan.', 5],
                ['Lapangan Olahraga', 'Olahraga & Lapangan', 'Baik', 'Sarana olahraga dan upacara bendera.', 6],
                ['Ruang UKS', 'Ruang Penunjang', 'Baik', 'Pertolongan pertama dan layanan kesehatan sekolah.', 7],
                ['Toilet Siswa', 'Ruang Penunjang', 'Baik', 'Sanitasi bersih untuk siswa putra dan putri.', 8],
            ] as $s) {
                $ins(['sarpras', $s[0], null, $s[1], $s[3], null, null, $s[2], null, 1, $s[4]]);
            }
        }

        $alamat = (string)db_val("SELECT nilai FROM pengaturan WHERE kunci = 'alamat_sekolah'");
        db_exec("INSERT IGNORE INTO pengaturan (kunci, nilai, kelompok) VALUES ('web_halaman_depan', '1', 'web'), ('web_guru_direktori', '1', 'web')");
        $log[] = '  + website sekolah: tabel web_item (berita, pengumuman, agenda, galeri, ekskul, prestasi, sarpras, unduhan) & web_pesan + contoh isi awal';
    },
];
