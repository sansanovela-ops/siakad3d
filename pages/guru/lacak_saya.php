<?php
define('LACAK_HALAMAN_UTAMA', true);
require_once __DIR__ . '/../../includes/lacak_view.php';
requireRole(['guru']);
$idg = current_guru_id();
if (!$idg) {
    set_flash_message('error', 'Akun Anda belum terhubung dengan data guru. Hubungi admin.');
    redirectToDashboard();
}
$tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal'] ?? '') ? $_GET['tanggal'] : date('Y-m-d');
if ($tgl > date('Y-m-d')) {
    $tgl = date('Y-m-d');
}
$lay = lacak_layak($idg);
$cfg = lacak_cfg();
$sch = lacak_sekolah();
[$kbmA, $kbmB] = lacak_jendela_kbm(date('Y-m-d'));
$otomatis = isset($_GET['auto']) && $lay['ok'];

ui_begin('Pelacakan Lokasi KBM', 'Lokasi Anda direkam selama jam KBM setelah presensi masuk.');
echo lacak_leaflet_assets();

ui_card_open('Status Pelacakan Hari Ini');
if (!lacak_aktif()) {
    echo '<p class="text-sm text-gray-600">Fitur pelacakan dinonaktifkan oleh admin.</p>';
} elseif (!$lay['ok']) {
    echo '<p class="text-sm text-gray-700"><i class="fa-solid fa-circle-info mr-1 text-green-700"></i>' . e($lay['alasan']) . '</p>';
    if (!$lay['presensi'] || !$lay['presensi']['jam_masuk']) {
        echo '<p class="mt-2">' . ui_btn('Ke Presensi Saya', 'presensi_saya.php', 'primary', 'fa-fingerprint') . '</p>';
    }
} else {
    $kj = lacak_konfig_js($idg);
    echo '<div id="lcInfo" class="mb-4 rounded-2xl bg-gray-50 p-4 text-sm text-gray-800">Pelacakan belum dimulai di perangkat ini. Tekan <b>Mulai Pelacakan</b> dan izinkan akses lokasi.</div>';
    $tile = fn(string $lbl) => '<div class="min-w-0 rounded-2xl bg-gray-50 px-4 py-3"><div class="text-[11px] font-bold uppercase tracking-wide text-gray-600">' . e($lbl) . '</div><div class="truncate text-xl font-extrabold text-gray-900">—</div></div>';
    echo '<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">' . $tile('Kondisi') . $tile('Jarak dari sekolah') . $tile('Akurasi GPS') . $tile('Terakhir terkirim') . '</div>';
    echo '<div class="flex flex-wrap gap-2">'
        . '<button type="button" id="lcMulai" class="inline-flex min-h-[44px] items-center rounded-full bg-green-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-green-700"><i class="fa-solid fa-play mr-2"></i>Mulai Pelacakan</button>'
        . '<button type="button" id="lcHenti" class="hidden inline-flex min-h-[44px] items-center rounded-full bg-white px-5 py-2.5 text-sm font-bold text-green-700 ring-2 ring-green-600 hover:bg-green-50"><i class="fa-solid fa-stop mr-2"></i>Hentikan</button>'
        . '<button type="button" id="lcNotif" class="inline-flex min-h-[44px] items-center rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50"><i class="fa-solid fa-bell mr-2"></i>Aktifkan notifikasi</button></div>';
    echo '<div id="lcPeta" style="height:320px" class="mt-4 overflow-hidden rounded-2xl border border-gray-200"></div>';
    echo '<div id="lcLog" class="mt-3 text-xs text-gray-500"></div>';
    echo '<script src="' . BASE_PATH . '/assets/js/lacak.js" data-base="' . e(BASE_PATH) . '"></script>';
    echo '<script>window.addEventListener("load",function(){var C=' . json_encode($kj, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ',auto=' . ($otomatis ? 'true' : 'false') . ';'
        . 'var $=function(i){return document.getElementById(i);};var stat=document.querySelectorAll("#lcInfo + div .text-xl");'
        . 'if(typeof L==="undefined"||typeof Peta==="undefined"){$("lcPeta").textContent="Peta tidak dapat dimuat (berkas Leaflet belum ada di server), pelacakan tetap berjalan.";Peta={buat:function(){return {fitBounds:function(){}};},sekolah:function(){},titik:function(){return {setLatLng:function(){}};}};window.L=window.L||{circle:function(){return {addTo:function(){return {setLatLng:function(){return {setRadius:function(){}};}};}};}};}'
        . 'var map=Peta.buat("lcPeta",C.sekolah.lat,C.sekolah.lng,17);Peta.sekolah(map,C.sekolah);var me=null,acc=null;'
        . 'function set(i,t){if(stat[i])stat[i].textContent=t;}'
        . 'function pos(p){set(0,p.jarak==null?"—":(p.jarak<=C.sekolah.radius?"Di sekolah":"Di luar radius"));set(1,p.jarak==null?"—":Math.round(p.jarak)+" m");set(2,p.akurasi!=null?"±"+Math.round(p.akurasi)+" m":"—");'
        . 'if(!me){me=Peta.titik(map,p.lat,p.lng,"#115E59","Posisi Anda",9);acc=L.circle([p.lat,p.lng],{radius:p.akurasi||10,color:"#115E59",weight:1,fillOpacity:.1}).addTo(map);map.fitBounds([[p.lat,p.lng],[C.sekolah.lat,C.sekolah.lng]],{padding:[30,30],maxZoom:18});}else{me.setLatLng([p.lat,p.lng]);acc.setLatLng([p.lat,p.lng]).setRadius(p.akurasi||10);}}'
        . 'function info(t,warn){var e=$("lcInfo");e.textContent=t;e.className="mb-4 rounded-2xl p-4 text-sm "+(warn?"bg-[#FDE9DC] text-[#7A3412]":"bg-green-50 text-green-800");}'
        . 'var ui={jagaLayar:true,onPos:pos,'
        . 'onMulai:function(){$("lcMulai").classList.add("hidden");$("lcHenti").classList.remove("hidden");info("Pelacakan aktif. Biarkan halaman/aplikasi ini tetap terbuka (boleh berpindah menu). Jangan tutup peramban.");},'
        . 'onBerhenti:function(a){$("lcMulai").classList.remove("hidden");$("lcHenti").classList.add("hidden");info(a||"Pelacakan berhenti.",true);},'
        . 'onError:function(m){info(m,true);},'
        . 'onServer:function(j){if(j.status){set(3,j.status.waktu||"—");var s=j.status;var t="Pelacakan aktif. Terakhir terkirim "+(s.waktu||"-")+(s.diam_menit>0?" · Anda diam "+s.diam_menit+" mnt di lokasi ini":"")+(j.kbm?"":" · (di luar jam KBM, tidak ada peringatan)");info(t,false);}},'
        . 'onTick:function(x){if(x.antrian>0)$("lcLog").textContent="Antrean belum terkirim: "+x.antrian+" titik";else $("lcLog").textContent="";}};'
        . '$("lcMulai").addEventListener("click",function(){if(window.Lacak.mulai(C,ui)){window.Lacak.jagaLayar();}});'
        . '$("lcHenti").addEventListener("click",function(){if(confirm("Hentikan pelacakan? Admin akan melihat status \"tidak ada data\" selama pelacakan berhenti.")){window.Lacak.hentikan();}});'
        . '$("lcNotif").addEventListener("click",function(){window.Lacak.mintaNotif().then(function(r){info(r==="granted"?"Notifikasi sistem diaktifkan (bekerja terbaik di komputer/Android; di iPhone tetap ada banner, getar, dan suara di halaman).":"Notifikasi tidak aktif ("+r+"). Peringatan tetap tampil sebagai banner di halaman.",r!=="granted");});});'
        . 'if(auto||window.Lacak.adaOn(C)){window.Lacak.mulai(C,ui);window.Lacak.jagaLayar();}'
        . '});</script>';
}
ui_card_close();

ui_card_open('Ketentuan Pelacakan');
echo '<ul class="list-disc space-y-1 pl-5 text-sm text-gray-700">'
    . '<li>Lokasi direkam <b>hanya</b> setelah presensi masuk, sampai presensi pulang atau akhir jam KBM (' . e(date('H:i', $kbmA)) . '–' . e(date('H:i', $kbmB)) . '). Di luar waktu itu tidak ada pelacakan.</li>'
    . '<li>Titik dikirim tiap ±' . (int)$cfg['interval'] . ' detik. Bila Anda berada di luar radius sekolah (' . ($sch ? (int)$sch['radius'] : '-') . ' m) lebih dari ' . (int)$cfg['toleransi'] . ' detik saat jam KBM, Anda mendapat peringatan (banner, getar, suara) dan kejadian dicatat untuk Admin/Kepala Sekolah.</li>'
    . '<li>Bila Anda diam di satu tempat ≥ ' . (int)$cfg['diam_menit'] . ' menit, tempat itu dicatat (mis. Ruang Guru, Lapangan) beserta lamanya.</li>'
    . '<li>Data dapat dilihat Admin dan Kepala Sekolah, dan dihapus otomatis setelah ' . (int)$cfg['simpan_hari'] . ' hari.</li>'
    . '<li><b>Penting:</b> pelacakan hanya berjalan selama halaman aplikasi ini terbuka di peramban (layar boleh redup, tetapi jangan menutup peramban atau mengunci layar lama; iPhone menghentikan halaman yang di latar belakang). Bila terputus, tercatat sebagai &quot;data terputus&quot;.</li>'
    . '</ul>';
ui_card_close();

echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('tanggal', 'Riwayat lokasi saya — tanggal', $tgl, ['type' => 'date', 'max' => date('Y-m-d')]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';
lacak_render_riwayat($idg, $tgl);
ui_end();
