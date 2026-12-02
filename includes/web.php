<?php
/**
 * Website publik sekolah: pengaturan bawaan, statistik murid/guru (dibaca langsung dari SIAKAD),
 * unggah gambar/berkas aman, dan pemformat teks. Tampilan ada di includes/web_ui.php.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/branding.php';

/**
 * Jenis konten yang dikelola admin (tabel web_item).
 * f = bidang yang dipakai: [label, tipe, opsi]. tipe: text | area | angka | tanggalwaktu | tanggal | pilih | gambar | berkas
 */
const WEB_JENIS = [
    'berita' => ['label' => 'Berita', 'tunggal' => 'berita', 'ikon' => 'fa-newspaper', 'judul' => 'Judul berita', 'f' => [
        'kategori' => ['Kategori', 'text', ['ph' => 'Mis. Kegiatan, Prestasi, Info']],
        'tgl' => ['Tanggal & jam terbit', 'tanggalwaktu', []],
        'gambar' => ['Gambar sampul', 'gambar', []],
        'ringkas' => ['Ringkasan singkat', 'area', ['max' => 400, 'bantu' => 'Tampil di kartu berita. Bila kosong diambil dari awal isi.']],
        'isi' => ['Isi berita', 'isi', []],
    ]],
    'pengumuman' => ['label' => 'Pengumuman', 'tunggal' => 'pengumuman', 'ikon' => 'fa-bullhorn', 'judul' => 'Judul pengumuman', 'f' => [
        'extra' => ['Ditujukan kepada', 'text', ['ph' => 'Mis. Seluruh wali murid']],
        'tgl' => ['Tanggal & jam terbit', 'tanggalwaktu', []],
        'isi' => ['Isi pengumuman', 'isi', []],
        'berkas' => ['Lampiran (PDF/Word/Excel, opsional)', 'berkas', []],
    ]],
    'agenda' => ['label' => 'Agenda', 'tunggal' => 'agenda', 'ikon' => 'fa-calendar-days', 'judul' => 'Nama kegiatan', 'f' => [
        'kategori' => ['Kategori', 'text', ['ph' => 'Mis. Akademik, Libur, Ibadah']],
        'tgl' => ['Mulai', 'tanggalwaktu', []],
        'tgl2' => ['Selesai (opsional)', 'tanggal', []],
        'extra' => ['Lokasi', 'text', []],
        'ringkas' => ['Keterangan', 'area', ['max' => 400]],
    ]],
    'galeri' => ['label' => 'Galeri', 'tunggal' => 'foto', 'ikon' => 'fa-images', 'judul' => 'Keterangan foto', 'f' => [
        'kategori' => ['Album', 'text', ['ph' => 'Mis. Pramuka, Wisuda, Kegiatan Belajar']],
        'tgl' => ['Tanggal foto', 'tanggalwaktu', []],
        'gambar' => ['Foto', 'gambar', ['wajib' => true]],
    ]],
    'ekskul' => ['label' => 'Ekstrakurikuler', 'tunggal' => 'ekstrakurikuler', 'ikon' => 'fa-futbol', 'judul' => 'Nama ekstrakurikuler', 'f' => [
        'ringkas' => ['Deskripsi', 'area', ['max' => 400]],
        'extra' => ['Pembina', 'text', []],
        'extra2' => ['Jadwal', 'text', ['ph' => 'Mis. Sabtu, 14.00 – 16.00']],
        'gambar' => ['Foto kegiatan', 'gambar', []],
        'urutan' => ['Urutan tampil', 'angka', []],
    ]],
    'prestasi' => ['label' => 'Prestasi', 'tunggal' => 'prestasi', 'ikon' => 'fa-trophy', 'judul' => 'Nama prestasi / juara', 'f' => [
        'kategori' => ['Tingkat', 'pilih', ['opsi' => ['Sekolah', 'Kecamatan', 'Kabupaten/Kota', 'Provinsi', 'Nasional', 'Internasional']]],
        'extra' => ['Peraih / tim', 'text', ['ph' => 'Nama siswa atau tim']],
        'extra2' => ['Penyelenggara / lomba', 'text', []],
        'tgl' => ['Tanggal', 'tanggalwaktu', []],
        'ringkas' => ['Keterangan', 'area', ['max' => 400]],
        'gambar' => ['Foto', 'gambar', []],
    ]],
    'sarpras' => ['label' => 'Sarana Prasarana', 'tunggal' => 'sarana', 'ikon' => 'fa-building-columns', 'judul' => 'Nama sarana / prasarana', 'f' => [
        'kategori' => ['Kelompok', 'pilih', ['opsi' => ['Ruang Pembelajaran', 'Ruang Penunjang', 'Ibadah', 'Olahraga & Lapangan', 'Teknologi', 'Lainnya']]],
        'jumlah' => ['Jumlah unit', 'angka', []],
        'extra' => ['Kondisi', 'pilih', ['opsi' => ['Baik', 'Rusak Ringan', 'Rusak Berat']]],
        'ringkas' => ['Keterangan', 'area', ['max' => 400]],
        'gambar' => ['Foto', 'gambar', []],
        'urutan' => ['Urutan tampil', 'angka', []],
    ]],
    'unduhan' => ['label' => 'Unduhan', 'tunggal' => 'berkas', 'ikon' => 'fa-file-arrow-down', 'judul' => 'Nama dokumen', 'f' => [
        'kategori' => ['Kategori', 'text', ['ph' => 'Mis. Formulir, Panduan, Kalender']],
        'ringkas' => ['Keterangan', 'area', ['max' => 400]],
        'berkas' => ['Berkas (PDF/Word/Excel/PowerPoint, maks 5 MB)', 'berkas', ['wajib' => true]],
    ]],
];

const WEB_MAKS_GAMBAR = 4 * 1024 * 1024;
const WEB_MAKS_BERKAS = 5 * 1024 * 1024;
const WEB_BERKAS_OK = [
    'pdf' => ['application/pdf'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
];

/** Teks bawaan situs (dipakai selama admin belum mengisi pengaturan). */
const WEB_DEF = [
    'web_tagline' => 'Mencetak generasi beriman, berilmu, dan berakhlak mulia.',
    'web_status' => 'Swasta',
    'web_kurikulum' => 'Kurikulum Merdeka',
    'web_jam' => 'Senin – Jumat, 07.00 – 14.30 WIB',
    'web_url_yayasan' => 'https://yayasandarussalam.com/',
    'web_nama_yayasan' => 'Yayasan Darussalam',
    'web_halaman_depan' => '1',
    'web_guru_direktori' => '1',
    'web_sambutan' => "Assalamu'alaikum warahmatullahi wabarakatuh.\n\nSelamat datang di website resmi kami. Sekolah ini hadir untuk mendampingi putra-putri bangsa tumbuh menjadi pribadi yang beriman, cerdas, mandiri, dan berakhlak mulia.\n\nMelalui website ini kami berharap orang tua, siswa, dan masyarakat dapat memperoleh informasi kegiatan, prestasi, serta layanan sekolah dengan mudah. Mari bersama-sama mendidik generasi terbaik.\n\nWassalamu'alaikum warahmatullahi wabarakatuh.",
    'web_sejarah' => "Sekolah ini berdiri atas dasar kepedulian terhadap pendidikan yang memadukan ilmu pengetahuan dan nilai-nilai keislaman bagi masyarakat sekitar.\n\nDari waktu ke waktu, sekolah terus berbenah: menambah sarana belajar, meningkatkan kompetensi guru, dan memperkuat pembinaan karakter peserta didik.\n\nSejarah lengkap sekolah dapat diubah oleh admin melalui menu Website › Pengaturan.",
    'web_visi' => 'Terwujudnya peserta didik yang beriman dan bertakwa, berilmu, berakhlak mulia, mandiri, serta berprestasi.',
    'web_misi' => "Menanamkan nilai keimanan dan akhlak mulia dalam setiap kegiatan sekolah\nMenyelenggarakan pembelajaran yang aktif, kreatif, dan menyenangkan\nMengembangkan minat, bakat, dan prestasi peserta didik\nMembangun budaya disiplin, bersih, dan peduli lingkungan\nMenjalin kerja sama yang baik dengan orang tua, masyarakat, dan yayasan",
    'web_tujuan' => "Menghasilkan lulusan yang taat beribadah dan berakhlak mulia\nMeningkatkan mutu akademik dan literasi peserta didik\nMenumbuhkan kemandirian, kepemimpinan, dan kepedulian sosial",
    'web_nilai' => "Iman|Menjadikan nilai-nilai agama sebagai landasan sikap dan perilaku.\nIlmu|Mencintai belajar dan terus mengembangkan wawasan.\nAkhlak|Menjunjung kejujuran, hormat, dan santun dalam bergaul.\nDisiplin|Tertib waktu, tertib aturan, dan bertanggung jawab.",
    'web_keunggulan' => "Pembinaan karakter & ibadah|Pembiasaan shalat berjamaah, tadarus, dan akhlak harian.\nGuru berdedikasi|Pendidik yang membimbing dengan keteladanan dan kesabaran.\nPembelajaran modern|Kegiatan belajar aktif didukung teknologi dan SIAKAD online.\nEkstrakurikuler beragam|Wadah mengembangkan minat, bakat, dan kepemimpinan siswa.",
    'web_struktur' => "Ketua Yayasan|\nKepala Sekolah|\nWakil Kepala Sekolah|\nKepala Tata Usaha|",
];

function web_s(string $kunci, $bawaan = null)
{
    return setting($kunci, $bawaan ?? (WEB_DEF[$kunci] ?? ''));
}

function web_url(string $p = ''): string
{
    return BASE_PATH . '/sekolah/' . ltrim($p, '/');
}

function web_nama(): string
{
    return (string)setting('nama_sekolah', APP_NAME);
}

function web_media(?string $nama): ?string
{
    return $nama && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $nama) ? web_url('media.php?f=' . $nama) : null;
}

/** Tabel website sudah dibuat (migrasi 013 sudah dijalankan)? */
function web_siap(): bool
{
    static $ok = null;
    if ($ok === null) {
        try {
            $ok = db_one("SHOW TABLES LIKE 'web_item'") !== null;
        } catch (Throwable $e) {
            $ok = false;
        }
    }
    return $ok;
}

/** Website dijadikan halaman depan (untuk pengunjung yang belum login)? */
function web_halaman_depan(): bool
{
    try {
        return web_siap() && (string)web_s('web_halaman_depan') === '1';
    } catch (Throwable $e) {
        return false;
    }
}

function web_slug(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = preg_replace('/[^a-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s);
    $s = trim((string)$s, '-');
    return $s !== '' ? mb_substr($s, 0, 80) : 'info';
}

function web_slug_unik(string $jenis, string $judul, int $kecualiId = 0): string
{
    $dasar = web_slug($judul);
    $slug = $dasar;
    for ($i = 2; (int)db_val('SELECT COUNT(*) FROM web_item WHERE jenis = ? AND slug = ? AND id <> ?', [$jenis, $slug, $kecualiId]) > 0; $i++) {
        $slug = $dasar . '-' . $i;
    }
    return $slug;
}

function web_ringkas(string $teks, int $n = 150): string
{
    $teks = trim(preg_replace('/\s+/u', ' ', strip_tags($teks)));
    $teks = preg_replace('/(^|\s)(##|-)\s/u', '$1', $teks);
    return mb_strlen($teks) > $n ? rtrim(mb_substr($teks, 0, $n - 1)) . '…' : $teks;
}

/** Teks polos -> HTML aman: paragraf, "## " subjudul, "- " daftar poin. */
function web_isi(string $isi): string
{
    $out = '';
    foreach (preg_split('/\R{2,}/', trim(str_replace("\r", '', $isi))) as $blok) {
        $blok = trim($blok);
        if ($blok === '') {
            continue;
        }
        if (str_starts_with($blok, '## ')) {
            $out .= '<h3>' . e(substr($blok, 3)) . '</h3>';
        } elseif (preg_match('/^- /', $blok)) {
            $out .= '<ul>';
            foreach (explode("\n", $blok) as $li) {
                $out .= '<li>' . e(ltrim(substr(trim($li), 1))) . '</li>';
            }
            $out .= '</ul>';
        } else {
            $out .= '<p>' . nl2br(e($blok)) . '</p>';
        }
    }
    return $out;
}

/** Ambil paragraf dari awal teks sampai mendekati batas karakter (paragraf tidak dipotong di tengah). */
function web_ringkas_blok(string $teks, int $batas = 600): string
{
    $hasil = [];
    $n = 0;
    foreach (preg_split('/\R{2,}/', trim(str_replace("\r", '', $teks))) as $blok) {
        $blok = trim($blok);
        if ($blok === '') {
            continue;
        }
        if ($hasil && $n + mb_strlen($blok) > $batas) {
            break;
        }
        $hasil[] = $blok;
        $n += mb_strlen($blok);
    }
    return implode("\n\n", $hasil);
}

function web_baris(string $teks): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $teks)), fn($x) => $x !== ''));
}

/** Setiap baris "A|B" -> [A, B]. */
function web_pasang(string $kunci, int $n = 2): array
{
    return array_map(fn($l) => array_pad(array_map('trim', explode('|', $l, $n)), $n, ''), web_baris((string)web_s($kunci)));
}

function web_url_aman(?string $u): string
{
    $u = trim((string)$u);
    return preg_match('#^https?://[^\s<>"\']+$#i', $u) ? $u : '';
}

function web_maps_src(): string
{
    $m = trim((string)web_s('web_maps'));
    if (preg_match('/src="([^"]+)"/i', $m, $mm)) {
        $m = html_entity_decode($mm[1]);
    }
    return str_starts_with($m, 'https://www.google.com/maps/embed?') ? $m : '';
}

function web_wa(): string
{
    $n = preg_replace('/\D/', '', (string)web_s('web_wa'));
    if ($n === '') {
        return '';
    }
    return str_starts_with($n, '0') ? '62' . substr($n, 1) : $n;
}

function web_romawi(int $n): string
{
    $m = [10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'];
    $r = '';
    foreach ($m as $v => $s) {
        while ($n >= $v) {
            $r .= $s;
            $n -= $v;
        }
    }
    return $r;
}

function web_tgl_jam($dt): string
{
    return $dt ? tgl_indo(substr((string)$dt, 0, 10)) : '';
}

// ---------------------------------------------------------------- statistik (langsung dari SIAKAD)

function web_statistik(): array
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $ta = db_one('SELECT * FROM tahun_ajaran WHERE aktif = 1 ORDER BY id_ta DESC LIMIT 1');
    $idTa = (int)($ta['id_ta'] ?? 0);
    $murid = (int)db_val("SELECT COUNT(*) FROM siswa WHERE status = 'Aktif'");
    $lp = db_one("SELECT SUM(jenis_kelamin = 'L') AS l, SUM(jenis_kelamin = 'P') AS p FROM siswa WHERE status = 'Aktif'");
    $kelas = $idTa ? db_all(
        "SELECT k.id_kelas, k.tingkat, k.nama_kelas, k.ruang, k.kapasitas, g.nama_guru AS wali,
                COUNT(s.id_siswa) AS total, COALESCE(SUM(s.jenis_kelamin = 'L'), 0) AS l, COALESCE(SUM(s.jenis_kelamin = 'P'), 0) AS p
         FROM kelas k
         LEFT JOIN guru g ON g.id_guru = k.id_wali
         LEFT JOIN siswa_kelas sk ON sk.id_kelas = k.id_kelas AND sk.id_ta = k.id_ta
         LEFT JOIN siswa s ON s.id_siswa = sk.id_siswa AND s.status = 'Aktif'
         WHERE k.id_ta = ?
         GROUP BY k.id_kelas, k.tingkat, k.nama_kelas, k.ruang, k.kapasitas, g.nama_guru
         ORDER BY k.tingkat, k.nama_kelas",
        [$idTa]
    ) : [];
    // Bila data kelas tersedia, total murid = jumlah siswa aktif yang sudah ditempatkan di kelas,
    // agar angka beranda sama dengan rincian per kelas.
    if ($kelas) {
        $murid = (int)array_sum(array_column($kelas, 'total'));
        $lp = ['l' => array_sum(array_column($kelas, 'l')), 'p' => array_sum(array_column($kelas, 'p'))];
    }
    $tingkat = [];
    foreach ($kelas as $k) {
        $t = (int)$k['tingkat'];
        $tingkat[$t] ??= ['tingkat' => $t, 'rombel' => 0, 'total' => 0, 'l' => 0, 'p' => 0];
        $tingkat[$t]['rombel']++;
        $tingkat[$t]['total'] += (int)$k['total'];
        $tingkat[$t]['l'] += (int)$k['l'];
        $tingkat[$t]['p'] += (int)$k['p'];
    }
    ksort($tingkat);

    $guruRows = db_all(
        "SELECT g.id_guru, g.nama_guru, g.jenis_kelamin, j.nama_jabatan
         FROM guru g LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan
         WHERE g.status_aktif = 'Aktif' ORDER BY g.nama_guru"
    );
    $mapel = [];
    foreach (db_all(
        "SELECT pm.id_guru, GROUP_CONCAT(DISTINCT m.nama_mapel ORDER BY m.nama_mapel SEPARATOR ', ') AS mapel
         FROM penugasan_mengajar pm
         JOIN mapel m ON m.id_mapel = pm.id_mapel
         JOIN semester sm ON sm.id_semester = pm.id_semester AND sm.aktif = 1
         GROUP BY pm.id_guru"
    ) as $r) {
        $mapel[$r['id_guru']] = $r['mapel'];
    }
    $gl = 0;
    $gp = 0;
    $jab = [];
    foreach ($guruRows as &$g) {
        $jk = strtoupper(substr((string)$g['jenis_kelamin'], 0, 1));
        $gl += $jk === 'L' ? 1 : 0;
        $gp += $jk === 'P' ? 1 : 0;
        $nj = trim((string)$g['nama_jabatan']) !== '' ? $g['nama_jabatan'] : 'Guru';
        $jab[$nj] = ($jab[$nj] ?? 0) + 1;
        $g['mapel'] = $mapel[$g['id_guru']] ?? '';
        $g['jabatan'] = $nj;
    }
    unset($g);
    arsort($jab);

    return $c = [
        'ta' => $ta['nama'] ?? '',
        'murid' => $murid, 'murid_l' => (int)($lp['l'] ?? 0), 'murid_p' => (int)($lp['p'] ?? 0),
        'rombel' => count($kelas), 'kelas' => $kelas, 'tingkat' => array_values($tingkat),
        'guru' => count($guruRows), 'guru_l' => $gl, 'guru_p' => $gp, 'guru_jabatan' => $jab, 'guru_list' => $guruRows,
        'mapel' => (int)db_val('SELECT COUNT(*) FROM mapel WHERE aktif = 1'),
    ];
}

// ---------------------------------------------------------------- unggah

function web_dir(): string
{
    $dir = rtrim(STORAGE_PATH, '/\\') . '/web';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    return $dir;
}

/** @return string|null nama berkas tersimpan; null = tidak ada unggahan; "!pesan" = galat */
function web_gambar_simpan(string $field, int $maxLebar = 1600): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return '!Unggah gambar gagal (kode ' . (int)$f['error'] . ').';
    }
    if ($f['size'] > WEB_MAKS_GAMBAR) {
        return '!Ukuran gambar maksimal 4 MB.';
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return '!Berkas tidak valid.';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) {
        return '!Format gambar harus JPG, PNG, atau WebP.';
    }
    $dir = web_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        return '!Folder storage/web tidak dapat ditulis. Periksa izin folder storage/.';
    }
    $htaccess = rtrim(STORAGE_PATH, '/\\') . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }
    $nama = bin2hex(random_bytes(12)) . '.' . $ext;
    $tujuan = $dir . '/' . $nama;
    // Proses ulang dengan GD bila ada: memperkecil ukuran dan membuang metadata/muatan tersembunyi.
    if (function_exists('imagecreatefromstring') && ($im = @imagecreatefromstring((string)file_get_contents($f['tmp_name'])))) {
        if (imagesx($im) > $maxLebar && ($im2 = imagescale($im, $maxLebar))) {
            $im = $im2;
        }
        $ok = match ($ext) {
            'jpg' => imagejpeg($im, $tujuan, 85),
            'png' => imagepng($im, $tujuan, 6),
            default => function_exists('imagewebp') ? imagewebp($im, $tujuan, 85) : false,
        };
        if (!$ok) {
            return '!Gagal menyimpan gambar.';
        }
    } elseif (!move_uploaded_file($f['tmp_name'], $tujuan)) {
        return '!Gagal menyimpan gambar.';
    }
    return $nama;
}

/** @return array{nama:string,asli:string}|string|null  string = pesan galat, null = tidak ada unggahan */
function web_berkas_simpan(string $field)
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return 'Unggah berkas gagal (kode ' . (int)$f['error'] . ').';
    }
    if ($f['size'] > WEB_MAKS_BERKAS) {
        return 'Ukuran berkas maksimal 5 MB.';
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return 'Berkas tidak valid.';
    }
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(WEB_BERKAS_OK[$ext]) || !in_array($mime, WEB_BERKAS_OK[$ext], true)) {
        return 'Tipe berkas harus PDF, DOCX, XLSX, atau PPTX.';
    }
    $dir = web_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        return 'Folder storage/web tidak dapat ditulis. Periksa izin folder storage/.';
    }
    $nama = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
        return 'Gagal menyimpan berkas.';
    }
    $asli = mb_substr(preg_replace('/[^\p{L}\p{N}\.\-_ ]/u', '', basename((string)$f['name'])), 0, 150) ?: ('dokumen.' . $ext);
    return ['nama' => $nama, 'asli' => $asli];
}

function web_hapus_file(?string $nama): void
{
    if ($nama && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp|pdf|docx|xlsx|pptx)$/', $nama)) {
        @unlink(web_dir() . '/' . $nama);
    }
}

/** Kartu sampul: gambar bila ada, bila tidak latar hijau berikon. */
function web_sampul(?string $gambar, string $ikon, string $kelas = 'h-44'): string
{
    $u = web_media($gambar);
    if ($u) {
        return '<img src="' . e($u) . '" alt="" loading="lazy" class="' . e($kelas) . ' w-full object-cover">';
    }
    return '<div class="web-pola flex ' . e($kelas) . ' w-full items-center justify-center bg-green-700 text-green-200"><i class="fa-solid ' . e($ikon) . ' text-4xl opacity-70"></i></div>';
}
