<?php
require_once __DIR__ . '/../../includes/ppdb.php';
require_once __DIR__ . '/../../includes/siakad.php';
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$id = (int)($_GET['id'] ?? 0);
$p = ppdb_get($id);
if (!$p) {
    set_flash_message('error', 'Pendaftar tidak ditemukan.');
    header('Location: pendaftar.php');
    exit;
}
$self = 'detail.php?id=' . $id;
$tab = array_key_exists($_GET['tab'] ?? '', PPDB_TAB) ? $_GET['tab'] : 'diri';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        header('Location: ' . $self);
        exit;
    }
    guard_post($self);
    $op = (string)($_POST['op'] ?? '');
    $uid = current_user_id();
    try {
        if ($op === 'status') {
            $s = (string)($_POST['status'] ?? '');
            if ($p['id_siswa'] && $s !== 'Diterima') {
                throw new RuntimeException('Pendaftar sudah dijadikan siswa; status tidak bisa diubah dari sini.');
            }
            if ($s === 'Diterima') {
                throw new RuntimeException('Gunakan tombol "Terima & Jadikan Siswa" agar data siswa terbentuk.');
            }
            if (!ppdb_ganti_status($id, $s, post_str('catatan', 500), $uid)) {
                throw new RuntimeException('Status tidak valid.');
            }
            audit_log('ppdb_status', 'ppdb_pendaftar', $id, $s);
            set_flash_message('success', 'Status diubah menjadi ' . $s . '.');
        } elseif ($op === 'terima') {
            $nis = post_str('nis', 20);
            $kls = (int)($_POST['id_kelas'] ?? 0) ?: null;
            $sid = ppdb_terima($id, $nis, $kls, $uid);
            if ($c = post_str('catatan', 500)) {
                db_exec('UPDATE ppdb_pendaftar SET catatan_admin = ? WHERE id = ?', [$c, $id]);
            }
            audit_log('ppdb_terima', 'ppdb_pendaftar', $id, "siswa #$sid NIS $nis");
            set_flash_message('success', $p['nama'] . ' diterima dan dibuat sebagai siswa (NIS ' . $nis . ').');
        } elseif ($op === 'dok') {
            $jenis = (string)($_POST['jenis'] ?? '');
            $s = (string)($_POST['dstatus'] ?? '');
            if (isset(PPDB_DOK[$jenis]) && in_array($s, ['Menunggu', 'Valid', 'Tidak valid'], true)) {
                db_exec('UPDATE ppdb_dokumen SET status = ?, catatan = ? WHERE id_pendaftar = ? AND jenis = ?', [$s, post_str('dcatatan', 255) ?: null, $id, $jenis]);
                audit_log('ppdb_dokumen', 'ppdb_pendaftar', $id, "$jenis $s");
                set_flash_message('success', 'Status dokumen diperbarui.');
            }
        } elseif ($op === 'reset') {
            $pw = ppdb_reset_password($id);
            audit_log('ppdb_reset_pw', 'ppdb_pendaftar', $id);
            set_flash_message('success', 'Password baru untuk ' . $p['no_daftar'] . ': ' . $pw . ' (catat & berikan kepada orang tua; tidak ditampilkan lagi).');
        } elseif ($op === 'hapus') {
            if ($p['id_siswa']) {
                throw new RuntimeException('Pendaftar sudah menjadi siswa; hapus data siswanya terlebih dahulu bila perlu.');
            }
            ppdb_hapus($id);
            audit_log('ppdb_hapus', 'ppdb_pendaftar', $id, $p['no_daftar']);
            set_flash_message('success', 'Pendaftar ' . $p['no_daftar'] . ' dihapus.');
            header('Location: pendaftar.php');
            exit;
        }
    } catch (Throwable $e) {
        set_flash_message('error', $e instanceof RuntimeException ? $e->getMessage() : 'Terjadi kesalahan: ' . $e->getMessage());
    }
    header('Location: ' . $self . '&tab=' . $tab);
    exit;
}

$kel = ppdb_kelengkapan($p);
$ta = ta_aktif();
$kelasOpt = opsi_kelas($ta['id_ta'] ?? null);

$baris = function (array $defs, array $src, bool $json = false): void {
    echo '<dl class="grid gap-x-6 gap-y-3 md:grid-cols-2">';
    foreach ($defs as $d) {
        $v = $json && ($d['s'] ?? 'c') === 'j' ? ($src['tb'][$d['k']] ?? '') : ($src[$d['k']] ?? '');
        if ($d['t'] === 'check') {
            $v = $v === '1' ? 'Ya' : '';
        } elseif (isset($d['o'][$v])) {
            $v = $d['o'][$v];
        } elseif ($d['t'] === 'date' && $v) {
            $v = tgl_indo($v);
        }
        echo '<div class="' . (($d['w'] ?? 1) === 2 ? 'md:col-span-2' : '') . '"><dt class="text-xs text-gray-500">' . e($d['l']) . '</dt><dd class="font-semibold">' . ($v !== '' && $v !== null ? e($v) : '<span class="font-normal text-gray-400">—</span>') . '</dd></div>';
    }
    echo '</dl>';
};

$aksi = ui_btn('Cetak Bukti', BASE_PATH . '/ppdb/cetak.php?id=' . $id, 'secondary', 'fa-print') . ' ' . ui_btn('Kembali', 'pendaftar.php', 'secondary', 'fa-arrow-left');
ui_begin($p['nama'], $p['no_daftar'] . ' · ' . ($p['program'] ?: '-') . ' · ' . ($p['gelombang'] ?: '-'), $aksi);
?>
<div class="grid gap-6 lg:grid-cols-3">
  <div class="lg:col-span-2">
    <div class="mb-4 flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5 shadow-[0_1px_0_#E9E5DB]">
      <?php foreach (PPDB_TAB as $k => $lb): ?><a href="?id=<?= $id ?>&tab=<?= $k ?>" class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-bold <?= $tab === $k ? 'bg-green-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>"><?= e($lb) ?></a><?php endforeach; ?>
    </div>
    <?php ui_card_open(PPDB_TAB[$tab]); ?>
    <?php if ($tab === 'diri'): $baris(ppdb_def_diri(), $p, true);
    elseif (in_array($tab, ['ayah', 'ibu', 'wali'], true)):
        $o = ppdb_ortu($id, ucfirst($tab));
        if (!$o): ?><p class="text-sm text-gray-500">Belum diisi oleh pendaftar.</p><?php else: $baris(ppdb_def_ortu(ucfirst($tab)), $o); endif;
    elseif ($tab === 'rapor'): $nl = ppdb_rapor($id); ?>
      <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="border-b text-left text-xs uppercase text-gray-500"><th class="py-2 pr-3">Mata Pelajaran</th><?php foreach (PPDB_SEM as $lb): ?><th class="px-2"><?= e($lb) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach (PPDB_MAPEL as $mp): ?><tr class="border-b border-gray-100"><td class="py-2 pr-3 font-semibold"><?= e($mp) ?></td><?php foreach (PPDB_SEM as $s => $_): ?><td class="px-2"><?= isset($nl[$mp][$s]) ? e(rtrim(rtrim($nl[$mp][$s], '0'), '.')) : '<span class="text-gray-300">—</span>' ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
      <p class="mt-3 text-sm">Rata-rata: <b><?= $p['rata_rapor'] !== null ? e(number_format((float)$p['rata_rapor'], 2, ',', '.')) : '-' ?></b></p>
    <?php else: $dok = ppdb_dokumen($id); ?>
      <div class="space-y-3">
      <?php foreach (PPDB_DOK as $k => [$nm, $wajib]): $d = $dok[$k] ?? null; ?>
        <div class="rounded-2xl border border-gray-200 p-4">
          <div class="flex flex-wrap items-center justify-between gap-2"><div class="font-bold"><?= e($nm) ?><?= $wajib ? ' <span class="text-red-500">*</span>' : '' ?></div>
            <?= $d ? ui_badge($d['status'], ['Valid' => 'green', 'Tidak valid' => 'red', 'Menunggu' => 'yellow'][$d['status']]) : ui_badge('Belum diunggah', 'gray') ?></div>
          <?php if ($d): ?>
            <div class="mt-1 text-sm"><a target="_blank" class="font-semibold text-green-700 hover:underline" href="<?= e(BASE_PATH . '/ppdb/berkas.php?id=' . $id . '&jenis=' . $k) ?>"><i class="fa-solid fa-paperclip mr-1"></i><?= e($d['asli']) ?></a> <span class="text-gray-500">· <?= e(number_format($d['ukuran'] / 1024, 0)) ?> KB · <?= e(substr($d['diunggah'], 0, 16)) ?></span></div>
            <?php if ($d['catatan']): ?><div class="mt-1 text-sm text-red-700">Catatan: <?= e($d['catatan']) ?></div><?php endif; ?>
            <?php if ($admin): ?>
            <form method="post" class="mt-3 flex flex-wrap items-center gap-2 text-sm"><?php csrf_input(); ?><input type="hidden" name="op" value="dok"><input type="hidden" name="jenis" value="<?= e($k) ?>">
              <select name="dstatus" class="<?= UI_INPUT_CLS ?> !w-auto"><?php foreach (['Menunggu', 'Valid', 'Tidak valid'] as $s): ?><option <?= $d['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
              <input name="dcatatan" value="<?= e($d['catatan']) ?>" placeholder="Catatan (bila tidak valid)" class="<?= UI_INPUT_CLS ?> !w-64"><?= ui_submit('Simpan', 'secondary') ?></form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?></div>
    <?php endif; ui_card_close(); ?>
  </div>

  <div>
    <?php ui_card_open('Status & keputusan'); ?>
      <div class="mb-3 flex items-center justify-between"><?= ppdb_status_badge($p['status']) ?><span class="text-sm text-gray-600">Kelengkapan <b><?= $kel['persen'] ?>%</b></span></div>
      <div class="mb-3 h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full bg-green-600" style="width:<?= $kel['persen'] ?>%"></div></div>
      <ul class="mb-4 space-y-1 text-xs"><?php foreach ($kel['bagian'] as $lb => $ok): ?><li class="<?= $ok ? 'text-gray-800' : 'text-gray-400' ?>"><i class="fa-solid <?= $ok ? 'fa-circle-check text-green-600' : 'fa-circle' ?> mr-1"></i><?= e($lb) ?></li><?php endforeach; ?></ul>
      <?php if ($p['diproses_pada']): ?><div class="mb-3 text-xs text-gray-500">Diproses <?= e(substr($p['diproses_pada'], 0, 16)) ?><?= $p['diproses_oleh'] ? ' oleh ' . e($p['diproses_oleh']) : '' ?></div><?php endif; ?>
      <?php if ($p['catatan_admin']): ?><div class="mb-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900"><?= nl2br(e($p['catatan_admin'])) ?></div><?php endif; ?>
      <?php if ($p['id_siswa']): ?>
        <div class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800"><i class="fa-solid fa-user-graduate mr-1"></i> Sudah menjadi siswa. <a class="font-bold underline" href="<?= e(BASE_URL . '/pages/siakad/siswa_detail.php?id=' . (int)$p['id_siswa']) ?>">Buka data siswa</a></div>
      <?php elseif ($admin): ?>
        <form method="post" class="space-y-3"><?php csrf_input(); ?><input type="hidden" name="op" value="status">
          <select name="status" class="<?= UI_INPUT_CLS ?>"><?php foreach (array_diff(PPDB_STATUS, ['Diterima']) as $s): ?><option <?= $p['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
          <textarea name="catatan" rows="2" placeholder="Catatan untuk pendaftar (opsional, tampil di portal)" class="<?= UI_INPUT_CLS ?>"><?= e($p['catatan_admin']) ?></textarea>
          <?= ui_submit('Simpan Status', 'primary', 'fa-floppy-disk') ?></form>
      <?php endif; ?>
    <?php ui_card_close(); ?>

    <?php if ($admin && !$p['id_siswa'] && $p['status'] !== 'Mundur'): ?>
    <?php ui_card_open('Terima & jadikan siswa'); ?>
      <p class="mb-3 text-xs text-gray-600">Membuat data siswa baru dari pendaftaran ini (biodata, orang tua, mutasi "Masuk") dan menempatkannya ke kelas tahun ajaran aktif.</p>
      <form method="post" class="space-y-3" onsubmit="return confirm('Terima <?= e(addslashes($p['nama'])) ?> sebagai siswa?')"><?php csrf_input(); ?><input type="hidden" name="op" value="terima">
        <?php ui_field('nis', 'NIS', ppdb_nis_berikutnya(), ['required' => true, 'maxlength' => 20, 'help' => 'Saran otomatis; boleh diubah.']); ?>
        <?php ui_field('id_kelas', 'Tempatkan ke kelas (TA ' . ($ta['nama'] ?? '-') . ')', '', ['type' => 'select', 'options' => $kelasOpt, 'blank' => '— nanti saja —']); ?>
        <textarea name="catatan" rows="2" placeholder="Catatan (opsional)" class="<?= UI_INPUT_CLS ?>"></textarea>
        <?= ui_submit('Terima & Jadikan Siswa', 'primary', 'fa-user-check') ?></form>
    <?php ui_card_close(); endif; ?>

    <?php if ($admin): ?>
    <?php ui_card_open('Lainnya'); ?>
      <div class="flex flex-wrap gap-4 text-sm"><?= ui_post_button($self, ['op' => 'reset'], 'Reset password pendaftar', 'warn', 'Buat password baru acak untuk pendaftar ini?', 'fa-key') ?>
      <?php if (!$p['id_siswa']): ?><?= ui_post_button($self, ['op' => 'hapus'], 'Hapus pendaftar', 'danger', 'Hapus permanen pendaftar beserta berkasnya?', 'fa-trash') ?><?php endif; ?></div>
      <div class="mt-3 text-xs text-gray-500">Mendaftar: <?= e(substr($p['dibuat'], 0, 16)) ?> · IP <?= e($p['ip']) ?></div>
    <?php ui_card_close(); endif; ?>
  </div>
</div>
<?php ui_end();
