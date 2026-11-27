<?php
/**
 * Presensi siswa lewat scan kartu barcode/QR.
 * Dipakai oleh alat barcode scanner (USB/Bluetooth, mode keyboard) maupun kamera HP guru.
 * Boleh dipakai admin dan guru (petugas piket). Siswa tidak dapat memanggil endpoint ini.
 */
require_once __DIR__ . '/_json.php';
require_once __DIR__ . '/../includes/siakad.php';

$j = api_post_masuk(['admin', 'guru'], 2000);
if (setting('scan_siswa_aktif', '1') !== '1') {
    api_out(['ok' => false, 'status' => 'gagal', 'error' => 'Presensi siswa lewat scan dinonaktifkan (Pengaturan > Kehadiran Guru).']);
}
$kode = strtoupper(trim((string)($j['kode'] ?? '')));
if (!preg_match('/^S[A-Z2-9]{8}$/', $kode)) {
    api_out(['ok' => false, 'status' => 'gagal', 'error' => 'Kode tidak dikenali. Pastikan memindai kartu presensi siswa.']);
}
$s = db_one('SELECT id_siswa, nama_siswa, nis, status FROM siswa WHERE kode_barcode = ?', [$kode]);
if (!$s) {
    api_out(['ok' => false, 'status' => 'gagal', 'error' => 'Kartu tidak terdaftar.']);
}
if ($s['status'] !== 'Aktif') {
    api_out(['ok' => false, 'status' => 'gagal', 'nama' => $s['nama_siswa'], 'error' => 'Siswa berstatus ' . $s['status'] . ' — presensi tidak dapat dicatat.']);
}
$ta = ta_aktif();
$k = $ta ? db_one('SELECT k.id_kelas, k.nama_kelas FROM siswa_kelas sk JOIN kelas k ON k.id_kelas = sk.id_kelas WHERE sk.id_siswa = ? AND sk.id_ta = ?', [$s['id_siswa'], $ta['id_ta']]) : null;
if (!$k) {
    api_out(['ok' => false, 'status' => 'gagal', 'nama' => $s['nama_siswa'], 'error' => 'Siswa belum ditempatkan di kelas pada tahun ajaran aktif.']);
}
$today = date('Y-m-d');
$now = date('H:i:s');
if (!is_hari_kerja($today)) {
    api_out(['ok' => false, 'status' => 'gagal', 'nama' => $s['nama_siswa'], 'kelas' => $k['nama_kelas'], 'error' => 'Hari ini bukan hari efektif belajar (libur).']);
}

$ex = db_one('SELECT status, jam_masuk FROM presensi_siswa WHERE id_siswa = ? AND tanggal = ?', [$s['id_siswa'], $today]);
$hitung = function () use ($today) {
    return [
        'hadir_hari_ini' => (int)db_val("SELECT COUNT(*) FROM presensi_siswa WHERE tanggal = ? AND status = 'Hadir'", [$today]),
        'siswa_aktif' => (int)db_val("SELECT COUNT(*) FROM siswa WHERE status = 'Aktif'"),
    ];
};
$dasar = ['nama' => $s['nama_siswa'], 'kelas' => $k['nama_kelas'], 'nis' => $s['nis']];

if ($ex && $ex['status'] === 'Hadir') {
    api_out(['ok' => true, 'status' => 'sudah', 'jam' => substr((string)$ex['jam_masuk'], 0, 5), 'pesan' => 'Sudah presensi pukul ' . substr((string)$ex['jam_masuk'], 0, 5) . '.'] + $dasar + $hitung());
}
if ($ex && in_array($ex['status'], ['Sakit', 'Izin'], true)) {
    api_out(['ok' => false, 'status' => 'gagal', 'error' => 'Hari ini tercatat ' . $ex['status'] . '. Ubah dulu di menu Presensi Siswa bila siswa ternyata hadir.'] + $dasar);
}

$batas = (string)setting('jam_masuk_siswa', '07:15');
$telat = 0;
if (preg_match('/^\d{2}:\d{2}$/', $batas) && $now > $batas . ':59') {
    $telat = (int)ceil((strtotime($now) - strtotime($batas . ':00')) / 60);
}
$ket = $telat > 0 ? 'Terlambat ' . $telat . ' menit' : null;
db_exec(
    "INSERT INTO presensi_siswa (id_siswa, id_kelas, tanggal, status, jam_masuk, sumber, keterangan, dicatat_oleh) VALUES (?,?,?,'Hadir',?,'Barcode',?,?)
     ON DUPLICATE KEY UPDATE id_kelas = VALUES(id_kelas), status = 'Hadir', jam_masuk = VALUES(jam_masuk), sumber = 'Barcode', keterangan = VALUES(keterangan), dicatat_oleh = VALUES(dicatat_oleh)",
    [$s['id_siswa'], $k['id_kelas'], $today, $now, $ket, current_user_id()]
);
audit_log('scan_presensi_siswa', 'presensi_siswa', $s['id_siswa'], $k['nama_kelas'] . ' ' . substr($now, 0, 5) . ($telat ? " (telat $telat)" : ''));
api_out(['ok' => true, 'status' => $telat > 0 ? 'terlambat' : 'hadir', 'jam' => substr($now, 0, 5), 'telat' => $telat,
    'pesan' => 'Presensi tercatat pukul ' . substr($now, 0, 5) . ($telat > 0 ? " (terlambat $telat menit)" : '') . '.'] + $dasar + $hitung());
