/* Pembantu peta (Leaflet). Ubin peta OpenStreetMap butuh internet di perangkat pengguna;
   bila tidak ada, lingkaran sekolah/zona dan titik tetap tergambar di latar kosong. */
(function () {
    'use strict';
    function buat(id, lat, lng, zoom) {
        var map = L.map(id, { zoomControl: true, attributionControl: true }).setView([lat, lng], zoom || 17);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
        return map;
    }
    function sekolah(map, s) {
        return L.circle([s.lat, s.lng], { radius: s.radius, color: '#16a34a', weight: 2, fillColor: '#16a34a', fillOpacity: 0.07, dashArray: '6 4' })
            .addTo(map).bindTooltip('Area sekolah (radius ' + s.radius + ' m)');
    }
    function zona(map, z) {
        return L.circle([z.lat, z.lng], { radius: z.radius_m, color: '#2563eb', weight: 1, fillColor: '#2563eb', fillOpacity: 0.12 })
            .addTo(map).bindTooltip(z.nama);
    }
    function titik(map, lat, lng, warna, label, r) {
        var m = L.circleMarker([lat, lng], { radius: r || 8, color: '#fff', weight: 2, fillColor: warna, fillOpacity: 0.95 }).addTo(map);
        if (label) m.bindTooltip(label);
        return m;
    }
    window.Peta = { buat: buat, sekolah: sekolah, zona: zona, titik: titik };
})();
