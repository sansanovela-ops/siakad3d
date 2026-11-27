<?php
/**
 * Logo & favicon aplikasi yang bisa diganti dari Pengaturan › Logo & Favicon.
 * Berkas disimpan di storage/branding (di luar akses web langsung) dan disajikan publik lewat /branding.php
 * (halaman login perlu logo sebelum login). Pengaturan: logo_file, favicon_file, brand_ver.
 */
const BRAND_JENIS = ['logo' => 'Logo', 'favicon' => 'Favicon'];
const BRAND_MAKS_BYTE = ['logo' => 2 * 1024 * 1024, 'favicon' => 512 * 1024];

function brand_h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function brand_path_aman(?string $rel): ?string
{
    if (!$rel || !preg_match('#^branding/[a-z0-9\-]+\.(png|jpg|webp|ico)$#', $rel)) {
        return null;
    }
    $full = rtrim(STORAGE_PATH, '/\\') . '/' . $rel;
    return is_file($full) ? $full : null;
}

function brand_ada(string $jenis): bool
{
    return brand_path_aman((string)setting($jenis . '_file', '')) !== null;
}

function brand_url(string $jenis): ?string
{
    if (!isset(BRAND_JENIS[$jenis]) || !brand_ada($jenis)) {
        return null;
    }
    return BASE_URL . '/branding.php?f=' . $jenis . '&v=' . urlencode((string)setting('brand_ver', '1'));
}

/** URL logo: logo unggahan bila ada, bila tidak null. */
function brand_logo_url(): ?string
{
    return brand_url('logo');
}

/** Kotak logo untuk navigasi: gambar bila ada, bila tidak inisial sekolah. */
function brand_logo_kotak(string $kelas = 'h-10 w-10 rounded-xl'): string
{
    $u = brand_logo_url();
    if ($u) {
        return '<span class="flex ' . $kelas . ' shrink-0 items-center justify-center overflow-hidden bg-white ring-1 ring-gray-200"><img src="' . brand_h($u) . '" alt="" class="h-full w-full object-contain"></span>';
    }
    $ini = strtoupper(mb_substr((string)setting('nama_sekolah', APP_NAME), 0, 1));
    return '<span class="flex ' . $kelas . ' shrink-0 items-center justify-center bg-green-600 text-base font-extrabold text-white">' . brand_h($ini) . '</span>';
}

/** Tag <link> favicon: favicon unggahan, lalu logo, lalu ikon bawaan berinisial sekolah. */
function brand_favicon_tags(): string
{
    $u = brand_url('favicon') ?? brand_url('logo');
    if ($u) {
        $p = brand_path_aman((string)setting(brand_ada('favicon') ? 'favicon_file' : 'logo_file', ''));
        $tipe = $p && str_ends_with($p, '.ico') ? 'image/x-icon' : ($p && str_ends_with($p, '.jpg') ? 'image/jpeg' : ($p && str_ends_with($p, '.webp') ? 'image/webp' : 'image/png'));
        $t = '<link rel="icon" type="' . $tipe . '" href="' . brand_h($u) . '">' . "\n    " . '<link rel="shortcut icon" href="' . brand_h($u) . '">';
        if ($tipe !== 'image/x-icon') {
            $t .= "\n    " . '<link rel="apple-touch-icon" href="' . brand_h($u) . '">';
        }
        return $t;
    }
    $ini = strtoupper(mb_substr((string)setting('nama_sekolah', APP_NAME), 0, 1));
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#115E59"/><text x="32" y="44" font-size="34" font-family="Arial,sans-serif" font-weight="700" text-anchor="middle" fill="#fff">' . brand_h($ini) . '</text></svg>';
    return '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,' . rawurlencode($svg) . '">';
}

/**
 * Simpan unggahan $_FILES[$field] sebagai logo/favicon. Tipe divalidasi dari isi berkas.
 * @return string|null pesan error, atau null bila sukses
 */
function brand_simpan(string $jenis, string $field): ?string
{
    if (!isset(BRAND_JENIS[$jenis])) {
        return 'Jenis tidak dikenal.';
    }
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return 'Berkas ' . strtolower(BRAND_JENIS[$jenis]) . ' belum dipilih.';
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'Ukuran berkas terlalu besar.' : 'Unggah gagal (kode ' . (int)$f['error'] . ').';
    }
    if ($f['size'] > BRAND_MAKS_BYTE[$jenis]) {
        return 'Ukuran ' . strtolower(BRAND_JENIS[$jenis]) . ' maksimal ' . (BRAND_MAKS_BYTE[$jenis] / 1024 >= 1024 ? (BRAND_MAKS_BYTE[$jenis] / 1048576) . ' MB' : (BRAND_MAKS_BYTE[$jenis] / 1024) . ' KB') . '.';
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return 'Berkas tidak valid.';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $isIco = in_array($mime, ['image/x-icon', 'image/vnd.microsoft.icon'], true);
    $boleh = ['image/png', 'image/jpeg', 'image/webp'];
    if (!$isIco && !in_array($mime, $boleh, true)) {
        return 'Tipe berkas harus PNG, JPG, atau WEBP' . ($jenis === 'favicon' ? ' (atau ICO)' : '') . '.';
    }
    if ($isIco && $jenis !== 'favicon') {
        return 'Logo harus PNG, JPG, atau WEBP.';
    }
    $data = null;
    $ext = $isIco ? 'ico' : ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'][$mime];
    if (!$isIco) {
        $info = @getimagesize($f['tmp_name']);
        if (!$info || $info[0] < 16 || $info[1] < 16 || $info[0] > 4000 || $info[1] > 4000) {
            return 'Dimensi gambar tidak valid (minimal 16×16, maksimal 4000×4000 piksel).';
        }
        if (function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
            if ($src) {
                $w = imagesx($src);
                $h = imagesy($src);
                if ($jenis === 'favicon') {
                    $sisi = 128;
                    $dst = imagecreatetruecolor($sisi, $sisi);
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
                    $r = min($sisi / $w, $sisi / $h);
                    $nw = max(1, (int)round($w * $r));
                    $nh = max(1, (int)round($h * $r));
                    imagecopyresampled($dst, $src, (int)(($sisi - $nw) / 2), (int)(($sisi - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
                } else {
                    $maks = 512;
                    $r = min(1, $maks / max($w, $h));
                    $nw = max(1, (int)round($w * $r));
                    $nh = max(1, (int)round($h * $r));
                    $dst = imagecreatetruecolor($nw, $nh);
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                }
                ob_start();
                imagepng($dst, null, 8);
                $data = (string)ob_get_clean();
                $ext = 'png';
            }
        }
    } else {
        $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 4);
        if ($head !== "\x00\x00\x01\x00") {
            return 'Berkas ICO tidak valid.';
        }
    }
    $dir = rtrim(STORAGE_PATH, '/\\') . '/branding';
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
        return 'Folder penyimpanan tidak dapat dibuat. Periksa izin folder storage/.';
    }
    $htaccess = rtrim(STORAGE_PATH, '/\\') . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }
    $nama = $jenis . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    $tujuan = $dir . '/' . $nama;
    $ok = $data !== null ? (@file_put_contents($tujuan, $data) !== false) : move_uploaded_file($f['tmp_name'], $tujuan);
    if (!$ok) {
        return 'Gagal menyimpan berkas.';
    }
    $lama = brand_path_aman((string)setting($jenis . '_file', ''));
    setting_set($jenis . '_file', 'branding/' . $nama, 'tampilan');
    setting_set('brand_ver', (string)time(), 'tampilan');
    if ($lama) {
        @unlink($lama);
    }
    return null;
}

function brand_hapus(string $jenis): void
{
    if (!isset(BRAND_JENIS[$jenis])) {
        return;
    }
    $lama = brand_path_aman((string)setting($jenis . '_file', ''));
    setting_set($jenis . '_file', '', 'tampilan');
    setting_set('brand_ver', (string)time(), 'tampilan');
    if ($lama) {
        @unlink($lama);
    }
}
