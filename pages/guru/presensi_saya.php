<?php
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['guru']);
$self = 'presensi_saya.php';
$idg = current_guru_id();
if (!$idg) {
    set_flash_message('error', 'Akun Anda belum terhubung dengan data guru. Hubungi admin.');
    redirectToDashboard();
}
$today = date('Y-m-d');

$ex = db_one('SELECT * FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$idg, $today]);
$bln = str_pad((string)clamp_int($_GET['bulan'] ?? date('n'), 1, 12, (int)date('n')), 2, '0', STR_PAD_LEFT);
$thn = clamp_int($_GET['tahun'] ?? date('Y'), 2000, 2100, (int)date('Y'));
$from = "$thn-$bln-01";
$to = date('Y-m-t', strtotime($from));
$riwayat = db_all('SELECT * FROM presensi_guru WHERE id_guru = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal DESC', [$idg, $from, $to]);
$hitung = array_count_values(array_column($riwayat, 'status'));
$telat = count(array_filter($riwayat, fn($r) => $r['status'] === 'Hadir' && $r['menit_terlambat'] > 0));
$jmlWajah = face_jumlah_template($idg);
$lokasiSet = is_numeric(setting('geofence_lat')) && is_numeric(setting('geofence_lng'));

ui_begin('Presensi Saya', tgl_indo($today, true) . ' · jam masuk ' . setting('jam_masuk', '07:00') . ' (toleransi ' . (int)setting('toleransi_menit', 0) . ' menit)');
ui_card_open('Presensi Hari Ini');
if (!is_hari_kerja($today)) {
    echo '<p class="text-sm text-gray-600">Hari ini bukan hari kerja.</p>';
} elseif ($ex && $ex['status'] !== 'Hadir') {
    echo '<p class="text-sm">Hari ini tercatat: ' . ui_status_badge($ex['status']) . ' ' . e($ex['keterangan'] ?? '') . '</p>';
} else {
    echo '<div class="mb-3 text-sm text-gray-700">Masuk: <b>' . e($ex && $ex['jam_masuk'] ? substr($ex['jam_masuk'], 0, 5) : '—') . '</b>'
        . ($ex && $ex['menit_terlambat'] > 0 ? ' ' . ui_badge('terlambat ' . $ex['menit_terlambat'] . ' menit', 'orange') : '')
        . ' · Pulang: <b>' . e($ex && $ex['jam_pulang'] ? substr($ex['jam_pulang'], 0, 5) : '—') . '</b></div>';
    if (setting('presensi_mandiri', '1') !== '1') {
        echo '<p class="text-sm text-gray-600">Presensi mandiri dinonaktifkan; presensi dicatat oleh admin.</p>';
    } elseif (!$lokasiSet) {
        echo '<p class="text-sm text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Titik lokasi sekolah belum diatur admin, sehingga presensi belum dapat dilakukan.</p>';
    } elseif ($jmlWajah === 0) {
        echo '<p class="text-sm text-amber-700"><i class="fa-solid fa-face-smile mr-1"></i>Wajah Anda belum didaftarkan. ' . ui_btn('Daftarkan wajah sekarang', 'wajah_saya.php', 'primary', 'fa-camera') . '</p>';
    } elseif ($ex && $ex['jam_masuk'] && $ex['jam_pulang']) {
        echo ui_badge('Presensi hari ini lengkap', 'green');
    } else {
        $op = (!$ex || !$ex['jam_masuk']) ? 'masuk' : 'pulang';
        $nonce = presensi_nonce_buat();
        echo '<div id="aksiMulai"><button type="button" id="btnMulai" class="inline-flex min-h-[48px] items-center rounded-full px-6 py-3 text-sm font-bold text-white '
            . ($op === 'masuk' ? 'bg-green-600 hover:bg-green-700' : 'bg-[#5C2208] hover:bg-[#451906]') . '"><i class="fa-solid ' . ($op === 'masuk' ? 'fa-right-to-bracket' : 'fa-right-from-bracket') . ' mr-2"></i>'
            . ($op === 'masuk' ? 'Presensi Masuk' : 'Presensi Pulang') . ' dengan Wajah</button>'
            . '<p class="mt-2 text-xs text-gray-500">Anda akan diminta mengizinkan <b>kamera</b> dan <b>lokasi</b>. Presensi hanya berhasil bila Anda berada di area sekolah (radius ' . (int)setting('geofence_radius', 150) . ' m) dan wajah cocok.</p></div>';
        echo wajah_panel_html($op === 'masuk' ? 'Verifikasi & Presensi Masuk' : 'Verifikasi & Presensi Pulang');
        echo wajah_scripts();
        echo '<script>(function(){var W=window.Wajah,$=W.el,op=' . json_encode($op) . ',nonce=' . json_encode($nonce) . ',csrf=' . json_encode(csrf_token()) . ',url=' . json_encode(BASE_PATH . '/api/presensi_wajah.php') . ';'
            . 'var vid=$("vid"),st=$("statusWajah"),box=$("kameraBox"),mulai=$("aksiMulai"),kirim=$("btnKirim");'
            . 'function say(t,err){st.textContent=t;st.className="mt-2 text-sm "+(err?"text-red-600":"text-gray-700");}'
            . 'function tutup(){W.matikanKamera(vid);box.classList.add("hidden");mulai.classList.remove("hidden");}'
            . '$("btnMulai").addEventListener("click",async function(){mulai.classList.add("hidden");box.classList.remove("hidden");kirim.disabled=true;'
            . 'try{say("Menyiapkan kamera…");await W.nyalakanKamera(vid);await W.muatModel(say);say("Hadapkan wajah ke kamera lalu tekan tombol.");kirim.disabled=false;}'
            . 'catch(e){say(e.name==="NotAllowedError"?"Izin kamera ditolak. Izinkan kamera pada browser lalu coba lagi.":(e.message||"Kamera tidak dapat dibuka."),true);W.matikanKamera(vid);}});'
            . '$("btnBatal").addEventListener("click",tutup);'
            . 'kirim.addEventListener("click",async function(){kirim.disabled=true;try{'
            . 'say("Membaca lokasi…");var g=await W.lokasi();say("Memeriksa wajah…");var r=await W.ambil(vid);if(typeof r==="string"){say(r,true);kirim.disabled=false;return;}'
            . 'say("Mengirim…");var j=await W.kirim(url,{op:op,nonce:nonce,descriptor:r.descriptor,foto:r.foto,lat:g.lat,lng:g.lng,akurasi:g.akurasi},csrf);'
            . 'if(j.ok){say(j.pesan);W.matikanKamera(vid);setTimeout(function(){if(j.lanjut){location.href=j.lanjut;}else{location.reload();}},700);}else{say(j.error||"Gagal.",true);kirim.disabled=false;if(j.muat_ulang){setTimeout(function(){location.reload();},1800);}}'
            . '}catch(e){say(e.message||"Terjadi kesalahan.",true);kirim.disabled=false;}});'
            . '})();</script>';
    }
}
ui_card_close();

echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('bulan', 'Bulan', $bln, ['type' => 'select', 'required' => true, 'options' => opsi_bulan()]);
ui_field('tahun', 'Tahun', $thn, ['type' => 'select', 'required' => true, 'options' => opsi_tahun()]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';
echo '<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">';
foreach (['Hadir', 'Izin', 'Sakit', 'Cuti', 'Dinas', 'Alfa'] as $s) {
    echo ui_stat($s, $hitung[$s] ?? 0, 'fa-user', ['Hadir' => 'green', 'Alfa' => 'red', 'Sakit' => 'orange', 'Izin' => 'yellow', 'Cuti' => 'purple', 'Dinas' => 'blue'][$s]);
}
echo ui_stat('Terlambat', $telat, 'fa-clock', 'orange') . '</div>';
ui_card_open('Riwayat ' . bulan_nama($bln) . ' ' . $thn);
ui_table_open(['Tanggal', 'Status', 'Masuk', 'Pulang', 'Terlambat', 'Jarak', 'Keterangan']);
foreach ($riwayat as $r) {
    echo '<tr><td class="px-3 py-2">' . e(tgl_indo($r['tanggal'], true)) . '</td><td class="px-3 py-2">' . ui_status_badge($r['status']) . '</td><td class="px-3 py-2">' . e($r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) : '-') . '</td><td class="px-3 py-2">' . e($r['jam_pulang'] ? substr($r['jam_pulang'], 0, 5) : '-')
        . '</td><td class="px-3 py-2">' . ($r['menit_terlambat'] > 0 ? e($r['menit_terlambat'] . ' mnt') : '') . '</td><td class="px-3 py-2">' . ($r['jarak_m'] !== null ? e($r['jarak_m'] . ' m') : '') . '</td><td class="px-3 py-2">' . e($r['keterangan']) . '</td></tr>';
}
ui_table_close(7, !$riwayat, 'Belum ada presensi pada bulan ini.');
ui_card_close();
ui_end();
