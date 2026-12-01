<?php
require_once __DIR__ . '/../../includes/lacak_view.php';
requireRole(['admin', 'kepala_sekolah']);
$sch = lacak_sekolah();
$cfg = lacak_cfg();
[$kbmA, $kbmB] = lacak_jendela_kbm(date('Y-m-d'));

ui_begin('Live Tracking Guru', 'Posisi guru yang sudah presensi masuk, diperbarui otomatis tiap 15 detik · KBM ' . date('H:i', $kbmA) . '–' . date('H:i', $kbmB));
if (!lacak_aktif()) {
    ui_card_open();
    echo '<p class="text-sm text-gray-700">Fitur pelacakan sedang dinonaktifkan. Aktifkan di Pengaturan &gt; Live Tracking.</p>';
    ui_card_close();
    ui_end();
    exit;
}
if (!$sch) {
    ui_card_open();
    echo '<p class="text-sm text-amber-700">Titik lokasi sekolah belum diatur (Pengaturan &gt; Kehadiran Guru).</p>';
    ui_card_close();
    ui_end();
    exit;
}
echo lacak_leaflet_assets();
$zona = db_all('SELECT nama, lat, lng, radius_m FROM lacak_zona WHERE aktif = 1');
?>
<div id="lvAlert" class="mb-4 hidden"></div>
<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-5" id="lvStat"></div>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <div class="bg-white shadow-sm rounded-lg p-3">
            <div id="lvPeta" style="height:520px" class="rounded-md border border-gray-200"></div>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                <span><span class="inline-block h-2 w-2 rounded-full bg-green-600"></span> di sekolah · <span class="inline-block h-2 w-2 rounded-full bg-red-600"></span> di luar radius · <span class="inline-block h-2 w-2 rounded-full bg-amber-500"></span> tidak ada data</span>
                <label class="inline-flex items-center gap-2"><input type="checkbox" id="lvSuara" class="rounded border-gray-300"> Bunyikan alarm saat ada guru keluar radius</label>
                <span id="lvUpdate"></span>
            </div>
        </div>
    </div>
    <div>
        <div class="bg-white shadow-sm rounded-lg">
            <div class="border-b border-gray-200 px-4 py-3 font-semibold text-gray-800">Guru hari ini</div>
            <ul id="lvDaftar" class="max-h-[560px] divide-y divide-gray-100 overflow-y-auto text-sm"></ul>
        </div>
    </div>
</div>
<script>
window.addEventListener('load', function () {
    var SCH = <?= json_encode($sch) ?>, ZONA = <?= json_encode($zona, JSON_UNESCAPED_UNICODE) ?>, CSRF = <?= json_encode(csrf_token()) ?>;
    var URL_API = <?= json_encode(BASE_PATH . '/api/lacak_status.php') ?>, URL_RIWAYAT = <?= json_encode(BASE_PATH . '/pages/sdm/lacak_riwayat.php') ?>, HARI = <?= json_encode(date('Y-m-d')) ?>;
    var map = null;
    if (typeof L !== 'undefined' && typeof Peta !== 'undefined') { map = Peta.buat('lvPeta', SCH.lat, SCH.lng, 17); Peta.sekolah(map, SCH); ZONA.forEach(function (z) { Peta.zona(map, z); }); }
    else { var pb = document.getElementById('lvPeta'); pb.style.cssText += ';display:flex;align-items:center;justify-content:center;padding:16px;text-align:center'; pb.textContent = 'Peta tidak dapat dimuat: berkas assets/vendor/leaflet dan assets/js/peta.js belum ada di server. Unggah folder tersebut, lalu muat ulang. Daftar guru di samping tetap berfungsi.'; }
    var markers = {}, lastUnread = null, fitted = false, ctx = null;
    var LBL = { dalam: ['Di sekolah', 'bg-green-100 text-green-800', '#16a34a'], luar: ['Di luar radius', 'bg-red-100 text-red-800', '#dc2626'],
        tidak_ada_data: ['Tidak ada data', 'bg-amber-100 text-amber-800', '#f59e0b'], belum_melacak: ['Belum melacak', 'bg-amber-100 text-amber-800', '#f59e0b'],
        belum_presensi: ['Belum presensi', 'bg-gray-100 text-gray-700', '#9ca3af'], pulang: ['Sudah pulang', 'bg-blue-100 text-blue-800', '#2563eb'],
        non_hadir: ['Tidak hadir', 'bg-purple-100 text-purple-800', '#9333ea'], di_luar_kbm: ['Di luar jam KBM', 'bg-gray-100 text-gray-700', '#9ca3af'] };
    function el(t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; }
    function bunyi() {
        if (!document.getElementById('lvSuara').checked) return;
        try { var AC = window.AudioContext || window.webkitAudioContext; ctx = ctx || new AC(); var t = ctx.currentTime;
            for (var i = 0; i < 3; i++) { var o = ctx.createOscillator(), g = ctx.createGain(); o.frequency.value = 880; o.connect(g); g.connect(ctx.destination);
                g.gain.setValueAtTime(0.0001, t + i * 0.35); g.gain.exponentialRampToValueAtTime(0.4, t + i * 0.35 + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t + i * 0.35 + 0.28); o.start(t + i * 0.35); o.stop(t + i * 0.35 + 0.3); } } catch (e) {}
    }
    document.getElementById('lvSuara').addEventListener('change', function () { if (this.checked) bunyi(); });
    function post(body) {
        return fetch(URL_API, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(body) }).then(function (r) { return r.json(); });
    }
    function gambar(d) {
        var jml = { dalam: 0, luar: 0, hilang: 0, lain: 0 };
        d.guru.forEach(function (g) { if (g.kondisi === 'dalam') jml.dalam++; else if (g.kondisi === 'luar') jml.luar++; else if (g.kondisi === 'tidak_ada_data' || g.kondisi === 'belum_melacak') jml.hilang++; else jml.lain++; });
        var st = document.getElementById('lvStat'); st.textContent = '';
        [['Di sekolah', jml.dalam, 'text-green-600 bg-green-100'], ['Di luar radius', jml.luar, 'text-red-600 bg-red-100'], ['Tanpa data', jml.hilang, 'text-amber-600 bg-amber-100'],
            ['Belum/Tidak hadir/Pulang', jml.lain, 'text-gray-600 bg-gray-100'], ['Peringatan belum dibaca', d.belum_dibaca, 'text-red-600 bg-red-100']].forEach(function (x) {
            var c = el('div', 'bg-white rounded-lg shadow-sm p-4'); c.appendChild(el('div', 'text-xs uppercase tracking-wide text-gray-500', x[0]));
            var n = el('div', 'mt-1 inline-block rounded-md px-3 py-1 text-xl font-bold ' + x[2], String(x[1])); c.appendChild(n); st.appendChild(c); });
        // peringatan
        var box = document.getElementById('lvAlert'); box.textContent = '';
        var tak = d.peringatan.filter(function (p) { return !p.dibaca || p.berlangsung; });
        if (tak.length) {
            box.className = 'mb-4 rounded-lg border border-red-300 bg-red-50 p-4';
            var h = el('div', 'mb-2 flex items-center justify-between'); h.appendChild(el('div', 'font-semibold text-red-800', '⚠ Guru keluar area sekolah saat jam KBM'));
            var bt = el('button', 'rounded-md bg-white px-3 py-1 text-xs font-medium text-red-700 ring-1 ring-red-300 hover:bg-red-100', 'Tandai semua sudah dibaca'); bt.type = 'button';
            bt.onclick = function () { post({ op: 'baca' }).then(ambil); }; h.appendChild(bt); box.appendChild(h);
            tak.forEach(function (p) {
                var r = el('div', 'flex flex-wrap items-center justify-between gap-2 border-t border-red-200 py-1 text-sm text-red-900');
                var teks = p.nama + ' keluar sejak ' + p.mulai + (p.berlangsung ? ' (masih di luar' : ' (kembali ' + p.selesai) + (p.jarak_m != null ? ', ' + p.jarak_m + ' m' : '') + ')' + (p.zona ? ' · ' + p.zona : '') + (p.keterangan ? ' · ' + p.keterangan : '');
                r.appendChild(el('span', '', teks));
                var a = el('a', 'text-xs font-medium text-red-700 underline', 'Lihat riwayat'); a.href = URL_RIWAYAT + '?guru=' + encodeURIComponent(p.id_guru) + '&tanggal=' + HARI; r.appendChild(a); box.appendChild(r);
            });
        } else { box.className = 'hidden'; }
        if (lastUnread !== null && d.belum_dibaca > lastUnread) bunyi();
        lastUnread = d.belum_dibaca;
        // daftar + marker
        var ul = document.getElementById('lvDaftar'); ul.textContent = '';
        var urut = { luar: 0, tidak_ada_data: 1, belum_melacak: 2, dalam: 3, belum_presensi: 4, di_luar_kbm: 5, pulang: 6, non_hadir: 7 };
        d.guru.slice().sort(function (a, b) { return (urut[a.kondisi] - urut[b.kondisi]) || a.nama.localeCompare(b.nama); }).forEach(function (g) {
            var L = LBL[g.kondisi]; var li = el('li', 'px-4 py-2 hover:bg-gray-50');
            var top = el('div', 'flex items-center justify-between gap-2'); var nm = el('button', 'text-left font-medium text-gray-900 hover:text-green-700', g.nama); nm.type = 'button';
            nm.onclick = function () { if (map && g.lat != null) { map.setView([g.lat, g.lng], 18); if (markers[g.id_guru]) markers[g.id_guru].openTooltip(); } };
            top.appendChild(nm); top.appendChild(el('span', 'rounded-full px-2 py-0.5 text-xs font-medium ' + L[1], L[0])); li.appendChild(top);
            var sub = [];
            if (g.masuk) sub.push('masuk ' + g.masuk); if (g.jarak != null) sub.push(g.jarak + ' m dari sekolah'); if (g.terakhir) sub.push('data ' + g.terakhir); if (g.info) sub.push(g.info);
            if (sub.length) li.appendChild(el('div', 'mt-0.5 text-xs text-gray-500', sub.join(' · ')));
            if (g.kondisi !== 'belum_presensi' && g.kondisi !== 'non_hadir') { var a = el('a', 'text-xs text-green-700 hover:underline', 'Riwayat hari ini'); a.href = URL_RIWAYAT + '?guru=' + encodeURIComponent(g.id_guru) + '&tanggal=' + HARI; li.appendChild(a); }
            ul.appendChild(li);
            if (map && g.lat != null && (g.kondisi === 'dalam' || g.kondisi === 'luar' || g.kondisi === 'tidak_ada_data')) {
                var tip = g.nama + ' — ' + L[0] + (g.info ? ' · ' + g.info : '');
                if (markers[g.id_guru]) { markers[g.id_guru].setLatLng([g.lat, g.lng]).setStyle({ fillColor: L[2] }).setTooltipContent(tip); }
                else { markers[g.id_guru] = Peta.titik(map, g.lat, g.lng, L[2], tip, 9); }
            } else if (map && markers[g.id_guru]) { map.removeLayer(markers[g.id_guru]); delete markers[g.id_guru]; }
        });
        if (map && !fitted) { var pts = Object.keys(markers).map(function (k) { return markers[k].getLatLng(); }); pts.push([SCH.lat, SCH.lng]); map.fitBounds(pts, { padding: [30, 30], maxZoom: 18 }); fitted = true; }
        document.getElementById('lvUpdate').textContent = 'Diperbarui ' + d.sekarang;
    }
    function ambil() { post({ op: 'live' }).then(function (d) { if (d && d.ok) gambar(d); }).catch(function () { document.getElementById('lvUpdate').textContent = 'Gagal memperbarui…'; }); }
    ambil(); setInterval(ambil, 15000);
});
</script>
<?php
ui_end();
