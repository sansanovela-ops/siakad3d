<?php
require_once __DIR__ . '/../../includes/siswa.php';
$s = siswa_wajib();
$sem = semester_aktif();
$today = date('Y-m-d');
$semua = ($_GET['semua'] ?? '') === '1';
$rows = ($s['id_kelas'] && $sem) ? db_all(
    'SELECT t.*, m.nama_mapel, g.nama_guru FROM tugas t JOIN penugasan_mengajar pm ON pm.id = t.id_penugasan
       JOIN mapel m ON m.id_mapel = pm.id_mapel JOIN guru g ON g.id_guru = pm.id_guru
      WHERE pm.id_kelas = ? AND pm.id_semester = ?' . ($semua ? '' : ' AND (t.tenggat IS NULL OR t.tenggat >= CURDATE())') . '
      ORDER BY t.tenggat IS NULL, t.tenggat, t.id DESC LIMIT 200',
    [$s['id_kelas'], $sem['id_semester']]
) : [];
ui_begin('Tugas Saya', 'Tugas dari guru untuk kelas ' . ($s['nama_kelas'] ?? '-') . ' (semester berjalan).',
    ui_btn($semua ? 'Hanya yang aktif' : 'Tampilkan semua (termasuk lewat tenggat)', '?semua=' . ($semua ? '0' : '1'), 'secondary'));
if (!$rows) {
    ui_card_open();
    echo '<p class="text-sm text-gray-600">Belum ada tugas.</p>';
    ui_card_close();
}
foreach ($rows as $t) {
    $lewat = $t['tenggat'] && $t['tenggat'] < $today;
    $sisa = $t['tenggat'] ? (int)((strtotime($t['tenggat']) - strtotime($today)) / 86400) : null;
    $badge = !$t['tenggat'] ? ui_badge('Tanpa tenggat', 'gray') : ($lewat ? ui_badge('Lewat tenggat', 'red') : ($sisa <= 2 ? ui_badge($sisa === 0 ? 'Hari ini' : $sisa . ' hari lagi', 'orange') : ui_badge($sisa . ' hari lagi', 'green')));
    ui_card_open();
    echo '<div class="flex flex-wrap items-start justify-between gap-2"><div><div class="text-xs font-medium uppercase text-green-700">' . e($t['nama_mapel']) . ' · ' . e($t['nama_guru']) . '</div>'
        . '<h3 class="text-base font-semibold text-gray-900">' . e($t['judul']) . '</h3></div><div>' . $badge . '</div></div>';
    if ($t['deskripsi']) {
        echo '<p class="mt-2 whitespace-pre-line text-sm text-gray-700">' . e($t['deskripsi']) . '</p>';
    }
    echo '<div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-gray-500"><span>Diberikan ' . e(tgl_indo($t['tgl_diberikan'], true)) . '</span>'
        . ($t['tenggat'] ? '<span>Tenggat <b>' . e(tgl_indo($t['tenggat'], true)) . '</b></span>' : '')
        . ($t['lampiran'] ? '<a class="font-medium text-green-700 hover:underline" target="_blank" href="tugas_lampiran.php?id=' . (int)$t['id'] . '"><i class="fa-solid fa-paperclip mr-1"></i>' . e($t['lampiran_nama'] ?: 'Lampiran') . '</a>' : '') . '</div>';
    ui_card_close();
}
ui_end();
