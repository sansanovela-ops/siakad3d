<?php
/**
 * Migrator database — satu jalur untuk instalasi baru MAUPUN upgrade dari skema lama.
 * Setiap langkah idempoten (aman dijalankan berulang) dan kompatibel MySQL 8/9 & MariaDB.
 */

function mg_exec(string $sql): void
{
    db()->query($sql);
}

function mg_table_exists(string $t): bool
{
    return db_table_exists($t);
}

function mg_col_exists(string $t, string $c): bool
{
    return (bool)db_val(
        'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
        [$t, $c]
    );
}

function mg_index_exists(string $t, string $idx): bool
{
    return (bool)db_val(
        'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
        [$t, $idx]
    );
}

function mg_add_col(string $t, string $c, string $def, array &$log = []): void
{
    if (mg_table_exists($t) && !mg_col_exists($t, $c)) {
        mg_exec("ALTER TABLE `$t` ADD COLUMN `$c` $def");
        $log[] = "  + kolom $t.$c";
    }
}

/** Spesifikasi tipe+charset+collation sebuah kolom, agar kolom FK baru sama persis. */
function mg_col_spec(string $t, string $c): string
{
    $r = db_one(
        'SELECT column_type AS ct, character_set_name AS cs, collation_name AS co
           FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
        [$t, $c]
    );
    if (!$r) {
        throw new RuntimeException("Kolom $t.$c tidak ditemukan");
    }
    return $r['ct'] . ($r['cs'] ? " CHARACTER SET {$r['cs']} COLLATE {$r['co']}" : '');
}

function mg_drop_fks_on_column(string $t, string $c): void
{
    $rows = db_all(
        'SELECT DISTINCT constraint_name AS n FROM information_schema.key_column_usage
          WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? AND referenced_table_name IS NOT NULL',
        [$t, $c]
    );
    foreach ($rows as $r) {
        mg_exec("ALTER TABLE `$t` DROP FOREIGN KEY `{$r['n']}`");
    }
}

/** Tambah FK tanpa menggagalkan migrasi jika data/tipe lama tidak cocok. */
function mg_try_fk(string $t, string $name, string $sql, array &$log): void
{
    $exists = db_val(
        'SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema = DATABASE() AND table_name = ? AND constraint_name = ?',
        [$t, $name]
    );
    if ($exists) {
        return;
    }
    try {
        mg_exec("ALTER TABLE `$t` ADD CONSTRAINT `$name` $sql");
        $log[] = "  + FK $t.$name";
    } catch (Throwable $e) {
        $log[] = "  ! FK $t.$name dilewati: " . $e->getMessage();
    }
}

function mg_create(string $sql, array $subs = []): void
{
    $subs += ['{ENGINE}' => 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'];
    mg_exec(strtr($sql, $subs));
}

function migrate_run(?callable $out = null): array
{
    $log = [];
    $emit = function (string $m) use (&$log, $out) {
        $log[] = $m;
        if ($out) {
            $out($m);
        }
    };

    mg_exec('CREATE TABLE IF NOT EXISTS schema_migrations (
        id VARCHAR(60) NOT NULL PRIMARY KEY,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $steps = require dirname(__DIR__) . '/database/migrations.php';
    $done = array_column(db_all('SELECT id FROM schema_migrations'), 'id');

    foreach ($steps as $id => $fn) {
        if (in_array($id, $done, true)) {
            continue;
        }
        $emit("→ $id");
        $sub = [];
        $fn($sub);
        foreach ($sub as $l) {
            $emit($l);
        }
        db_exec('INSERT INTO schema_migrations (id) VALUES (?)', [$id]);
    }
    $emit('Selesai. Skema database sudah terbaru.');
    return $log;
}

function migrate_pending(): int
{
    if (!mg_table_exists('schema_migrations')) {
        return 99;
    }
    $steps = require dirname(__DIR__) . '/database/migrations.php';
    $done = array_column(db_all('SELECT id FROM schema_migrations'), 'id');
    return count(array_diff(array_keys($steps), $done));
}
