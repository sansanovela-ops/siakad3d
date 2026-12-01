<?php
/**
 * Portal siswa: akun login, kode barcode kartu, dan ringkasan data siswa yang sedang login.
 */
require_once __DIR__ . '/siakad.php';

const SISWA_ALFABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa huruf/angka yang mirip (I,O,0,1)

function siswa_acak(int $n): string
{
    $s = '';
    $max = strlen(SISWA_ALFABET) - 1;
    for ($i = 0; $i < $n; $i++) {
        $s .= SISWA_ALFABET[random_int(0, $max)];
    }
    return $s;
}

/** Isi kode barcode acak untuk siswa yang belum punya (S + 8 karakter; tidak bisa ditebak dari NIS/ID). */
function siswa_pastikan_barcode(): int
{
    $n = 0;
    foreach (db_all("SELECT id_siswa FROM siswa WHERE kode_barcode IS NULL OR kode_barcode = ''") as $r) {
        for ($try = 0; $try < 5; $try++) {
            try {
                db_exec('UPDATE siswa SET kode_barcode = ? WHERE id_siswa = ?', ['S' . siswa_acak(8), $r['id_siswa']]);
                $n++;
                break;
            } catch (Throwable $e) {
                // tabrakan unik (sangat jarang) -> coba kode lain
            }
        }
    }
    return $n;
}

/** Buat akun login untuk satu siswa. @return array{username:string,password:string} */
function siswa_akun_buat(array $s): array
{
    $un = strtolower(preg_replace('/[^a-z0-9._-]/i', '', (string)($s['nis'] ?? '')));
    if (strlen($un) < 3 || db_val('SELECT 1 FROM user WHERE username = ?', [$un])) {
        $un = 'siswa' . $s['id_siswa'];
    }
    $pw = siswa_acak(8);
    $idUser = new_id('U', 2);
    db_tx(function () use ($idUser, $un, $pw, $s) {
        db_exec("INSERT INTO user (id_user, username, password, akses, must_change_password) VALUES (?,?,?, 'Siswa', 1)", [$idUser, $un, password_hash($pw, PASSWORD_DEFAULT)]);
        db_exec('UPDATE siswa SET id_user = ? WHERE id_siswa = ?', [$idUser, $s['id_siswa']]);
    });
    return ['username' => $un, 'password' => $pw];
}

/** Data siswa yang sedang login + kelas pada tahun ajaran aktif. */
function siswa_saya(): ?array
{
    $id = current_siswa_id();
    if (!$id) {
        return null;
    }
    $ta = ta_aktif();
    return db_one(
        'SELECT s.*, k.id_kelas, k.nama_kelas, k.tingkat, g.nama_guru AS wali
           FROM siswa s
           LEFT JOIN siswa_kelas sk ON sk.id_siswa = s.id_siswa AND sk.id_ta = ?
           LEFT JOIN kelas k ON k.id_kelas = sk.id_kelas
           LEFT JOIN guru g ON g.id_guru = k.id_wali
          WHERE s.id_siswa = ?',
        [$ta['id_ta'] ?? 0, $id]
    );
}

/** Halaman siswa: pastikan akun siswa terhubung dengan data siswa aktif. */
function siswa_wajib(): array
{
    requireRole(['siswa']);
    $s = siswa_saya();
    if (!$s || $s['status'] !== 'Aktif') {
        set_flash_message('error', 'Akun Anda belum terhubung dengan data siswa aktif. Hubungi wali kelas.');
        redirect('auth/logout.php');
    }
    return $s;
}

/** Kartu siswa (QR + Code128). Digambar di browser oleh kartu_scripts(). */
function kartu_html(array $s, string $kelas = ''): string
{
    $kode = e($s['kode_barcode']);
    return '<div class="kartu-siswa break-inside-avoid rounded-lg border-2 border-green-700 bg-white p-3 text-center" style="width:290px">'
        . '<div class="text-xs font-bold uppercase leading-tight text-green-800">' . e(setting('nama_sekolah', APP_NAME)) . '</div>'
        . '<div class="text-[10px] text-gray-500">KARTU PRESENSI SISWA</div>'
        . '<div class="mx-auto my-2 flex justify-center" data-qr="' . $kode . '"></div>'
        . '<div class="text-base font-semibold leading-tight text-gray-900">' . e($s['nama_siswa']) . '</div>'
        . '<div class="text-xs text-gray-600">' . e($kelas !== '' ? 'Kelas ' . $kelas : '') . ($s['nis'] ? ' · NIS ' . e($s['nis']) : '') . '</div>'
        . '<svg class="mx-auto mt-2" data-bc="' . $kode . '"></svg></div>';
}

function kartu_scripts(): string
{
    $b = e(BASE_PATH);
    // Aset dimuat lewat path relatif (same-origin) agar tidak diblokir sebagai mixed content di subdomain HTTPS;
    // bila gagal, dicoba dari CDN. Kegagalan ditampilkan di kartu (tidak diam-diam kosong).
    return '<script>(function(){'
        . 'function muat(u,cb,i){var s=document.createElement("script");s.src=u[i];s.onload=function(){cb(true)};s.onerror=function(){if(i+1<u.length)muat(u,cb,i+1);else cb(false)};document.head.appendChild(s);}'
        . 'function gagal(m){document.querySelectorAll("[data-qr],svg[data-bc]").forEach(function(d){if(!d.dataset.err){d.dataset.err=1;d.insertAdjacentHTML("afterend","<div class=\"text-[10px] text-red-600\">"+m+"</div>");}});}'
        . 'function gambar(){try{'
        . 'document.querySelectorAll("[data-qr]").forEach(function(d){var q=qrcode(0,"M");q.addData(d.dataset.qr);q.make();d.innerHTML=q.createSvgTag({cellSize:4,margin:0,scalable:true});var s=d.querySelector("svg");if(s){s.style.width="150px";s.style.height="150px";}});'
        . 'document.querySelectorAll("svg[data-bc]").forEach(function(s){JsBarcode(s,s.dataset.bc,{format:"CODE128",width:1.6,height:42,displayValue:true,fontSize:12,margin:0});});'
        . '}catch(e){gagal("Gagal menggambar QR/barcode: "+e.message);}}'
        . 'muat(["' . $b . '/assets/vendor/qrcode/qrcode.js","https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"],function(ok1){'
        . 'if(!ok1){gagal("Pustaka QR tidak dapat dimuat.");return;}'
        . 'muat(["' . $b . '/assets/vendor/jsbarcode/JsBarcode.all.min.js","https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"],function(ok2){'
        . 'if(!ok2){gagal("Pustaka barcode tidak dapat dimuat.");return;}gambar();},0);},0);'
        . '})();</script>';
}

/**
 * Hapus permanen siswa beserta data turunannya (kelas, presensi, nilai, rapor, mutasi lewat FK CASCADE)
 * dan akun login siswanya. $ids = daftar id_siswa; null = SEMUA siswa (dengan filter status opsional).
 * Mengembalikan jumlah siswa yang dihapus.
 */
function siswa_hapus(?array $ids, ?string $status = null): int
{
    return (int)db_tx(function () use ($ids, $status) {
        if ($ids === null) {
            $w = '1=1';
            $p = [];
            if ($status !== null && $status !== '') {
                $w = 'status = ?';
                $p[] = $status;
            }
            $rows = db_all("SELECT id_siswa, id_user FROM siswa WHERE $w", $p);
        } else {
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            if (!$ids) {
                return 0;
            }
            $rows = db_all('SELECT id_siswa, id_user FROM siswa WHERE id_siswa IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
        }
        $n = count($rows);
        foreach (array_chunk($rows, 500) as $chunk) {
            $sid = array_map(fn($r) => (int)$r['id_siswa'], $chunk);
            $uid = array_values(array_filter(array_map(fn($r) => (string)$r['id_user'], $chunk), fn($u) => $u !== ''));
            db_exec('DELETE FROM siswa WHERE id_siswa IN (' . implode(',', array_fill(0, count($sid), '?')) . ')', $sid);
            if ($uid) {
                db_exec("DELETE FROM user WHERE akses = 'Siswa' AND id_user IN (" . implode(',', array_fill(0, count($uid), '?')) . ')', $uid);
            }
        }
        return $n;
    });
}

// ---------- Impor / ekspor data siswa ----------

/** Kolom ekspor Excel/CSV (sama dengan format contoh dari pengguna; juga dapat diimpor kembali). */
function siswa_kolom_ekspor(): array
{
    return ['nis', 'nisn', 'nama', 'jk', 'tempat_lahir', 'tgl_lahir', 'kelas', 'status', 'nama_ayah', 'nama_ibu', 'no_hp_ortu'];
}

/** Kolom template impor: kolom wajib + opsional. */
function siswa_kolom_template(): array
{
    return ['nis', 'nisn', 'nama', 'jk', 'tempat_lahir', 'tgl_lahir', 'kelas', 'status', 'nama_ayah', 'nama_ibu', 'no_hp_ortu', 'nik', 'agama', 'alamat', 'tgl_masuk'];
}

/** Data siswa untuk ekspor, urut kelas lalu nama. */
function siswa_baris_ekspor(): array
{
    $ta = ta_aktif();
    $out = [];
    foreach (db_all('SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN siswa_kelas sk ON sk.id_siswa = s.id_siswa AND sk.id_ta = ? LEFT JOIN kelas k ON k.id_kelas = sk.id_kelas ORDER BY k.tingkat IS NULL, k.tingkat, k.nama_kelas, s.nama_siswa', [$ta['id_ta'] ?? 0]) as $s) {
        $out[] = [(string)$s['nis'], (string)$s['nisn'], $s['nama_siswa'], $s['jenis_kelamin'], (string)$s['tempat_lahir'], (string)$s['tgl_lahir'], (string)($s['nama_kelas'] ?? ''), $s['status'],
            (string)$s['nama_ayah'], (string)$s['nama_ibu'], (string)$s['no_hp_ortu']];
    }
    return $out;
}

/** Berkas template impor (sheet contoh + sheet petunjuk berisi daftar kelas yang valid). */
function siswa_sheet_template(): array
{
    $ta = ta_aktif();
    $kelas = array_values(opsi_kelas($ta['id_ta'] ?? 0));
    $contoh = [
        ['26001', '0012345678', 'Contoh Siswa Satu', 'L', 'Bantul', '2018-05-21', $kelas[0] ?? '1A', 'Aktif', 'Bapak Contoh', 'Ibu Contoh', '081234567890', '', 'Islam', 'Jl. Contoh No. 1', date('Y-m-d')],
        ['26002', '0012345679', 'Contoh Siswi Dua', 'P', 'Sleman', '2018-08-02', $kelas[0] ?? '1A', 'Aktif', 'Bapak Dua', 'Ibu Dua', '085712345678', '', 'Islam', '', date('Y-m-d')],
    ];
    $petunjuk = [
        ['Kolom wajib', 'nis, nama, jk'],
        ['jk', 'L (laki-laki) atau P (perempuan)'],
        ['tgl_lahir / tgl_masuk', 'Format YYYY-MM-DD, contoh 2018-05-21 (format Excel dd/mm/yyyy juga dikenali)'],
        ['kelas', 'Opsional. Isi persis nama kelas tahun ajaran aktif agar siswa langsung ditempatkan. Daftar di bawah.'],
        ['status', 'Opsional: Aktif (bawaan), Lulus, Pindah, Keluar'],
        ['nisn, no_hp_ortu', 'Biarkan format sel sebagai Teks agar angka 0 di depan tidak hilang'],
        ['NIS yang sudah ada', 'Dilewati (tidak ditimpa)'],
        ['Hapus 2 baris contoh', 'sebelum mengisi data asli'],
        ['', ''],
        ['Kelas tersedia' . ($ta ? ' (' . $ta['nama'] . ')' : ''), implode(', ', $kelas) ?: '(belum ada kelas)'],
    ];
    return [
        ['name' => 'Data Siswa', 'header' => siswa_kolom_template(), 'rows' => $contoh, 'widths' => [10, 14, 26, 6, 16, 13, 9, 9, 20, 20, 16, 18, 10, 26, 13]],
        ['name' => 'Petunjuk', 'header' => ['Keterangan', 'Isi'], 'rows' => $petunjuk, 'widths' => [28, 90]],
    ];
}

/** Baca berkas unggahan (.csv/.xlsx) menjadi array baris. Lempar RuntimeException bila gagal. */
function siswa_baca_unggahan(array $f): array
{
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    if ($ext === 'xlsx') {
        $rows = xlsx_baca($f['tmp_name']);
        if ($rows === null) {
            throw new RuntimeException('Berkas .xlsx tidak dapat dibaca (atau ekstensi zip PHP belum aktif). Simpan sebagai CSV lalu impor ulang.');
        }
        return $rows;
    }
    $h = fopen($f['tmp_name'], 'r');
    $first = (string)fgets($h);
    rewind($h);
    $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
    $rows = [];
    while (($r = fgetcsv($h, 0, $delim, '"', '')) !== false) {
        $rows[] = array_map(fn($x) => trim((string)$x), $r);
    }
    fclose($h);
    return $rows;
}

function siswa_norm_tgl(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return null;
    }
    if (valid_date($v)) {
        return $v;
    }
    if (is_numeric($v) && (float)$v > 10000 && (float)$v < 80000) { // serial tanggal Excel
        return gmdate('Y-m-d', (int)round(((float)$v - 25569) * 86400));
    }
    if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $v, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
        return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    }
    return null;
}

function siswa_norm_hp(string $v): ?string
{
    $d = preg_replace('/[^0-9+]/', '', $v);
    if ($d === '') {
        return null;
    }
    if (str_starts_with($d, '+62')) {
        $d = '0' . substr($d, 3);
    } elseif (str_starts_with($d, '62') && strlen($d) > 10) {
        $d = '0' . substr($d, 2);
    } elseif ($d[0] === '8') { // angka 0 di depan hilang karena Excel
        $d = '0' . $d;
    }
    return mb_substr($d, 0, 20);
}

/**
 * Impor baris (baris pertama = judul kolom). Mengembalikan ['ok' => n, 'kelas' => n, 'err' => [...]].
 * @throws RuntimeException bila kolom wajib tidak ada.
 */
function siswa_impor(array $rows): array
{
    $head = array_map(fn($x) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$x))), array_shift($rows) ?: []);
    if (array_diff(['nis', 'nama', 'jk'], $head)) {
        throw new RuntimeException('Kolom wajib: nis, nama, jk (L/P). Unduh template impor untuk contoh format.');
    }
    $ta = ta_aktif();
    $peta = [];
    foreach (db_all('SELECT id_kelas, nama_kelas FROM kelas WHERE id_ta = ?', [$ta['id_ta'] ?? 0]) as $k) {
        $peta[mb_strtolower(trim($k['nama_kelas']))] = (int)$k['id_kelas'];
    }
    $ok = 0;
    $kelas = 0;
    $err = [];
    $baris = 1;
    foreach ($rows as $r) {
        $baris++;
        if (count(array_filter($r, fn($x) => trim((string)$x) !== '')) === 0) {
            continue;
        }
        $d = [];
        foreach ($head as $i => $k) {
            if ($k !== '') {
                $d[$k] = trim((string)($r[$i] ?? ''));
            }
        }
        $jk = strtoupper(substr($d['jk'] ?? '', 0, 1));
        if (!in_array($jk, ['L', 'P'], true) && preg_match('/^(laki|pria)/i', $d['jk'] ?? '')) {
            $jk = 'L';
        } elseif (!in_array($jk, ['L', 'P'], true) && preg_match('/^(perempuan|wanita)/i', $d['jk'] ?? '')) {
            $jk = 'P';
        }
        if (($d['nis'] ?? '') === '' || ($d['nama'] ?? '') === '' || !in_array($jk, ['L', 'P'], true)) {
            $err[] = "baris $baris: nis/nama/jk tidak lengkap";
            continue;
        }
        if (db_val('SELECT 1 FROM siswa WHERE nis = ?', [$d['nis']])) {
            $err[] = "baris $baris: NIS {$d['nis']} sudah ada";
            continue;
        }
        $nisn = ($d['nisn'] ?? '') !== '' ? $d['nisn'] : null;
        if ($nisn !== null && ctype_digit($nisn) && strlen($nisn) === 9) {
            $nisn = '0' . $nisn;
        }
        $status = in_array($d['status'] ?? '', ['Aktif', 'Lulus', 'Pindah', 'Keluar'], true) ? $d['status'] : 'Aktif';
        $idKelas = ($d['kelas'] ?? '') !== '' ? ($peta[mb_strtolower($d['kelas'])] ?? 0) : 0;
        if (($d['kelas'] ?? '') !== '' && !$idKelas) {
            $err[] = "baris $baris: kelas \"{$d['kelas']}\" tidak ada di tahun ajaran aktif (siswa tetap diimpor tanpa kelas)";
        }
        db_tx(function () use ($d, $jk, $nisn, $status, $idKelas, $ta, &$kelas) {
            db_exec('INSERT INTO siswa (nis, nisn, nik, nama_siswa, jenis_kelamin, tempat_lahir, tgl_lahir, agama, alamat, nama_ayah, nama_ibu, no_hp_ortu, tgl_masuk, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [mb_substr($d['nis'], 0, 20), $nisn !== null ? mb_substr($nisn, 0, 20) : null, ($d['nik'] ?? '') !== '' ? mb_substr($d['nik'], 0, 20) : null, mb_substr($d['nama'], 0, 100), $jk,
                    ($d['tempat_lahir'] ?? '') !== '' ? mb_substr($d['tempat_lahir'], 0, 60) : null, siswa_norm_tgl($d['tgl_lahir'] ?? ''), ($d['agama'] ?? '') !== '' ? mb_substr($d['agama'], 0, 20) : 'Islam',
                    ($d['alamat'] ?? '') !== '' ? mb_substr($d['alamat'], 0, 500) : null, ($d['nama_ayah'] ?? '') !== '' ? mb_substr($d['nama_ayah'], 0, 100) : null,
                    ($d['nama_ibu'] ?? '') !== '' ? mb_substr($d['nama_ibu'], 0, 100) : null, siswa_norm_hp($d['no_hp_ortu'] ?? ''), siswa_norm_tgl($d['tgl_masuk'] ?? '') ?: date('Y-m-d'), $status]);
            if ($idKelas && $ta && $status === 'Aktif') {
                db_exec("INSERT INTO siswa_kelas (id_siswa, id_kelas, id_ta, hasil) VALUES (?,?,?, 'Berjalan')", [db_insert_id(), $idKelas, $ta['id_ta']]);
                $kelas++;
            }
        });
        $ok++;
    }
    return ['ok' => $ok, 'kelas' => $kelas, 'err' => $err];
}
