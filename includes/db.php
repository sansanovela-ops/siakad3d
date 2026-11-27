<?php
/**
 * Akses database (mysqli), pengaturan aplikasi, audit log, dan format umum.
 * Memerlukan PHP 8.2+ (memakai mysqli::execute_query).
 */

/** Koneksi baru (dipertahankan untuk kode lama yang memanggil $conn->close()). */
function db_connect()
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int)DB_PORT, DB_SOCKET ?: null);
    } catch (mysqli_sql_exception $ex) {
        error_log('[gaji-guru] Koneksi DB gagal: ' . $ex->getMessage());
        http_response_code(500);
        exit(APP_ENV === 'development'
            ? 'Koneksi database gagal: ' . htmlspecialchars($ex->getMessage())
            : 'Koneksi database gagal. Periksa pengaturan di config/koneksi.php atau hubungi administrator.');
    }
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
    return $conn;
}

/** Koneksi bersama untuk kode baru. */
function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        $conn = db_connect();
    }
    return $conn;
}

function db_all(string $sql, array $params = []): array
{
    $res = db()->execute_query($sql, $params);
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function db_one(string $sql, array $params = []): ?array
{
    $res = db()->execute_query($sql, $params);
    $row = $res ? $res->fetch_assoc() : null;
    return $row ?: null;
}

function db_val(string $sql, array $params = [])
{
    $row = db_one($sql, $params);
    return $row ? reset($row) : null;
}

/** Jalankan INSERT/UPDATE/DELETE; mengembalikan jumlah baris terpengaruh. */
function db_exec(string $sql, array $params = []): int
{
    db()->execute_query($sql, $params);
    return db()->affected_rows;
}

function db_insert_id(): int
{
    return (int)db()->insert_id;
}

/** Jalankan callback dalam transaksi; rollback + lempar ulang bila gagal. */
function db_tx(callable $fn)
{
    $c = db();
    $c->begin_transaction();
    try {
        $r = $fn($c);
        $c->commit();
        return $r;
    } catch (Throwable $t) {
        $c->rollback();
        throw $t;
    }
}

function db_table_exists(string $table): bool
{
    return (bool)db_val('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$table]);
}

/** ID string unik, mis. PG251126142501a3f. */
function new_id(string $prefix, int $rand = 3): string
{
    static $dipakai = [];
    for ($i = 0; $i < 50; $i++) {
        $id = $prefix . date('ymdHis') . ($rand > 0 ? substr(bin2hex(random_bytes(4)), 0, $rand) : '');
        if (!isset($dipakai[$id])) { // cegah tabrakan dalam satu proses (mis. impor/seed yang cepat)
            return $dipakai[$id] = $id;
        }
    }
    return $id;
}

// ---------------------------------------------------------------------
// PENGATURAN (tabel pengaturan: kunci => nilai)
// ---------------------------------------------------------------------

function settings_cache(?array $replace = null): array
{
    static $cache = null;
    if ($replace !== null) {
        $cache = $replace;
    }
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_all('SELECT kunci, nilai FROM pengaturan') as $r) {
                $cache[$r['kunci']] = $r['nilai'];
            }
        } catch (Throwable $e) {
            // tabel belum ada (sebelum migrasi) -> pakai default
        }
    }
    return $cache;
}

function setting(string $key, $default = null)
{
    $c = settings_cache();
    return array_key_exists($key, $c) && $c[$key] !== null && $c[$key] !== '' ? $c[$key] : $default;
}

function setting_set(string $key, $value, ?string $group = null): void
{
    db_exec(
        'INSERT INTO pengaturan (kunci, nilai, kelompok) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)',
        [$key, (string)$value, $group ?? 'umum']
    );
    $c = settings_cache();
    $c[$key] = (string)$value;
    settings_cache($c);
}

// ---------------------------------------------------------------------
// AUDIT LOG
// ---------------------------------------------------------------------

function audit_log(string $aksi, string $tabel = '', $ref = '', $detail = ''): void
{
    try {
        db_exec(
            'INSERT INTO audit_log (id_user, username, aksi, tabel, ref, detail, ip) VALUES (?,?,?,?,?,?,?)',
            [
                $_SESSION['user_id'] ?? null,
                $_SESSION['username'] ?? null,
                $aksi,
                $tabel,
                (string)$ref,
                is_array($detail) ? json_encode($detail, JSON_UNESCAPED_UNICODE) : (string)$detail,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]
        );
    } catch (Throwable $e) {
        error_log('[gaji-guru] audit_log gagal: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------------
// FORMAT & TANGGAL
// ---------------------------------------------------------------------

const NAMA_BULAN = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
];
const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

function bulan_nama($m): string
{
    return NAMA_BULAN[str_pad((string)(int)$m, 2, '0', STR_PAD_LEFT)] ?? '';
}

function rupiah($n, bool $prefix = true): string
{
    return ($prefix ? 'Rp ' : '') . number_format((float)$n, 0, ',', '.');
}

function tgl_indo($date, bool $withDay = false): string
{
    if (!$date || $date === '0000-00-00') {
        return '-';
    }
    $t = strtotime($date);
    $s = date('j', $t) . ' ' . bulan_nama(date('m', $t)) . ' ' . date('Y', $t);
    return $withDay ? NAMA_HARI[(int)date('N', $t)] . ', ' . $s : $s;
}

/** Validasi tanggal Y-m-d. */
function valid_date($d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function clamp_int($v, int $min, int $max, int $default): int
{
    $v = filter_var($v, FILTER_VALIDATE_INT);
    return ($v === false || $v < $min || $v > $max) ? $default : $v;
}
