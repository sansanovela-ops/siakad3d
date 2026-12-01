<?php
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin']);

$gurus = db_all("SELECT g.id_guru, g.nama_guru, (SELECT COUNT(*) FROM guru_wajah w WHERE w.id_guru = g.id_guru) AS jml
                   FROM guru g WHERE g.status_aktif = 'Aktif' ORDER BY g.nama_guru");
$lengkap = count(array_filter($gurus, fn($g) => $g['jml'] >= 3));

ui_begin('Kelola Wajah Guru', 'Pendaftaran & reset wajah untuk presensi. Template wajah berupa 128 angka (bukan foto) + foto sampel untuk audit.');
echo '<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3">' . ui_stat('Guru aktif', count($gurus), 'fa-users', 'blue')
    . ui_stat('Wajah lengkap (≥3)', $lengkap, 'fa-face-smile', 'green') . ui_stat('Belum lengkap', count($gurus) - $lengkap, 'fa-face-meh', 'orange') . '</div>';

echo '<div id="panelDaftar" class="bg-white shadow-sm rounded-lg mb-6 hidden"><div class="px-5 py-3 border-b border-gray-200"><h2 class="font-semibold text-gray-800" id="judulDaftar">Daftarkan wajah</h2></div><div class="p-5">';
echo wajah_panel_html('Ambil Sampel Wajah');
echo '</div></div>';

echo '<label class="mb-3 flex items-start gap-2 text-sm text-gray-700"><input type="checkbox" id="setujuAdm" class="mt-1 rounded border-gray-300 text-green-600"> <span>Guru yang bersangkutan telah menyetujui pemrosesan data wajahnya (biometrik) untuk keperluan presensi. Centang sebelum mendaftarkan.</span></label>';
ui_card_open('Daftar Guru');
ui_table_open(['Nama Guru', 'Sampel', 'Status', ['t' => 'Aksi', 'right' => true]]);
foreach ($gurus as $g) {
    $st = $g['jml'] >= 3 ? ui_badge('Lengkap', 'green') : ($g['jml'] > 0 ? ui_badge('Sebagian', 'orange') : ui_badge('Belum', 'red'));
    echo '<tr><td class="px-3 py-2">' . e($g['nama_guru']) . '</td><td class="px-3 py-2">' . (int)$g['jml'] . ' / 5</td><td class="px-3 py-2">' . $st . '</td><td class="px-3 py-2 text-right whitespace-nowrap">'
        . ($g['jml'] < 5 ? '<button type="button" class="btn-daftar text-sm font-medium text-green-700 hover:text-green-900" data-id="' . e($g['id_guru']) . '" data-nama="' . e($g['nama_guru']) . '"><i class="fa-solid fa-camera mr-1"></i>Daftarkan</button> ' : '')
        . ($g['jml'] > 0 ? '<button type="button" class="btn-reset ml-3 text-sm font-medium text-red-600 hover:text-red-800" data-id="' . e($g['id_guru']) . '" data-nama="' . e($g['nama_guru']) . '"><i class="fa-solid fa-rotate-left mr-1"></i>Reset</button>' : '')
        . '</td></tr>';
}
ui_table_close(4, !$gurus, 'Belum ada guru aktif.');
ui_card_close();
echo wajah_scripts();
echo '<script>(function(){var W=window.Wajah,$=W.el,csrf=' . json_encode(csrf_token()) . ',url=' . json_encode(BASE_PATH . '/api/wajah_daftar.php') . ';'
    . 'var vid=$("vid"),st=$("statusWajah"),panel=$("panelDaftar"),box=$("kameraBox"),kirim=$("btnKirim"),cur=null;'
    . 'function say(t,err){st.textContent=t;st.className="mt-2 text-sm "+(err?"text-red-600":"text-gray-700");}'
    . 'function tutup(){W.matikanKamera(vid);panel.classList.add("hidden");box.classList.add("hidden");}'
    . 'document.querySelectorAll(".btn-daftar").forEach(function(b){b.addEventListener("click",async function(){cur=b.dataset.id;$("judulDaftar").textContent="Daftarkan wajah: "+b.dataset.nama;panel.classList.remove("hidden");box.classList.remove("hidden");kirim.disabled=true;panel.scrollIntoView({behavior:"smooth"});'
    . 'try{say("Menyiapkan kamera…");await W.nyalakanKamera(vid);await W.muatModel(say);say("Minta guru menghadap kamera lalu tekan tombol.");kirim.disabled=false;}catch(e){say(e.message||"Kamera tidak dapat dibuka.",true);}});});'
    . '$("btnBatal").addEventListener("click",function(){tutup();location.reload();});'
    . 'kirim.addEventListener("click",async function(){kirim.disabled=true;try{say("Memeriksa wajah…");var r=await W.ambil(vid);if(typeof r==="string"){say(r,true);kirim.disabled=false;return;}'
    . 'var j=await W.kirim(url,{op:"tambah",setuju:$("setujuAdm").checked,id_guru:cur,descriptor:r.descriptor,foto:r.foto},csrf);'
    . 'if(j.ok){say("Sampel "+j.jumlah+" tersimpan. Ambil sampel lain dengan sedikit variasi, atau tekan Batal bila selesai.");setTimeout(function(){kirim.disabled=false;},900);}else{say(j.error||"Gagal.",true);kirim.disabled=false;}}catch(e){say(e.message||"Terjadi kesalahan.",true);kirim.disabled=false;}});'
    . 'document.querySelectorAll(".btn-reset").forEach(function(b){b.addEventListener("click",async function(){if(!confirm("Hapus semua sampel wajah "+b.dataset.nama+"? Guru harus mendaftar ulang."))return;var j=await W.kirim(url,{op:"reset",id_guru:b.dataset.id},csrf);if(j.ok)location.reload();else alert(j.error||"Gagal");});});'
    . '})();</script>';
ui_end();
