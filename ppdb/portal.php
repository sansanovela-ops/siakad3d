<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ppdb_ui.php';

$p = ppdb_wajib_login();
$id = (int)$p['id'];
$tab = array_key_exists($_GET['tab'] ?? '', PPDB_TAB) ? $_GET['tab'] : 'diri';
$kunci = ppdb_terkunci($p);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tabPost = array_key_exists($_POST['tab'] ?? '', PPDB_TAB) ? $_POST['tab'] : 'diri';
    $back = 'portal.php?tab=' . $tabPost;
    if (!validate_csrf_token()) {
        header('Location: ' . $back);
        exit;
    }
    if ($kunci) {
        set_flash_message('error', 'Data sudah dikunci karena pendaftaran berstatus ' . $p['status'] . '.');
        header('Location: ' . $back);
        exit;
    }
    try {
        switch ($tabPost) {
            case 'diri':
                ppdb_simpan_diri($id, $_POST);
                break;
            case 'ayah':
                ppdb_simpan_ortu($id, 'Ayah', $_POST);
                break;
            case 'ibu':
                ppdb_simpan_ortu($id, 'Ibu', $_POST);
                break;
            case 'wali':
                ppdb_simpan_ortu($id, 'Wali', $_POST);
                break;
            case 'rapor':
                ppdb_simpan_rapor($id, $_POST);
                break;
            case 'dokumen':
                $jenis = (string)($_POST['jenis'] ?? '');
                if (($m = ppdb_unggah($id, $jenis)) !== null) {
                    set_flash_message('error', $m);
                    header('Location: ' . $back);
                    exit;
                }
                set_flash_message('success', 'Dokumen "' . PPDB_DOK[$jenis][0] . '" berhasil diunggah.');
                header('Location: ' . $back);
                exit;
        }
        set_flash_message('success', 'Data ' . PPDB_TAB[$tabPost] . ' berhasil disimpan.');
    } catch (Throwable $ex) {
        set_flash_message('error', $ex instanceof RuntimeException ? $ex->getMessage() : 'Gagal menyimpan data. Periksa isian Anda.');
    }
    header('Location: ' . $back);
    exit;
}

$kel = ppdb_kelengkapan($p);
$umum = (int)setting('ppdb_pengumuman', '0') === 1;
ppdb_head('Portal Pendaftar');
?>
<main class="mx-auto max-w-6xl px-4 py-8">
  <?php display_flash_message(); ?>
  <div class="grid gap-6 lg:grid-cols-3">
    <!-- Ringkasan -->
    <aside class="space-y-4 lg:col-span-1">
      <div class="overflow-hidden rounded-3xl bg-white shadow-[0_1px_0_#E9E5DB]">
        <div class="relative bg-green-800 p-5 text-white"><div class="ppdb-pola absolute inset-0"></div>
          <div class="relative"><div class="text-xs font-bold uppercase tracking-wider text-gold-400">No. Pendaftaran</div>
            <div class="mt-1 font-serif text-2xl font-bold"><?= e($p['no_daftar']) ?></div>
            <div class="mt-3"><?= $umum || !in_array($p['status'], ['Diterima', 'Cadangan', 'Ditolak'], true) ? ppdb_status_badge($p['status']) : ppdb_status_badge('Terverifikasi') ?></div></div></div>
        <dl class="space-y-2.5 p-5 text-sm">
          <div><dt class="text-xs text-gray-500">Nama</dt><dd class="font-bold"><?= e($p['nama']) ?></dd></div>
          <div class="grid grid-cols-2 gap-2"><div><dt class="text-xs text-gray-500">NISN</dt><dd class="font-semibold"><?= e($p['nisn'] ?: '-') ?></dd></div><div><dt class="text-xs text-gray-500">Jenis kelamin</dt><dd class="font-semibold"><?= $p['jk'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></dd></div></div>
          <div><dt class="text-xs text-gray-500">Tempat, tanggal lahir</dt><dd class="font-semibold"><?= e(trim(($p['tempat_lahir'] ?: '-') . ', ' . ($p['tgl_lahir'] ? tgl_indo($p['tgl_lahir']) : '-'))) ?></dd></div>
          <div><dt class="text-xs text-gray-500">Asal sekolah</dt><dd class="font-semibold"><?= e($p['asal_sekolah'] ?: '-') ?></dd></div>
          <div class="grid grid-cols-2 gap-2"><div><dt class="text-xs text-gray-500">Program</dt><dd class="font-semibold"><?= e($p['program'] ?: '-') ?></dd></div><div><dt class="text-xs text-gray-500">Jalur</dt><dd class="font-semibold"><?= e($p['jalur'] ?: '-') ?></dd></div></div>
          <div><dt class="text-xs text-gray-500">Gelombang</dt><dd class="font-semibold"><?= e($p['gelombang'] ?: '-') ?></dd></div>
        </dl>
      </div>
      <div class="rounded-3xl bg-white p-5 shadow-[0_1px_0_#E9E5DB]">
        <div class="flex items-center justify-between"><span class="text-sm font-bold">Kelengkapan data</span><span class="font-serif text-xl font-bold text-green-600"><?= $kel['persen'] ?>%</span></div>
        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-green-600" style="width:<?= $kel['persen'] ?>%"></div></div>
        <ul class="mt-4 space-y-1.5 text-sm">
          <?php foreach ($kel['bagian'] as $lb => $ok): ?><li class="flex items-center gap-2 <?= $ok ? 'text-gray-800' : 'text-gray-500' ?>"><i class="fa-solid <?= $ok ? 'fa-circle-check text-green-600' : 'fa-circle text-gray-300' ?>"></i> <?= e($lb) ?></li><?php endforeach; ?>
        </ul>
        <div class="mt-4 flex flex-wrap gap-2 text-sm font-bold">
          <a href="cetak.php" target="_blank" class="rounded-full border-2 border-green-600 px-4 py-1.5 text-green-700 hover:bg-green-50"><i class="fa-solid fa-print mr-1"></i> Cetak Bukti</a>
          <a href="keluar.php" class="rounded-full px-4 py-1.5 text-gray-600 hover:bg-gray-100"><i class="fa-solid fa-right-from-bracket mr-1"></i> Keluar</a>
        </div>
      </div>
      <?php if ($p['catatan_admin'] && ($umum || !in_array($p['status'], ['Diterima', 'Cadangan', 'Ditolak'], true))): ?>
        <div class="rounded-3xl bg-amber-50 p-5 text-sm text-amber-900"><div class="mb-1 font-bold"><i class="fa-solid fa-message mr-1"></i> Catatan panitia</div><?= nl2br(e($p['catatan_admin'])) ?></div>
      <?php endif; ?>
      <?php if ($umum && $p['status'] === 'Diterima'): ?>
        <div class="rounded-3xl bg-emerald-50 p-5 text-sm text-emerald-900"><div class="mb-1 font-bold"><i class="fa-solid fa-champagne-glasses mr-1"></i> Selamat, Anda diterima!</div>Silakan hubungi panitia untuk informasi daftar ulang<?= setting('ppdb_wa') ? ' (WA ' . e(setting('ppdb_wa')) . ')' : '' ?>.</div>
      <?php endif; ?>
    </aside>

    <!-- Tab -->
    <section class="lg:col-span-2">
      <div class="mb-4 flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5 shadow-[0_1px_0_#E9E5DB]">
        <?php foreach (PPDB_TAB as $k => $lb): ?>
          <a href="?tab=<?= $k ?>" class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-bold <?= $tab === $k ? 'bg-green-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>"><?= e($lb) ?></a>
        <?php endforeach; ?>
      </div>
      <?php if ($kunci): ?><div class="mb-4 rounded-2xl bg-gray-100 p-3 text-sm text-gray-700"><i class="fa-solid fa-lock mr-2"></i> Data terkunci karena pendaftaran sudah diputuskan. Hubungi panitia bila perlu perubahan.</div><?php endif; ?>
      <div class="rounded-3xl bg-white p-6 shadow-[0_1px_0_#E9E5DB]">
      <?php
      if ($tab === 'diri' || $tab === 'ayah' || $tab === 'ibu' || $tab === 'wali') {
          $jenis = ['ayah' => 'Ayah', 'ibu' => 'Ibu', 'wali' => 'Wali'][$tab] ?? null;
          $defs = $jenis ? ppdb_def_ortu($jenis) : ppdb_def_diri();
          $row = $jenis ? ppdb_ortu($id, $jenis) : $p;
          echo '<h2 class="font-serif text-2xl font-bold">' . e(PPDB_TAB[$tab]) . '</h2>';
          if ($tab === 'wali') {
              echo '<p class="mt-1 text-sm text-gray-600">Isi bila calon siswa tinggal/diasuh oleh wali. Pilih "Sama dengan Ayah/Ibu" untuk menyalin datanya.</p>';
          }
          echo '<form method="post" class="mt-5 grid gap-4 md:grid-cols-2">';
          csrf_input();
          echo '<input type="hidden" name="tab" value="' . e($tab) . '">';
          foreach ($defs as $d) {
              $val = $jenis ? ($row[$d['k']] ?? '') : (($d['s'] ?? 'c') === 'j' ? ($p['tb'][$d['k']] ?? '') : ($p[$d['k']] ?? ''));
              ppdb_input($d, $val, $kunci);
          }
          if (!$kunci) {
              echo '<div class="md:col-span-2 mt-2"><button class="rounded-full bg-green-600 px-6 py-3 font-extrabold text-white hover:bg-green-700"><i class="fa-solid fa-floppy-disk mr-2"></i> Simpan ' . e(PPDB_TAB[$tab]) . '</button></div>';
          }
          echo '</form>';
      } elseif ($tab === 'rapor') {
          $nilai = ppdb_rapor($id);
          echo '<h2 class="font-serif text-2xl font-bold">Data Rapor</h2><p class="mt-1 text-sm text-gray-600">Isi nilai rapor (0–100) dari sekolah asal. Kosongkan bila belum ada. Dipakai sebagai bahan seleksi.</p>';
          echo '<form method="post" class="mt-5">';
          csrf_input();
          echo '<input type="hidden" name="tab" value="rapor"><div class="overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="border-b text-left text-xs uppercase text-gray-500"><th class="py-2 pr-3">Mata Pelajaran</th>';
          foreach (PPDB_SEM as $lb) {
              echo '<th class="px-2 py-2">' . e($lb) . '</th>';
          }
          echo '</tr></thead><tbody>';
          foreach (PPDB_MAPEL as $mi => $mp) {
              echo '<tr class="border-b border-gray-100"><td class="py-2 pr-3 font-semibold">' . e($mp) . '</td>';
              foreach (PPDB_SEM as $s => $_) {
                  echo '<td class="px-2 py-1.5"><input name="nilai[' . $mi . '][' . $s . ']" value="' . e($nilai[$mp][$s] ?? '') . '" inputmode="decimal" class="inp w-24"' . ($kunci ? ' disabled' : '') . '></td>';
              }
              echo '</tr>';
          }
          echo '</tbody></table></div>';
          echo '<p class="mt-3 text-sm text-gray-600">Rata-rata saat ini: <b>' . ($p['rata_rapor'] !== null ? e(number_format((float)$p['rata_rapor'], 2, ',', '.')) : '-') . '</b></p>';
          if (!$kunci) {
              echo '<button class="mt-4 rounded-full bg-green-600 px-6 py-3 font-extrabold text-white hover:bg-green-700"><i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Data Rapor</button>';
          }
          echo '</form>';
      } else {
          $dok = ppdb_dokumen($id);
          echo '<h2 class="font-serif text-2xl font-bold">Data Dokumen</h2><p class="mt-1 text-sm text-gray-600">Unggah PDF/JPG/PNG maksimal 3 MB per berkas. Berkas bertanda <span class="text-red-500">*</span> wajib.</p><div class="mt-5 space-y-3">';
          foreach (PPDB_DOK as $k => [$nm, $wajib]) {
              $d = $dok[$k] ?? null;
              $warna = !$d ? 'bg-gray-100 text-gray-600' : ($d['status'] === 'Valid' ? 'bg-emerald-100 text-emerald-800' : ($d['status'] === 'Tidak valid' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800'));
              echo '<div class="rounded-2xl border border-gray-200 p-4"><div class="flex flex-wrap items-center justify-between gap-2"><div class="font-bold">' . e($nm) . ($wajib ? ' <span class="text-red-500">*</span>' : '') . '</div><span class="rounded-full px-2.5 py-0.5 text-xs font-bold ' . $warna . '">' . ($d ? e($d['status']) : 'Belum diunggah') . '</span></div>';
              if ($d) {
                  echo '<div class="mt-1 text-sm text-gray-600"><a class="font-semibold text-green-700 hover:underline" target="_blank" href="berkas.php?jenis=' . e($k) . '"><i class="fa-solid fa-paperclip mr-1"></i>' . e($d['asli']) . '</a> · ' . e(number_format($d['ukuran'] / 1024, 0)) . ' KB</div>';
                  if ($d['status'] === 'Tidak valid' && $d['catatan']) {
                      echo '<div class="mt-1 text-sm text-red-700">Catatan: ' . e($d['catatan']) . '</div>';
                  }
              }
              if (!$kunci && (!$d || $d['status'] !== 'Valid')) {
                  echo '<form method="post" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">';
                  csrf_input();
                  echo '<input type="hidden" name="tab" value="dokumen"><input type="hidden" name="jenis" value="' . e($k) . '"><input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" required class="text-sm file:mr-3 file:rounded-full file:border-0 file:bg-green-100 file:px-4 file:py-2 file:font-bold file:text-green-700"><button class="rounded-full bg-green-600 px-4 py-2 text-sm font-bold text-white hover:bg-green-700">' . ($d ? 'Ganti' : 'Unggah') . '</button></form>';
              }
              echo '</div>';
          }
          echo '</div>';
      }
      ?>
      </div>
    </section>
  </div>
</main>
<?php ppdb_foot();
