/*
 * Check-in kelas: buka kamera, ambil foto suasana kelas, baca lokasi, kirim ke api/checkin_kelas.php.
 * Tidak memakai pengenalan wajah; foto hanya bukti kehadiran di kelas.
 */
(function () {
    'use strict';
    var stream = null, facing = 'user';

    function $(id) { return document.getElementById(id); }

    async function nyalakan(video) {
        if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Kamera hanya dapat dipakai lewat HTTPS. Buka situs dengan alamat https://');
        }
        matikan(video);
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: facing, width: { ideal: 1024 }, height: { ideal: 768 } }, audio: false
        });
        video.srcObject = stream;
        video.setAttribute('playsinline', '');
        video.muted = true;
        video.style.transform = facing === 'user' ? 'scaleX(-1)' : 'none';
        await video.play();
        await new Promise(function (r) {
            if (video.videoWidth > 0) return r();
            video.addEventListener('loadeddata', function () { r(); }, { once: true });
        });
    }

    function matikan(video) {
        if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
        if (video) video.srcObject = null;
    }

    function foto(video) {
        var c = document.createElement('canvas');
        var w = Math.min(800, video.videoWidth), h = Math.round(w * video.videoHeight / video.videoWidth);
        c.width = w; c.height = h;
        var x = c.getContext('2d');
        if (facing === 'user') { x.translate(w, 0); x.scale(-1, 1); }
        x.drawImage(video, 0, 0, w, h);
        return c.toDataURL('image/jpeg', 0.72);
    }

    function lokasi() {
        return new Promise(function (resolve, reject) {
            if (!navigator.geolocation) return reject(new Error('Perangkat tidak mendukung lokasi.'));
            navigator.geolocation.getCurrentPosition(function (p) {
                resolve({ lat: p.coords.latitude, lng: p.coords.longitude, akurasi: p.coords.accuracy });
            }, function (e) {
                reject(new Error(e.code === 1 ? 'Izin lokasi ditolak. Izinkan akses lokasi pada browser lalu coba lagi.'
                    : e.code === 3 ? 'Lokasi tidak ditemukan (waktu habis). Aktifkan GPS dan coba di area terbuka.'
                    : 'Lokasi tidak dapat dibaca. Aktifkan GPS.'));
            }, { enableHighAccuracy: true, timeout: 25000, maximumAge: 0 });
        });
    }

    async function kirim(url, payload, csrf) {
        var r = await fetch(url, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify(payload)
        });
        try { return await r.json(); } catch (e) { throw new Error('Respons server tidak valid (kode ' + r.status + ').'); }
    }

    /**
     * cfg: {url, csrf, nonce}; elemen: #ckBox #ckVid #ckInfo #ckStatus #ckAmbil #ckBatal #ckGanti
     * Setiap tombol .ck-pilih membawa data-jadwal (id jadwal) dan data-label.
     */
    function pasang(cfg) {
        var box = $('ckBox'), vid = $('ckVid'), st = $('ckStatus'), info = $('ckInfo'), ambil = $('ckAmbil');
        var aktif = 0;
        function say(t, err) { st.textContent = t; st.className = 'mt-2 text-sm ' + (err ? 'text-red-600' : 'text-gray-700'); }
        function tutup() { matikan(vid); box.classList.add('hidden'); aktif = 0; }
        document.querySelectorAll('.ck-pilih').forEach(function (b) {
            b.addEventListener('click', async function () {
                aktif = parseInt(b.getAttribute('data-jadwal'), 10);
                info.textContent = b.getAttribute('data-label');
                box.classList.remove('hidden');
                box.scrollIntoView({ behavior: 'smooth', block: 'center' });
                ambil.disabled = true;
                try {
                    say('Menyiapkan kamera…');
                    await nyalakan(vid);
                    say('Arahkan kamera ke suasana kelas (guru dan siswa) lalu tekan Ambil Foto & Check-in.');
                    ambil.disabled = false;
                } catch (e) {
                    say(e.name === 'NotAllowedError' ? 'Izin kamera ditolak. Izinkan kamera pada browser lalu coba lagi.' : (e.message || 'Kamera tidak dapat dibuka.'), true);
                    matikan(vid);
                }
            });
        });
        $('ckBatal').addEventListener('click', tutup);
        $('ckGanti').addEventListener('click', async function () {
            facing = facing === 'user' ? 'environment' : 'user';
            try { await nyalakan(vid); } catch (e) { say(e.message || 'Kamera tidak dapat dibuka.', true); }
        });
        ambil.addEventListener('click', async function () {
            if (!aktif) return;
            ambil.disabled = true;
            try {
                say('Membaca lokasi…');
                var g = await lokasi();
                var f = foto(vid);
                say('Mengirim…');
                var j = await kirim(cfg.url, { id_jadwal: aktif, nonce: cfg.nonce, foto: f, lat: g.lat, lng: g.lng, akurasi: g.akurasi }, cfg.csrf);
                if (j.ok) {
                    say(j.pesan);
                    matikan(vid);
                    setTimeout(function () { location.reload(); }, 800);
                } else {
                    say(j.error || 'Gagal.', true);
                    ambil.disabled = false;
                    if (j.muat_ulang) setTimeout(function () { location.reload(); }, 1500);
                }
            } catch (e) {
                say(e.message || 'Terjadi kesalahan.', true);
                ambil.disabled = false;
            }
        });
    }

    window.Checkin = { pasang: pasang };
})();
