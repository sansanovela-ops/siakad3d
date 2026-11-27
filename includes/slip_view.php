<?php
/** Render slip gaji (HTML siap cetak A4). Dipakai admin, kepala sekolah, dan guru. */
require_once __DIR__ . '/payroll.php';

/** Susun struktur slip dari hasil hitung (pratinjau, belum disimpan). */
function slip_dari_hitung(array $h, string $bulan, int $tahun): array
{
    $g = $h['guru'];
    $r = $h['hasil'];
    return $r + [
        'id_penggajian' => null, 'id_guru' => $g['id_guru'], 'nama_guru' => $g['nama_guru'], 'nipm' => $g['nipm'], 'nuptk' => $g['nuptk'] ?? null,
        'status_kepegawaian' => $g['status_kepegawaian'] ?? '', 'nama_jabatan' => $g['nama_jabatan'] ?? '', 'nama_bank' => $g['nama_bank'] ?? null, 'no_rekening' => $g['no_rekening'] ?? null,
        'atas_nama_rekening' => $g['atas_nama_rekening'] ?? null,
        'bulan_penggajian' => $bulan, 'tahun_penggajian' => $tahun, 'status' => 'PRATINJAU', 'no_slip' => null, 'tgl_bayar' => null, 'tgl_disetujui' => null,
        'jml_terlambat' => (int)($h['rekap']['jml_terlambat'] ?? 0), 'jml_alfa' => (int)($h['rekap']['jml_alfa'] ?? 0), 'hari_kerja' => $h['hari_kerja'],
        'penyetuju' => null, 'id_user' => $g['id_user'] ?? null,
    ];
}

function slip_render(array $p): void
{
    $sekolah = setting('nama_sekolah', APP_NAME);
    $alamat = trim(setting('alamat_sekolah', '') . ' ' . setting('telepon_sekolah', ''));
    $pend = array_filter($p['detail'], fn($d) => $d['jenis'] === 'Pendapatan');
    $pot = array_filter($p['detail'], fn($d) => $d['jenis'] === 'Potongan');
    $periode = bulan_nama($p['bulan_penggajian']) . ' ' . $p['tahun_penggajian'];
    $draft = in_array($p['status'], ['Draft', 'PRATINJAU'], true);
    ?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<?= brand_favicon_tags() ?>
<title>Slip Gaji <?= e($p['nama_guru']) ?> — <?= e($periode) ?></title>
<style>
 *{box-sizing:border-box} body{font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#111;margin:0;background:#eee}
 .page{width:210mm;min-height:148mm;margin:12px auto;background:#fff;padding:14mm 14mm;position:relative}
 h1{font-size:16px;margin:0} .sub{color:#555;margin:2px 0 0} .head{display:flex;justify-content:space-between;border-bottom:2px solid #111;padding-bottom:8px;margin-bottom:10px}
 table{width:100%;border-collapse:collapse} td,th{padding:4px 6px;vertical-align:top} .info td{padding:2px 6px}
 .cols{display:flex;gap:14px} .col{flex:1;border:1px solid #bbb} .col h3{margin:0;padding:5px 8px;background:#f1f1f1;font-size:12px;border-bottom:1px solid #bbb}
 .r{text-align:right;white-space:nowrap} .tot td{border-top:1px solid #111;font-weight:bold} .net{margin-top:10px;border:2px solid #111;padding:8px 12px;display:flex;justify-content:space-between;font-size:15px;font-weight:bold}
 .ttd{display:flex;justify-content:space-between;margin-top:22px} .ttd div{width:44%;text-align:center} .ttd .sp{height:50px}
 .wm{position:absolute;top:45%;left:50%;transform:translate(-50%,-50%) rotate(-25deg);font-size:64px;color:rgba(200,0,0,.13);font-weight:bold;pointer-events:none}
 .bar{text-align:center;padding:8px} .bar button{padding:6px 14px;font-size:13px}
 @media print{body{background:#fff}.page{margin:0;width:auto;padding:8mm}.bar{display:none}}
</style></head><body>
<div class="bar"><button onclick="window.print()">Cetak / Simpan PDF</button> <button onclick="window.close()">Tutup</button></div>
<div class="page">
<?php if ($draft): ?><div class="wm"><?= e($p['status'] === 'PRATINJAU' ? 'PRATINJAU' : 'DRAFT') ?></div><?php endif; ?>
<div class="head"><div style="display:flex;gap:10px;align-items:center"><?php if ($lg = brand_logo_url()): ?><img src="<?= e($lg) ?>" alt="" style="height:44px"><?php endif; ?><div><h1><?= e($sekolah) ?></h1><div class="sub"><?= e($alamat) ?></div></div></div>
 <div style="text-align:right"><h1>SLIP GAJI</h1><div class="sub">Periode <?= e($periode) ?></div><?php if ($p['no_slip']): ?><div class="sub">No. <?= e($p['no_slip']) ?></div><?php endif; ?></div></div>
<table class="info"><tr><td width="16%">Nama</td><td width="34%">: <?= e($p['nama_guru']) ?></td><td width="16%">Jabatan</td><td>: <?= e($p['nama_jabatan'] ?: '-') ?></td></tr>
<tr><td>NIPM</td><td>: <?= e($p['nipm']) ?></td><td>Status</td><td>: <?= e($p['status_kepegawaian'] ?: '-') ?> · masa kerja <?= (int)$p['masa_kerja'] ?> th</td></tr>
<tr><td>Kehadiran</td><td>: terlambat <?= (int)$p['jml_terlambat'] ?>x, alfa <?= (int)$p['jml_alfa'] ?> hari (hari kerja <?= (int)$p['hari_kerja'] ?>)</td><td>Rekening</td><td>: <?= e(trim(($p['nama_bank'] ?? '') . ' ' . ($p['no_rekening'] ?? '')) ?: '-') ?></td></tr></table>
<div class="cols" style="margin-top:10px">
 <div class="col"><h3>PENDAPATAN</h3><table>
 <?php foreach ($pend as $d): ?><tr><td><?= e($d['nama']) ?><?php if (!empty($d['keterangan'])): ?><div style="color:#777;font-size:10px"><?= e($d['keterangan']) ?></div><?php endif; ?></td><td class="r"><?= e(rupiah($d['nominal'], false)) ?></td></tr><?php endforeach; ?>
 <tr class="tot"><td>Total Pendapatan</td><td class="r"><?= e(rupiah($p['gaji_kotor'], false)) ?></td></tr></table></div>
 <div class="col"><h3>POTONGAN</h3><table>
 <?php foreach ($pot as $d): ?><tr><td><?= e($d['nama']) ?><?php if (!empty($d['keterangan'])): ?><div style="color:#777;font-size:10px"><?= e($d['keterangan']) ?></div><?php endif; ?></td><td class="r"><?= e(rupiah($d['nominal'], false)) ?></td></tr><?php endforeach; ?>
 <?php if (!$pot): ?><tr><td colspan="2" style="color:#777">Tidak ada potongan</td></tr><?php endif; ?>
 <tr class="tot"><td>Total Potongan</td><td class="r"><?= e(rupiah($p['total_potongan'], false)) ?></td></tr></table></div>
</div>
<div class="net"><span>GAJI BERSIH DITERIMA</span><span><?= e(rupiah($p['gaji_bersih'])) ?></span></div>
<?php if ($p['status'] === 'Dibayar' && $p['tgl_bayar']): ?><div class="sub" style="margin-top:4px">Dibayarkan pada <?= e(tgl_indo($p['tgl_bayar'])) ?>.</div><?php endif; ?>
<div class="ttd"><div>Penerima<div class="sp"></div><b><?= e($p['nama_guru']) ?></b></div>
 <div><?= e(setting('kota', '')) ?>, <?= e(tgl_indo($p['tgl_disetujui'] ? substr($p['tgl_disetujui'], 0, 10) : date('Y-m-d'))) ?><br>Kepala Sekolah<div class="sp"></div><b><?= e(setting('nama_kepsek', '') ?: '..............................') ?></b><?php if (setting('nipm_kepsek', '')): ?><br>NIPM <?= e(setting('nipm_kepsek')) ?><?php endif; ?></div></div>
<p style="color:#888;font-size:10px;margin-top:14px">Dokumen ini dihasilkan sistem<?= $p['id_penggajian'] ? ' dan merupakan snapshot data saat disetujui' : '' ?>. <?= $draft ? 'BELUM berlaku sebagai bukti pembayaran.' : '' ?></p>
</div></body></html>
<?php
}
