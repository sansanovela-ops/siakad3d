<?php
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin', 'kepala_sekolah']);
$hari = clamp_int($_GET['hari'] ?? 90, 7, 365, 90);
$batas = date('Y-m-d', strtotime("+$hari days"));
$kontrak = db_all("SELECT id_guru, nama_guru, nipm, status_kepegawaian, tgl_akhir_kontrak FROM guru WHERE status_aktif='Aktif' AND tgl_akhir_kontrak IS NOT NULL AND tgl_akhir_kontrak <= ? ORDER BY tgl_akhir_kontrak", [$batas]);
$dok = db_all("SELECT d.*, g.nama_guru FROM guru_dokumen d JOIN guru g ON g.id_guru = d.id_guru WHERE g.status_aktif='Aktif' AND d.berlaku_sampai IS NOT NULL AND d.berlaku_sampai <= ? ORDER BY d.berlaku_sampai", [$batas]);
$tanpaDok = db_all("SELECT g.id_guru, g.nama_guru, g.nipm FROM guru g WHERE g.status_aktif='Aktif' AND NOT EXISTS (SELECT 1 FROM guru_dokumen d WHERE d.id_guru = g.id_guru) ORDER BY g.nama_guru");

$sisa = function (string $tgl): string {
    $d = (int)floor((strtotime($tgl) - strtotime(date('Y-m-d'))) / 86400);
    return $d < 0 ? ui_badge('Lewat ' . abs($d) . ' hari', 'red') : ui_badge($d . ' hari lagi', $d <= 30 ? 'orange' : 'yellow');
};

ui_begin('Dokumen & Kontrak', 'Pantau kontrak dan dokumen yang akan/sudah berakhir (jendela ' . $hari . ' hari).');
echo '<form method="get" class="mb-4 flex items-end gap-2 no-print">';
ui_field('hari', 'Jendela peringatan (hari)', $hari, ['type' => 'number', 'min' => 7, 'max' => 365]);
echo ui_submit('Terapkan', 'secondary') . '</form>';

ui_card_open('Kontrak Kerja Berakhir');
ui_table_open(['Guru', 'Status', 'Akhir kontrak', 'Sisa waktu']);
foreach ($kontrak as $k) {
    echo '<tr><td class="px-3 py-2"><a class="text-green-700 hover:underline" href="profil.php?id=' . e(urlencode($k['id_guru'])) . '&tab=kepegawaian">' . e($k['nama_guru']) . '</a></td><td class="px-3 py-2">' . e($k['status_kepegawaian']) . '</td><td class="px-3 py-2">' . e(tgl_indo($k['tgl_akhir_kontrak'])) . '</td><td class="px-3 py-2">' . $sisa($k['tgl_akhir_kontrak']) . '</td></tr>';
}
ui_table_close(4, !$kontrak, 'Tidak ada kontrak yang akan berakhir.');
ui_card_close();

ui_card_open('Dokumen dengan Masa Berlaku');
ui_table_open(['Guru', 'Dokumen', 'Berlaku sampai', 'Sisa waktu']);
foreach ($dok as $d) {
    echo '<tr><td class="px-3 py-2"><a class="text-green-700 hover:underline" href="profil.php?id=' . e(urlencode($d['id_guru'])) . '&tab=dokumen">' . e($d['nama_guru']) . '</a></td><td class="px-3 py-2">' . e($d['jenis'] . ($d['nomor'] ? ' · ' . $d['nomor'] : '')) . '</td><td class="px-3 py-2">' . e(tgl_indo($d['berlaku_sampai'])) . '</td><td class="px-3 py-2">' . $sisa($d['berlaku_sampai']) . '</td></tr>';
}
ui_table_close(4, !$dok, 'Tidak ada dokumen yang akan kedaluwarsa.');
ui_card_close();

ui_card_open('Guru Belum Memiliki Dokumen Sama Sekali (' . count($tanpaDok) . ')');
echo '<div class="flex flex-wrap gap-2">';
foreach ($tanpaDok as $t) {
    echo '<a class="rounded-full bg-gray-100 px-3 py-1 text-sm text-gray-700 hover:bg-green-100" href="profil.php?id=' . e(urlencode($t['id_guru'])) . '&tab=dokumen">' . e($t['nama_guru']) . '</a>';
}
echo $tanpaDok ? '' : '<span class="text-sm text-gray-500">Semua guru sudah punya dokumen.</span>';
echo '</div>';
ui_card_close();
ui_end();
