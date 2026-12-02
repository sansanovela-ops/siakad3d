<?php
require_once __DIR__ . '/../includes/web_ui.php';

$st = web_statistik();
$sek = web_nama();
$tampil = (string)web_s('web_guru_direktori') === '1';
web_head('Guru & Staf', 'guru', 'Data guru dan tenaga pendidik ' . $sek);
web_judul_halaman('Guru & Tenaga Pendidik', 'Pendidik yang mendampingi peserta didik di ' . $sek . '.', 'fa-chalkboard-user');
?>
<main class="mx-auto max-w-6xl px-4 pt-12">
  <div class="grid gap-5 md:grid-cols-3">
    <div class="kartu p-6"><div class="text-xs font-bold uppercase tracking-wider text-green-600">Total guru & pendidik</div><div class="mt-2 font-serif text-7xl font-bold leading-none text-green-700"><?= (int)$st['guru'] ?></div><p class="mt-2 text-sm text-gray-600">berstatus aktif</p></div>
    <div class="kartu p-6"><div class="text-xs font-bold uppercase tracking-wider text-green-600">Komposisi</div><div class="mt-4 grid grid-cols-2 gap-4"><div><div class="font-serif text-4xl font-bold leading-none text-green-700"><?= (int)$st['guru_l'] ?></div><div class="mt-1 text-sm text-gray-600">Laki-laki</div></div><div><div class="font-serif text-4xl font-bold leading-none text-gold-500"><?= (int)$st['guru_p'] ?></div><div class="mt-1 text-sm text-gray-600">Perempuan</div></div></div><div class="mt-5 border-t border-gray-100 pt-4 text-sm text-gray-600"><i class="fa-solid fa-book mr-2 text-green-600"></i><b><?= (int)$st['mapel'] ?></b> mata pelajaran</div></div>
    <div class="kartu p-6"><div class="text-xs font-bold uppercase tracking-wider text-green-600">Berdasarkan jabatan</div><ul class="mt-3 space-y-2 text-sm"><?php foreach (array_slice($st['guru_jabatan'], 0, 6, true) as $j => $n): ?><li class="flex justify-between gap-3"><span class="truncate text-gray-700"><?= e($j) ?></span><span class="font-extrabold text-green-700"><?= (int)$n ?></span></li><?php endforeach; ?><?php if (!$st['guru_jabatan']): ?><li class="text-gray-500">Belum ada data.</li><?php endif; ?></ul></div>
  </div>

  <?php if ($tampil && $st['guru_list']): ?>
  <section class="mt-10">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3"><h2 class="font-serif text-2xl font-bold">Direktori guru</h2><input type="search" id="cari-guru" placeholder="Cari nama, jabatan, atau mata pelajaran…" class="inp max-w-xs"></div>
    <div id="daftar-guru" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($st['guru_list'] as $g): $ini = strtoupper(mb_substr(trim(preg_replace('/^(Drs?\.|Dra\.|H\.|Hj\.)\s*/i', '', $g['nama_guru'])), 0, 1)); $p = strtoupper(substr((string)$g['jenis_kelamin'], 0, 1)) === 'P'; ?>
        <div class="kartu flex items-center gap-4 p-5" data-cari="<?= e(mb_strtolower($g['nama_guru'] . ' ' . $g['jabatan'] . ' ' . $g['mapel'])) ?>">
          <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full font-serif text-xl font-bold <?= $p ? 'bg-gold-400/25 text-gold-500' : 'bg-green-100 text-green-700' ?>"><?= e($ini) ?></span>
          <div class="min-w-0"><div class="font-bold leading-snug"><?= e($g['nama_guru']) ?></div><div class="text-xs font-semibold text-green-600"><?= e($g['jabatan']) ?></div><?php if ($g['mapel'] !== ''): ?><div class="mt-0.5 text-xs text-gray-500"><?= e($g['mapel']) ?></div><?php endif; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <p id="guru-kosong" class="hidden py-10 text-center text-gray-500">Tidak ada guru yang cocok.</p>
  </section>
  <script>
  (function(){var q=document.getElementById('cari-guru'),k=document.querySelectorAll('#daftar-guru [data-cari]'),e=document.getElementById('guru-kosong');
  q.addEventListener('input',function(){var v=q.value.trim().toLowerCase(),n=0;k.forEach(function(c){var ok=c.getAttribute('data-cari').indexOf(v)>-1;c.style.display=ok?'':'none';if(ok)n++});e.classList.toggle('hidden',n>0)});})();
  </script>
  <?php endif; ?>
  <p class="mt-6 text-center text-xs text-gray-500"><i class="fa-solid fa-rotate mr-1"></i>Data diambil dari sistem kepegawaian sekolah. Hanya nama, jabatan, dan mata pelajaran yang ditampilkan.</p>
</main>
<?php web_foot();
