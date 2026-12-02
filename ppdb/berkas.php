<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ppdb.php';

// Pendaftar melihat berkasnya sendiri; admin/kepsek dapat melihat berkas pendaftar mana pun (?id=).
$jenis = (string)($_GET['jenis'] ?? '');
$idP = 0;
if (!empty($_SESSION['ppdb_id'])) {
    $idP = (int)$_SESSION['ppdb_id'];
}
if (!empty($_GET['id']) && in_array(strtolower($_SESSION['role'] ?? ''), ['admin', 'kepala_sekolah'], true)) {
    $idP = (int)$_GET['id'];
}
if (!$idP || !isset(PPDB_DOK[$jenis])) {
    http_response_code(403);
    exit('Akses ditolak.');
}
$d = db_one('SELECT path, asli FROM ppdb_dokumen WHERE id_pendaftar = ? AND jenis = ?', [$idP, $jenis]);
if (!$d) {
    http_response_code(404);
    exit('Berkas belum diunggah.');
}
upload_kirim($d['path'], $d['asli']);
