<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ppdb_ui.php';

// Bukti pendaftaran: pendaftar (sesi) atau admin/kepsek (?id=)
$p = null;
if (!empty($_GET['id']) && in_array(strtolower($_SESSION['role'] ?? ''), ['admin', 'kepala_sekolah'], true)) {
    $p = ppdb_get((int)$_GET['id']);
} elseif (!empty($_SESSION['ppdb_id'])) {
    $p = ppdb_sesi();
}
if (!$p) {
    header('Location: masuk.php');
    exit;
}
$sek = ppdb_nama_sekolah();
$logo = brand_logo_url();
$kel = ppdb_kelengkapan($p);
$ay = ppdb_ortu((int)$p['id'], 'Ayah');
$ib = ppdb_ortu((int)$p['id'], 'Ibu');
$baris = [
    'No. Pendaftaran' => $p['no_daftar'], 'Nama Lengkap' => $p['nama'], 'NISN' => $p['nisn'] ?: '-', 'NIK' => $p['nik'] ?: '-',
    'Tempat, Tanggal Lahir' => trim(($p['tempat_lahir'] ?: '-') . ', ' . ($p['tgl_lahir'] ? tgl_indo($p['tgl_lahir']) : '-')),
    'Jenis Kelamin' => $p['jk'] === 'L' ? 'Laki-laki' : 'Perempuan', 'Asal Sekolah' => $p['asal_sekolah'] ?: '-',
    'Program / Kelas' => $p['program'] ?: '-', 'Jalur' => $p['jalur'] ?: '-', 'Gelombang' => $p['gelombang'] ?: '-',
    'Nama Ayah' => $ay['nama'] ?? '-', 'Nama Ibu' => $ib['nama'] ?? '-', 'No. HP' => $p['no_hp'] ?: '-',
    'Tanggal Daftar' => tgl_indo(substr($p['dibuat'], 0, 10)), 'Kelengkapan Data' => $kel['persen'] . '%',
];
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>Bukti Pendaftaran <?= e($p['no_daftar']) ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:0;padding:24px;font-size:13px}
.kop{display:flex;align-items:center;gap:14px;border-bottom:3px double #115E59;padding-bottom:12px}
.kop img{height:64px}.kop h1{margin:0;font-size:20px;color:#115E59}.kop p{margin:2px 0 0;color:#444}
h2{text-align:center;margin:18px 0 4px;font-size:16px}
table{width:100%;border-collapse:collapse;margin-top:12px}td{padding:6px 8px;border-bottom:1px solid #ddd;vertical-align:top}td:first-child{width:35%;color:#555}
.ttd{margin-top:36px;display:flex;justify-content:space-between}.ttd div{width:40%;text-align:center}
.nb{margin-top:18px;padding:10px;background:#f1f5f4;border-radius:6px;font-size:12px}
button{margin-bottom:12px;padding:8px 18px;border:0;background:#115E59;color:#fff;border-radius:20px;font-weight:bold;cursor:pointer}
@media print{button{display:none}}
</style></head><body>
<button onclick="window.print()">Cetak / Simpan PDF</button>
<div class="kop"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php endif; ?><div><h1><?= e($sek) ?></h1><p><?= e(setting('alamat_sekolah', '')) ?></p></div></div>
<h2>BUKTI PENDAFTARAN PPDB <?= e(setting('ppdb_tahun_ajaran', '')) ?></h2>
<div style="text-align:center">Status: <b><?= e($p['status']) ?></b></div>
<table><?php foreach ($baris as $k => $v): ?><tr><td><?= e($k) ?></td><td><b><?= e($v) ?></b></td></tr><?php endforeach; ?></table>
<div class="nb"><b>Catatan:</b> Simpan bukti ini. Gunakan No. Pendaftaran dan password untuk masuk ke portal dan memantau status. Bawa berkas asli saat verifikasi/daftar ulang.</div>
<div class="ttd"><div>Orang Tua / Wali<br><br><br><br>( ........................ )</div><div>Panitia PPDB<br><br><br><br>( ........................ )</div></div>
</body></html>
