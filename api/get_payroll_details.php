<?php
/** Pratinjau komponen gaji satu guru/periode (JSON). Hanya admin & kepala sekolah. */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/payroll.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if (!isLoggedIn() || !has_role('admin', 'kepala_sekolah')) {
    http_response_code(403);
    echo json_encode(['error' => 'Tidak berwenang']);
    exit;
}
$bln = str_pad((string)clamp_int($_GET['bulan'] ?? 0, 1, 12, 0), 2, '0', STR_PAD_LEFT);
$thn = clamp_int($_GET['tahun'] ?? 0, 2000, 2100, 0);
if (!isset($_GET['id_guru']) || $bln === '00' || !$thn) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter tidak lengkap (id_guru, bulan, tahun).']);
    exit;
}
$g = payroll_guru_satu((string)$_GET['id_guru'], $bln, $thn);
if (!$g) {
    http_response_code(404);
    echo json_encode(['error' => 'Data guru tidak ditemukan pada periode ini.']);
    exit;
}
$h = payroll_hitung_guru($g, $bln, $thn);
echo json_encode(['guru' => $g['nama_guru'], 'periode' => "$thn-$bln"] + $h['hasil'] + ['peringatan_data' => $h['peringatan']], JSON_UNESCAPED_UNICODE);
