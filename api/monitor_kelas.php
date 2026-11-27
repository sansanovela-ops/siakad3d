<?php
/** Data Monitoring Kelas (JSON). Hanya admin & kepala sekolah; tidak ada akses publik. */
require_once __DIR__ . '/_json.php';
require_once __DIR__ . '/../includes/checkin.php';

if (!isLoggedIn()) {
    api_out(['ok' => false, 'error' => 'Sesi berakhir. Silakan login kembali.'], 401);
}
if (!has_role(['admin', 'kepala_sekolah'])) {
    api_out(['ok' => false, 'error' => 'Tidak berwenang.'], 403);
}
session_write_close();
api_out(monitor_kelas_data());
