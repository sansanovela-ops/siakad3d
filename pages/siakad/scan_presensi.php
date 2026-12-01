<?php
require_once __DIR__ . '/../../includes/siswa.php';
requireRole(['admin', 'guru']);
perlu_ta_aktif();
siswa_pastikan_barcode();
$aktif = setting('scan_siswa_aktif', '1') === '1';
$batas = (string)setting('jam_masuk_siswa', '07:15');

ui_begin('Scan Presensi Siswa', 'Pindai kartu barcode/QR siswa. Bisa memakai alat barcode scanner (USB/Bluetooth) atau kamera HP. Batas masuk ' . $batas . '; setelah itu dicatat terlambat.');
if (!$aktif) {
    echo '<div class="mb-4 rounded-md bg-yellow-50 p-3 text-sm text-yellow-800">Presensi lewat scan sedang dinonaktifkan di Pengaturan.</div>';
}
echo '<div class="grid gap-4 lg:grid-cols-3"><div class="lg:col-span-2">';
ui_card_open();
echo '<div class="mb-4 flex flex-wrap gap-2 no-print" role="tablist">'
    . '<button type="button" id="tabAlat" class="rounded-md bg-green-600 px-3 py-1.5 text-sm font-medium text-white"><i class="fa-solid fa-barcode mr-1"></i>Alat Scanner</button>'
    . '<button type="button" id="tabKamera" class="rounded-md bg-white px-3 py-1.5 text-sm font-medium text-gray-700 ring-1 ring-gray-300"><i class="fa-solid fa-camera mr-1"></i>Kamera HP</button></div>';
echo '<div id="modeAlat"><label for="kodeInput" class="mb-1 block text-sm font-medium text-gray-700">Arahkan alat scanner ke kartu siswa</label>'
    . '<input id="kodeInput" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" inputmode="none" class="' . UI_INPUT_CLS . ' text-lg tracking-widest" placeholder="Kolom ini harus aktif (kursor berkedip) saat memindai">'
    . '<p class="mt-1 text-xs text-gray-500">Alat scanner bekerja seperti keyboard: ia mengetik kode lalu menekan Enter. Kode juga dapat diketik manual lalu Enter.</p></div>';
echo '<div id="modeKamera" class="hidden"><div id="reader" class="mx-auto w-full max-w-sm overflow-hidden rounded-lg bg-black"></div>'
    . '<div class="mt-2 flex gap-2"><button type="button" id="btnKamera" class="rounded-md bg-green-600 px-3 py-1.5 text-sm font-medium text-white">Nyalakan Kamera</button>'
    . '<button type="button" id="btnStop" class="hidden rounded-md bg-white px-3 py-1.5 text-sm text-gray-700 ring-1 ring-gray-300">Matikan</button></div>'
    . '<p class="mt-1 text-xs text-gray-500">Kamera butuh HTTPS. Arahkan ke QR/barcode pada kartu siswa.</p></div>';
echo '<div id="hasil" class="mt-5 rounded-lg border-2 border-gray-200 p-6 text-center" aria-live="assertive"><div class="text-gray-400">Menunggu pemindaian…</div></div>';
ui_card_close();
echo '</div><div>';
ui_card_open('Terscan Sesi Ini');
echo '<div class="mb-3 text-sm text-gray-600">Hadir hari ini: <b id="cHadir">–</b> dari <b id="cAktif">–</b> siswa aktif</div><ul id="riwayat" class="space-y-1 text-sm"></ul>';
ui_card_close();
echo '</div></div>';
echo '<script src="' . e(BASE_PATH) . '/assets/vendor/html5-qrcode/html5-qrcode.min.js"></script>';
echo '<script>(function(){var $=function(i){return document.getElementById(i)},csrf=' . json_encode(csrf_token()) . ',url=' . json_encode(BASE_PATH . '/api/scan_presensi.php') . ';'
    . 'var last={k:"",t:0},ac=null;'
    . 'function bunyi(f,d){try{ac=ac||new (window.AudioContext||window.webkitAudioContext)();var o=ac.createOscillator(),g=ac.createGain();o.frequency.value=f;g.gain.value=.15;o.connect(g);g.connect(ac.destination);o.start();setTimeout(function(){o.stop()},d);}catch(e){}}'
    . 'function tampil(j){var h=$("hasil"),c,ic,t;'
    . 'if(j.ok&&(j.status==="hadir")){c="border-green-500 bg-green-50";ic="fa-circle-check text-green-600";bunyi(880,150);}'
    . 'else if(j.ok&&j.status==="terlambat"){c="border-orange-400 bg-orange-50";ic="fa-clock text-orange-500";bunyi(660,250);}'
    . 'else if(j.ok){c="border-blue-400 bg-blue-50";ic="fa-circle-info text-blue-500";bunyi(520,150);}'
    . 'else{c="border-red-500 bg-red-50";ic="fa-circle-xmark text-red-600";bunyi(220,450);}'
    . 'h.className="mt-5 rounded-lg border-2 p-6 text-center "+c;'
    . 'h.innerHTML="";var i=document.createElement("i");i.className="fa-solid "+ic+" text-5xl";h.appendChild(i);'
    . 'if(j.nama){var n=document.createElement("div");n.className="mt-2 text-2xl font-bold text-gray-900";n.textContent=j.nama;h.appendChild(n);var k=document.createElement("div");k.className="text-sm text-gray-600";k.textContent=(j.kelas?"Kelas "+j.kelas:"")+(j.nis?" · NIS "+j.nis:"");h.appendChild(k);}'
    . 'var m=document.createElement("div");m.className="mt-2 text-base "+(j.ok?"text-gray-800":"text-red-700");m.textContent=j.ok?(j.status==="sudah"?"Sudah presensi pukul "+j.jam:(j.pesan||"")):(j.error||"Gagal");h.appendChild(m);'
    . 'if(j.hadir_hari_ini!=null){$("cHadir").textContent=j.hadir_hari_ini;$("cAktif").textContent=j.siswa_aktif;}'
    . 'var li=document.createElement("li");li.className=j.ok?"text-gray-700":"text-red-600";li.textContent=(new Date().toTimeString().slice(0,5))+" "+(j.nama||"?")+" — "+(j.ok?(j.status==="sudah"?"sudah":(j.status==="terlambat"?"terlambat":"hadir")):"gagal");$("riwayat").insertBefore(li,$("riwayat").firstChild);while($("riwayat").children.length>15)$("riwayat").removeChild($("riwayat").lastChild);}'
    . 'async function kirim(kode){kode=(kode||"").trim().toUpperCase();if(!kode)return;var n=Date.now();if(kode===last.k&&n-last.t<4000)return;last={k:kode,t:n};'
    . 'try{var r=await fetch(url,{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-CSRF-Token":csrf},body:JSON.stringify({kode:kode})});var j=await r.json();tampil(j);}catch(e){tampil({ok:false,error:"Tidak dapat menghubungi server. Periksa koneksi/sesi login."});}}'
    . 'var inp=$("kodeInput");inp.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();var v=inp.value;inp.value="";kirim(v);}});'
    . 'function fokus(){if(!$("modeAlat").classList.contains("hidden"))inp.focus();}document.addEventListener("click",function(e){if(!/^(a|button|select|textarea)$/i.test(e.target.tagName))fokus();});setInterval(fokus,2000);fokus();'
    . 'var sc=null;function mode(m){var alat=m==="alat";$("modeAlat").classList.toggle("hidden",!alat);$("modeKamera").classList.toggle("hidden",alat);'
    . '$("tabAlat").className="rounded-md px-3 py-1.5 text-sm font-medium "+(alat?"bg-green-600 text-white":"bg-white text-gray-700 ring-1 ring-gray-300");$("tabKamera").className="rounded-md px-3 py-1.5 text-sm font-medium "+(alat?"bg-white text-gray-700 ring-1 ring-gray-300":"bg-green-600 text-white");if(alat){stop();fokus();}}'
    . '$("tabAlat").onclick=function(){mode("alat")};$("tabKamera").onclick=function(){mode("kamera")};'
    . 'async function stop(){if(sc){try{await sc.stop();}catch(e){}try{sc.clear();}catch(e){}sc=null;}$("btnStop").classList.add("hidden");$("btnKamera").classList.remove("hidden");}'
    . '$("btnStop").onclick=stop;$("btnKamera").onclick=async function(){if(!window.isSecureContext){tampil({ok:false,error:"Kamera hanya dapat dipakai lewat HTTPS."});return;}'
    . 'try{sc=new Html5Qrcode("reader",{formatsToSupport:[Html5QrcodeSupportedFormats.QR_CODE,Html5QrcodeSupportedFormats.CODE_128],useBarCodeDetectorIfSupported:true,verbose:false});'
    . 'await sc.start({facingMode:"environment"},{fps:10},function(t){kirim(t)},function(){});$("btnKamera").classList.add("hidden");$("btnStop").classList.remove("hidden");}'
    . 'catch(e){tampil({ok:false,error:"Kamera tidak dapat dibuka. Izinkan akses kamera pada browser."});sc=null;}};'
    . '})();</script>';
ui_end();
