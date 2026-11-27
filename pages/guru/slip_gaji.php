<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/payroll.php';
requireRole(['guru']);
$idg = current_guru_id();
if (!$idg) {
    set_flash_message('error', 'Akun Anda belum terhubung dengan data guru. Hubungi admin.');
    redirectToDashboard();
}
// Guru hanya melihat slip yang sudah disetujui/dibayar (draft belum final).
$rows = db_all("SELECT id_penggajian, bulan_penggajian, tahun_penggajian, gaji_kotor, total_potongan, gaji_bersih, status, no_slip, tgl_bayar
    FROM penggajian WHERE id_guru = ? AND status IN ('Disetujui','Dibayar') ORDER BY tahun_penggajian DESC, bulan_penggajian DESC", [$idg]);
ui_begin('Slip Gaji Saya', 'Slip tampil setelah disetujui Kepala Sekolah.');
ui_card_open();
ui_table_open(['Periode', 'No. slip', ['t' => 'Pendapatan', 'right' => true], ['t' => 'Potongan', 'right' => true], ['t' => 'Diterima', 'right' => true], 'Status', '']);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2">' . e(bulan_nama($r['bulan_penggajian']) . ' ' . $r['tahun_penggajian']) . '</td><td class="px-3 py-2">' . e($r['no_slip'] ?? '-') . '</td>'
        . '<td class="px-3 py-2 text-right">' . e(rupiah($r['gaji_kotor'])) . '</td><td class="px-3 py-2 text-right">' . e(rupiah($r['total_potongan'])) . '</td><td class="px-3 py-2 text-right font-semibold">' . e(rupiah($r['gaji_bersih'])) . '</td>'
        . '<td class="px-3 py-2">' . ui_status_badge($r['status']) . ($r['tgl_bayar'] ? '<div class="text-xs text-gray-500">' . e(tgl_indo($r['tgl_bayar'])) . '</div>' : '') . '</td>'
        . '<td class="px-3 py-2 text-right"><a target="_blank" class="text-green-700 hover:underline" href="../../reports/slip_gaji.php?id=' . e(urlencode($r['id_penggajian'])) . '"><i class="fa-solid fa-print mr-1"></i>Lihat / Cetak</a></td></tr>';
}
ui_table_close(7, !$rows, 'Belum ada slip yang disetujui.');
ui_card_close();
ui_end();
