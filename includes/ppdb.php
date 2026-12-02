<?php
/**
 * PPDB (Penerimaan Peserta Didik Baru): logika inti — pendaftaran, sesi pendaftar, kelengkapan, status, penerimaan -> siswa.
 */
require_once __DIR__ . '/upload.php';

const PPDB_STATUS = ['Pending', 'Terverifikasi', 'Diterima', 'Cadangan', 'Ditolak', 'Mundur'];
const PPDB_STATUS_FINAL = ['Diterima', 'Ditolak', 'Mundur'];
const PPDB_TAB = ['diri' => 'Data Diri', 'ayah' => 'Data Ayah', 'ibu' => 'Data Ibu', 'wali' => 'Data Wali', 'rapor' => 'Data Rapor', 'dokumen' => 'Data Dokumen'];
const PPDB_DOK = [
    'kk' => ['Kartu Keluarga', true],
    'akta' => ['Akta Kelahiran', true],
    'ijazah' => ['Ijazah / SKL', true],
    'foto' => ['Pas Foto 3x4', true],
    'kip' => ['Kartu Indonesia Pintar (bila ada)', false],
    'prestasi' => ['Sertifikat Prestasi (jalur prestasi)', false],
    'bayar' => ['Bukti Pembayaran Pendaftaran', false],
];
const PPDB_MAPEL = ['Pendidikan Agama', 'Pancasila / PKn', 'Bahasa Indonesia', 'Matematika', 'IPA / IPAS', 'Bahasa Inggris'];
const PPDB_SEM = [1 => 'Kelas 5 Smt 1', 2 => 'Kelas 5 Smt 2', 3 => 'Kelas 6 Smt 1', 4 => 'Kelas 6 Smt 2'];

function ppdb_lines(string $key, string $default = ''): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)setting($key, $default))), fn($x) => $x !== ''));
}

function ppdb_nama_sekolah(): string
{
    return (string)setting('nama_sekolah', APP_NAME);
}

function ppdb_rp($n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function ppdb_gelombang_aktif(): ?array
{
    return db_one('SELECT * FROM ppdb_gelombang WHERE aktif = 1 AND CURDATE() BETWEEN tgl_buka AND tgl_tutup ORDER BY tgl_buka LIMIT 1') ?: null;
}

function ppdb_terbuka(): bool
{
    return setting('ppdb_buka', '1') === '1' && ppdb_gelombang_aktif() !== null;
}

function ppdb_status_badge(string $s): string
{
    $c = ['Pending' => 'bg-amber-100 text-amber-800', 'Terverifikasi' => 'bg-sky-100 text-sky-800', 'Diterima' => 'bg-emerald-100 text-emerald-800', 'Cadangan' => 'bg-violet-100 text-violet-800', 'Ditolak' => 'bg-red-100 text-red-800', 'Mundur' => 'bg-gray-200 text-gray-700'][$s] ?? 'bg-gray-100 text-gray-700';
    return '<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-bold ' . $c . '">' . e($s) . '</span>';
}

// ---------- Pilihan isian ----------

function ppdb_opsi(string $k): array
{
    $o = [
        'kewarganegaraan' => ['WNI', 'WNA'],
        'agama' => ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'],
        'status_tinggal' => ['Bersama orang tua', 'Bersama wali', 'Kos', 'Asrama', 'Panti asuhan', 'Lainnya'],
        'status_tinggal_ortu' => ['Milik sendiri', 'Sewa / kontrak', 'Menumpang', 'Dinas', 'Lainnya'],
        'transport' => ['Jalan kaki', 'Sepeda', 'Sepeda motor', 'Mobil pribadi', 'Antar jemput sekolah', 'Angkutan umum', 'Lainnya'],
        'jarak' => ['Kurang dari 1 km', 'Antara 1-5 km', 'Antara 5-10 km', 'Lebih dari 10 km'],
        'waktu_tempuh' => ['1-9 menit', '10-19 menit', '20-29 menit', '30-60 menit', 'Lebih dari 1 jam'],
        'pembiaya' => ['Orangtua', 'Wali', 'Beasiswa', 'Lainnya'],
        'kebutuhan_khusus' => ['Tidak ada', 'Tuna netra', 'Tuna rungu', 'Tuna daksa', 'Lainnya'],
        'cita_cita' => ['PNS', 'TNI/Polri', 'Guru/Dosen', 'Dokter', 'Pilot', 'Pengusaha', 'Seniman/Artis', 'Ulama/Da\'i', 'Lainnya'],
        'hobi' => ['Olahraga', 'Kesenian', 'Membaca', 'Menulis', 'Traveling', 'Lainnya'],
        'pendidikan' => ['Tidak sekolah', 'SD / sederajat', 'SMP / sederajat', 'SMA / sederajat', 'D1-D3', 'D4 / S1', 'S2', 'S3'],
        'pekerjaan' => ['Tidak bekerja', 'Petani / Nelayan', 'Buruh', 'Pedagang / Wiraswasta', 'Karyawan swasta', 'Guru / Dosen', 'PNS / TNI / Polri', 'Profesional', 'Lainnya'],
        'penghasilan' => ['Tidak ada', 'Kurang dari 1.000.000', '1.000.000 - 3.000.000', '3.000.001 - 5.000.000', '5.000.001 - 10.000.000', 'Lebih dari 10.000.000'],
        'domisili' => ['Dalam Negeri', 'Luar Negeri'],
        'skl' => ['Sudah', 'Belum'],
        'jk' => ['L' => 'Laki-laki', 'P' => 'Perempuan'],
        'status_ayah' => ['Masih Hidup', 'Sudah Meninggal', 'Tidak Diketahui'],
        'status_wali' => ['Sama dengan Ayah', 'Sama dengan Ibu', 'Lainnya'],
    ][$k] ?? [];
    return array_is_list($o) ? array_combine($o, $o) : $o;
}

/** Definisi isian Data Diri. s: c = kolom tabel, j = disimpan di JSON "tambahan". w: 2 = selebar penuh. */
function ppdb_def_diri(): array
{
    $prog = array_column(db_all('SELECT id, nama FROM ppdb_program WHERE aktif = 1 ORDER BY urutan, nama'), 'nama', 'id');
    $jalur = array_combine(ppdb_lines('ppdb_jalur', 'Reguler'), ppdb_lines('ppdb_jalur', 'Reguler'));
    return [
        ['k' => 'id_program', 'l' => 'Pilihan Program / Kelas', 't' => 'select', 'o' => $prog, 's' => 'c', 'req' => 1],
        ['k' => 'jalur', 'l' => 'Jalur Pendaftaran', 't' => 'select', 'o' => $jalur, 's' => 'c', 'req' => 1],
        ['k' => 'skl', 'l' => 'Surat Keterangan Lulus (SKL)', 't' => 'radio', 'o' => ppdb_opsi('skl'), 's' => 'j', 'w' => 2],
        ['k' => 'nama', 'l' => 'Nama Lengkap', 't' => 'text', 's' => 'c', 'req' => 1, 'w' => 2, 'max' => 100],
        ['k' => 'kewarganegaraan', 'l' => 'Kewarganegaraan', 't' => 'select', 'o' => ppdb_opsi('kewarganegaraan'), 's' => 'c'],
        ['k' => 'nisn', 'l' => 'NISN', 't' => 'text', 's' => 'c', 'max' => 20, 'digits' => 1],
        ['k' => 'nis_lokal', 'l' => 'NIS Lokal', 't' => 'text', 's' => 'c', 'max' => 20],
        ['k' => 'nik', 'l' => 'NIK', 't' => 'text', 's' => 'c', 'max' => 20, 'digits' => 1],
        ['k' => 'tempat_lahir', 'l' => 'Tempat Lahir', 't' => 'text', 's' => 'c', 'req' => 1, 'max' => 60],
        ['k' => 'tgl_lahir', 'l' => 'Tanggal Lahir', 't' => 'date', 's' => 'c', 'req' => 1],
        ['k' => 'jk', 'l' => 'Jenis Kelamin', 't' => 'radio', 'o' => ppdb_opsi('jk'), 's' => 'c', 'req' => 1],
        ['k' => 'agama', 'l' => 'Agama', 't' => 'select', 'o' => ppdb_opsi('agama'), 's' => 'c'],
        ['k' => 'asal_sekolah', 'l' => 'Asal Sekolah', 't' => 'text', 's' => 'c', 'req' => 1, 'max' => 120],
        ['k' => 'npsn_asal', 'l' => 'NPSN Asal Sekolah', 't' => 'text', 's' => 'c', 'max' => 20],
        ['k' => 'anak_ke', 'l' => 'Anak Ke', 't' => 'number', 's' => 'c'],
        ['k' => 'jml_saudara', 'l' => 'Jumlah Saudara', 't' => 'number', 's' => 'c'],
        ['k' => 'cita_cita', 'l' => 'Cita-cita', 't' => 'select', 'o' => ppdb_opsi('cita_cita'), 's' => 'j'],
        ['k' => 'hobi', 'l' => 'Hobi', 't' => 'select', 'o' => ppdb_opsi('hobi'), 's' => 'j'],
        ['k' => 'no_hp', 'l' => 'No. HP / WhatsApp', 't' => 'tel', 's' => 'c', 'req' => 1, 'max' => 20],
        ['k' => 'email', 'l' => 'Email', 't' => 'email', 's' => 'c', 'max' => 100],
        ['k' => 'status_tinggal', 'l' => 'Status Tempat Tinggal', 't' => 'select', 'o' => ppdb_opsi('status_tinggal'), 's' => 'c', 'w' => 2],
        ['k' => 'provinsi', 'l' => 'Provinsi', 't' => 'text', 's' => 'c', 'max' => 60],
        ['k' => 'kabupaten', 'l' => 'Kabupaten / Kota', 't' => 'text', 's' => 'c', 'max' => 60],
        ['k' => 'kecamatan', 'l' => 'Kecamatan', 't' => 'text', 's' => 'c', 'max' => 60],
        ['k' => 'desa', 'l' => 'Desa / Kelurahan', 't' => 'text', 's' => 'c', 'max' => 60],
        ['k' => 'jalan', 'l' => 'Nama Jalan / Dusun', 't' => 'text', 's' => 'c', 'w' => 2, 'max' => 200],
        ['k' => 'kode_pos', 'l' => 'Kode Pos', 't' => 'text', 's' => 'c', 'max' => 10],
        ['k' => 'transport', 'l' => 'Alat Transportasi', 't' => 'select', 'o' => ppdb_opsi('transport'), 's' => 'j'],
        ['k' => 'jarak', 'l' => 'Jarak Rumah - Sekolah', 't' => 'select', 'o' => ppdb_opsi('jarak'), 's' => 'j'],
        ['k' => 'waktu_tempuh', 'l' => 'Waktu Tempuh', 't' => 'select', 'o' => ppdb_opsi('waktu_tempuh'), 's' => 'j'],
        ['k' => 'pembiaya', 'l' => 'Yang Membiayai Sekolah', 't' => 'select', 'o' => ppdb_opsi('pembiaya'), 's' => 'j'],
        ['k' => 'kebutuhan_khusus', 'l' => 'Kebutuhan Khusus', 't' => 'select', 'o' => ppdb_opsi('kebutuhan_khusus'), 's' => 'j'],
        ['k' => 'no_kk', 'l' => 'No. KK', 't' => 'text', 's' => 'c', 'max' => 20, 'digits' => 1],
        ['k' => 'nama_kk', 'l' => 'Nama Kepala Keluarga', 't' => 'text', 's' => 'j', 'max' => 100],
        ['k' => 'no_kip', 'l' => 'No. KIP', 't' => 'text', 's' => 'j', 'max' => 30],
        ['k' => 'no_kks', 'l' => 'No. KKS', 't' => 'text', 's' => 'j', 'max' => 30],
        ['k' => 'no_pkh', 'l' => 'No. PKH', 't' => 'text', 's' => 'j', 'max' => 30],
        ['k' => 'pernah_tk', 'l' => 'Pernah TK/RA', 't' => 'check', 's' => 'j'],
        ['k' => 'pernah_paud', 'l' => 'Pernah PAUD', 't' => 'check', 's' => 'j'],
    ];
}

function ppdb_def_ortu(string $jenis): array
{
    $st = $jenis === 'Wali' ? ppdb_opsi('status_wali') : ppdb_opsi('status_ayah');
    return [
        ['k' => 'nama', 'l' => 'Nama', 't' => 'text', 'w' => 2, 'max' => 100, 'req' => $jenis !== 'Wali'],
        ['k' => 'status', 'l' => 'Status ' . strtolower($jenis), 't' => 'radio', 'o' => $st, 'w' => 2],
        ['k' => 'kewarganegaraan', 'l' => 'Kewarganegaraan', 't' => 'select', 'o' => ppdb_opsi('kewarganegaraan')],
        ['k' => 'nik', 'l' => 'NIK', 't' => 'text', 'max' => 20, 'digits' => 1],
        ['k' => 'tempat_lahir', 'l' => 'Tempat Lahir', 't' => 'text', 'max' => 60],
        ['k' => 'tgl_lahir', 'l' => 'Tanggal Lahir', 't' => 'date'],
        ['k' => 'pendidikan', 'l' => 'Pendidikan', 't' => 'select', 'o' => ppdb_opsi('pendidikan')],
        ['k' => 'pekerjaan', 'l' => 'Pekerjaan', 't' => 'select', 'o' => ppdb_opsi('pekerjaan')],
        ['k' => 'penghasilan', 'l' => 'Penghasilan', 't' => 'select', 'o' => ppdb_opsi('penghasilan')],
        ['k' => 'no_hp', 'l' => 'No. HP', 't' => 'tel', 'max' => 20],
        ['k' => 'domisili', 'l' => 'Domisili ' . strtolower($jenis), 't' => 'radio', 'o' => ppdb_opsi('domisili'), 'w' => 2],
        ['k' => 'status_tinggal', 'l' => 'Status Tempat Tinggal', 't' => 'select', 'o' => ppdb_opsi('status_tinggal_ortu'), 'w' => 2],
        ['k' => 'provinsi', 'l' => 'Provinsi', 't' => 'text', 'max' => 60],
        ['k' => 'kabupaten', 'l' => 'Kabupaten / Kota', 't' => 'text', 'max' => 60],
        ['k' => 'kecamatan', 'l' => 'Kecamatan', 't' => 'text', 'max' => 60],
        ['k' => 'desa', 'l' => 'Desa / Kelurahan', 't' => 'text', 'max' => 60],
        ['k' => 'jalan', 'l' => 'Nama Jalan / Dusun', 't' => 'text', 'w' => 2, 'max' => 200],
        ['k' => 'kode_pos', 'l' => 'Kode Pos', 't' => 'text', 'max' => 10],
    ];
}

/** Bersihkan satu nilai sesuai definisi. Mengembalikan null bila kosong. */
function ppdb_bersih(array $d, $v)
{
    $v = is_array($v) ? '' : trim((string)$v);
    if ($d['t'] === 'check') {
        return $v === '1' ? '1' : '0';
    }
    if ($v === '') {
        return null;
    }
    switch ($d['t']) {
        case 'date':
            return valid_date($v) ? $v : null;
        case 'number':
            return ctype_digit($v) ? (string)min((int)$v, 99) : null;
        case 'select':
        case 'radio':
            return array_key_exists($v, $d['o'] ?? []) ? $v : null;
        case 'email':
            return filter_var($v, FILTER_VALIDATE_EMAIL) ? mb_substr($v, 0, 100) : null;
    }
    if (!empty($d['digits'])) {
        $v = preg_replace('/\D/', '', $v);
    }
    return mb_substr($v, 0, $d['max'] ?? 100) ?: null;
}

// ---------- Akses data ----------

function ppdb_get(int $id): ?array
{
    $p = db_one('SELECT p.*, g.nama AS gelombang, pr.nama AS program FROM ppdb_pendaftar p LEFT JOIN ppdb_gelombang g ON g.id = p.id_gelombang LEFT JOIN ppdb_program pr ON pr.id = p.id_program WHERE p.id = ?', [$id]);
    if (!$p) {
        return null;
    }
    $p['tb'] = json_decode((string)$p['tambahan'], true) ?: [];
    return $p;
}

function ppdb_ortu(int $id, string $jenis): array
{
    return db_one('SELECT * FROM ppdb_ortu WHERE id_pendaftar = ? AND jenis = ?', [$id, $jenis]) ?: [];
}

function ppdb_rapor(int $id): array
{
    $o = [];
    foreach (db_all('SELECT mapel, semester, nilai FROM ppdb_rapor WHERE id_pendaftar = ?', [$id]) as $r) {
        $o[$r['mapel']][(int)$r['semester']] = $r['nilai'];
    }
    return $o;
}

function ppdb_dokumen(int $id): array
{
    return array_column(db_all('SELECT * FROM ppdb_dokumen WHERE id_pendaftar = ?', [$id]), null, 'jenis');
}

function ppdb_terkunci(array $p): bool
{
    return in_array($p['status'], PPDB_STATUS_FINAL, true);
}

// ---------- Sesi pendaftar ----------

function ppdb_sesi(): ?array
{
    $id = (int)($_SESSION['ppdb_id'] ?? 0);
    return $id ? ppdb_get($id) : null;
}

function ppdb_wajib_login(): array
{
    $p = ppdb_sesi();
    if (!$p) {
        unset($_SESSION['ppdb_id']);
        header('Location: ' . BASE_PATH . '/ppdb/masuk.php');
        exit;
    }
    return $p;
}

function ppdb_login(string $no, string $pw, ?string &$err = null): ?int
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user = 'ppdb:' . mb_substr($no, 0, 40);
    $w = LOGIN_LOCK_MINUTES;
    if ((int)db_val("SELECT COUNT(*) FROM login_attempt WHERE username = ? AND sukses = 0 AND waktu > (NOW() - INTERVAL $w MINUTE)", [$user]) >= LOGIN_MAX_ATTEMPTS
        || (int)db_val("SELECT COUNT(*) FROM login_attempt WHERE ip = ? AND sukses = 0 AND waktu > (NOW() - INTERVAL $w MINUTE)", [$ip]) >= LOGIN_MAX_ATTEMPTS * 4) {
        $err = "Terlalu banyak percobaan gagal. Coba lagi dalam $w menit.";
        return null;
    }
    $p = db_one('SELECT id, password_hash FROM ppdb_pendaftar WHERE no_daftar = ? OR (nisn IS NOT NULL AND nisn = ?)', [$no, $no]);
    $ok = password_verify($pw, $p['password_hash'] ?? '$2y$10$usesomesillystringforsaltuHfM9b4xG0Uv3Qk0e8dD3x0m1Vd8y1QWm');
    if ($p && $ok) {
        db_exec('DELETE FROM login_attempt WHERE username = ? AND sukses = 0', [$user]);
        return (int)$p['id'];
    }
    db_exec('INSERT INTO login_attempt (username, ip, sukses) VALUES (?,?,0)', [$user, $ip]);
    $err = 'Nomor pendaftaran/NISN atau password salah.';
    return null;
}

// ---------- Pendaftaran ----------

/** Buat pendaftar baru dari formulir awal. Mengembalikan id atau null (isi $err). */
function ppdb_daftar(array $in, ?string &$err = null): ?int
{
    $g = ppdb_gelombang_aktif();
    if (setting('ppdb_buka', '1') !== '1' || !$g) {
        $err = 'Pendaftaran sedang ditutup.';
        return null;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ((int)db_val('SELECT COUNT(*) FROM ppdb_pendaftar WHERE ip = ? AND dibuat > (NOW() - INTERVAL 1 HOUR)', [$ip]) >= 5) {
        $err = 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi nanti atau hubungi panitia.';
        return null;
    }
    $d = ['nama' => mb_substr(trim((string)($in['nama'] ?? '')), 0, 100), 'jk' => ($in['jk'] ?? '') === 'P' ? 'P' : (($in['jk'] ?? '') === 'L' ? 'L' : ''),
        'tempat_lahir' => mb_substr(trim((string)($in['tempat_lahir'] ?? '')), 0, 60), 'tgl_lahir' => (string)($in['tgl_lahir'] ?? ''),
        'asal_sekolah' => mb_substr(trim((string)($in['asal_sekolah'] ?? '')), 0, 120), 'no_hp' => mb_substr(preg_replace('/[^0-9+]/', '', (string)($in['no_hp'] ?? '')), 0, 20),
        'nisn' => preg_replace('/\D/', '', (string)($in['nisn'] ?? ''))];
    $pw = (string)($in['password'] ?? '');
    $prog = (int)($in['id_program'] ?? 0);
    $jalur = (string)($in['jalur'] ?? '');
    if ($d['nama'] === '' || $d['jk'] === '' || !valid_date($d['tgl_lahir']) || $d['asal_sekolah'] === '' || strlen($d['no_hp']) < 9) {
        $err = 'Lengkapi nama, jenis kelamin, tanggal lahir, asal sekolah, dan No. HP/WhatsApp yang valid.';
        return null;
    }
    if ($d['tgl_lahir'] > date('Y-m-d', strtotime('-8 years')) || $d['tgl_lahir'] < date('Y-m-d', strtotime('-30 years'))) {
        $err = 'Tanggal lahir tidak wajar. Periksa kembali.';
        return null;
    }
    if (!db_val('SELECT 1 FROM ppdb_program WHERE id = ? AND aktif = 1', [$prog])) {
        $err = 'Pilih program / kelas.';
        return null;
    }
    if (!in_array($jalur, ppdb_lines('ppdb_jalur', 'Reguler'), true)) {
        $err = 'Pilih jalur pendaftaran.';
        return null;
    }
    if ($d['nisn'] !== '' && (strlen($d['nisn']) < 8 || strlen($d['nisn']) > 12)) {
        $err = 'NISN tidak valid (kosongkan bila belum punya).';
        return null;
    }
    if (strlen($pw) < 6 || $pw !== (string)($in['password2'] ?? '')) {
        $err = 'Password minimal 6 karakter dan konfirmasinya harus sama.';
        return null;
    }
    if ($d['nisn'] !== '' && db_val('SELECT 1 FROM ppdb_pendaftar WHERE nisn = ?', [$d['nisn']])) {
        $err = 'NISN ini sudah terdaftar. Silakan masuk dengan nomor pendaftaran/NISN dan password Anda.';
        return null;
    }
    $thn = substr((string)setting('ppdb_tahun_ajaran', date('Y')), 0, 4);
    $prefix = preg_replace('/[^A-Za-z0-9]/', '', (string)setting('ppdb_prefix', 'PPDB')) ?: 'PPDB';
    for ($try = 0; $try < 5; $try++) {
        $seq = (int)db_val('SELECT COUNT(*) FROM ppdb_pendaftar WHERE no_daftar LIKE ?', ["$prefix-$thn-%"]) + 1 + $try;
        $no = sprintf('%s-%s-%04d', $prefix, $thn, $seq);
        try {
            db_exec('INSERT INTO ppdb_pendaftar (no_daftar, id_gelombang, id_program, jalur, password_hash, nama, nisn, jk, tempat_lahir, tgl_lahir, asal_sekolah, no_hp, kewarganegaraan, agama, ip) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$no, $g['id'], $prog, $jalur, password_hash($pw, PASSWORD_DEFAULT), $d['nama'], $d['nisn'] ?: null, $d['jk'], $d['tempat_lahir'] ?: null, $d['tgl_lahir'], $d['asal_sekolah'], $d['no_hp'], 'WNI', 'Islam', $ip]);
            return (int)db_insert_id();
        } catch (Throwable $e) {
            if ($try === 4) {
                throw $e;
            }
        }
    }
    return null;
}

function ppdb_simpan_diri(int $id, array $post): void
{
    $col = [];
    $params = [];
    $p = ppdb_get($id);
    $tb = $p['tb'];
    foreach (ppdb_def_diri() as $d) {
        $v = ppdb_bersih($d, $post[$d['k']] ?? '');
        if ($d['k'] === 'id_program' || $d['k'] === 'jalur' || $d['k'] === 'nama' || $d['k'] === 'jk') {
            if ($v === null) { // kolom wajib: pertahankan nilai lama
                continue;
            }
        }
        if ($d['s'] === 'j') {
            if ($v === null) {
                unset($tb[$d['k']]);
            } else {
                $tb[$d['k']] = $v;
            }
        } else {
            $col[] = '`' . $d['k'] . '` = ?';
            $params[] = $v;
        }
    }
    $col[] = 'tambahan = ?';
    $params[] = $tb ? json_encode($tb, JSON_UNESCAPED_UNICODE) : null;
    $params[] = $id;
    // NISN unik antar pendaftar
    if (($nisn = ppdb_bersih(['t' => 'text', 'digits' => 1, 'max' => 20], $post['nisn'] ?? '')) && db_val('SELECT 1 FROM ppdb_pendaftar WHERE nisn = ? AND id <> ?', [$nisn, $id])) {
        throw new RuntimeException('NISN tersebut sudah dipakai pendaftar lain.');
    }
    db_exec('UPDATE ppdb_pendaftar SET ' . implode(', ', $col) . ' WHERE id = ?', $params);
}

function ppdb_simpan_ortu(int $id, string $jenis, array $post): void
{
    $cols = [];
    $vals = [];
    foreach (ppdb_def_ortu($jenis) as $d) {
        $cols[] = $d['k'];
        $vals[] = ppdb_bersih($d, $post[$d['k']] ?? '');
    }
    if ($jenis === 'Wali' && in_array($vals[array_search('status', $cols)], ['Sama dengan Ayah', 'Sama dengan Ibu'], true)) { // salin dari ayah/ibu
        $src = ppdb_ortu($id, $vals[array_search('status', $cols)] === 'Sama dengan Ayah' ? 'Ayah' : 'Ibu');
        foreach ($cols as $i => $c) {
            if ($c !== 'status' && isset($src[$c])) {
                $vals[$i] = $src[$c];
            }
        }
    }
    $upd = implode(', ', array_map(fn($c) => "`$c` = VALUES(`$c`)", $cols));
    db_exec('INSERT INTO ppdb_ortu (id_pendaftar, jenis, ' . implode(', ', array_map(fn($c) => "`$c`", $cols)) . ') VALUES (?,?,' . implode(',', array_fill(0, count($cols), '?')) . ") ON DUPLICATE KEY UPDATE $upd", [$id, $jenis, ...$vals]);
}

function ppdb_simpan_rapor(int $id, array $post): void
{
    db_tx(function () use ($id, $post) {
        db_exec('DELETE FROM ppdb_rapor WHERE id_pendaftar = ?', [$id]);
        $jml = 0;
        $tot = 0.0;
        foreach (PPDB_MAPEL as $mi => $mapel) {
            foreach (PPDB_SEM as $s => $_) {
                $v = str_replace(',', '.', trim((string)($post['nilai'][$mi][$s] ?? '')));
                if ($v !== '' && is_numeric($v) && (float)$v >= 0 && (float)$v <= 100) {
                    db_exec('INSERT INTO ppdb_rapor (id_pendaftar, mapel, semester, nilai) VALUES (?,?,?,?)', [$id, $mapel, $s, round((float)$v, 2)]);
                    $jml++;
                    $tot += (float)$v;
                }
            }
        }
        db_exec('UPDATE ppdb_pendaftar SET rata_rapor = ? WHERE id = ?', [$jml ? round($tot / $jml, 2) : null, $id]);
    });
}

/** Unggah (ganti) satu dokumen. Mengembalikan null bila sukses, atau pesan error. */
function ppdb_unggah(int $id, string $jenis): ?string
{
    if (!isset(PPDB_DOK[$jenis])) {
        return 'Jenis dokumen tidak dikenal.';
    }
    $r = upload_simpan('berkas', 'ppdb');
    if (is_string($r)) {
        return $r;
    }
    $lama = db_val('SELECT path FROM ppdb_dokumen WHERE id_pendaftar = ? AND jenis = ?', [$id, $jenis]);
    db_exec("INSERT INTO ppdb_dokumen (id_pendaftar, jenis, path, asli, ukuran, status, catatan) VALUES (?,?,?,?,?, 'Menunggu', NULL)
        ON DUPLICATE KEY UPDATE path = VALUES(path), asli = VALUES(asli), ukuran = VALUES(ukuran), status = 'Menunggu', catatan = NULL, diunggah = NOW()", [$id, $jenis, $r['path'], $r['asli'], $r['ukuran']]);
    upload_hapus($lama ?: null);
    return null;
}

/** Kelengkapan pendaftaran: ['bagian' => [label => bool], 'persen' => int]. */
function ppdb_kelengkapan(array $p): array
{
    $id = (int)$p['id'];
    $dok = ppdb_dokumen($id);
    $ayah = ppdb_ortu($id, 'Ayah');
    $ibu = ppdb_ortu($id, 'Ibu');
    $b = [
        'Data diri' => $p['nama'] && $p['tgl_lahir'] && $p['tempat_lahir'] && $p['asal_sekolah'] && $p['no_hp'] && ($p['nik'] || $p['nisn']) && $p['jalan'],
        'Data ayah' => !empty($ayah['nama']),
        'Data ibu' => !empty($ibu['nama']),
        'Data rapor' => (int)db_val('SELECT COUNT(*) FROM ppdb_rapor WHERE id_pendaftar = ?', [$id]) > 0,
    ];
    foreach (PPDB_DOK as $k => [$nama, $wajib]) {
        if ($wajib) {
            $b[$nama] = isset($dok[$k]);
        }
    }
    $ok = count(array_filter($b));
    return ['bagian' => array_map('boolval', $b), 'persen' => (int)round($ok / count($b) * 100)];
}

// ---------- Proses admin ----------

function ppdb_ganti_status(int $id, string $status, ?string $catatan, ?string $oleh): bool
{
    if (!in_array($status, PPDB_STATUS, true)) {
        return false;
    }
    db_exec('UPDATE ppdb_pendaftar SET status = ?, catatan_admin = ?, diproses_oleh = ?, diproses_pada = NOW() WHERE id = ?', [$status, $catatan !== null && $catatan !== '' ? mb_substr($catatan, 0, 500) : null, $oleh, $id]);
    return true;
}

function ppdb_nis_berikutnya(): string
{
    $ta = (string)setting('ppdb_tahun_ajaran', date('Y'));
    $yy = substr($ta, 2, 2);
    $max = (int)db_val('SELECT MAX(CAST(SUBSTRING(nis, 3) AS UNSIGNED)) FROM siswa WHERE nis REGEXP ? AND CHAR_LENGTH(nis) = 5', ['^' . $yy . '[0-9]{3}$']);
    return sprintf('%s%03d', $yy, $max + 1);
}

/** Terima pendaftar dan jadikan siswa (opsional langsung ditempatkan ke kelas TA aktif). Mengembalikan id_siswa. */
function ppdb_terima(int $id, string $nis, ?int $idKelas, ?string $oleh): int
{
    return (int)db_tx(function () use ($id, $nis, $idKelas, $oleh) {
        $p = ppdb_get($id);
        if (!$p) {
            throw new RuntimeException('Pendaftar tidak ditemukan.');
        }
        if ($p['id_siswa']) {
            throw new RuntimeException('Pendaftar ini sudah dijadikan siswa.');
        }
        if ($nis === '' || db_val('SELECT 1 FROM siswa WHERE nis = ?', [$nis])) {
            throw new RuntimeException('NIS kosong atau sudah dipakai siswa lain.');
        }
        $ay = ppdb_ortu($id, 'Ayah');
        $ib = ppdb_ortu($id, 'Ibu');
        $wl = ppdb_ortu($id, 'Wali');
        $alamat = trim(implode(', ', array_filter([$p['jalan'], $p['desa'] ? 'Desa ' . $p['desa'] : '', $p['kecamatan'] ? 'Kec. ' . $p['kecamatan'] : '', $p['kabupaten'], $p['provinsi'], $p['kode_pos']])));
        $hp = $ay['no_hp'] ?? ($ib['no_hp'] ?? ($wl['no_hp'] ?? $p['no_hp']));
        db_exec('INSERT INTO siswa (nis, nisn, nik, nama_siswa, jenis_kelamin, tempat_lahir, tgl_lahir, agama, alamat, nama_ayah, pekerjaan_ayah, nama_ibu, pekerjaan_ibu, nama_wali, no_hp_ortu, tgl_masuk, status, catatan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$nis, $p['nisn'], $p['nik'], $p['nama'], $p['jk'], $p['tempat_lahir'], $p['tgl_lahir'], $p['agama'] ?: 'Islam', $alamat ?: null, $ay['nama'] ?? null, $ay['pekerjaan'] ?? null, $ib['nama'] ?? null, $ib['pekerjaan'] ?? null,
                ($wl['nama'] ?? null), $hp ? mb_substr(preg_replace('/[^0-9+]/', '', (string)$hp), 0, 20) : null, date('Y-m-d'), 'Aktif', 'Dari PPDB ' . $p['no_daftar']]);
        $sid = (int)db_insert_id();
        $ta = ta_aktif();
        if ($idKelas && $ta) {
            db_exec("INSERT INTO siswa_kelas (id_siswa, id_kelas, id_ta, hasil) VALUES (?,?,?, 'Berjalan')", [$sid, $idKelas, $ta['id_ta']]);
        }
        db_exec("INSERT INTO mutasi_siswa (id_siswa, jenis, tanggal, sekolah_asal_tujuan, alasan, dicatat_oleh) VALUES (?, 'Masuk', CURDATE(), ?, ?, ?)", [$sid, $p['asal_sekolah'], 'Diterima melalui PPDB ' . $p['no_daftar'], $oleh]);
        db_exec("UPDATE ppdb_pendaftar SET status = 'Diterima', id_siswa = ?, diproses_oleh = ?, diproses_pada = NOW() WHERE id = ?", [$sid, $oleh, $id]);
        return $sid;
    });
}

function ppdb_hapus(int $id): void
{
    foreach (db_all('SELECT path FROM ppdb_dokumen WHERE id_pendaftar = ?', [$id]) as $d) {
        upload_hapus($d['path']);
    }
    db_exec('DELETE FROM ppdb_pendaftar WHERE id = ?', [$id]);
}

function ppdb_reset_password(int $id): string
{
    $pw = substr(str_shuffle('abcdefghjkmnpqrstuvwxyz23456789'), 0, 8);
    db_exec('UPDATE ppdb_pendaftar SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
    return $pw;
}

/** Hitung statistik ringkas untuk dasbor. */
function ppdb_statistik(): array
{
    $st = array_fill_keys(PPDB_STATUS, 0);
    foreach (db_all('SELECT status, COUNT(*) n FROM ppdb_pendaftar GROUP BY status') as $r) {
        $st[$r['status']] = (int)$r['n'];
    }
    return ['status' => $st, 'total' => array_sum($st)];
}
