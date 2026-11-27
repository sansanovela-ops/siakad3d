/*
 * Presensi/pendaftaran wajah di browser. Memerlukan face-api (assets/vendor/face-api/face-api.js).
 * Semua pemrosesan wajah berjalan di perangkat; yang dikirim ke server hanya 128 angka template
 * + satu foto bukti berukuran kecil.
 */
(function () {
    'use strict';
    var script = document.currentScript;
    var BASE = (script && script.getAttribute('data-base')) || '';
    var modelsLoaded = false, stream = null;

    function el(id) { return document.getElementById(id); }

    async function muatModel(status) {
        if (modelsLoaded) return;
        if (typeof faceapi === 'undefined') throw new Error('Pustaka pengenalan wajah gagal dimuat.');
        status('Memuat model pengenalan wajah (sekali saja, ±7 MB)…');
        var uri = BASE + '/assets/vendor/face-api/model';
        await faceapi.nets.tinyFaceDetector.loadFromUri(uri);
        await faceapi.nets.faceLandmark68Net.loadFromUri(uri);
        await faceapi.nets.faceRecognitionNet.loadFromUri(uri);
        modelsLoaded = true;
    }

    async function nyalakanKamera(video) {
        if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Kamera hanya dapat dipakai lewat HTTPS. Buka situs dengan alamat https://');
        }
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false
        });
        video.srcObject = stream;
        video.setAttribute('playsinline', '');
        video.muted = true;
        await video.play();
        // tunggu frame pertama
        await new Promise(function (r) {
            if (video.videoWidth > 0) return r();
            video.addEventListener('loadeddata', function () { r(); }, { once: true });
        });
    }

    function matikanKamera(video) {
        if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
        if (video) video.srcObject = null;
    }

    /** Deteksi tepat satu wajah, hitung template & foto bukti. Mengembalikan objek atau string pesan masalah. */
    async function ambil(video, tries) {
        var opt = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.6 });
        var masalah = 'Wajah tidak terdeteksi. Hadapkan wajah ke kamera dengan cahaya cukup.';
        for (var i = 0; i < (tries || 6); i++) {
            var all = await faceapi.detectAllFaces(video, opt).withFaceLandmarks().withFaceDescriptors();
            if (all.length > 1) {
                masalah = 'Terdeteksi lebih dari satu wajah. Pastikan hanya Anda yang ada di depan kamera.';
            } else if (all.length === 1) {
                var box = all[0].detection.box;
                if (box.width < video.videoWidth * 0.25) {
                    masalah = 'Wajah terlalu jauh. Dekatkan wajah ke kamera.';
                } else {
                    var c = document.createElement('canvas');
                    var w = Math.min(480, video.videoWidth), h = Math.round(w * video.videoHeight / video.videoWidth);
                    c.width = w; c.height = h;
                    c.getContext('2d').drawImage(video, 0, 0, w, h);
                    return {
                        descriptor: Array.prototype.slice.call(all[0].descriptor),
                        foto: c.toDataURL('image/jpeg', 0.72),
                        skor: all[0].detection.score
                    };
                }
            }
            await new Promise(function (r) { setTimeout(r, 450); });
        }
        return masalah;
    }

    function lokasi() {
        return new Promise(function (resolve, reject) {
            if (!navigator.geolocation) return reject(new Error('Perangkat tidak mendukung lokasi.'));
            navigator.geolocation.getCurrentPosition(function (p) {
                resolve({ lat: p.coords.latitude, lng: p.coords.longitude, akurasi: p.coords.accuracy });
            }, function (e) {
                var m = e.code === 1 ? 'Izin lokasi ditolak. Izinkan akses lokasi pada browser lalu coba lagi.'
                    : e.code === 3 ? 'Lokasi tidak ditemukan (waktu habis). Aktifkan GPS dan coba di area terbuka.'
                    : 'Lokasi tidak dapat dibaca. Aktifkan GPS.';
                reject(new Error(m));
            }, { enableHighAccuracy: true, timeout: 25000, maximumAge: 0 });
        });
    }

    async function kirim(url, payload, csrf) {
        var r = await fetch(url, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify(payload)
        });
        var j;
        try { j = await r.json(); } catch (e) { throw new Error('Respons server tidak valid (kode ' + r.status + ').'); }
        return j;
    }

    window.Wajah = { muatModel: muatModel, nyalakanKamera: nyalakanKamera, matikanKamera: matikanKamera, ambil: ambil, lokasi: lokasi, kirim: kirim, el: el };
})();
