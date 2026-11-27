/*
 * Pelacak lokasi guru selama jam KBM.
 * - Hanya berjalan setelah presensi masuk, sampai presensi pulang / akhir jam KBM (server yang menentukan).
 * - Mengirim titik tiap N detik; titik ditahan di antrean bila internet putus.
 * - Peringatan keluar-radius dihitung di perangkat (instan) DAN di server (yang tercatat sebagai riwayat).
 * Batasan: peramban hanya memberi lokasi selama halaman aplikasi terbuka (iOS menghentikan halaman latar belakang).
 */
(function () {
    'use strict';
    var script = document.currentScript;
    var BASE = (script && script.getAttribute('data-base')) || '';
    var MY = Math.random().toString(36).slice(2);
    var C = null, ui = null;
    var watchId = null, tick = null, beat = null, remind = null;
    var buf = [], sending = false, lastRec = 0, lastPos = null, lastPosAt = 0;
    var outSince = null, outAlerted = false, berjalan = false, wake = null, banner = null, pill = null;
    var origTitle = document.title;
    function U(nama, a, b) { try { if (ui && ui[nama]) ui[nama](a, b); } catch (e) { if (window.console) console.error('Lacak UI', nama, e); } }

    function kunciOn() { return 'lacak_on:' + C.idGuru; }
    function jarak(a, b, c, d) {
        var R = 6371000, p1 = a * Math.PI / 180, p2 = c * Math.PI / 180, dl = (d - b) * Math.PI / 180, dp = p2 - p1;
        var x = Math.sin(dp / 2) * Math.sin(dp / 2) + Math.cos(p1) * Math.cos(p2) * Math.sin(dl / 2) * Math.sin(dl / 2);
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(x)));
    }
    function jam(ms) { var d = new Date(ms); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
    function dalamKbm(ms) { return ms >= C.kbmMulai && ms <= C.kbmSelesai; }
    function simpanOn(v) { try { if (v) localStorage.setItem(kunciOn(), C.hari); else localStorage.removeItem(kunciOn()); } catch (e) {} }
    function simpanOut() { try { if (outAlerted) localStorage.setItem('lacak_out:' + C.idGuru, JSON.stringify({ h: C.hari, s: outSince })); else localStorage.removeItem('lacak_out:' + C.idGuru); } catch (e) {} }
    function pulihOut() {
        try {
            var o = JSON.parse(localStorage.getItem('lacak_out:' + C.idGuru) || 'null');
            if (o && o.h === C.hari) { outAlerted = true; outSince = o.s; tampilBanner('⚠ Anda masih tercatat di luar area sekolah saat jam KBM. Segera kembali ke area sekolah.', '#b91c1c', true); }
        } catch (e) {}
    }
    function adaOn() { try { return localStorage.getItem(kunciOn()) === C.hari; } catch (e) { return false; } }

    // ---- kepemimpinan antar-tab: hanya satu tab yang melacak ----
    function kunci() { try { return JSON.parse(localStorage.getItem('lacak_lock') || 'null'); } catch (e) { return null; } }
    function adalahPemimpin() { var k = kunci(); return !k || k.id === MY || Date.now() - k.t > 20000; }
    function rebut() { try { localStorage.setItem('lacak_lock', JSON.stringify({ id: MY, t: Date.now() })); } catch (e) {} }
    function masihPemimpin() { var k = kunci(); return !k || k.id === MY; }

    // ---- peringatan ----
    function bunyi() {
        try {
            var AC = window.AudioContext || window.webkitAudioContext; if (!AC) return;
            var ctx = new AC(), t = ctx.currentTime;
            for (var i = 0; i < 3; i++) {
                var o = ctx.createOscillator(), g = ctx.createGain();
                o.frequency.value = 880; o.connect(g); g.connect(ctx.destination);
                g.gain.setValueAtTime(0.0001, t + i * 0.35); g.gain.exponentialRampToValueAtTime(0.4, t + i * 0.35 + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, t + i * 0.35 + 0.28);
                o.start(t + i * 0.35); o.stop(t + i * 0.35 + 0.3);
            }
            setTimeout(function () { try { ctx.close(); } catch (e) {} }, 1500);
        } catch (e) {}
    }
    function getar() { try { if (navigator.vibrate) navigator.vibrate([400, 200, 400, 200, 400]); } catch (e) {} }
    function notifSistem(judul, isi) {
        try { if ('Notification' in window && Notification.permission === 'granted') new Notification(judul, { body: isi, tag: 'lacak-keluar', requireInteraction: true }); } catch (e) {}
    }
    function bannerEl() {
        if (banner) return banner;
        banner = document.createElement('div');
        banner.setAttribute('role', 'alert');
        banner.style.cssText = 'position:fixed;left:12px;right:12px;top:12px;z-index:9999;display:none;padding:14px 18px;border-radius:22px;border:1px solid #F3C4A8;max-width:720px;margin:0 auto;font:700 14px/1.45 Manrope,system-ui,sans-serif;box-shadow:0 8px 24px rgba(31,42,42,.18)';
        document.body.appendChild(banner);
        return banner;
    }
    function tampilBanner(teks, warna, tombol) {
        var b = bannerEl();
        var pal = { '#b91c1c': ['#FDE9DC', '#5C2208', '#F3C4A8'], '#15803d': ['#DDF0EC', '#0B4A46', '#B8E0D9'], '#92400e': ['#FEF3C7', '#6B3A00', '#F0D58A'] }[warna] || ['#FDE9DC', '#5C2208', '#F3C4A8'];
        b.style.background = pal[0]; b.style.color = pal[1]; b.style.borderColor = pal[2]; b.textContent = '';
        var s = document.createElement('span'); s.textContent = teks; b.appendChild(s);
        if (tombol) {
            var t = document.createElement('button'); t.type = 'button'; t.textContent = 'Mengerti';
            t.style.cssText = 'margin-left:12px;padding:6px 14px;min-height:32px;border-radius:999px;border:0;background:' + pal[1] + ';color:#fff;font:700 13px Manrope,system-ui,sans-serif;cursor:pointer';
            t.onclick = function () { b.style.display = 'none'; };
            b.appendChild(t);
        }
        b.style.display = 'block';
    }
    function alertKeluar(d) {
        var teks = '⚠ Anda keluar dari area sekolah saat jam KBM' + (d.jarak ? ' (±' + Math.round(d.jarak) + ' m dari titik sekolah' + (d.sejak ? ', sejak ' + d.sejak : '') + ')' : '') + '. Segera kembali ke area sekolah.' + (d.jadwal ? ' ' + d.jadwal + '.' : '');
        tampilBanner(teks, '#b91c1c', true);
        document.title = '⚠ Keluar area KBM';
        bunyi(); getar(); notifSistem('Anda keluar area sekolah (KBM)', teks);
        clearInterval(remind);
        remind = setInterval(function () { if (outAlerted) { bunyi(); getar(); } else clearInterval(remind); }, 60000);
        U('onAlert', 'keluar', teks);
    }
    function alertKembali(d) {
        clearInterval(remind); document.title = origTitle;
        var teks = '✓ Anda sudah kembali ke area sekolah' + (d && d.durasi_menit ? ' (di luar ±' + d.durasi_menit + ' menit)' : '') + '.';
        tampilBanner(teks, '#15803d', false);
        setTimeout(function () { if (banner) banner.style.display = 'none'; }, 8000);
        U('onAlert', 'kembali', teks);
    }

    // ---- logika lokal ----
    function evalLokal(p) {
        if (p.akurasi == null || p.akurasi > C.akurasiMaks) return;
        var d = jarak(p.lat, p.lng, C.sekolah.lat, C.sekolah.lng);
        p.jarak = d;
        if (d > C.sekolah.radius) {
            if (!outSince) outSince = p.t;
            if (!outAlerted && p.t - outSince >= C.toleransi * 1000 && dalamKbm(outSince)) {
                outAlerted = true; simpanOut(); alertKeluar({ jarak: d, sejak: jam(outSince) });
            }
        } else {
            if (outAlerted) { alertKembali(null); }
            outSince = null; outAlerted = false; simpanOut();
        }
    }

    function rekam(pos) {
        var c = pos.coords, now = Date.now();
        // waktu fix GPS dari perangkat; bila tidak masuk akal pakai jam sekarang
        var tf = (pos.timestamp && pos.timestamp <= now + 5000 && pos.timestamp >= now - 120000) ? pos.timestamp : now;
        // fix lama (cache) tidak boleh dianggap posisi terkini: GPS dianggap tidak memberi pembaruan
        if (now - tf > C.interval * 3000 + 5000) { return; }
        lastPos = { t: tf, lat: c.latitude, lng: c.longitude, akurasi: c.accuracy };
        lastPosAt = now;
        if (lastRec && tf - lastRec < C.interval * 1000 - 1500) { U('onPos', lastPos); return; }
        lastRec = tf;
        var p = { t: tf, lat: c.latitude, lng: c.longitude, akurasi: c.accuracy };
        evalLokal(p);
        buf.push(p);
        if (buf.length > 300) buf.splice(0, buf.length - 300);
        U('onPos', p);
        kirim();
    }
    function galat(e) {
        var m = e && e.code === 1 ? 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini pada pengaturan peramban agar pelacakan KBM berjalan.'
            : (e && e.code === 3 ? 'Lokasi belum terbaca (timeout). Pastikan GPS aktif.' : 'Lokasi tidak tersedia.');
        U('onError', m, e && e.code === 1);
        if (e && e.code === 1) tampilBanner(m, '#92400e', true);
    }

    function kirim() {
        if (sending || !buf.length || !masihPemimpin()) return;
        sending = true;
        var paket = buf.slice(0, 50);
        fetch(C.url, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf },
            body: JSON.stringify({ kirim: Date.now(), titik: paket.map(function (p) { return { t: p.t, lat: p.lat, lng: p.lng, akurasi: p.akurasi }; }) })
        }).then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); }).then(function (x) {
            sending = false;
            var j = x.j;
            if (x.s === 401 || x.s === 419) { U('onError', 'Sesi berakhir. Muat ulang halaman / login kembali.', false); return; }
            if (j && j.berhenti) { berhenti(j.alasan || ''); return; }
            if (j && j.ok) {
                buf.splice(0, paket.length);
                (j.alerts || []).forEach(function (a) {
                    if (a.jenis === 'keluar' && !outAlerted) { outAlerted = true; simpanOut(); alertKeluar({ jarak: a.jarak, sejak: a.sejak, jadwal: a.jadwal }); }
                    else if (a.jenis === 'kembali') { outAlerted = false; outSince = null; simpanOut(); alertKembali(a); }
                });
                U('onServer', j);
                if (buf.length) kirim();
            } else { U('onError', (j && j.error) || 'Gagal mengirim lokasi.', false); }
        }).catch(function () {
            sending = false;
            U('onError', 'Tidak ada koneksi internet — titik lokasi ditahan (' + buf.length + ') dan dikirim ulang otomatis.', false);
        });
    }

    function detak() {
        if (!berjalan) return;
        if (!masihPemimpin()) { hentiLokal(); jadwalAmbil(); return; }
        rebut();
        if (Date.now() - lastPosAt > C.interval * 800 && navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(rekam, galat, { enableHighAccuracy: true, timeout: 20000, maximumAge: C.interval * 2000 });
        } else if (buf.length) { kirim(); }
        U('onTick', { antrian: buf.length, lastPosAt: lastPosAt });
    }

    function mulai(cfg, antarmuka, paksa) {
        C = cfg; ui = antarmuka || null;
        if (!navigator.geolocation) { U('onError', 'Peramban tidak mendukung lokasi.', false); return false; }
        if (berjalan) return true;
        if (!paksa && !adalahPemimpin()) { jadwalAmbil(); return false; }
        rebut(); berjalan = true; simpanOn(true); pulihOut();
        watchId = navigator.geolocation.watchPosition(rekam, galat, { enableHighAccuracy: true, maximumAge: 5000, timeout: 30000 });
        tick = setInterval(detak, Math.max(5, Math.min(C.interval, 30)) * 1000);
        beat = setInterval(function () { if (masihPemimpin()) rebut(); }, 5000);
        U('onMulai');
        return true;
    }
    function jadwalAmbil() { setTimeout(function () { if (!berjalan && adaOn()) mulai(C, ui, false); }, 10000); }
    function hentiLokal() {
        berjalan = false;
        if (watchId !== null && navigator.geolocation) navigator.geolocation.clearWatch(watchId);
        watchId = null; clearInterval(tick); clearInterval(beat); clearInterval(remind);
        if (wake) { try { wake.release(); } catch (e) {} wake = null; }
        if (pill) pill.style.display = 'none';
    }
    function hentikan() { hentiLokal(); simpanOn(false); outAlerted = false; simpanOut(); U('onBerhenti', 'Pelacakan dihentikan.'); }
    function berhenti(alasan) { hentiLokal(); simpanOn(false); outAlerted = false; simpanOut(); buf = []; U('onBerhenti', alasan); }

    async function jagaLayar() {
        try {
            if (!('wakeLock' in navigator)) return false;
            wake = await navigator.wakeLock.request('screen');
            return true;
        } catch (e) { return false; }
    }
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible' && berjalan && ui && ui.jagaLayar && !wake) jagaLayar();
        if (document.visibilityState === 'visible' && berjalan) detak();
    });
    function mintaNotif() {
        if (!('Notification' in window)) return Promise.resolve('tidak_didukung');
        return Notification.requestPermission();
    }

    // ---- mode ambien: pelacakan berlanjut di halaman guru lain ----
    function mulaiAmbien(cfg) {
        C = cfg;
        if (!adaOn()) return;
        pill = document.createElement('a');
        pill.href = cfg.halaman;
        pill.style.cssText = 'position:fixed;left:12px;bottom:' + (window.innerWidth < 1024 ? 84 : 12) + 'px;z-index:9000;padding:6px 12px;border-radius:999px;background:#115E59;color:#fff;font:700 12px Manrope,system-ui,sans-serif;text-decoration:none;box-shadow:0 2px 8px rgba(0,0,0,.3)';
        pill.textContent = '● Pelacakan KBM aktif';
        document.body.appendChild(pill);
        mulai(cfg, {
            onServer: function (j) {
                var s = j.status; if (!s) return;
                pill.style.background = s.dalam ? '#115E59' : '#B93A0B';
                pill.textContent = (s.dalam ? '● Di area sekolah' : '⚠ Di luar area sekolah') + (s.jarak != null ? ' · ' + s.jarak + ' m' : '');
            },
            onError: function (m) { pill.style.background = '#92400e'; pill.textContent = '! ' + m.slice(0, 60); },
            onBerhenti: function (a) { pill.style.display = 'none'; }
        }, false);
    }

    window.Lacak = {
        mulaiAmbien: mulaiAmbien,
        mulai: function (cfg, antarmuka) { return mulai(cfg, antarmuka, true); },
        hentikan: hentikan, jagaLayar: jagaLayar, mintaNotif: mintaNotif,
        sedangJalan: function () { return berjalan; }, adaOn: function (cfg) { C = C || cfg; return adaOn(); },
        antrian: function () { return buf.length; }
    };
})();
