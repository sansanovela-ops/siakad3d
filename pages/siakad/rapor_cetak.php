<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
$idSem = clamp_int($_GET['semester'] ?? 0, 0, PHP_INT_MAX, 0);
$idKelas = clamp_int($_GET['kelas'] ?? 0, 0, PHP_INT_MAX, 0);
$idSiswa = clamp_int($_GET['siswa'] ?? 0, 0, PHP_INT_MAX, 0);
$sem = db_one('SELECT s.*, t.nama AS ta_nama FROM semester s JOIN tahun_ajaran t ON t.id_ta = s.id_ta WHERE s.id_semester = ?', [$idSem]);
$kelas = db_one('SELECT k.*, g.nama_guru AS wali, g.nik AS wali_nik FROM kelas k LEFT JOIN guru g ON g.id_guru = k.id_wali WHERE k.id_kelas = ?', [$idKelas]);
if (!$sem || !$kelas || (int)$kelas['id_ta'] !== (int)$sem['id_ta'] || !kelas_boleh_edit_wali($idKelas) && !has_role('admin', 'kepala_sekolah')) {
    http_response_code(403);
    exit('Rapor tidak dapat ditampilkan.');
}
$daftar = siswa_kelas($idKelas);
if ($idSiswa) {
    $daftar = array_values(array_filter($daftar, fn($s) => (int)$s['id_siswa'] === $idSiswa));
}
$hal = [];
$mapel = db_all('SELECT pm.id, m.nama_mapel, m.kkm, m.kelompok FROM penugasan_mengajar pm JOIN mapel m ON m.id_mapel = pm.id_mapel WHERE pm.id_semester = ? AND pm.id_kelas = ? ORDER BY m.urutan', [$idSem, $idKelas]);
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><?= brand_favicon_tags() ?><title>Rapor <?= e($kelas['nama_kelas']) ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#000;margin:0}
.page{width:190mm;margin:10mm auto;page-break-after:always}
.page:last-child{page-break-after:auto}
h1{font-size:15px;text-align:center;margin:0 0 2px}.sub{text-align:center;margin-bottom:10px}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #000;padding:4px 6px;vertical-align:top}th{background:#eee}
.id td{border:0;padding:1px 4px}.r{text-align:right}.c{text-align:center}
.ttd{display:flex;justify-content:space-between;margin-top:24px}.ttd div{width:45%;text-align:center}.sp{height:60px}
.bar{background:#f3f4f6;padding:8px;text-align:center}@media print{.bar{display:none}.page{margin:0 auto}}
</style></head><body>
<div class="bar"><button onclick="window.print()">Cetak / Simpan PDF</button></div>
<?php foreach ($daftar as $s):
    $nilai = [];
    foreach (db_all('SELECT id_penugasan, nilai_akhir, predikat, deskripsi FROM nilai_siswa WHERE id_siswa = ?', [$s['id_siswa']]) as $r) {
        $nilai[$r['id_penugasan']] = $r;
    }
    $c = db_one('SELECT * FROM rapor_catatan WHERE id_semester = ? AND id_siswa = ?', [$idSem, $s['id_siswa']]) ?: [];
    $p = db_one("SELECT SUM(status='Sakit') s, SUM(status='Izin') i, SUM(status='Alfa') a FROM presensi_siswa WHERE id_siswa = ? AND tanggal BETWEEN ? AND ?", [$s['id_siswa'], $sem['tgl_mulai'], $sem['tgl_selesai']]) ?: [];
    $detail = db_one('SELECT nisn FROM siswa WHERE id_siswa = ?', [$s['id_siswa']]);
    ?>
<div class="page">
 <?php if ($lg = brand_logo_url()): ?><div style="text-align:center"><img src="<?= e($lg) ?>" alt="" style="height:56px"></div><?php endif; ?>
 <h1>LAPORAN HASIL BELAJAR (RAPOR)</h1>
 <div class="sub"><b><?= e(setting('nama_sekolah', '')) ?></b><br><?= e(setting('alamat_sekolah', '')) ?></div>
 <table class="id"><tr><td width="18%">Nama</td><td width="42%">: <b><?= e($s['nama_siswa']) ?></b></td><td width="18%">Kelas</td><td>: <?= e($kelas['nama_kelas']) ?></td></tr>
 <tr><td>NIS / NISN</td><td>: <?= e($s['nis']) ?> / <?= e($detail['nisn'] ?? '') ?></td><td>Semester</td><td>: <?= e($sem['nama']) ?></td></tr>
 <tr><td>Sekolah</td><td>: <?= e(setting('nama_sekolah', '')) ?></td><td>Tahun Ajaran</td><td>: <?= e($sem['ta_nama']) ?></td></tr></table>
 <br><b>A. Nilai Akademik</b>
 <table><tr><th width="30">No</th><th>Mata Pelajaran</th><th width="45">KKM</th><th width="50">Nilai</th><th width="45">Pred.</th><th>Deskripsi</th></tr>
 <?php foreach ($mapel as $i => $m): $n = $nilai[$m['id']] ?? []; ?>
  <tr><td class="c"><?= $i + 1 ?></td><td><?= e($m['nama_mapel']) ?></td><td class="c"><?= (int)$m['kkm'] ?></td><td class="r"><?= isset($n['nilai_akhir']) ? e(number_format((float)$n['nilai_akhir'], 0, ',', '.')) : '-' ?></td><td class="c"><?= e($n['predikat'] ?? '') ?></td><td><?= e($n['deskripsi'] ?? (isset($n['predikat']) ? predikat_ket($n['predikat']) : '')) ?></td></tr>
 <?php endforeach; if (!$mapel): ?><tr><td colspan="6" class="c">Belum ada mata pelajaran.</td></tr><?php endif; ?></table>
 <br><b>B. Sikap</b>
 <table><tr><td width="30%">Spiritual</td><td><?= e($c['sikap_spiritual'] ?? '-') ?></td></tr><tr><td>Sosial</td><td><?= e($c['sikap_sosial'] ?? '-') ?></td></tr></table>
 <br><b>C. Ketidakhadiran</b>
 <table><tr><td width="30%">Sakit</td><td><?= (int)($p['s'] ?? 0) ?> hari</td></tr><tr><td>Izin</td><td><?= (int)($p['i'] ?? 0) ?> hari</td></tr><tr><td>Tanpa keterangan</td><td><?= (int)($p['a'] ?? 0) ?> hari</td></tr></table>
 <br><b>D. Catatan Wali Kelas</b>
 <table><tr><td style="height:50px"><?= nl2br(e($c['catatan_wali'] ?? '')) ?></td></tr></table>
 <?php if (!empty($c['keputusan']) && $sem['nama'] === 'Genap'): ?><br><table><tr><td><b>Keputusan:</b> <?= $c['keputusan'] === 'Naik' ? 'Naik ke kelas berikutnya' : 'Tinggal di kelas ' . (int)$kelas['tingkat'] ?></td></tr></table><?php endif; ?>
 <div class="ttd"><div>Orang Tua/Wali<div class="sp"></div>(............................)</div>
  <div><?= e(setting('kota', '')) ?>, <?= e(tgl_indo(date('Y-m-d'))) ?><br>Wali Kelas<div class="sp"></div><b><?= e($kelas['wali'] ?? '............................') ?></b></div></div>
 <div class="ttd"><div></div><div>Mengetahui,<br>Kepala Sekolah<div class="sp"></div><b><?= e(setting('nama_kepsek', '') ?: '............................') ?></b></div></div>
</div>
<?php endforeach; if (!$daftar): ?><p style="padding:20px">Tidak ada siswa untuk dicetak.</p><?php endif; ?>
</body></html>
