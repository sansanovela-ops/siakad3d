<?php
/**
 * Pengenalan wajah & bukti foto untuk presensi guru.
 *
 * Cara kerja: browser memakai face-api (berjalan lokal di HP/laptop) untuk menghitung "template"
 * wajah berupa 128 angka. Server menyimpan template saat pendaftaran dan membandingkan jaraknya
 * (Euclidean) dengan template yang dikirim saat presensi. Foto saat presensi disimpan sebagai
 * bukti agar bisa diperiksa admin/kepala sekolah.
 *
 * Catatan keamanan: template dihitung di browser, sehingga pengenalan wajah ini adalah lapis
 * verifikasi + jejak audit, bukan jaminan anti-pemalsuan. Foto bukti dan koordinat dicatat
 * agar kecurangan dapat dideteksi.
 */

require_once __DIR__ . '/upload.php';

const FACE_DIM = 128;
const FACE_MAKS_TEMPLATE = 5;          // jumlah sampel wajah per guru
const FACE_FOTO_MAKS_BYTES = 400 * 1024;

function face_ambang(): float
{
    $v = (float)str_replace(',', '.', (string)setting('wajah_ambang', '0.50'));
    return min(0.8, max(0.3, $v ?: 0.5));
}

/** Validasi larik 128 angka. Mengembalikan larik float atau null jika tidak valid. */
function face_descriptor_valid($d): ?array
{
    if (!is_array($d) || count($d) !== FACE_DIM) {
        return null;
    }
    $out = [];
    foreach ($d as $x) {
        if (!is_int($x) && !is_float($x)) {
            if (!is_string($x) || !is_numeric($x)) {
                return null;
            }
        }
        $f = (float)$x;
        if (!is_finite($f) || abs($f) > 5) {
            return null;
        }
        $out[] = $f;
    }
    // template nol (semua angka sama) = bukan wajah
    if (max($out) - min($out) < 0.01) {
        return null;
    }
    return $out;
}

function face_jarak(array $a, array $b): float
{
    $s = 0.0;
    for ($i = 0; $i < FACE_DIM; $i++) {
        $d = $a[$i] - $b[$i];
        $s += $d * $d;
    }
    return sqrt($s);
}

/** @return array<int,array{id:int,desc:array}> */
function face_templates(string $idGuru): array
{
    $out = [];
    foreach (db_all('SELECT id, descriptor FROM guru_wajah WHERE id_guru = ? ORDER BY id', [$idGuru]) as $r) {
        $d = face_descriptor_valid(json_decode($r['descriptor'], true));
        if ($d) {
            $out[] = ['id' => (int)$r['id'], 'desc' => $d];
        }
    }
    return $out;
}

function face_jumlah_template(string $idGuru): int
{
    return (int)db_val('SELECT COUNT(*) FROM guru_wajah WHERE id_guru = ?', [$idGuru]);
}

/**
 * Bandingkan template yang dikirim dengan semua template guru.
 * @return array{ok:bool,jarak:?float,err:?string}
 */
function face_cocok(string $idGuru, array $desc): array
{
    $tpl = face_templates($idGuru);
    if (!$tpl) {
        return ['ok' => false, 'jarak' => null, 'err' => 'Wajah Anda belum didaftarkan. Daftarkan wajah di menu "Wajah Saya" terlebih dahulu.'];
    }
    $best = INF;
    foreach ($tpl as $t) {
        $best = min($best, face_jarak($desc, $t['desc']));
    }
    if ($best > face_ambang()) {
        return ['ok' => false, 'jarak' => $best, 'err' => 'Wajah tidak cocok dengan data terdaftar. Pastikan pencahayaan cukup dan wajah menghadap kamera, lalu coba lagi.'];
    }
    return ['ok' => true, 'jarak' => $best, 'err' => null];
}

/** Skor kemiripan 0..1 yang mudah dibaca (1 = identik). */
function face_skor(float $jarak): float
{
    return max(0.0, min(1.0, 1 - $jarak));
}

/**
 * Simpan foto dari data URL (JPEG) ke STORAGE_PATH/<subdir>. Foto dibaca ulang dan ditulis
 * ulang lewat GD sehingga hanya piksel yang tersimpan.
 * @return array{path:string}|string  string = pesan error
 */
function face_foto_simpan(string $dataUrl, string $subdir)
{
    if (!preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) {
        return 'Foto bukti tidak valid.';
    }
    $bin = base64_decode($m[1], true);
    if ($bin === false || strlen($bin) < 1000) {
        return 'Foto bukti tidak valid.';
    }
    if (strlen($bin) > FACE_FOTO_MAKS_BYTES) {
        return 'Ukuran foto bukti terlalu besar.';
    }
    $info = @getimagesizefromstring($bin);
    if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] > 1600 || $info[1] > 1600 || $info[0] < 100 || $info[1] < 100) {
        return 'Foto bukti tidak valid.';
    }
    if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
        return 'Ekstensi PHP GD belum aktif di server. Aktifkan GD (aaPanel: PHP → Install extensions → gd).';
    }
    $img = @imagecreatefromstring($bin);
    if (!$img) {
        return 'Foto bukti tidak dapat dibaca.';
    }
    $subdir = preg_replace('/[^a-z0-9_]/i', '', $subdir);
    $dir = rtrim(STORAGE_PATH, '/\\') . '/' . $subdir;
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
        imagedestroy($img);
        return 'Folder penyimpanan tidak dapat dibuat. Periksa izin folder storage/.';
    }
    $ht = rtrim(STORAGE_PATH, '/\\') . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "Require all denied\nDeny from all\n");
    }
    $name = bin2hex(random_bytes(16)) . '.jpg';
    $ok = imagejpeg($img, $dir . '/' . $name, 80);
    imagedestroy($img);
    if (!$ok) {
        return 'Gagal menyimpan foto bukti.';
    }
    return ['path' => $subdir . '/' . $name];
}

/** Token presensi: dibuat saat halaman dibuka, berlaku 5 menit, dihapus setelah presensi berhasil. */
function presensi_nonce_buat(): string
{
    $n = bin2hex(random_bytes(16));
    $_SESSION['presensi_nonce'] = ['v' => $n, 't' => time()];
    return $n;
}

function presensi_nonce_cek(string $n): bool
{
    $s = $_SESSION['presensi_nonce'] ?? null;
    return is_array($s) && $n !== '' && hash_equals($s['v'], $n) && (time() - (int)$s['t']) <= 300;
}

function presensi_nonce_hapus(): void
{
    unset($_SESSION['presensi_nonce']);
}

/** Batasi percobaan gagal per sesi: maks 8 kali dalam 10 menit. */
function presensi_gagal_catat(): void
{
    $_SESSION['presensi_gagal'][] = time();
}

function presensi_terlalu_banyak_gagal(): bool
{
    $now = time();
    $_SESSION['presensi_gagal'] = array_values(array_filter($_SESSION['presensi_gagal'] ?? [], fn($t) => $now - $t < 600));
    return count($_SESSION['presensi_gagal']) >= 8;
}

/** Tag <script> untuk halaman yang memakai kamera/wajah (dimuat hanya di halaman tersebut). */
function wajah_scripts(): string
{
    $b = e(BASE_PATH);
    return '<script src="' . $b . '/assets/vendor/face-api/face-api.js"></script>'
        . '<script src="' . $b . '/assets/js/wajah.js" data-base="' . $b . '"></script>';
}

/** Markup panel kamera bersama (video + status + tombol). Id elemen dipakai wajah_panel.js inline per halaman. */
function wajah_panel_html(string $labelKirim = 'Verifikasi & Kirim'): string
{
    return '<div id="kameraBox" class="hidden">'
        . '<div class="relative inline-block overflow-hidden rounded-lg bg-black"><video id="vid" class="block w-full max-w-sm" style="transform:scaleX(-1)" playsinline muted></video></div>'
        . '<p id="statusWajah" class="mt-2 text-sm text-gray-700" role="status" aria-live="polite"></p>'
        . '<div class="mt-3 flex gap-2"><button type="button" id="btnKirim" class="rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50"><i class="fa-solid fa-camera mr-2"></i>' . e($labelKirim) . '</button>'
        . '<button type="button" id="btnBatal" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Batal</button></div></div>';
}

/** Ringkasan bukti presensi (foto, skor wajah, jarak) untuk tabel admin/kepsek. */
function bukti_html(?array $r): string
{
    if (!$r || (empty($r['foto_masuk']) && empty($r['foto_pulang']))) {
        return '';
    }
    $u = BASE_URL . '/pages/sdm/presensi_foto.php?id=' . (int)$r['id'] . '&j=';
    $o = [];
    if (!empty($r['foto_masuk'])) {
        $o[] = '<a class="text-green-700 hover:underline" target="_blank" href="' . e($u . 'masuk') . '"><i class="fa-solid fa-image mr-1"></i>Masuk</a>';
    }
    if (!empty($r['foto_pulang'])) {
        $o[] = '<a class="text-green-700 hover:underline" target="_blank" href="' . e($u . 'pulang') . '"><i class="fa-solid fa-image mr-1"></i>Pulang</a>';
    }
    $info = [];
    if ($r['skor_wajah'] !== null) {
        $info[] = 'kemiripan ' . round((float)$r['skor_wajah'] * 100) . '%';
    }
    if ($r['jarak_m'] !== null) {
        $info[] = $r['jarak_m'] . ' m dari sekolah';
    }
    return implode(' · ', $o) . ($info ? '<div class="text-gray-500">' . e(implode(', ', $info)) . '</div>' : '');
}
