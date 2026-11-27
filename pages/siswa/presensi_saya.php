<?php
require_once __DIR__ . '/../../includes/siswa.php';
$s = siswa_wajib();
$bln = str_pad((string)clamp_int($_GET['bulan'] ?? date('n'), 1, 12, (int)date('n')), 2, '0', STR_PAD_LEFT);
$thn = clamp_int($_GET['tahun'] ?? date('Y'), 2000, 2100, (int)date('Y'));
$from = "$thn-$bln-01";
$to = date('Y-m-t', strtotime($from));
$rows = db_all('SELECT * FROM presensi_siswa WHERE id_siswa = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal DESC', [$s['id_siswa'], $from, $to]);
$hitung = array_count_values(array_column($rows, 'status'));
ui_begin('Presensi Saya', $s['nama_siswa'] . ($s['nama_kelas'] ? ' · Kelas ' . $s['nama_kelas'] : ''), ui_btn('Kartu barcode', 'kartu_saya.php', 'primary', 'fa-qrcode'));
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('bulan', 'Bulan', $bln, ['type' => 'select', 'required' => true, 'options' => opsi_bulan()]);
ui_field('tahun', 'Tahun', $thn, ['type' => 'select', 'required' => true, 'options' => opsi_tahun()]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';
echo '<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">';
foreach (['Hadir' => 'green', 'Sakit' => 'orange', 'Izin' => 'yellow', 'Alfa' => 'red'] as $k => $c) {
    echo ui_stat($k, $hitung[$k] ?? 0, 'fa-user', $c);
}
echo '</div>';
ui_card_open('Riwayat ' . bulan_nama($bln) . ' ' . $thn);
ui_table_open(['Tanggal', 'Status', 'Jam', 'Keterangan']);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2">' . e(tgl_indo($r['tanggal'], true)) . '</td><td class="px-3 py-2">' . ui_status_badge($r['status']) . '</td><td class="px-3 py-2">' . e($r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) : '-')
        . '</td><td class="px-3 py-2">' . e($r['keterangan'] ?? '') . ($r['sumber'] === 'Barcode' ? ' <span class="text-xs text-gray-400">(scan)</span>' : '') . '</td></tr>';
}
ui_table_close(4, !$rows, 'Belum ada presensi pada bulan ini.');
ui_card_close();
ui_end();
