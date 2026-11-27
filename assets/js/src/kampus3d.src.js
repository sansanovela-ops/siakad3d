/*
 * Kampus 3D untuk Monitoring Kelas. Blok kelas dibuat otomatis dari data kelas (bukan denah asli sekolah).
 * Sumber ini dibundel dengan esbuild menjadi assets/js/kampus3d.js (lihat README, bagian Monitoring Kelas 3D).
 */
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';

const RW = 7, RD = 7, RH = 3.4, SLAB = 0.3, T = 0.22;
const SLOT_X = [-2.55, -0.85, 0.85, 2.55], SLOT_Z = [-0.5, 0.3, 1.1, 1.9, 2.7], MAKS_SISWA = 20;
const WARNA = { mengajar: 0x1E8A7F, belum: 0xE0894A, kosong: 0xB9B4A6, selesai: 0xB9B4A6, istirahat: 0x5B9BD5, jeda: 0xB9B4A6 };
const CSS = { mengajar: '#1E8A7F', belum: '#E0894A', kosong: '#B9B4A6', selesai: '#B9B4A6', istirahat: '#5B9BD5', jeda: '#B9B4A6' };
const MAKS_HALAMAN = 60;

function rng(seed) { let s = seed >>> 0; return function () { s = (s * 1664525 + 1013904223) >>> 0; return s / 4294967296; }; }
function namaPendek(n) { n = String(n || '').split(',')[0].trim(); return n.length > 20 ? n.slice(0, 19) + '…' : n; }

function gambarLabel(sp, teks, warnaCss, tinggi, kecil) {
    var c = sp.userData.canvas, x = c.getContext('2d');
    var f = (kecil ? '600 38px' : '800 46px') + ' Manrope, system-ui, -apple-system, Segoe UI, sans-serif';
    x.font = f;
    var tw = Math.ceil(x.measureText(teks).width), pad = 26, dot = warnaCss ? 46 : 0;
    c.width = tw + pad * 2 + dot; c.height = 84;
    x = c.getContext('2d'); x.font = f; x.textBaseline = 'middle';
    var w = c.width, h = c.height, r = h / 2;
    x.beginPath(); x.moveTo(r, 2); x.lineTo(w - r, 2); x.arc(w - r, h / 2, r - 2, -Math.PI / 2, Math.PI / 2); x.lineTo(r, h - 2); x.arc(r, h / 2, r - 2, Math.PI / 2, -Math.PI / 2); x.closePath();
    x.fillStyle = 'rgba(255,255,255,0.95)'; x.fill(); x.lineWidth = 3; x.strokeStyle = 'rgba(11,63,60,0.18)'; x.stroke();
    if (warnaCss) { x.beginPath(); x.arc(pad + 12, h / 2, 13, 0, Math.PI * 2); x.fillStyle = warnaCss; x.fill(); }
    x.fillStyle = '#0B3F3C'; x.fillText(teks, pad + dot, h / 2 + 2);
    if (sp.material.map) sp.material.map.dispose();
    var tex = new THREE.CanvasTexture(c); tex.colorSpace = THREE.SRGBColorSpace; tex.generateMipmaps = false; tex.minFilter = THREE.LinearFilter;
    sp.material.map = tex; sp.material.needsUpdate = true;
    sp.userData.tinggi = tinggi; sp.userData.rasio = w / h; sp.scale.set(tinggi * w / h, tinggi, 1);
}
function buatLabel(teks, warnaCss, tinggi, kecil) {
    var c = document.createElement('canvas');
    var sp = new THREE.Sprite(new THREE.SpriteMaterial({ transparent: true, depthTest: false, depthWrite: false }));
    sp.userData.canvas = c; sp.renderOrder = 10;
    gambarLabel(sp, teks, warnaCss, tinggi, kecil);
    sp.userData.teks = teks; sp.userData.warna = warnaCss;
    return sp;
}
function ubahLabel(sp, teks, warnaCss, tinggi, kecil) {
    if (sp.userData.teks === teks && sp.userData.warna === warnaCss) return;
    gambarLabel(sp, teks, warnaCss, tinggi, kecil); sp.userData.teks = teks; sp.userData.warna = warnaCss;
}

function webglAda() {
    try { var c = document.createElement('canvas'); return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl'))); } catch (e) { return false; }
}

function buat(el, opsi) {
    opsi = opsi || {};
    if (!webglAda()) return { tersedia: false };
    var renderer;
    try { renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false, powerPreference: 'high-performance', preserveDrawingBuffer: !!opsi.screenshot }); }
    catch (e) { return { tersedia: false }; }
    var kecilLayar = Math.min(el.clientWidth || 800, window.innerWidth) < 700;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, kecilLayar ? 1.5 : 2));
    renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    el.appendChild(renderer.domElement);
    renderer.domElement.style.cssText = 'display:block;width:100%;height:100%;touch-action:none;outline:none';
    renderer.domElement.setAttribute('aria-label', 'Tampilan 3D kampus');

    var scene = new THREE.Scene();
    var LANGIT = 0xDCEBEF;
    scene.background = new THREE.Color(LANGIT);
    scene.fog = new THREE.Fog(LANGIT, 75, 210);
    var camera = new THREE.PerspectiveCamera(42, 1, 0.5, 600);
    var controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true; controls.dampingFactor = 0.08; controls.maxPolarAngle = 1.48; controls.minDistance = 5; controls.maxDistance = 150; controls.screenSpacePanning = true;

    scene.add(new THREE.HemisphereLight(0xffffff, 0x9bb59b, 0.95));
    var sun = new THREE.DirectionalLight(0xfff4e0, 1.55);
    sun.position.set(38, 62, 44); sun.castShadow = true;
    sun.shadow.mapSize.set(kecilLayar ? 1024 : 2048, kecilLayar ? 1024 : 2048);
    sun.shadow.bias = -0.0004; sun.shadow.normalBias = 0.04;
    scene.add(sun); scene.add(sun.target);

    var M = {
        dinding: new THREE.MeshStandardMaterial({ color: 0xF4EFE4, roughness: 0.9 }),
        lantai: new THREE.MeshStandardMaterial({ color: 0xE6DFD0, roughness: 0.95 }),
        atap: new THREE.MeshStandardMaterial({ color: 0xC98B6B, roughness: 0.8 }),
        tanah: new THREE.MeshStandardMaterial({ color: 0x9BCB8D, roughness: 1 }),
        halaman: new THREE.MeshStandardMaterial({ color: 0xEFEADF, roughness: 1 }),
        kaca: new THREE.MeshStandardMaterial({ color: 0x9CD3E0, roughness: 0.2, metalness: 0.2, emissive: 0x2d6f7d, emissiveIntensity: 0.25 }),
        kayu: new THREE.MeshStandardMaterial({ color: 0x9A6A44, roughness: 0.8 }),
        papan: new THREE.MeshStandardMaterial({ color: 0x23544F, roughness: 0.7 }),
        meja: new THREE.MeshStandardMaterial({ color: 0xD9B98C, roughness: 0.8 }),
        batang: new THREE.MeshStandardMaterial({ color: 0x7A5A3A, roughness: 1 }),
        daun: [0x5FA55A, 0x4E9450, 0x6DB066].map(function (c) { return new THREE.MeshStandardMaterial({ color: c, roughness: 1, flatShading: true }); }),
        putih: new THREE.MeshStandardMaterial({ color: 0xFFFFFF, roughness: 0.7 }),
        kubah: new THREE.MeshStandardMaterial({ color: 0x1E8A7F, roughness: 0.5, metalness: 0.1 }),
        kulit: new THREE.MeshStandardMaterial({ color: 0xE8B796, roughness: 0.8 }),
        seragam: new THREE.MeshStandardMaterial({ color: 0xF7F7F2, roughness: 0.8 }),
        merah: new THREE.MeshStandardMaterial({ color: 0xC0392B, roughness: 0.8 }),
        rambut: new THREE.MeshStandardMaterial({ color: 0x2B2420, roughness: 0.9 }),
        pagar: new THREE.MeshStandardMaterial({ color: 0xFFFFFF, roughness: 0.6 }),
        awan: new THREE.MeshStandardMaterial({ color: 0xFFFFFF, roughness: 1, transparent: true, opacity: 0.9 }),
    };
    var G = {
        kotak: new THREE.BoxGeometry(1, 1, 1),
        kapsul: new THREE.CapsuleGeometry(0.26, 0.7, 4, 10),
        kepala: new THREE.SphereGeometry(0.23, 16, 12),
        rambut: new THREE.SphereGeometry(0.245, 16, 12, 0, Math.PI * 2, 0, Math.PI * 0.55),
        silinder: new THREE.CylinderGeometry(1, 1, 1, 16),
        kerucut: new THREE.ConeGeometry(1, 1, 8),
        bola: new THREE.SphereGeometry(1, 10, 8),
    };
    function kotak(mat, sx, sy, sz, x, y, z, parent, bayang) {
        var m = new THREE.Mesh(G.kotak, mat); m.scale.set(sx, sy, sz); m.position.set(x, y, z);
        if (bayang !== false) { m.castShadow = true; m.receiveShadow = true; }
        parent.add(m); return m;
    }

    var kampus = new THREE.Group(); scene.add(kampus);
    var ruang = new Map(), kantorAvatar = [], layoutKunci = '', awanList = [];
    var atapTerbuka = false, terpilih = null, pandangAwal = { pos: new THREE.Vector3(0, 40, 60), tgt: new THREE.Vector3(0, 2, 0) };
    var bukaAnim = 0; // 0 tertutup .. 1 terbuka
    var roofs = [], pilihGaris = null, ext = null, sudahGeser = false;

    // Posisi kamera awal menyesuaikan lebar kampus & rasio layar agar semua bangunan utama masuk bingkai.
    function hitungPandang() {
        if (!ext) return;
        var aspect = camera.aspect || 1.6;
        camera.fov = aspect < 0.8 ? 58 : 42; camera.updateProjectionMatrix();
        var vf = camera.fov * Math.PI / 180, hf = 2 * Math.atan(Math.tan(vf / 2) * aspect);
        var setengah = ext.maxW / 2 + (aspect < 1 ? 10 : 21);
        var dH = setengah / Math.tan(hf / 2), dV = (ext.zMaks / 2 + 17) / Math.tan(vf / 2);
        var d = Math.max(dH, dV * 0.85, 30), pitch = 0.64, cz0 = ext.zMaks / 2 + 2;
        pandangAwal = { pos: new THREE.Vector3(0, 2.5 + Math.sin(pitch) * d, cz0 + 1 + Math.cos(pitch) * d), tgt: new THREE.Vector3(0, 2.5, cz0 + 1) };
    }

    function bersihkan() {
        kampus.traverse(function (o) {
            if (o.isSprite) { if (o.material.map) o.material.map.dispose(); o.material.dispose(); }
        });
        scene.remove(kampus); kampus = new THREE.Group(); scene.add(kampus);
        ruang.clear(); kantorAvatar = []; halamanGrup = null; halamanKunci = ''; awanList = []; roofs = []; pilihGaris = null; terpilih = null;
    }

    function buatAvatar(nama, warna) {
        var g = new THREE.Group();
        var tub = new THREE.Mesh(G.kapsul, new THREE.MeshStandardMaterial({ color: warna, roughness: 0.7 })); tub.position.y = 0.78; tub.castShadow = true; g.add(tub);
        var k = new THREE.Mesh(G.kepala, M.kulit); k.position.y = 1.48; k.castShadow = true; g.add(k);
        var r = new THREE.Mesh(G.rambut, M.rambut); r.position.y = 1.5; r.rotation.x = -0.15; g.add(r);
        var lb = buatLabel(namaPendek(nama), null, 0.7, true); lb.position.y = 2.35; g.add(lb);
        g.userData = { fase: Math.random() * 6.28, label: lb, tub: tub, nama: nama };
        return g;
    }

    function buatSiswa() {
        var g = new THREE.Group();
        var tub = new THREE.Mesh(G.kapsul, M.seragam); tub.position.y = 0.78; g.add(tub);
        var rok = new THREE.Mesh(G.silinder, M.merah); rok.scale.set(0.27, 0.34, 0.27); rok.position.y = 0.36; g.add(rok);
        var k = new THREE.Mesh(G.kepala, M.kulit); k.position.y = 1.48; g.add(k);
        var r = new THREE.Mesh(G.rambut, M.rambut); r.position.y = 1.5; r.rotation.x = -0.15; g.add(r);
        g.scale.setScalar(0.85);
        return g;
    }

    function bangun(daftarKelas) {
        bersihkan();
        var n = daftarKelas.length;
        var perBld = 10, nB = Math.max(1, Math.ceil(n / perBld)), jarakB = RD + 16;
        var maxW = 0, bld = [];
        for (var b = 0; b < nB; b++) {
            var irisan = daftarKelas.slice(b * perBld, (b + 1) * perBld);
            var lantai = irisan.length > 4 ? 2 : 1;
            var bawah = lantai === 2 ? Math.ceil(irisan.length / 2) : irisan.length;
            var atas = irisan.length - bawah;
            var cols = Math.max(bawah, atas, 1);
            bld.push({ irisan: irisan, lantai: lantai, bawah: bawah, atas: atas, cols: cols, z: b * jarakB });
            maxW = Math.max(maxW, cols * RW);
        }
        var zMaks = (nB - 1) * jarakB;
        // tanah & halaman
        var tanah = new THREE.Mesh(new THREE.PlaneGeometry(420, 420), M.tanah); tanah.rotation.x = -Math.PI / 2; tanah.position.y = -0.06; tanah.receiveShadow = true; kampus.add(tanah);
        var halX = maxW + 44, halZ = zMaks + RD + 32, halCz = zMaks / 2 + 8;
        var hal = new THREE.Mesh(new THREE.BoxGeometry(halX, 0.1, halZ), M.halaman); hal.position.set(0, -0.02, halCz); hal.receiveShadow = true; kampus.add(hal);

        bld.forEach(function (B) {
            var W = B.cols * RW;
            kotak(M.lantai, W + 1.2, 0.18, RD + 3.4, 0, -0.02, B.z + 1.2, kampus);
            B.irisan.forEach(function (k, i) {
                var fl = (B.lantai === 2 && i >= B.bawah) ? 1 : 0;
                var col = fl === 0 ? i : i - B.bawah;
                var jml = fl === 0 ? B.bawah : B.atas;
                var cx = (col - (jml - 1) / 2) * RW; // ruang di lantai ini rata tengah
                if (B.lantai === 2) cx = (col - (B.cols - 1) / 2) * RW + (fl === 0 ? (B.cols - B.bawah) * RW / 2 * 0 : 0);
                var y0 = fl * RH, cz = B.z;
                var adaAtas = fl === 0 && B.lantai === 2 && col < B.atas;
                var g = new THREE.Group(); g.position.set(cx, y0, cz); kampus.add(g);
                var h = RH - SLAB, yy = SLAB + h / 2;
                kotak(M.lantai, RW, SLAB, RD, 0, SLAB / 2, 0, g);
                kotak(M.dinding, RW, h, T, 0, yy, -RD / 2 + T / 2, g);
                kotak(M.dinding, T, h, RD, -RW / 2 + T / 2, yy, 0, g);
                kotak(M.dinding, T, h, RD, RW / 2 - T / 2, yy, 0, g);
                kotak(M.dinding, RW, h, T, 0, yy, RD / 2 - T / 2, g);
                // jendela & pintu pada fasad
                kotak(M.kaca, 1.5, 1.1, 0.05, -2.1, SLAB + 1.7, RD / 2 + 0.02, g, false);
                kotak(M.kaca, 1.5, 1.1, 0.05, 2.1, SLAB + 1.7, RD / 2 + 0.02, g, false);
                kotak(M.kayu, 0.95, 1.9, 0.06, 0, SLAB + 0.95, RD / 2 + 0.03, g, false);
                // papan tulis & meja
                kotak(M.papan, 3.4, 1.2, 0.06, 0, SLAB + 1.7, -RD / 2 + T + 0.04, g, false);
                for (var r = 0; r < SLOT_Z.length; r++) for (var c = 0; c < SLOT_X.length; c++) kotak(M.meja, 1.2, 0.62, 0.5, SLOT_X[c], SLAB + 0.31, SLOT_Z[r], g);
                // strip status di tepi atas fasad
                var strip = new THREE.Mesh(G.kotak, new THREE.MeshStandardMaterial({ color: WARNA.kosong, emissive: WARNA.kosong, emissiveIntensity: 0.35, roughness: 0.5 }));
                strip.scale.set(RW - 0.3, 0.32, 0.1); strip.position.set(0, RH - 0.3, RD / 2 + 0.04); g.add(strip);
                // atap (bila tidak ada ruang di atasnya)
                var atap = null;
                if (!adaAtas) {
                    atap = new THREE.Mesh(G.kotak, M.atap); atap.scale.set(RW + 0.7, 0.28, RD + 0.7); atap.position.set(0, RH + 0.14, 0); atap.castShadow = true; atap.receiveShadow = true; g.add(atap); roofs.push(atap);
                }
                var topY = adaAtas ? RH * 0.55 : RH + 1.4;
                var lb = buatLabel(k.nama, CSS.kosong, 1.25);
                lb.position.set(0, topY, adaAtas ? RD / 2 + 1.1 : 0.4); g.add(lb);
                var hit = new THREE.Mesh(G.kotak, new THREE.MeshBasicMaterial({ visible: false })); hit.scale.set(RW, RH, RD); hit.position.set(0, RH / 2, 0); hit.userData.kelasId = k.id; g.add(hit);
                ruang.set(k.id, { id: k.id, group: g, strip: strip, label: lb, hit: hit, lantai: fl + 1, pos: new THREE.Vector3(cx, y0 + RH / 2, cz), avatar: null, avatarNama: null, siswaGrup: null, siswaKunci: '', status: 'kosong', nama: k.nama });
            });
        });

        // pagar keliling (gerbang di depan)
        var pxMin = -halX / 2 + 2, pxMax = halX / 2 - 2, pzMin = halCz - halZ / 2 + 2, pzMax = halCz + halZ / 2 - 2;
        var sisi = [[pxMin, pzMin, pxMax, pzMin], [pxMin, pzMin, pxMin, pzMax], [pxMax, pzMin, pxMax, pzMax]];
        sisi.forEach(function (s) {
            var dx = s[2] - s[0], dz = s[3] - s[1], len = Math.hypot(dx, dz);
            var rail = new THREE.Mesh(G.kotak, M.pagar); rail.scale.set(dx ? len : 0.1, 0.1, dz ? len : 0.1); rail.position.set((s[0] + s[2]) / 2, 0.85, (s[1] + s[3]) / 2); rail.castShadow = true; kampus.add(rail);
            var rail2 = rail.clone(); rail2.position.y = 0.45; kampus.add(rail2);
            var pos = Math.floor(len / 3);
            for (var i = 0; i <= pos; i++) { var t = i / pos; var p = new THREE.Mesh(G.kotak, M.pagar); p.scale.set(0.18, 1.1, 0.18); p.position.set(s[0] + dx * t, 0.55, s[1] + dz * t); p.castShadow = true; kampus.add(p); }
        });
        [[pxMin, pxMin + (pxMax - pxMin) / 2 - 5], [pxMin + (pxMax - pxMin) / 2 + 5, pxMax]].forEach(function (s) {
            var rail = new THREE.Mesh(G.kotak, M.pagar); rail.scale.set(s[1] - s[0], 0.1, 0.1); rail.position.set((s[0] + s[1]) / 2, 0.85, pzMax); kampus.add(rail);
            var rail2 = rail.clone(); rail2.position.y = 0.45; kampus.add(rail2);
            var pos = Math.floor((s[1] - s[0]) / 3);
            for (var i = 0; i <= pos; i++) { var p = new THREE.Mesh(G.kotak, M.pagar); p.scale.set(0.18, 1.1, 0.18); p.position.set(s[0] + (s[1] - s[0]) * i / pos, 0.55, pzMax); kampus.add(p); }
        });
        var gx = pxMin + (pxMax - pxMin) / 2;
        [-5, 5].forEach(function (d) { kotak(M.dinding, 0.6, 2.6, 0.6, gx + d, 1.3, pzMax, kampus); });

        // Musala (kanan) & kantor (kiri)
        var mx = maxW / 2 + 11, kz = zMaks / 2 + 1;
        var ms = new THREE.Group(); ms.position.set(mx, 0, kz); kampus.add(ms);
        kotak(M.lantai, 11, 0.3, 11, 0, 0.1, 0, ms);
        kotak(M.putih, 9, 3.6, 9, 0, 2.0, 0, ms);
        kotak(M.kaca, 1.2, 1.6, 0.05, -2.6, 2.3, 4.52, ms, false); kotak(M.kaca, 1.2, 1.6, 0.05, 2.6, 2.3, 4.52, ms, false); kotak(M.kayu, 1.2, 2.2, 0.06, 0, 1.3, 4.53, ms, false);
        var kb = new THREE.Mesh(new THREE.SphereGeometry(3.4, 28, 16, 0, Math.PI * 2, 0, Math.PI / 2), M.kubah); kb.position.set(0, 3.8, 0); kb.castShadow = true; ms.add(kb);
        var kb2 = new THREE.Mesh(G.silinder, M.kubah); kb2.scale.set(0.12, 1.2, 0.12); kb2.position.set(0, 7.9, 0); ms.add(kb2);
        var mn = new THREE.Mesh(G.silinder, M.putih); mn.scale.set(0.6, 11, 0.6); mn.position.set(6.2, 5.5, -3.8); mn.castShadow = true; ms.add(mn);
        var mn2 = new THREE.Mesh(G.silinder, M.kubah); mn2.scale.set(0.85, 0.5, 0.85); mn2.position.set(6.2, 10.9, -3.8); ms.add(mn2);
        var mn3 = new THREE.Mesh(G.kerucut, M.kubah); mn3.scale.set(0.85, 1.6, 0.85); mn3.position.set(6.2, 12.0, -3.8); ms.add(mn3);
        var lbM = buatLabel('Musala', null, 1.25); lbM.position.set(0, 9.2, 0); ms.add(lbM);

        var kx = -(maxW / 2 + 11);
        var kt = new THREE.Group(); kt.position.set(kx, 0, kz); kampus.add(kt);
        kotak(M.lantai, 13.4, 0.3, 9, 0, 0.1, 0, kt);
        kotak(M.dinding, 11.6, 3.4, 7, 0, 2.0, 0, kt);
        kotak(M.atap, 12.6, 0.3, 8, 0, 3.85, 0, kt);
        [-3.6, 0, 3.6].forEach(function (d) { kotak(M.kaca, 1.6, 1.2, 0.05, d, 2.4, 3.52, kt, false); });
        kotak(M.kayu, 1.0, 2.0, 0.06, 0, 1.3, 3.53, kt, false);
        var lbK = buatLabel('Ruang Guru / Kantor', null, 1.25); lbK.position.set(0, 5.6, 0); kt.add(lbK);
        kampus.userData.kantor = { x: kx, z: kz + 7.5 };

        // jalan setapak dari gerbang ke bangunan
        var jlZ0 = zMaks + RD / 2 + 1.5, jlZ1 = pzMax;
        var jl = new THREE.Mesh(G.kotak, M.lantai); jl.scale.set(5, 0.06, jlZ1 - jlZ0 + 2); jl.position.set(0, 0.05, (jlZ0 + jlZ1) / 2); jl.receiveShadow = true; kampus.add(jl);
        var jl2 = new THREE.Mesh(G.kotak, M.lantai); jl2.scale.set(maxW + 6, 0.06, 4); jl2.position.set(0, 0.05, zMaks + RD / 2 + 2); jl2.receiveShadow = true; kampus.add(jl2);

        // tiang bendera
        var fx = maxW / 2 + 5, fz = zMaks + RD / 2 + 9;
        var tiang = new THREE.Mesh(G.silinder, M.pagar); tiang.scale.set(0.09, 9, 0.09); tiang.position.set(fx, 4.5, fz); tiang.castShadow = true; kampus.add(tiang);
        var m1 = new THREE.Mesh(G.kotak, new THREE.MeshStandardMaterial({ color: 0xD62828, roughness: 0.7, side: THREE.DoubleSide })); m1.scale.set(2.2, 0.7, 0.03); m1.position.set(fx + 1.2, 8.5, fz); kampus.add(m1);
        var m2 = new THREE.Mesh(G.kotak, new THREE.MeshStandardMaterial({ color: 0xFFFFFF, roughness: 0.7, side: THREE.DoubleSide })); m2.scale.set(2.2, 0.7, 0.03); m2.position.set(fx + 1.2, 7.8, fz); kampus.add(m2);

        // pohon (acak tetap), hindari bangunan
        var R = rng(7 + n);
        var area = { x0: pxMin + 1, x1: pxMax - 1, z0: pzMin + 1, z1: pzMax - 1 };
        for (var i = 0, tries = 0; i < 30 && tries < 600; tries++) {
            var px = area.x0 + R() * (area.x1 - area.x0), pz = area.z0 + R() * (area.z1 - area.z0);
            if (Math.abs(px - gx) < 9 && pz > pzMax - 10) continue;
            if (Math.abs(px) < maxW / 2 + 22 && pz > zMaks + RD / 2 + 2 && pz < pzMax - 3) continue; // jaga pandangan ke bangunan
            var dalamBld = false;
            for (var b2 = 0; b2 < bld.length; b2++) { if (Math.abs(px) < bld[b2].cols * RW / 2 + 4 && Math.abs(pz - bld[b2].z) < RD / 2 + 5) dalamBld = true; }
            if (dalamBld || Math.abs(px - mx) < 9 && Math.abs(pz - kz) < 9 || Math.abs(px - kx) < 11 && Math.abs(pz - kz) < 8 || Math.abs(px - fx) < 3 && Math.abs(pz - fz) < 3) continue;
            var tr = new THREE.Group(); tr.position.set(px, 0, pz);
            var s = 0.8 + R() * 0.7;
            var bt = new THREE.Mesh(G.silinder, M.batang); bt.scale.set(0.22 * s, 1.6 * s, 0.22 * s); bt.position.y = 0.8 * s; bt.castShadow = true; tr.add(bt);
            var dn = new THREE.Mesh(G.bola, M.daun[Math.floor(R() * 3)]); dn.scale.set(1.5 * s, 1.5 * s, 1.5 * s); dn.position.y = 2.5 * s; dn.castShadow = true; tr.add(dn);
            kampus.add(tr); i++;
        }
        // awan
        for (var a = 0; a < 6; a++) {
            var cl = new THREE.Group();
            for (var q = 0; q < 4; q++) { var bl = new THREE.Mesh(G.bola, M.awan); bl.scale.set(3 + R() * 2.5, 1.6 + R(), 2.4 + R() * 1.5); bl.position.set(q * 3 - 4.5, R() * 0.8, R() * 2 - 1); cl.add(bl); }
            cl.position.set((R() - 0.5) * 220, 55 + R() * 20, (R() - 0.5) * 160 + 20); cl.userData.v = 0.6 + R() * 0.8; kampus.add(cl); awanList.push(cl);
        }

        // bidang bayangan & kamera awal
        var sx = Math.max(halX, halZ) / 2 + 10;
        var sc = sun.shadow.camera; sc.left = -sx; sc.right = sx; sc.top = sx; sc.bottom = -sx; sc.near = 1; sc.far = 220; sc.updateProjectionMatrix();
        sun.position.set(38, 62, halCz + 44); sun.target.position.set(0, 0, halCz); sun.target.updateMatrixWorld();
        ext = { maxW: maxW, zMaks: zMaks }; sudahGeser = false; hitungPandang(); if (camera.position.lengthSq() < 1) { camera.position.copy(pandangAwal.pos); controls.target.copy(pandangAwal.tgt); }
        controls.maxDistance = Math.max(160, maxW * 3.2 + zMaks);
        pilihGaris = new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(RW + 0.4, RH + 0.4, RD + 0.4)), new THREE.LineBasicMaterial({ color: 0xF59E5B }));
        pilihGaris.visible = false; pilihGaris.renderOrder = 11; pilihGaris.material.depthTest = false; kampus.add(pilihGaris);
        terapkanAtap(true);
    }

    function terapkanAtap(langsung) {
        if (langsung) bukaAnim = atapTerbuka ? 1 : 0;
    }

    function perbaruiRuang(r, k) {
        r.status = k.status;
        var w = WARNA[k.status] || WARNA.kosong, css = CSS[k.status] || CSS.kosong;
        r.strip.material.color.setHex(w); r.strip.material.emissive.setHex(w);
        var sw = k.siswa || { total: 0, hadir: 0, nama: [] };
        var lok = sw.lokasi || 'kelas';
        var ket = lok === 'kelas' && sw.total ? '  ' + sw.hadir + '/' + sw.total : '';
        ubahLabel(r.label, k.nama + ket, css, 1.25);
        var dlm = lok === 'kelas' ? (sw.nama || []) : [];
        var kunci = dlm.slice(0, MAKS_SISWA).join('|');
        if (kunci !== r.siswaKunci) {
            if (r.siswaGrup) r.group.remove(r.siswaGrup);
            r.siswaKunci = kunci; r.siswaGrup = null;
            var n = Math.min(dlm.length, MAKS_SISWA);
            if (n) {
                var grup = new THREE.Group();
                for (var i = 0; i < n; i++) {
                    var a = buatSiswa(), col = i % SLOT_X.length, row = Math.floor(i / SLOT_X.length);
                    a.position.set(SLOT_X[col], SLAB, SLOT_Z[row] + 0.6); a.traverse(function (o) { if (o.isMesh) o.castShadow = true; });
                    grup.add(a);
                }
                r.group.add(grup); r.siswaGrup = grup;
            }
        }
        var perlu = k.status === 'mengajar' && k.guru ? k.guru : null;
        if (perlu && (!r.avatar || r.avatarNama !== perlu + (k.pengganti ? '|p' : ''))) {
            if (r.avatar) { r.group.remove(r.avatar); }
            r.avatar = buatAvatar(perlu, k.pengganti ? 0xE07A3F : 0x1E8A7F);
            r.avatar.position.set(0, SLAB, -RD / 2 + 1.7); r.group.add(r.avatar);
            r.avatarNama = perlu + (k.pengganti ? '|p' : '');
        } else if (!perlu && r.avatar) { r.group.remove(r.avatar); r.avatar = null; r.avatarNama = null; }
    }

    var halamanGrup = null, halamanKunci = '';
    function perbaruiHalaman(daftarKelas) {
        var nama = [];
        daftarKelas.forEach(function (k) { var sw = k.siswa; if (sw && sw.lokasi === 'halaman') (sw.nama || []).forEach(function (x) { nama.push(x); }); });
        nama = nama.slice(0, MAKS_HALAMAN);
        var kunci = nama.join('|') + '#' + (ext ? ext.maxW + ',' + ext.zMaks : '');
        if (kunci === halamanKunci) return;
        halamanKunci = kunci;
        if (halamanGrup) { kampus.remove(halamanGrup); halamanGrup = null; }
        if (!nama.length || !ext) return;
        var grup = new THREE.Group(), R = rng(11 + nama.length);
        var x0 = -(ext.maxW / 2 + 8), x1 = ext.maxW / 2 + 1, z0 = ext.zMaks + RD / 2 + 5.5, z1 = ext.zMaks + RD / 2 + 14;
        nama.forEach(function (nm, i) {
            var a = buatSiswa(); a.scale.setScalar(1.0);
            var px = x0 + R() * (x1 - x0), pz = z0 + R() * (z1 - z0);
            if (Math.abs(px) < 2.8) px += px < 0 ? -3 : 3; // jangan menutup jalan setapak
            a.position.set(px, 0.05, pz); a.rotation.y = R() * Math.PI * 2; a.userData.fase = R() * 6.28;
            a.traverse(function (o) { if (o.isMesh) o.castShadow = true; });
            grup.add(a);
        });
        kampus.add(grup); halamanGrup = grup;
    }

    function perbaruiKantor(daftar) {
        var kunci = daftar.map(function (x) { return x.nama; }).join('|');
        if (perbaruiKantor.kunci === kunci && kantorAvatar.length) return;
        perbaruiKantor.kunci = kunci;
        kantorAvatar.forEach(function (a) { kampus.remove(a); });
        kantorAvatar = [];
        var pos = kampus.userData.kantor; if (!pos) return;
        var maks = 16, tampil = daftar.slice(0, maks);
        tampil.forEach(function (g, i) {
            var av = buatAvatar(g.nama, 0x5B7C99);
            var baris = Math.floor(i / 8), kol = i % 8;
            av.position.set(pos.x + (kol - 3.5) * 1.8, 0.05, pos.z + baris * 2.2); av.rotation.y = 0;
            kampus.add(av); kantorAvatar.push(av);
        });
        if (daftar.length > maks) {
            var lb = buatLabel('+' + (daftar.length - maks) + ' guru lain', null, 0.7, true); lb.position.set(pos.x, 1.2, pos.z + 5); kampus.add(lb); kantorAvatar.push(lb);
        }
    }

    function muat(data) {
        var kunci = data.kelas.map(function (k) { return k.id; }).join(',');
        if (kunci !== layoutKunci) { layoutKunci = kunci; perbaruiKantor.kunci = null; bangun(data.kelas); }
        data.kelas.forEach(function (k) { var r = ruang.get(k.id); if (r) perbaruiRuang(r, k); });
        perbaruiKantor(data.kantor || []);
        perbaruiHalaman(data.kelas);
    }

    // ---- kamera
    var tw = null;
    function terbangKe(pos, tgt, dur) { sudahGeser = true; tw = { t0: performance.now(), dur: dur || 1300, p0: camera.position.clone(), g0: controls.target.clone(), p1: pos, g1: tgt }; }
    function reset() { pilih(null); hitungPandang(); terbangKe(pandangAwal.pos.clone(), pandangAwal.tgt.clone(), 1400); }
    function pilih(id) {
        terpilih = id;
        var r = id != null ? ruang.get(id) : null;
        if (!pilihGaris) return r;
        if (r) { pilihGaris.visible = true; pilihGaris.position.copy(r.pos); } else pilihGaris.visible = false;
        return r;
    }
    function terbang(id) {
        var r = pilih(id); if (!r) return false;
        terbangKe(new THREE.Vector3(r.pos.x, r.pos.y + 9, r.pos.z + 19), r.pos.clone(), 1200);
        return true;
    }
    function atap(buka) { atapTerbuka = !!buka; }
    var turTimer = null, turIdx = 0;
    function tur(aktif) {
        if (turTimer) { clearInterval(turTimer); turTimer = null; }
        if (!aktif) return false;
        var langkah = function () {
            var ids = Array.from(ruang.keys()); if (!ids.length) return;
            var id = ids[turIdx++ % ids.length]; terbang(id); if (opsi.onPilih) opsi.onPilih(id, true);
        };
        langkah(); turTimer = setInterval(langkah, 5200); return true;
    }
    function turAktif() { return !!turTimer; }

    // ---- interaksi
    var ray = new THREE.Raycaster(), ptr = new THREE.Vector2(), down = null;
    function ptrDari(e) { var b = renderer.domElement.getBoundingClientRect(); ptr.set(((e.clientX - b.left) / b.width) * 2 - 1, -((e.clientY - b.top) / b.height) * 2 + 1); }
    function ruangDi(e) {
        ptrDari(e); ray.setFromCamera(ptr, camera);
        var hits = ray.intersectObjects(Array.from(ruang.values()).map(function (r) { return r.hit; }), false);
        return hits.length ? hits[0].object.userData.kelasId : null;
    }
    renderer.domElement.addEventListener('pointerdown', function (e) { down = { x: e.clientX, y: e.clientY }; tw = null; sudahGeser = true; if (turTimer) { tur(false); if (opsi.onTurBerhenti) opsi.onTurBerhenti(); } });
    renderer.domElement.addEventListener('pointerup', function (e) {
        if (!down) return; var dx = e.clientX - down.x, dy = e.clientY - down.y; down = null;
        if (dx * dx + dy * dy > 36) return;
        var id = ruangDi(e); if (id != null) { terbang(id); if (opsi.onPilih) opsi.onPilih(id, false); }
    });
    renderer.domElement.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse' && !down) renderer.domElement.style.cursor = ruangDi(e) != null ? 'pointer' : 'grab'; });

    function ukuran() {
        var w = el.clientWidth || 800, h = el.clientHeight || 500;
        renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix();
        if (ext) { hitungPandang(); if (!sudahGeser && !tw) { camera.position.copy(pandangAwal.pos); controls.target.copy(pandangAwal.tgt); controls.update(); } }
    }
    var ro = new ResizeObserver(ukuran); ro.observe(el); ukuran();

    var jam = new THREE.Clock(), vtmp = new THREE.Vector3();
    function putar() {
        var dt = jam.getDelta(), t = jam.elapsedTime, now = performance.now();
        if (tw) {
            var u = Math.min(1, (now - tw.t0) / tw.dur), e = u < 0.5 ? 4 * u * u * u : 1 - Math.pow(-2 * u + 2, 3) / 2;
            camera.position.lerpVectors(tw.p0, tw.p1, e); controls.target.lerpVectors(tw.g0, tw.g1, e); if (u >= 1) tw = null;
        }
        var sasaran = atapTerbuka ? 1 : 0; bukaAnim += (sasaran - bukaAnim) * Math.min(1, dt * 6); if (Math.abs(sasaran - bukaAnim) < 0.004) bukaAnim = sasaran;
        var op = 1 - 0.72 * bukaAnim, trans = op < 0.995;
        [M.dinding, M.lantai].forEach(function (m) { if (m.transparent !== trans) { m.transparent = trans; m.needsUpdate = true; } m.opacity = op; m.depthWrite = !trans; });
        roofs.forEach(function (r) { r.visible = bukaAnim < 0.5; });
        ruang.forEach(function (r) { if (r.avatar) { r.avatar.position.y = SLAB + Math.sin(t * 2 + r.avatar.userData.fase) * 0.035; } });
        kantorAvatar.forEach(function (a) { if (a.userData && a.userData.fase !== undefined) a.position.y = 0.05 + Math.sin(t * 1.6 + a.userData.fase) * 0.03; });
        awanList.forEach(function (c) { c.position.x += c.userData.v * dt; if (c.position.x > 130) c.position.x = -130; });
        if (pilihGaris && pilihGaris.visible) pilihGaris.material.color.setHex(Math.sin(t * 5) > 0 ? 0xF59E5B : 0xFFD7B3);
        // label nama avatar disembunyikan saat kamera jauh
        var jauh = camera.position.distanceTo(controls.target) > (bukaAnim > 0.5 ? 48 : 30);
        ruang.forEach(function (r) { if (r.avatar) r.avatar.userData.label.visible = !jauh; });
        kantorAvatar.forEach(function (a) { if (a.userData && a.userData.label) a.userData.label.visible = !jauh; });
        // ukuran label mengikuti jarak: tetap terbaca saat jauh, tidak raksasa saat dekat
        kampus.traverse(function (o) {
            if (!o.isSprite || !o.userData.tinggi) return;
            o.getWorldPosition(vtmp);
            var m = Math.max(0.5, Math.min(1.7, camera.position.distanceTo(vtmp) / 32)), th = o.userData.tinggi * m;
            o.scale.set(th * o.userData.rasio, th, 1);
        });
        controls.update(); renderer.render(scene, camera);
    }
    renderer.setAnimationLoop(putar);

    return {
        tersedia: true, muat: muat, atap: atap, atapTerbuka: function () { return atapTerbuka; }, tur: tur, turAktif: turAktif, reset: reset, terbang: terbang, pilih: pilih,
        lantai: function (id) { var r = ruang.get(id); return r ? r.lantai : 1; },
        _pandangAwal: function () { camera.position.copy(pandangAwal.pos); controls.target.copy(pandangAwal.tgt); controls.update(); },
        _kamera: function (px, py, pz, tx, ty, tz) { tw = null; camera.position.set(px, py, pz); controls.target.set(tx, ty, tz); controls.update(); },
        hancurkan: function () { renderer.setAnimationLoop(null); ro.disconnect(); if (turTimer) clearInterval(turTimer); renderer.dispose(); if (renderer.domElement.parentNode) renderer.domElement.parentNode.removeChild(renderer.domElement); },
    };
}

window.Kampus3D = { buat: buat };
