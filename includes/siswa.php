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
