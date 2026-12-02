<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/web.php';
requireRole(['admin']);

$jenis = (string)($_GET['jenis'] ?? $_POST['jenis'] ?? 'berita');
$jenis = isset(WEB_JENIS[$jenis]) ? $jenis : 'berita';
$cfg = WEB_JENIS[$jenis];
$self = 'konten.php?jenis=' . $jenis;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $id = (int)($_POST['id'] ?? 0);
    $op = (string)($_POST['op'] ?? '');
    $r = $id ? db_one('SELECT * FROM web_item WHERE id = ? AND jenis = ?', [$id, $jenis]) : null;
    if ($r && $op === 'status') {
        db_exec('UPDATE web_item SET status = ? WHERE id = ?', [$r['status'] === 'terbit' ? 'draf' : 'terbit', $id]);
        audit_log('web_konten', 'web_item', $id, 'status ' . $jenis);
        set_flash_message('success', 'Status diperbarui.');
    } elseif ($r && $op === 'hapus') {
        web_hapus_file($r['gambar']);
        web_hapus_file($r['berkas']);
        db_exec('DELETE FROM web_item WHERE id = ?', [$id]);
        audit_log('web_konten', 'web_item', $id, 'hapus ' . $jenis . ': ' . $r['judul']);
        set_flash_message('success', $cfg['label'] . ' dihapus.');
    }
    header('Location: ' . $self . (isset($_GET['q']) ? '&q=' . urlencode((string)$_GET['q']) : ''));
    exit;
}

$q = trim((string)($_GET['q'] ?? ''));
$hal = max(1, (int)($_GET['hal'] ?? 1));
$per = 20;
$w = 'jenis = ?';
$p = [$jenis];
if ($q !== '') {
    $w .= ' AND (judul LIKE ? OR kategori LIKE ?)';
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    array_push($p, $like, $like);
}
$total = (int)db_val("SELECT COUNT(*) FROM web_item WHERE $w", $p);
$hal = min($hal, max(1, (int)ceil($total / $per)));
$urut = in_array($jenis, ['ekskul', 'sarpras'], true) ? 'urutan, id' : 'COALESCE(tgl, dibuat) DESC, id DESC';
$rows = db_all("SELECT * FROM web_item WHERE $w ORDER BY $urut LIMIT $per OFFSET " . (($hal - 1) * $per), $p);
$hitung = array_column(db_all('SELECT jenis, COUNT(*) n FROM web_item GROUP BY jenis'), 'n', 'jenis');

ui_begin('Kelola Konten Website', 'Berita, pengumuman, agenda, galeri, ekskul, prestasi, sarana prasarana, dan unduhan', ui_btn('Tambah ' . $cfg['label'], 'konten_edit.php?jenis=' . $jenis, 'primary', 'fa-plus'));
echo '<div class="mb-5 flex flex-wrap gap-2 text-sm font-bold">';
foreach (WEB_JENIS as $k => $j) {
    echo '<a href="konten.php?jenis=' . e($k) . '" class="rounded-full px-4 py-2 ' . ($k === $jenis ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50') . '"><i class="fa-solid ' . e($j['ikon']) . ' mr-1.5"></i>' . e($j['label']) . ' <span class="opacity-70">' . (int)($hitung[$k] ?? 0) . '</span></a>';
}
echo '</div>';
ui_card_open();
echo '<form method="get" class="mb-4 flex flex-wrap gap-2"><input type="hidden" name="jenis" value="' . e($jenis) . '"><input type="search" name="q" value="' . e($q) . '" placeholder="Cari judul / kategori…" class="' . UI_INPUT_CLS . ' max-w-xs">' . ui_submit('Cari', 'secondary', 'fa-magnifying-glass') . ($q !== '' ? ui_btn('Reset', $self, 'secondary') : '') . '</form>';
ui_table_open(['', 'Judul', 'Info', 'Tanggal', 'Status', ['t' => 'Aksi', 'right' => true]]);
foreach ($rows as $r) {
    $thumb = web_media($r['gambar']);
    $info = [];
    if ($r['kategori']) {
        $info[] = $r['kategori'];
    }
    if ($jenis === 'sarpras') {
        $info[] = (int)$r['jumlah'] . ' unit' . ($r['extra'] ? ' · ' . $r['extra'] : '');
    } elseif ($jenis === 'unduhan') {
        $info[] = (int)$r['dilihat'] . 'x diunduh';
    } elseif (in_array($jenis, ['berita', 'pengumuman'], true)) {
        $info[] = (int)$r['dilihat'] . 'x dibaca';
    } elseif ($r['extra']) {
        $info[] = $r['extra'];
    }
    echo '<tr><td class="w-14 px-3 py-2">' . ($thumb ? '<img src="' . e($thumb) . '" alt="" class="h-10 w-10 rounded-lg object-cover">' : '<span class="flex h-10 w-10 items-center justify-center rounded-lg bg-green-100 text-green-600"><i class="fa-solid ' . e($cfg['ikon']) . '"></i></span>') . '</td>'
        . '<td class="px-3 py-2 font-semibold">' . e($r['judul']) . '</td><td class="px-3 py-2 text-gray-600">' . e(implode(' · ', $info)) . '</td>'
        . '<td class="whitespace-nowrap px-3 py-2 text-gray-600">' . ($r['tgl'] ? e(tgl_indo(substr($r['tgl'], 0, 10))) : '-') . '</td>'
        . '<td class="px-3 py-2">' . ui_badge($r['status'] === 'terbit' ? 'Tayang' : 'Draf', $r['status'] === 'terbit' ? 'green' : 'yellow') . '</td>'
        . '<td class="whitespace-nowrap px-3 py-2 text-right"><span class="inline-flex flex-wrap items-center justify-end gap-3">'
        . '<a class="text-sm font-medium text-green-700 hover:text-green-900" href="konten_edit.php?jenis=' . e($jenis) . '&id=' . (int)$r['id'] . '"><i class="fa-solid fa-pen mr-1"></i>Ubah</a>'
        . ui_post_button($self, ['id' => $r['id'], 'op' => 'status', 'jenis' => $jenis], $r['status'] === 'terbit' ? 'Jadikan draf' : 'Tayangkan', 'secondary')
        . ui_post_button($self, ['id' => $r['id'], 'op' => 'hapus', 'jenis' => $jenis], 'Hapus', 'danger', 'Hapus "' . $r['judul'] . '" secara permanen?', 'fa-trash')
        . '</span></td></tr>';
}
ui_table_close(6, !$rows, 'Belum ada ' . mb_strtolower($cfg['label']) . '. Klik "Tambah" untuk membuat.');
ui_pager($hal, (int)ceil($total / $per), array_filter(['jenis' => $jenis, 'q' => $q]));
ui_card_close();
ui_end();
