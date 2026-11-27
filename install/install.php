<?php
/**
 * Installer / pembaruan skema.
 *
 * CLI : php install/install.php [--demo] [--admin-password=RAHASIA] [--demo-password=RAHASIA]
 * Web : buka /install/index.php (hanya jalan bila belum ada akun pengguna sama sekali)
 *
 * Aman dijalankan berulang: hanya langkah migrasi yang belum pernah dijalankan yang dieksekusi.
 */
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/migrator.php';

function install_ensure_database(): void
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $c = new mysqli(DB_HOST, DB_USER, DB_PASS, '', (int)DB_PORT, DB_SOCKET ?: null);
    $c->query('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $c->close();
}

/** Buat akun admin awal bila belum ada admin. Mengembalikan [username, password] atau null. */
function install_ensure_admin(?string $password = null): ?array
{
    if ((int)db_val("SELECT COUNT(*) FROM user WHERE akses = 'Admin'") > 0) {
        return null;
    }
    $password = $password ?: substr(bin2hex(random_bytes(6)), 0, 10);
    db_exec(
        "INSERT INTO user (id_user, username, password, akses, must_change_password) VALUES (?,?,?,'Admin',1)",
        [new_id('U', 2), 'admin', password_hash($password, PASSWORD_DEFAULT)]
    );
    return ['admin', $password];
}

function install_run(bool $demo = false, ?string $adminPassword = null, ?callable $out = null, ?string $demoPassword = null): array
{
    install_ensure_database();
    $log = migrate_run($out);
    $cred = install_ensure_admin($adminPassword);
    $demoPass = null;
    if ($demo) {
        require_once dirname(__DIR__) . '/database/seed_demo.php';
        $seed = seed_demo($demoPassword);
        $demoPass = $GLOBALS['SEED_DEMO_PASSWORD'] ?? null;
        if ($out) {
            foreach ($seed as $l) {
                $out($l);
            }
        }
        $log = array_merge($log, $seed);
    }
    return ['log' => $log, 'admin' => $cred, 'demo_password' => $demoPass];
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $demo = in_array('--demo', $argv, true);
    $pw = null;
    $dpw = null;
    foreach ($argv as $a) {
        if (str_starts_with($a, '--admin-password=')) {
            $pw = substr($a, 17);
        }
        if (str_starts_with($a, '--demo-password=')) {
            $dpw = substr($a, 16);
        }
    }
    $res = install_run($demo, $pw, fn($m) => print($m . PHP_EOL), $dpw);
    if ($res['admin']) {
        echo PHP_EOL . "Akun admin dibuat -> username: {$res['admin'][0]}  password: {$res['admin'][1]}" . PHP_EOL
            . "Anda akan diminta mengganti password saat login pertama." . PHP_EOL;
    }
    if (!empty($res['demo_password'])) {
        echo PHP_EOL . "Sandi akun demo (admin tetap memakai sandi di atas; kepsek, guru1..guru10, siswa memakai sandi ini): {$res['demo_password']}" . PHP_EOL;
    }
    exit(0);
}
