<?php
require_once __DIR__ . '/../../includes/ppdb.php';
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin', 'kepala_sekolah']);

$st = ppdb_statistik();
$buka = ppdb_terbuka();
$g = ppdb_gelombang_aktif();
$perProgram = db_all("SELECT pr.nama, pr.kuota, COUNT(p.id) AS total, SUM(p.status = 'Diterima') AS diterima FROM ppdb_program pr LEFT JOIN ppdb_pendaftar p ON p.id_program = pr.id WHERE pr.aktif = 1 GROUP BY pr.id ORDER BY pr.urutan, pr.nama");
$perJalur = db_all('SELECT jalur, COUNT(*) AS n FROM ppdb_pendaftar GROUP BY jalur ORDER BY n DESC');
$perHari = db_all('SELECT DATE(dibuat) AS tgl, COUNT(*) AS n FROM ppdb_pendaftar WHERE dibuat >= (CURDATE() - INTERVAL 13 DAY) GROUP BY DATE(dibuat) ORDER BY tgl');
$terbaru = db_all('SELECT p.id, p.no_daftar, p.nama, p.status, p.dibuat, pr.nama AS program FROM ppdb_pendaftar p LEFT JOIN ppdb_program pr ON pr.id = p.id_program ORDER BY p.id DESC LIMIT 8');
$perluVerif = (int)db_val("SELECT COUNT(*) FROM ppdb_pendaftar WHERE status = 'Pending'");
$dokBaru = (int)db_val("SELECT COUNT(*) FROM ppdb_dokumen WHERE status = 'Menunggu'");
$admin = has_role('admin');

$aksi = ui_btn('Lihat Landing Page', BASE_PATH . '/ppdb/', 'secondary', 'fa-arrow-up-right-from-square');
$aksi .= ' ' . ui_btn('Daftar Pendaftar', 'pendaftar.php', 'primary', 'fa-list');
if ($admin) {
    $aksi .= ' ' . ui_btn('Pengaturan', 'pengaturan.php', 'secondary', 'fa-gear');
}
ui_begin('PPDB Online', 'Penerimaan Peserta Didik Baru ' . setting('ppdb_tahun_ajaran', ''), $aksi);
?>
<div class="mb-6 rounded-3xl p-4 <?= $buka ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-800' ?> text-sm">
  <i class="fa-solid <?= $buka ? 'fa-door-open' : 'fa-lock' ?> mr-2"></i>
  <?= $buka ? 'Pendaftaran <b>DIBUKA</b> — ' . e($g['nama']) . ' (sampai ' . e(tgl_indo($g['tgl_tutup'])) . ').' : 'Pendaftaran <b>DITUTUP</b>' . (setting('ppdb_buka', '1') !== '1' ? ' (saklar utama dimatikan).' : ' (tidak ada gelombang aktif hari ini).') ?>
  Alamat publik: <code class="rounded bg-white px-1.5 py-0.5"><?= e(BASE_URL . '/ppdb/') ?></code>
</div>

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
  <?= ui_stat('Total Pendaftar', $st['total'], 'fa-users', 'green', 'pendaftar.php') ?>
  <?= ui_stat('Menunggu Verifikasi', $st['status']['Pending'], 'fa-hourglass-half', 'yellow', 'pendaftar.php?status=Pending') ?>
  <?= ui_stat('Diterima', $st['status']['Diterima'], 'fa-circle-check', 'green', 'pendaftar.php?status=Diterima') ?>
  <?= ui_stat('Dokumen Perlu Dicek', $dokBaru, 'fa-file-circle-question', 'blue') ?>
</div>

<div class="grid gap-6 lg:grid-cols-3">
  <div class="lg:col-span-2">
    <?php ui_card_open('Pendaftar 14 hari terakhir'); ?>
      <?php $max = max(1, ...array_map(fn($r) => (int)$r['n'], $perHari ?: [['n' => 1]])); ?>
      <?php if (!$perHari): ?><p class="text-sm text-gray-500">Belum ada pendaftar.</p><?php else: ?>
      <div class="flex h-40 items-end gap-1.5">
        <?php foreach ($perHari as $r): ?><div class="flex flex-1 flex-col items-center justify-end gap-1"><span class="text-xs font-bold text-gray-700"><?= (int)$r['n'] ?></span><div class="w-full rounded-t-lg bg-green-600" style="height:<?= max(6, (int)round($r["n"] / $max * 96)) ?>px"></div><span class="text-[10px] text-gray-500"><?= e(date('d/m', strtotime($r['tgl']))) ?></span></div><?php endforeach; ?>
      </div><?php endif; ?>
    <?php ui_card_close(); ?>
    <?php ui_card_open('Pendaftar terbaru'); ui_table_open(['No. Daftar', 'Nama', 'Program', 'Status', '']); ?>
      <?php foreach ($terbaru as $r): ?><tr><td class="px-3 py-2 font-mono text-xs"><?= e($r['no_daftar']) ?></td><td class="px-3 py-2 font-semibold"><?= e($r['nama']) ?></td><td class="px-3 py-2"><?= e($r['program']) ?></td><td class="px-3 py-2"><?= ppdb_status_badge($r['status']) ?></td><td class="px-3 py-2 text-right"><a class="font-semibold text-green-700 hover:underline" href="detail.php?id=<?= (int)$r['id'] ?>">Buka</a></td></tr><?php endforeach; ?>
    <?php ui_table_close(5, !$terbaru, 'Belum ada pendaftar.'); ui_card_close(); ?>
  </div>
  <div>
    <?php ui_card_open('Status pendaftaran'); ?>
      <ul class="space-y-2 text-sm"><?php foreach ($st['status'] as $s => $n): ?><li class="flex items-center justify-between"><?= ppdb_status_badge($s) ?><b><?= (int)$n ?></b></li><?php endforeach; ?></ul>
    <?php ui_card_close(); ?>
    <?php ui_card_open('Per program'); ?>
      <ul class="space-y-3 text-sm"><?php foreach ($perProgram as $r): $pct = $r['kuota'] ? min(100, (int)round($r['total'] / $r['kuota'] * 100)) : 0; ?>
        <li><div class="flex justify-between"><span class="font-semibold"><?= e($r['nama']) ?></span><span><?= (int)$r['total'] ?> / <?= (int)$r['kuota'] ?></span></div><div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full bg-green-600" style="width:<?= $pct ?>%"></div></div><div class="text-xs text-gray-500">Diterima: <?= (int)$r['diterima'] ?></div></li><?php endforeach; ?></ul>
    <?php ui_card_close(); ?>
    <?php ui_card_open('Per jalur'); ?>
      <ul class="space-y-1.5 text-sm"><?php foreach ($perJalur as $r): ?><li class="flex justify-between"><span><?= e($r['jalur']) ?></span><b><?= (int)$r['n'] ?></b></li><?php endforeach; ?><?php if (!$perJalur): ?><li class="text-gray-500">Belum ada data.</li><?php endif; ?></ul>
    <?php ui_card_close(); ?>
  </div>
</div>
<?php ui_end();
