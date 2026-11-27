<?php
require_once __DIR__ . '/../includes/ui.php';
requireRole(['admin']);

$q = trim((string)($_GET['q'] ?? ''));
$aksi = trim((string)($_GET['aksi'] ?? ''));
$page = clamp_int($_GET['hal'] ?? 1, 1, 100000, 1);
$per = 50;
$where = '1=1';
$p = [];
if ($q !== '') {
    $where .= ' AND (username LIKE ? OR ref LIKE ? OR detail LIKE ? OR tabel LIKE ?)';
    array_push($p, "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($aksi !== '') {
    $where .= ' AND aksi = ?';
    $p[] = $aksi;
}
$total = (int)db_val("SELECT COUNT(*) FROM audit_log WHERE $where", $p);
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$rows = db_all("SELECT * FROM audit_log WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$aksiList = array_column(db_all('SELECT DISTINCT aksi FROM audit_log ORDER BY aksi'), 'aksi', 'aksi');

ui_begin('Log Aktivitas', 'Jejak perubahan data penting (login, gaji, pengaturan, data master).');
ui_card_open();
echo '<form method="get" class="mb-4 flex flex-wrap gap-2 no-print"><input type="search" name="q" value="' . e($q) . '" placeholder="Cari pengguna/ref/detail…" class="' . UI_INPUT_CLS . ' max-w-xs">';
echo '<select name="aksi" class="' . UI_INPUT_CLS . ' max-w-[12rem]"><option value="">Semua aksi</option>';
foreach ($aksiList as $a) {
    echo '<option value="' . e($a) . '"' . ($a === $aksi ? ' selected' : '') . '>' . e($a) . '</option>';
}
echo '</select>' . ui_submit('Filter', 'secondary', 'fa-filter') . '</form>';
ui_table_open(['Waktu', 'Pengguna', 'Aksi', 'Objek', 'Detail', 'IP']);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2 whitespace-nowrap">' . e($r['waktu']) . '</td><td class="px-3 py-2">' . e($r['username'] ?? '-') . '</td><td class="px-3 py-2">' . ui_badge($r['aksi'], 'blue')
        . '</td><td class="px-3 py-2">' . e(trim(($r['tabel'] ?? '') . ' ' . ($r['ref'] ?? ''))) . '</td><td class="px-3 py-2 max-w-md truncate" title="' . e($r['detail']) . '">' . e($r['detail']) . '</td><td class="px-3 py-2">' . e($r['ip']) . '</td></tr>';
}
ui_table_close(6, !$rows);
ui_pager($page, $pages, ['q' => $q, 'aksi' => $aksi]);
ui_card_close();
ui_end();
