<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if (!isLoggedIn() || !has_role('admin', 'kepala_sekolah')) {
    http_response_code(403);
    echo json_encode(['error' => 'Tidak berwenang']);
    exit;
}
switch ($_GET['type'] ?? '') {
    case 'guru_per_jabatan':
        echo json_encode(['data' => db_all("SELECT j.nama_jabatan, COUNT(g.id_guru) AS jumlah_guru FROM jabatan j LEFT JOIN guru g ON g.id_jabatan = j.id_jabatan AND g.status_aktif='Aktif' GROUP BY j.id_jabatan, j.nama_jabatan ORDER BY jumlah_guru DESC")]);
        break;
    case 'gaji_per_bulan':
        $t = clamp_int($_GET['tahun'] ?? date('Y'), 2000, 2100, (int)date('Y'));
        echo json_encode(['data' => db_all("SELECT bulan_penggajian AS bulan, SUM(gaji_bersih) AS total FROM penggajian WHERE tahun_penggajian = ? AND status IN ('Disetujui','Dibayar') GROUP BY bulan_penggajian ORDER BY bulan_penggajian", [$t])]);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Tipe tidak dikenal']);
}
