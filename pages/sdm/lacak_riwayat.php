<?php
require_once __DIR__ . '/../../includes/lacak_view.php';
requireRole(['admin', 'kepala_sekolah']);
$tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal'] ?? '') ? $_GET['tanggal'] : date('Y-m-d');
if ($tgl > date('Y-m-d')) {
    $tgl = date('Y-m-d');
}
$idg = (string)($_GET['guru'] ?? '');
$guruOpsi = opsi_guru_aktif();
if ($idg !== '' && !isset($guruOpsi[$idg]) && !db_val('SELECT 1 FROM guru WHERE id_guru = ?', [$idg])) {
    $idg = '';
}

ui_begin('Riwayat Lokasi Guru', 'Jejak lokasi, tempat guru diam, dan kejadian keluar radius selama KBM.');
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('guru', 'Guru', $idg, ['type' => 'select', 'options' => $guruOpsi, 'blank' => '— Ringkasan semua guru —']);
ui_field('tanggal', 'Tanggal', $tgl, ['type' => 'date', 'max' => date('Y-m-d')]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';

if ($idg !== '') {
    $nama = db_val('SELECT nama_guru FROM guru WHERE id_guru = ?', [$idg]);
    echo '<h2 class="mb-3 text-lg font-semibold text-gray-800">' . e($nama) . '</h2>';
    lacak_render_riwayat($idg, $tgl);
} else {
    $rows = db_all(
        "SELECT g.id_guru, g.nama_guru, pg.jam_masuk, pg.jam_pulang,
            (SELECT COUNT(*) FROM lacak_lokasi l WHERE l.id_guru = g.id_guru AND l.tanggal = ?) AS titik,
            (SELECT MIN(waktu) FROM lacak_lokasi l WHERE l.id_guru = g.id_guru AND l.tanggal = ?) AS awal,
            (SELECT MAX(waktu) FROM lacak_lokasi l WHERE l.id_guru = g.id_guru AND l.tanggal = ?) AS akhir,
            (SELECT COUNT(*) FROM lacak_kejadian k WHERE k.id_guru = g.id_guru AND k.tanggal = ? AND k.jenis = 'keluar' AND k.dalam_kbm = 1) AS keluar,
            (SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, k.mulai, k.selesai)),0) FROM lacak_kejadian k WHERE k.id_guru = g.id_guru AND k.tanggal = ? AND k.jenis = 'keluar') AS menit_luar,
            (SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, k.mulai, k.selesai)),0) FROM lacak_kejadian k WHERE k.id_guru = g.id_guru AND k.tanggal = ? AND k.jenis = 'diam') AS menit_diam,
            (SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, k.mulai, k.selesai)),0) FROM lacak_kejadian k WHERE k.id_guru = g.id_guru AND k.tanggal = ? AND k.jenis = 'sinyal_hilang') AS menit_hilang
         FROM guru g LEFT JOIN presensi_guru pg ON pg.id_guru = g.id_guru AND pg.tanggal = ?
         WHERE g.status_aktif = 'Aktif' ORDER BY g.nama_guru",
        [$tgl, $tgl, $tgl, $tgl, $tgl, $tgl, $tgl, $tgl]
    );
    ui_card_open('Ringkasan ' . tgl_indo($tgl, true));
    ui_table_open(['Guru', 'Presensi', 'Titik', 'Rentang data', 'Keluar radius (KBM)', 'Total di luar', 'Total diam', 'Data terputus', '']);
    foreach ($rows as $r) {
        echo '<tr><td class="px-3 py-2 font-medium">' . e($r['nama_guru']) . '</td>'
            . '<td class="px-3 py-2">' . e($r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) . ($r['jam_pulang'] ? '–' . substr($r['jam_pulang'], 0, 5) : '') : '-') . '</td>'
            . '<td class="px-3 py-2">' . (int)$r['titik'] . '</td>'
            . '<td class="px-3 py-2">' . e($r['awal'] ? substr($r['awal'], 11, 5) . '–' . substr($r['akhir'], 11, 5) : '-') . '</td>'
            . '<td class="px-3 py-2">' . ((int)$r['keluar'] > 0 ? ui_badge($r['keluar'] . ' kali', 'red') : '0') . '</td>'
            . '<td class="px-3 py-2">' . e(lacak_durasi((int)$r['menit_luar'])) . '</td>'
            . '<td class="px-3 py-2">' . e(lacak_durasi((int)$r['menit_diam'])) . '</td>'
            . '<td class="px-3 py-2">' . e(lacak_durasi((int)$r['menit_hilang'])) . '</td>'
            . '<td class="px-3 py-2">' . ((int)$r['titik'] > 0 ? '<a class="text-green-700 hover:underline" href="?guru=' . e(urlencode($r['id_guru'])) . '&tanggal=' . e($tgl) . '">Detail</a>' : '') . '</td></tr>';
    }
    ui_table_close(9, !$rows);
    ui_card_close();
}
ui_end();
