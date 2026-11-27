<?php
require_once __DIR__ . '/../../includes/siswa.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
perlu_ta_aktif();
$ta = ta_aktif();
$opsi = opsi_kelas((int)$ta['id_ta']);
if (has_role('guru') && !has_role('admin', 'kepala_sekolah')) { // guru: kelas yang diwalikan / diajar
    $opsi = array_filter($opsi, fn($id) => kelas_boleh_lihat((int)$id), ARRAY_FILTER_USE_KEY);
}
$idKelas = clamp_int($_GET['kelas'] ?? 0, 0, PHP_INT_MAX, 0);
if (!isset($opsi[$idKelas])) {
    $idKelas = (int)(array_key_first($opsi) ?? 0);
}
siswa_pastikan_barcode();
$siswa = $idKelas ? db_all("SELECT s.* FROM siswa_kelas sk JOIN siswa s ON s.id_siswa = sk.id_siswa WHERE sk.id_kelas = ? AND s.status = 'Aktif' ORDER BY sk.no_absen IS NULL, sk.no_absen, s.nama_siswa", [$idKelas]) : [];

ui_begin('Kartu Presensi Siswa', 'Cetak kartu berisi QR + barcode (Code128) untuk dipindai alat scanner atau kamera HP. Cetak di kertas A4, lalu gunting / laminasi.',
    '<button onclick="window.print()" class="rounded-md bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700"><i class="fa-solid fa-print mr-2"></i>Cetak</button>');
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('kelas', 'Kelas', $idKelas, ['type' => 'select', 'required' => true, 'options' => $opsi]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';
if (!$siswa) {
    ui_card_open();
    echo '<p class="text-sm text-gray-600">Belum ada siswa pada kelas ini.</p>';
    ui_card_close();
} else {
    echo '<div class="flex flex-wrap gap-4">';
    foreach ($siswa as $s) {
        echo kartu_html($s, (string)$opsi[$idKelas]);
    }
    echo '</div>';
    echo kartu_scripts();
}
ui_end();
