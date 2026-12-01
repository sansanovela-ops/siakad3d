<?php
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['guru']);
$idg = current_guru_id();
if (!$idg) {
    set_flash_message('error', 'Akun Anda belum terhubung dengan data guru. Hubungi admin.');
    redirectToDashboard();
}
$jml = face_jumlah_template($idg);
$perlu = 3;

ui_begin('Wajah Saya', 'Daftarkan wajah untuk presensi. Pendaftaran awal ' . $perlu . ' sampel; setelah itu hanya admin yang dapat mengubahnya.');
ui_card_open('Status Pendaftaran Wajah');
echo '<p class="mb-3 text-sm text-gray-700">Sampel terdaftar: <b id="jml">' . $jml . '</b> dari ' . $perlu . ' ' . ($jml >= $perlu ? ui_badge('Lengkap', 'green') : ui_badge('Belum lengkap', 'orange')) . '</p>';
if ($jml >= $perlu) {
    echo '<p class="text-sm text-gray-600">Pendaftaran wajah Anda sudah lengkap. Jika perlu mengganti (mis. berubah penampilan), minta admin mereset di menu Kelola Wajah.</p>';
    echo '<div class="mt-3">' . ui_btn('Ke Presensi Saya', 'presensi_saya.php', 'primary', 'fa-fingerprint') . '</div>';
} else {
    echo '<ul class="mb-4 list-disc pl-5 text-sm text-gray-600"><li>Lepas masker/kacamata gelap, wajah menghadap lurus ke kamera.</li><li>Gunakan cahaya yang cukup; hanya Anda yang berada di depan kamera.</li><li>Ambil ' . $perlu . ' sampel dengan sedikit variasi (lurus, sedikit menoleh, ekspresi berbeda).</li></ul>';
    echo '<label class="mb-3 flex items-start gap-2 text-sm text-gray-700"><input type="checkbox" id="setuju" class="mt-1 rounded border-gray-300 text-green-600"> <span>Saya menyetujui data wajah saya (template biometrik berupa angka + foto sampel) disimpan dan dipakai sekolah hanya untuk presensi saya. Data dapat dihapus oleh admin bila saya berhenti bertugas.</span></label>';
    echo '<button type="button" id="btnMulai" disabled class="inline-flex items-center rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50"><i class="fa-solid fa-camera mr-2"></i>Buka Kamera</button>';
    echo wajah_panel_html('Ambil Sampel Wajah');
    echo wajah_scripts();
    echo '<script>(function(){var W=window.Wajah,$=W.el,csrf=' . json_encode(csrf_token()) . ',url=' . json_encode(BASE_PATH . '/api/wajah_daftar.php') . ';'
        . 'var vid=$("vid"),st=$("statusWajah"),box=$("kameraBox"),buka=$("btnMulai"),kirim=$("btnKirim");$("setuju").addEventListener("change",function(){buka.disabled=!this.checked;});'
        . 'function say(t,err){st.textContent=t;st.className="mt-2 text-sm "+(err?"text-red-600":"text-gray-700");}'
        . 'buka.addEventListener("click",async function(){buka.classList.add("hidden");box.classList.remove("hidden");kirim.disabled=true;'
        . 'try{say("Menyiapkan kamera…");await W.nyalakanKamera(vid);await W.muatModel(say);say("Hadapkan wajah ke kamera lalu tekan tombol.");kirim.disabled=false;}'
        . 'catch(e){say(e.name==="NotAllowedError"?"Izin kamera ditolak. Izinkan kamera pada browser.":(e.message||"Kamera tidak dapat dibuka."),true);}});'
        . '$("btnBatal").addEventListener("click",function(){W.matikanKamera(vid);box.classList.add("hidden");buka.classList.remove("hidden");});'
        . 'kirim.addEventListener("click",async function(){kirim.disabled=true;try{say("Memeriksa wajah…");var r=await W.ambil(vid);if(typeof r==="string"){say(r,true);kirim.disabled=false;return;}'
        . 'var j=await W.kirim(url,{op:"tambah",setuju:$("setuju").checked,descriptor:r.descriptor,foto:r.foto},csrf);'
        . 'if(j.ok){$("jml").textContent=j.jumlah;say("Sampel "+j.jumlah+" dari "+j.batas+" tersimpan.");if(j.jumlah>=j.batas){W.matikanKamera(vid);setTimeout(function(){location.reload();},900);}else{setTimeout(function(){kirim.disabled=false;say("Ubah sedikit posisi wajah, lalu ambil sampel berikutnya.");},900);}}'
        . 'else{say(j.error||"Gagal.",true);kirim.disabled=false;}}catch(e){say(e.message||"Terjadi kesalahan.",true);kirim.disabled=false;}});})();</script>';
}
ui_card_close();
ui_end();
