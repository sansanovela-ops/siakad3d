<?php
/** Menampilkan foto bukti presensi / sampel wajah. Admin & Kepala Sekolah: semua; guru: miliknya sendiri. */
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);

$jenis = $_GET['j'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$boleh = fn(string $idGuru) => has_role('admin', 'kepala_sekolah') || (has_role('guru') && current_guru_id() === $idGuru);

if ($jenis === 'masuk' || $jenis === 'pulang') {
    $r = db_one('SELECT id_guru, foto_masuk, foto_pulang FROM presensi_guru WHERE id = ?', [$id]);
    $path = $r ? ($jenis === 'masuk' ? $r['foto_masuk'] : $r['foto_pulang']) : null;
    if ($r && $path && $boleh($r['id_guru'])) {
        upload_kirim($path, 'bukti-' . $jenis . '.jpg');
    }
} elseif ($jenis === 'wajah') {
    $r = db_one('SELECT id_guru, foto FROM guru_wajah WHERE id = ?', [$id]);
    if ($r && $r['foto'] && $boleh($r['id_guru'])) {
        upload_kirim($r['foto'], 'wajah.jpg');
    }
}
http_response_code(404);
exit('Foto tidak ditemukan.');
