<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/web.php';
requireRole(['admin']);
$self = 'pesan.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $id = (int)($_POST['id'] ?? 0);
    $op = (string)($_POST['op'] ?? '');
    if ($op === 'baca') {
        db_exec('UPDATE web_pesan SET dibaca = 1 WHERE id = ?', [$id]);
    } elseif ($op === 'belum') {
        db_exec('UPDATE web_pesan SET dibaca = 0 WHERE id = ?', [$id]);
    } elseif ($op === 'semua') {
        db_exec('UPDATE web_pesan SET dibaca = 1 WHERE dibaca = 0');
        set_flash_message('success', 'Semua pesan ditandai sudah dibaca.');
    } elseif ($op === 'hapus') {
        db_exec('DELETE FROM web_pesan WHERE id = ?', [$id]);
        audit_log('web_pesan', 'web_pesan', $id, 'hapus');
        set_flash_message('success', 'Pesan dihapus.');
    }
    header('Location: ' . $self);
    exit;
}
$hal = max(1, (int)($_GET['hal'] ?? 1));
$per = 20;
$total = (int)db_val('SELECT COUNT(*) FROM web_pesan');
$hal = min($hal, max(1, (int)ceil($total / $per)));
$rows = db_all('SELECT * FROM web_pesan ORDER BY dibuat DESC LIMIT ' . $per . ' OFFSET ' . (($hal - 1) * $per));
$baru = (int)db_val('SELECT COUNT(*) FROM web_pesan WHERE dibaca = 0');

ui_begin('Pesan Masuk', 'Pesan dari formulir kontak website', $baru ? ui_post_button($self, ['op' => 'semua'], 'Tandai semua dibaca', 'secondary', '', 'fa-check-double') : '');
foreach ($rows as $p) {
    $kontak = (string)$p['kontak'];
    $wa = preg_match('/^[0-9+\-\s()]{6,20}$/', $kontak) ? preg_replace('/\D/', '', $kontak) : '';
    if ($wa !== '' && str_starts_with($wa, '0')) {
        $wa = '62' . substr($wa, 1);
    }
    echo '<div class="mb-3 rounded-3xl bg-white p-5 shadow-[0_1px_0_#E9E5DB] ' . ($p['dibaca'] ? '' : 'ring-2 ring-orange-300') . '">'
        . '<div class="flex flex-wrap items-start justify-between gap-2"><div><span class="font-bold">' . e($p['nama']) . '</span> ' . ($p['dibaca'] ? '' : ui_badge('baru', 'orange')) . '<div class="text-xs text-gray-500">' . e(tgl_indo(substr($p['dibuat'], 0, 10))) . ' ' . e(substr($p['dibuat'], 11, 5)) . ($kontak !== '' ? ' · ' . e($kontak) : '') . '</div></div>'
        . '<div class="flex flex-wrap items-center gap-3">'
        . ($wa !== '' ? '<a target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-green-700 hover:text-green-900" href="https://wa.me/' . e($wa) . '"><i class="fa-brands fa-whatsapp mr-1"></i>Balas WA</a>' : '')
        . (filter_var($kontak, FILTER_VALIDATE_EMAIL) ? '<a class="text-sm font-medium text-green-700 hover:text-green-900" href="mailto:' . e($kontak) . '"><i class="fa-solid fa-envelope mr-1"></i>Balas email</a>' : '')
        . ui_post_button($self, ['id' => $p['id'], 'op' => $p['dibaca'] ? 'belum' : 'baca'], $p['dibaca'] ? 'Tandai belum dibaca' : 'Tandai dibaca', 'secondary')
        . ui_post_button($self, ['id' => $p['id'], 'op' => 'hapus'], 'Hapus', 'danger', 'Hapus pesan ini?', 'fa-trash')
        . '</div></div>'
        . ($p['subjek'] ? '<div class="mt-3 font-semibold">' . e($p['subjek']) . '</div>' : '')
        . '<p class="mt-2 whitespace-pre-line text-sm text-gray-700">' . e($p['pesan']) . '</p></div>';
}
if (!$rows) {
    echo '<div class="rounded-3xl bg-white p-12 text-center text-gray-500">Belum ada pesan masuk.</div>';
}
ui_pager($hal, (int)ceil($total / $per));
ui_end();
