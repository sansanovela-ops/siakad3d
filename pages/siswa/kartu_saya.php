<?php
require_once __DIR__ . '/../../includes/siswa.php';
$s = siswa_wajib();
siswa_pastikan_barcode();
$s = siswa_saya();
ui_begin('Kartu Barcode Saya', 'Tunjukkan kartu ini ke alat pemindai / HP guru setiap pagi untuk presensi.', '<button onclick="window.print()" class="rounded-md bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700"><i class="fa-solid fa-print mr-2"></i>Cetak</button>');
echo '<div class="flex justify-center">' . kartu_html($s, (string)$s['nama_kelas']) . '</div>';
echo '<p class="mt-4 text-center text-xs text-gray-500">Jangan bagikan kartu ini ke orang lain. Presensi dicatat atas nama pemilik kartu.</p>';
echo kartu_scripts();
ui_end();
