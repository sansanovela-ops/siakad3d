<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/checkin.php';
requireRole(['admin', 'kepala_sekolah']);

$data = monitor_kelas_data();
$ver = @filemtime(__DIR__ . '/../../assets/js/kampus3d.js') ?: 1;

ui_begin('Monitoring Kelas', 'Pantau kegiatan belajar mengajar per jam pelajaran secara langsung dalam tampilan 3D.');
if (!checkin_aktif()) {
    echo '<div class="mb-4 rounded-2xl bg-[#FDE9DC] p-4 text-sm text-[#7A3412]"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Check-in kelas sedang dinonaktifkan di Pengaturan, sehingga semua kelas tampil "Belum check-in".</div>';
}
$btn = 'inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-full bg-white/95 px-3 py-2 text-sm sm:px-4 font-bold text-green-800 shadow-sm ring-1 ring-black/5 backdrop-blur hover:bg-white';
$stat = fn(string $k, string $lbl, string $cls = '') => '<div class="min-w-0 text-center"><div data-stat="' . $k . '" class="text-2xl font-extrabold leading-none ' . $cls . '">0</div><div class="mt-1 text-[11px] font-bold uppercase tracking-wide text-gray-600">' . $lbl . '</div></div>';
?>
<div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_400px]">
    <section class="min-w-0">
        <div class="relative overflow-hidden rounded-3xl bg-[#DCEBEF] shadow-[0_1px_0_#E9E5DB]">
            <div id="k3dKanvas" class="h-[420px] w-full sm:h-[560px] lg:h-[640px]"></div>
            <div id="k3dTanpaGl" class="absolute inset-0 hidden items-center justify-center p-6 text-center text-sm text-gray-700">
                <div><i class="fa-solid fa-cube mb-2 text-3xl text-green-700"></i><p class="font-bold">Tampilan 3D tidak dapat dibuka di perangkat ini.</p><p class="mt-1">Perangkat/peramban tidak mendukung WebGL. Daftar kelas di samping tetap berfungsi.</p></div>
            </div>
            <div class="pointer-events-none absolute left-3 top-3 max-w-[60%] rounded-2xl bg-white/95 px-4 py-3 shadow-sm ring-1 ring-black/5 backdrop-blur sm:left-4 sm:top-4">
                <div id="jam" class="text-2xl font-extrabold tabular-nums leading-none text-gray-900 sm:text-3xl">--:--:--</div>
                <div id="tgl" class="mt-1 text-xs font-semibold text-gray-600"></div>
                <div id="jpInfo" class="mt-2 inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-[11px] font-bold text-green-800">Memuat…</div>
            </div>
            <div class="absolute right-3 top-3 flex flex-col items-end gap-2 sm:max-w-[55%] sm:flex-row sm:flex-wrap sm:justify-end sm:right-4 sm:top-4">
                <button type="button" id="btnAtap" class="<?= $btn ?>" aria-pressed="false" aria-label="Buka atap" title="Buka atap"><i class="fa-solid fa-house-chimney-window sm:mr-2"></i><span class="hidden sm:inline">Buka atap</span></button>
                <button type="button" id="btnTur" class="<?= $btn ?>" aria-pressed="false" aria-label="Tur otomatis" title="Tur otomatis"><i class="fa-solid fa-route sm:mr-2"></i><span class="hidden sm:inline">Tur otomatis</span></button>
                <button type="button" id="btnReset" class="<?= $btn ?>" aria-label="Reset kamera" title="Reset kamera"><i class="fa-solid fa-arrows-to-dot sm:mr-2"></i><span class="hidden sm:inline">Reset kamera</span></button>
            </div>
            <div class="pointer-events-none absolute bottom-4 left-4 hidden rounded-2xl bg-white/95 px-5 py-4 shadow-sm ring-1 ring-black/5 backdrop-blur md:block">
                <div id="statJudul" class="mb-3 text-[11px] font-extrabold uppercase tracking-wide text-gray-700">Statistik JP berlangsung</div>
                <div class="grid grid-cols-5 gap-5">
                    <?= $stat('kelas', 'Kelas') . $stat('checkin', 'Check-in', 'text-green-700') . $stat('belum', 'Belum', 'text-[#C2561B]') . $stat('pengganti', 'Guru pengganti', 'text-[#5C2208]') . $stat('siswa', 'Siswa hadir', 'text-green-700') ?>
                </div>
            </div>
        </div>
        <div class="mt-3 grid grid-cols-5 gap-2 rounded-3xl bg-white p-4 shadow-[0_1px_0_#E9E5DB] md:hidden">
            <?= $stat('kelas', 'Kelas') . $stat('checkin', 'Check-in', 'text-green-700') . $stat('belum', 'Belum', 'text-[#C2561B]') . $stat('pengganti', 'Pengganti', 'text-[#5C2208]') . $stat('siswa', 'Siswa', 'text-green-700') ?>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold text-gray-700"><span><i class="fa-solid fa-circle mr-1 text-[#1E8A7F]"></i>Mengajar</span><span><i class="fa-solid fa-circle mr-1 text-[#E0894A]"></i>Belum check-in</span><span><i class="fa-solid fa-circle mr-1 text-[#B9B4A6]"></i>Tanpa jadwal</span><span><i class="fa-solid fa-circle mr-1 text-[#E07A3F]"></i>Guru pengganti (avatar oranye)</span></div>
        <p class="mt-2 text-xs text-gray-500">Blok kelas dibuat otomatis dari data kelas. Tampilan ini bukan denah asli sekolah. Siswa berseragam putih-merah muncul di bangku bila sudah presensi hari ini (maksimal 20 per kelas). Guru hanya tampak di kelas selama jam pelajarannya berlangsung; saat istirahat guru kembali ke Ruang Guru dan siswa keluar ke halaman, dan setelah jam pelajaran habis kelas dikosongkan. Ketuk sebuah kelas di 3D untuk menyorotinya; seret untuk memutar, cubit/gulir untuk zoom.</p>
    </section>

    <aside class="min-w-0">
        <div class="rounded-3xl bg-white p-4 shadow-[0_1px_0_#E9E5DB] sm:p-5">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold text-gray-900">Monitoring Kelas</h2>
                <span id="jmlKelas" class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-bold text-gray-700">0 kelas</span>
            </div>
            <div class="mb-3 flex gap-2">
                <label class="relative min-w-0 flex-1"><span class="sr-only">Cari kelas, mapel, atau guru</span>
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                    <input id="cari" type="search" placeholder="Cari kelas, mapel, guru…" class="w-full rounded-full border border-gray-200 bg-gray-50 py-2.5 pl-9 pr-3 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-200">
                </label>
                <label><span class="sr-only">Filter status</span>
                    <select id="saring" class="rounded-full border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-200">
                        <option value="semua">Semua</option><option value="mengajar">Mengajar</option><option value="belum">Belum check-in</option><option value="pengganti">Guru pengganti</option><option value="kosong">Tanpa jadwal</option><option value="istirahat">Istirahat</option><option value="selesai">Selesai / pulang</option>
                    </select>
                </label>
            </div>
            <div id="daftar" class="space-y-3" aria-live="polite"></div>
            <div id="pager" class="mt-4 flex items-center justify-between text-sm"></div>
        </div>
    </aside>
</div>

<div id="lightbox" class="fixed inset-0 z-[80] hidden items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-label="Foto check-in kelas">
    <figure class="max-h-full max-w-3xl overflow-hidden rounded-3xl bg-white shadow-2xl">
        <img id="lbFoto" alt="Foto check-in kelas" class="max-h-[75vh] w-full object-contain bg-black">
        <figcaption class="flex items-center justify-between gap-3 p-4 text-sm"><span id="lbCap" class="font-semibold text-gray-800"></span><button type="button" id="lbTutup" class="rounded-full bg-green-600 px-4 py-2 text-sm font-bold text-white hover:bg-green-700">Tutup</button></figcaption>
    </figure>
</div>

<script src="<?= e(BASE_PATH) ?>/assets/js/kampus3d.js?v=<?= (int)$ver ?>"></script>
<script src="<?= e(BASE_PATH) ?>/assets/js/monitoring_kelas.js?v=<?= (int)(@filemtime(__DIR__ . '/../../assets/js/monitoring_kelas.js') ?: 1) ?>"></script>
<script>
window.MonitorKelas.mulai({
    api: <?= json_encode(BASE_PATH . '/api/monitor_kelas.php') ?>,
    data: <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
});
</script>
<?php ui_end(); ?>
