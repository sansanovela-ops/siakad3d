<?php
/** Data live untuk admin/kepala sekolah (op=live) dan penandaan peringatan sudah dibaca (op=baca). */
require_once __DIR__ . '/_json.php';

$j = api_post_masuk(['admin', 'kepala_sekolah'], 4000);
$op = $j['op'] ?? 'live';
$tgl = date('Y-m-d');

if ($op === 'baca') {
    $id = (int)($j['id'] ?? 0);
    if ($id > 0) {
        db_exec("UPDATE lacak_kejadian SET dibaca = 1 WHERE id = ? AND jenis = 'keluar'", [$id]);
    } else {
        db_exec("UPDATE lacak_kejadian SET dibaca = 1 WHERE tanggal = ? AND jenis = 'keluar'", [$tgl]);
    }
    api_out(['ok' => true]);
}

$peringatan = db_all(
    "SELECT k.id, k.id_guru, g.nama_guru AS nama, k.mulai, k.selesai, k.berlangsung, k.jarak_m, k.zona, k.keterangan, k.dibaca
     FROM lacak_kejadian k JOIN guru g ON g.id_guru = k.id_guru
     WHERE k.tanggal = ? AND k.jenis = 'keluar' AND k.dalam_kbm = 1 ORDER BY k.mulai DESC LIMIT 50",
    [$tgl]
);
foreach ($peringatan as &$p) {
    $p['id'] = (int)$p['id'];
    $p['berlangsung'] = (bool)$p['berlangsung'];
    $p['dibaca'] = (bool)$p['dibaca'];
    $p['mulai'] = substr($p['mulai'], 11, 5);
    $p['selesai'] = substr($p['selesai'], 11, 5);
    $p['jarak_m'] = $p['jarak_m'] !== null ? (int)$p['jarak_m'] : null;
}
unset($p);
$s = lacak_sekolah();
api_out([
    'ok' => true,
    'sekarang' => date('H:i:s'),
    'guru' => lacak_live(),
    'peringatan' => $peringatan,
    'belum_dibaca' => lacak_belum_dibaca($tgl),
    'sekolah' => $s,
    'kbm' => lacak_dalam_kbm(time()),
]);
