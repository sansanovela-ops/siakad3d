<?php
require_once __DIR__ . '/../includes/ui.php';
requireRole(['admin', 'kepala_sekolah']);
$self = 'laporan_admin.php';
$thn = clamp_int($_GET['tahun'] ?? date('Y'), 2000, 2100, (int)date('Y'));
$bln = $_GET['bulan'] ?? '';
$bln = ($bln === '' || $bln === 'semua') ? '' : str_pad((string)clamp_int($bln, 1, 12, (int)date('n')), 2, '0', STR_PAD_LEFT);
$st = in_array($_GET['status'] ?? '', ['Draft', 'Disetujui', 'Dibayar'], true) ? $_GET['status'] : 'final';
$idg = trim((string)($_GET['guru'] ?? ''));

$where = 'p.tahun_penggajian = ?';
$par = [$thn];
if ($bln !== '') {
    $where .= ' AND p.bulan_penggajian = ?';
    $par[] = $bln;
}
if ($st === 'final') {
    $where .= " AND p.status IN ('Disetujui','Dibayar')";
} else {
    $where .= ' AND p.status = ?';
    $par[] = $st;
}
if ($idg !== '') {
    $where .= ' AND p.id_guru = ?';
    $par[] = $idg;
}
$rows = db_all("SELECT p.*, g.nama_guru, g.nipm, j.nama_jabatan FROM penggajian p JOIN guru g ON g.id_guru = p.id_guru LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan
    WHERE $where ORDER BY p.tahun_penggajian DESC, p.bulan_penggajian DESC, g.nama_guru", $par);

if (($_GET['export'] ?? '') === 'csv') {
    audit_log('ekspor_laporan_gaji', 'penggajian', "$thn-$bln");
    export_bersih();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-gaji-' . $thn . ($bln ? '-' . $bln : '') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Periode', 'No Slip', 'NIPM', 'Nama', 'Jabatan', 'Gaji Pokok', 'Tunj. Beras', 'Tunj. Kehadiran', 'Tunj. Pasangan', 'Tunj. Anak', 'Pendapatan Lain', 'Total Pendapatan', 'BPJS', 'Infak', 'Terlambat', 'Alfa', 'Potongan Lain', 'PPh21', 'Total Potongan', 'Gaji Bersih', 'Status', 'Tgl Bayar'], ',', '"', '');
    foreach ($rows as $r) {
        fputcsv($o, [bulan_nama($r['bulan_penggajian']) . ' ' . $r['tahun_penggajian'], $r['no_slip'], $r['nipm'], $r['nama_guru'], $r['nama_jabatan'], $r['gaji_pokok'], $r['tunjangan_beras'], $r['tunjangan_kehadiran'], $r['tunjangan_suami_istri'], $r['tunjangan_anak'], $r['pendapatan_lain'], $r['gaji_kotor'],
            $r['potongan_bpjs'], $r['infak'], $r['potongan_terlambat'], $r['potongan_alfa'], $r['potongan_lain'], $r['pph21'], $r['total_potongan'], $r['gaji_bersih'], $r['status'], $r['tgl_bayar']], ',', '"', '');
    }
    exit;
}

$tot = ['kotor' => 0, 'pot' => 0, 'bersih' => 0];
foreach ($rows as $r) {
    $tot['kotor'] += (float)$r['gaji_kotor'];
    $tot['pot'] += (float)$r['total_potongan'];
    $tot['bersih'] += (float)$r['gaji_bersih'];
}
$q = $_GET;
$q['export'] = 'csv';
ui_begin('Laporan Gaji', 'Berdasarkan slip yang sudah disetujui/dibayar (snapshot).', ui_btn('Ekspor CSV', '?' . http_build_query($q), 'secondary', 'fa-file-csv') . '<button onclick="window.print()" class="inline-flex items-center rounded-md px-3 py-2 text-sm font-medium bg-white text-gray-700 border border-gray-300"><i class="fa-solid fa-print mr-2"></i>Cetak</button>');
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('tahun', 'Tahun', $thn, ['type' => 'select', 'required' => true, 'options' => opsi_tahun()]);
ui_field('bulan', 'Bulan', $bln, ['type' => 'select', 'blank' => 'Semua bulan', 'options' => opsi_bulan()]);
ui_field('status', 'Status', $st, ['type' => 'select', 'required' => true, 'options' => ['final' => 'Disetujui + Dibayar', 'Disetujui' => 'Disetujui', 'Dibayar' => 'Dibayar', 'Draft' => 'Draft']]);
ui_field('guru', 'Guru', $idg, ['type' => 'select', 'blank' => 'Semua guru', 'options' => opsi_guru_aktif()]);
echo ui_submit('Terapkan', 'secondary', 'fa-filter') . '</form>';
echo '<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">' . ui_stat('Jumlah slip', count($rows), 'fa-receipt', 'gray') . ui_stat('Total pendapatan', rupiah($tot['kotor']), 'fa-coins', 'green') . ui_stat('Total potongan', rupiah($tot['pot']), 'fa-scissors', 'orange') . ui_stat('Total gaji bersih', rupiah($tot['bersih']), 'fa-wallet', 'blue') . '</div>';
ui_card_open();
ui_table_open(['Periode', 'Guru', 'Jabatan', ['t' => 'Pendapatan', 'right' => true], ['t' => 'Potongan', 'right' => true], ['t' => 'Bersih', 'right' => true], 'Status', '']);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2">' . e(bulan_nama($r['bulan_penggajian']) . ' ' . $r['tahun_penggajian']) . '</td><td class="px-3 py-2"><div class="font-medium">' . e($r['nama_guru']) . '</div><div class="text-xs text-gray-500">' . e($r['no_slip'] ?? '') . '</div></td><td class="px-3 py-2">' . e($r['nama_jabatan'] ?? '-')
        . '</td><td class="px-3 py-2 text-right">' . e(rupiah($r['gaji_kotor'])) . '</td><td class="px-3 py-2 text-right">' . e(rupiah($r['total_potongan'])) . '</td><td class="px-3 py-2 text-right font-semibold">' . e(rupiah($r['gaji_bersih'])) . '</td><td class="px-3 py-2">' . ui_status_badge($r['status'])
        . '</td><td class="px-3 py-2 text-right"><a class="text-green-700 hover:underline" target="_blank" href="../reports/slip_gaji.php?id=' . e(urlencode($r['id_penggajian'])) . '">Slip</a></td></tr>';
}
ui_table_close(8, !$rows, 'Tidak ada data pada filter ini.');
ui_card_close();
ui_end();
