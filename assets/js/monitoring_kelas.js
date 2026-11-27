/* Antarmuka Monitoring Kelas: jam, statistik, daftar kelas (cari/saring/halaman) dan kendali scene 3D. */
(function () {
    'use strict';
    var UKURAN = 6;
    var S = { data: null, cari: '', saring: 'semua', hal: 1, terpilih: null, offset: 0, k3d: null, atap: false };

    function $(id) { return document.getElementById(id); }
    function h(tag, cls, teks) { var e = document.createElement(tag); if (cls) e.className = cls; if (teks != null) e.textContent = teks; return e; }
    function semua(sel, fn) { Array.prototype.forEach.call(document.querySelectorAll(sel), fn); }
    function nama(n) { return String(n || '').split(',')[0].trim(); }

    var BADGE = {
        mengajar: ['Mengajar', 'bg-green-100 text-green-800'],
        belum: ['Belum check-in', 'bg-[#FDE9DC] text-[#7A3412]'],
        kosong: ['Tanpa jadwal', 'bg-gray-100 text-gray-600'],
        istirahat: ['Istirahat', 'bg-sky-100 text-sky-800'],
        jeda: ['Menunggu JP', 'bg-gray-100 text-gray-600'],
        selesai: ['Selesai / pulang', 'bg-gray-100 text-gray-600']
    };

    function jpTeks(d) {
        var f = d.fase;
        if (f === 'istirahat') return [d.fase_label + ' · guru & siswa di luar kelas', 'bg-sky-100 text-sky-800'];
        if (f === 'pergantian') return ['Pergantian jam pelajaran · guru berpindah kelas', 'bg-gray-100 text-gray-600'];
        if (f === 'pulang') return [d.fase_label + ' · kelas kosong', 'bg-gray-100 text-gray-600'];
        if (f === 'sebelum') return [d.fase_label, 'bg-[#FDE9DC] text-[#7A3412]'];
        if (!d.jp || f === 'tanpa_jadwal') return ['Tidak ada jadwal hari ini', 'bg-gray-100 text-gray-600'];
        if (d.jp.status === 'berlangsung') return ['Jam ke-' + d.jp.jam_ke + ' berlangsung · ' + d.jp.mulai + '–' + d.jp.selesai, 'bg-green-100 text-green-800'];
        if (d.jp.status === 'berikutnya') return ['Jam ke-' + d.jp.jam_ke + ' dimulai ' + d.jp.mulai, 'bg-[#FDE9DC] text-[#7A3412]'];
        return ['KBM hari ini selesai (jam ke-' + d.jp.jam_ke + ' terakhir)', 'bg-gray-100 text-gray-600'];
    }

    function tampilJam() {
        var d = new Date(Date.now() + S.offset), p = function (x) { return (x < 10 ? '0' : '') + x; };
        $('jam').textContent = p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    }

    function isiStat() {
        var d = S.data, r = d.ringkas;
        semua('[data-stat]', function (e) { var k = e.getAttribute('data-stat'); e.textContent = k === 'siswa' ? r.siswa_hadir + '/' + r.siswa_total : r[k]; });
        $('tgl').textContent = d.tgl_teks || '';
        var sj = $('statJudul'); if (sj) sj.textContent = d.fase === 'kbm' ? 'Statistik JP berlangsung' : 'Statistik · di luar jam pelajaran';
        var j = jpTeks(d), b = $('jpInfo'); b.textContent = j[0]; b.className = 'mt-2 inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ' + j[1];
    }

    function terfilter() {
        var q = S.cari.trim().toLowerCase();
        return S.data.kelas.filter(function (k) {
            if (S.saring === 'pengganti' ? !k.pengganti : (S.saring !== 'semua' && k.status !== S.saring)) return false;
            if (!q) return true;
            return [k.nama, k.mapel, k.guru, k.guru_jadwal].join(' ').toLowerCase().indexOf(q) >= 0;
        });
    }

    function kartu(k) {
        var sel = S.terpilih === k.id;
        var c = h('article', 'flex gap-3 rounded-2xl p-3 ring-1 transition ' + (sel ? 'bg-green-50 ring-green-600' : 'bg-white ring-gray-200 hover:bg-gray-50'));
        c.setAttribute('data-id', k.id);
        var f;
        if (k.foto) {
            f = h('button', 'relative h-[84px] w-[84px] flex-none overflow-hidden rounded-xl bg-gray-100'); f.type = 'button'; f.setAttribute('aria-label', 'Lihat foto check-in kelas ' + k.nama);
            var im = h('img', 'h-full w-full object-cover'); im.src = k.foto; im.alt = 'Foto kelas ' + k.nama; im.loading = 'lazy'; f.appendChild(im);
            f.addEventListener('click', function () { buka(k); });
        } else {
            f = h('div', 'flex h-[84px] w-[84px] flex-none flex-col items-center justify-center rounded-xl bg-gray-100 text-gray-400');
            var ic = h('i', 'fa-regular fa-image text-xl'); f.appendChild(ic); f.appendChild(h('span', 'mt-1 text-[10px] font-semibold', k.status === 'kosong' ? 'Tanpa jadwal' : (k.status === 'belum' ? 'Belum ada foto' : (BADGE[k.status] || BADGE.kosong)[0])));
        }
        c.appendChild(f);
        var b = h('div', 'min-w-0 flex-1');
        var atas = h('div', 'flex items-start justify-between gap-2');
        atas.appendChild(h('h3', 'truncate text-[15px] font-extrabold text-gray-900', 'Kelas ' + k.nama));
        var bd = BADGE[k.status] || BADGE.kosong; atas.appendChild(h('span', 'flex-none rounded-full px-2 py-0.5 text-[11px] font-bold ' + bd[1], bd[0]));
        b.appendChild(atas);
        b.appendChild(h('div', 'truncate text-sm font-semibold text-gray-700', k.mapel || (k.status === 'kosong' ? '—' : '')));
        b.appendChild(h('div', 'truncate text-sm text-gray-600', k.guru ? nama(k.guru) : (k.status === 'kosong' ? (k.wali ? 'Wali: ' + nama(k.wali) : '') : '')));
        var sw = k.siswa || { total: 0 };
        if (sw.total) b.appendChild(h('div', 'mt-0.5 text-xs font-semibold text-gray-600', 'Siswa hadir ' + sw.hadir + '/' + sw.total + (sw.sakit || sw.izin || sw.alfa ? ' · S' + sw.sakit + ' I' + sw.izin + ' A' + sw.alfa : '') + (sw.hadir && sw.lokasi === 'halaman' ? ' · di halaman' : (sw.hadir && sw.lokasi === 'pulang' ? ' · sudah pulang' : ''))));
        var tags = h('div', 'mt-1.5 flex flex-wrap items-center gap-1.5');
        if (k.pengganti) tags.appendChild(h('span', 'rounded-full bg-[#FDE9DC] px-2 py-0.5 text-[11px] font-bold text-[#5C2208]', 'Menggantikan ' + nama(k.guru_jadwal)));
        if (k.status === 'mengajar') tags.appendChild(h('span', 'rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600', 'Pukul ' + k.waktu + (k.telat > 0 ? ' · telat ' + k.telat + ' mnt' : '')));
        var lt = S.k3d && S.k3d.tersedia ? S.k3d.lantai(k.id) : null;
        if (lt) tags.appendChild(h('span', 'rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600', 'Lantai ' + lt));
        var t3 = h('button', 'ml-auto inline-flex items-center rounded-full bg-green-600 px-3 py-1 text-xs font-bold text-white hover:bg-green-700'); t3.type = 'button';
        t3.innerHTML = '<i class="fa-solid fa-cube mr-1.5"></i>3D'; t3.setAttribute('aria-label', 'Tampilkan kelas ' + k.nama + ' di 3D');
        t3.addEventListener('click', function () { pilih(k.id, true); });
        if (S.k3d && S.k3d.tersedia) tags.appendChild(t3);
        b.appendChild(tags);
        c.appendChild(b);
        return c;
    }

    function gambarDaftar() {
        var daf = terfilter(), n = daf.length, hal = Math.max(1, Math.ceil(n / UKURAN));
        if (S.hal > hal) S.hal = hal;
        $('jmlKelas').textContent = S.data.kelas.length + ' kelas';
        var w = $('daftar'); w.textContent = '';
        if (!n) { w.appendChild(h('p', 'rounded-2xl bg-gray-50 p-6 text-center text-sm text-gray-600', S.data.kelas.length ? 'Tidak ada kelas yang cocok.' : 'Belum ada data kelas pada tahun ajaran aktif.')); }
        daf.slice((S.hal - 1) * UKURAN, S.hal * UKURAN).forEach(function (k) { w.appendChild(kartu(k)); });
        var p = $('pager'); p.textContent = '';
        if (hal > 1) {
            var prev = h('button', 'rounded-full bg-gray-100 px-4 py-2 font-bold text-gray-700 hover:bg-gray-200 disabled:opacity-40', '‹ Sebelumnya'), next = h('button', 'rounded-full bg-gray-100 px-4 py-2 font-bold text-gray-700 hover:bg-gray-200 disabled:opacity-40', 'Berikutnya ›');
            prev.type = next.type = 'button'; prev.disabled = S.hal <= 1; next.disabled = S.hal >= hal;
            prev.addEventListener('click', function () { S.hal--; gambarDaftar(); }); next.addEventListener('click', function () { S.hal++; gambarDaftar(); });
            p.appendChild(prev); p.appendChild(h('span', 'text-xs font-semibold text-gray-600', 'Halaman ' + S.hal + ' dari ' + hal)); p.appendChild(next);
        }
    }

    function pilih(id, geser) {
        S.terpilih = id;
        if (S.k3d && S.k3d.tersedia) S.k3d.terbang(id);
        var daf = terfilter(), i = daf.findIndex(function (k) { return k.id === id; });
        if (i < 0) { S.cari = ''; S.saring = 'semua'; $('cari').value = ''; $('saring').value = 'semua'; daf = terfilter(); i = daf.findIndex(function (k) { return k.id === id; }); }
        if (i >= 0) S.hal = Math.floor(i / UKURAN) + 1;
        gambarDaftar();
        if (geser) { var k = $('k3dKanvas'); if (k && window.innerWidth < 1024) k.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    }

    function buka(k) {
        $('lbFoto').src = k.foto; $('lbCap').textContent = 'Kelas ' + k.nama + ' · ' + (k.mapel || '') + ' · ' + nama(k.guru) + ' · ' + k.waktu;
        var l = $('lightbox'); l.classList.remove('hidden'); l.classList.add('flex'); $('lbTutup').focus();
    }
    function tutup() { var l = $('lightbox'); l.classList.add('hidden'); l.classList.remove('flex'); $('lbFoto').removeAttribute('src'); }

    function terapkan(d) {
        S.data = d;
        S.offset = (function () { var p = d.waktu.split(':'), s = new Date(); s.setHours(+p[0], +p[1], +p[2], 0); return s.getTime() - Date.now(); })();
        if (S.k3d && S.k3d.tersedia) S.k3d.muat(d);
        isiStat(); gambarDaftar(); tampilJam();
    }

    function ambil() {
        if (document.hidden) return;
        fetch(S.api, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) {
            if (r.status === 401) { location.reload(); return null; }
            return r.json();
        }).then(function (j) { if (j && j.ok) terapkan(j); }).catch(function () { });
    }

    function mulai(cfg) {
        S.api = cfg.api;
        var kv = $('k3dKanvas');
        S.k3d = (window.Kampus3D ? window.Kampus3D.buat(kv, {
            screenshot: /[?&]ss=1/.test(location.search),
            onPilih: function (id, otomatis) { S.terpilih = id; var daf = terfilter(), i = daf.findIndex(function (k) { return k.id === id; }); if (i >= 0) S.hal = Math.floor(i / UKURAN) + 1; gambarDaftar(); },
            onTurBerhenti: function () { setTur(false); }
        }) : { tersedia: false });
        if (!S.k3d.tersedia) { $('k3dTanpaGl').classList.remove('hidden'); $('k3dTanpaGl').classList.add('flex'); ['btnAtap', 'btnTur', 'btnReset'].forEach(function (i) { $(i).classList.add('hidden'); }); }
        window.__k3d = S.k3d;
        function setAtap(b) { S.atap = b; S.k3d.atap(b); var e = $('btnAtap'); e.setAttribute('aria-pressed', b); var t = b ? 'Tutup atap' : 'Buka atap'; e.querySelector('span').textContent = t; e.title = t; e.setAttribute('aria-label', t); }
        function setTur(b) { var e = $('btnTur'); if (b) S.k3d.tur(true); else if (S.k3d.tersedia) S.k3d.tur(false); e.setAttribute('aria-pressed', b); var t = b ? 'Hentikan tur' : 'Tur otomatis'; e.querySelector('span').textContent = t; e.title = t; e.setAttribute('aria-label', t); e.classList.toggle('ring-2', b); e.classList.toggle('ring-green-600', b); }
        $('btnAtap').addEventListener('click', function () { setAtap(!S.atap); });
        $('btnTur').addEventListener('click', function () { setTur($('btnTur').getAttribute('aria-pressed') !== 'true'); });
        $('btnReset').addEventListener('click', function () { S.terpilih = null; S.k3d.tur(false); setTur(false); S.k3d.reset(); gambarDaftar(); });
        $('cari').addEventListener('input', function (e) { S.cari = e.target.value; S.hal = 1; gambarDaftar(); });
        $('saring').addEventListener('change', function (e) { S.saring = e.target.value; S.hal = 1; gambarDaftar(); });
        $('lbTutup').addEventListener('click', tutup);
        $('lightbox').addEventListener('click', function (e) { if (e.target === $('lightbox')) tutup(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
        terapkan(cfg.data);
        if (S.k3d.tersedia) S.k3d._pandangAwal();
        setInterval(tampilJam, 1000);
        setInterval(ambil, 15000);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) ambil(); });
    }

    window.MonitorKelas = { mulai: mulai };
})();
