<?php
/**
 * Unggah & unduh berkas aman: disimpan di STORAGE_PATH (di luar akses web langsung),
 * nama acak, tipe divalidasi dari isi berkas (bukan dari ekstensi/klien).
 */
const UPLOAD_ALLOWED = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
];
const UPLOAD_MAX_BYTES = 3 * 1024 * 1024;

/** @return array{path:string,asli:string,ukuran:int}|string  string = pesan error */
function upload_simpan(string $field, string $subdir)
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return 'Berkas belum dipilih.';
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return $f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE ? 'Ukuran berkas terlalu besar.' : 'Unggah gagal (kode ' . (int)$f['error'] . ').';
    }
    if ($f['size'] > UPLOAD_MAX_BYTES) {
        return 'Ukuran berkas maksimal 3 MB.';
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return 'Berkas tidak valid.';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(UPLOAD_ALLOWED[$mime])) {
        return 'Tipe berkas harus PDF, JPG, atau PNG.';
    }
    $subdir = preg_replace('/[^a-z0-9_]/i', '', $subdir);
    $dir = rtrim(STORAGE_PATH, '/\\') . '/' . $subdir;
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
        return 'Folder penyimpanan tidak dapat dibuat. Periksa izin folder storage/.';
    }
    $htaccess = rtrim(STORAGE_PATH, '/\\') . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }
    $name = bin2hex(random_bytes(16)) . '.' . UPLOAD_ALLOWED[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        return 'Gagal menyimpan berkas.';
    }
    $asli = mb_substr(preg_replace('/[^\p{L}\p{N}\.\-_ ]/u', '', basename((string)$f['name'])), 0, 150) ?: ('berkas.' . UPLOAD_ALLOWED[$mime]);
    return ['path' => $subdir . '/' . $name, 'asli' => $asli, 'ukuran' => (int)$f['size']];
}

function upload_hapus(?string $relPath): void
{
    if (!$relPath) {
        return;
    }
    $full = realpath(rtrim(STORAGE_PATH, '/\\') . '/' . $relPath);
    $root = realpath(STORAGE_PATH);
    if ($full && $root && strpos($full, $root . DIRECTORY_SEPARATOR) === 0 && is_file($full)) {
        @unlink($full);
    }
}

/** Kirim berkas ke browser (inline untuk pdf/gambar). Menghentikan eksekusi. */
function upload_kirim(string $relPath, string $namaTampil): void
{
    $full = realpath(rtrim(STORAGE_PATH, '/\\') . '/' . $relPath);
    $root = realpath(STORAGE_PATH);
    if (!$full || !$root || strpos($full, $root . DIRECTORY_SEPARATOR) !== 0 || !is_file($full)) {
        http_response_code(404);
        exit('Berkas tidak ditemukan.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($full) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($full));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'");
    header('Content-Disposition: inline; filename="' . rawurlencode($namaTampil) . '"; filename*=UTF-8\'\'' . rawurlencode($namaTampil));
    readfile($full);
    exit;
}
