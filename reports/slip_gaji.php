<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/slip_view.php';
requireLogin();

$id = (string)($_GET['id'] ?? '');
if ($id !== '') {
    $p = slip_data($id);
    if (!$p || !slip_boleh_lihat($p)) {
        http_response_code(404);
        exit('Slip tidak ditemukan.');
    }
    audit_log('lihat_slip', 'penggajian', $id);
    slip_render($p);
    exit;
}

// Pratinjau slip yang belum disimpan: hanya admin/kepala sekolah
if (!has_role('admin', 'kepala_sekolah')) {
    http_response_code(403);
    exit('Tidak berwenang.');
}
$bln = str_pad((string)clamp_int($_GET['bulan'] ?? date('n'), 1, 12, (int)date('n')), 2, '0', STR_PAD_LEFT);
$thn = clamp_int($_GET['tahun'] ?? date('Y'), 2000, 2100, (int)date('Y'));
$g = payroll_guru_satu((string)($_GET['guru'] ?? ''), $bln, $thn);
if (!$g) {
    http_response_code(404);
    exit('Guru tidak ditemukan pada periode ini.');
}
$h = payroll_hitung_guru($g, $bln, $thn);
$p = slip_dari_hitung($h, $bln, $thn);
$p['detail'] = $h['hasil']['detail'];
slip_render($p);
