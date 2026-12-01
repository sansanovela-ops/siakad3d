<?php
/** Tampilan riwayat lokasi satu guru pada satu tanggal (peta jalur + titik diam + garis waktu). */
require_once __DIR__ . '/ui.php';

function lacak_leaflet_assets(): string
{
    return '<link rel="stylesheet" href="' . BASE_PATH . '/assets/vendor/leaflet/leaflet.css">'
        . '<script src="' . BASE_PATH . '/assets/vendor/leaflet/leaflet.js"></script>'
        . '<script src="' . BASE_PATH . '/assets/js/peta.js"></script>';
}

function lacak_badge_jenis(string $j): string
{
    return [
        'diam' => ui_badge('Diam', 'blue'),
        'keluar' => ui_badge('Keluar radius', 'red'),
        'sinyal_hilang' => ui_badge('Data terputus', 'orange'),
    ][$j] ?? ui_badge($j);
}

function lacak_render_riwayat(string $idg, string $tgl): void
{
    $sch = lacak_sekolah();
    $kej = lacak_kejadian($idg, $tgl);
    $jalur = lacak_jalur($idg, $tgl);
    $nTitik = (int)db_val('SELECT COUNT(*) FROM lacak_lokasi WHERE id_guru = ? AND tanggal = ?', [$idg, $tgl]);
    $now = time();
    $durMenit = function (array $k) use ($now): int {
        $akhir = $k['berlangsung'] ? max(strtotime($k['selesai']), min($now, strtotime($k['selesai']))) : strtotime($k['selesai']);
        return max(0, (int)round(($akhir - strtotime($k['mulai'])) / 60));
    };
    $jmlKeluar = $menitLuar = $menitDiam = $menitHilang = 0;
    foreach ($kej as $k) {
        $d = $durMenit($k);
        if ($k['jenis'] === 'keluar') {
            $menitLuar += $d;
            $jmlKeluar += $k['dalam_kbm'] ? 1 : 0;
        } elseif ($k['jenis'] === 'diam') {
            $menitDiam += $d;
        } else {
            $menitHilang += $d;
        }
    }
    $pres = db_one('SELECT jam_masuk, jam_pulang FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$idg, $tgl]);

    echo '<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-5">'
        . ui_stat('Titik terekam', $nTitik, 'fa-location-dot', 'blue')
        . ui_stat('Keluar radius (KBM)', $jmlKeluar . ' kali', 'fa-person-walking-arrow-right', $jmlKeluar ? 'red' : 'green')
        . ui_stat('Total di luar radius', lacak_durasi($menitLuar), 'fa-road', $menitLuar ? 'orange' : 'green')
        . ui_stat('Total diam', lacak_durasi($menitDiam), 'fa-hourglass-half', 'purple')
        . ui_stat('Data terputus', lacak_durasi($menitHilang), 'fa-signal', $menitHilang ? 'yellow' : 'green') . '</div>';

    echo lacak_leaflet_assets();
    ui_card_open('Peta Jalur · ' . tgl_indo($tgl, true) . ($pres && $pres['jam_masuk'] ? ' · masuk ' . substr($pres['jam_masuk'], 0, 5) . ($pres['jam_pulang'] ? ', pulang ' . substr($pres['jam_pulang'], 0, 5) : '') : ''));
    if (!$jalur) {
        echo '<p class="text-sm text-gray-600">Tidak ada titik lokasi pada tanggal ini. Pelacakan hanya berjalan setelah presensi masuk dan selama halaman aplikasi terbuka di HP guru.</p>';
    } else {
        $diam = [];
        foreach ($kej as $k) {
            if ($k['jenis'] === 'diam') {
                $diam[] = ['lat' => (float)$k['lat'], 'lng' => (float)$k['lng'], 'zona' => $k['zona'], 'dari' => substr($k['mulai'], 11, 5), 'sampai' => substr($k['selesai'], 11, 5), 'menit' => $durMenit($k)];
            }
        }
        $data = [
            'sekolah' => $sch,
            'zona' => db_all('SELECT nama, lat, lng, radius_m FROM lacak_zona WHERE aktif = 1'),
            'titik' => array_map(fn($r) => [(float)$r['lat'], (float)$r['lng'], (int)$r['di_dalam'], substr($r['waktu'], 11, 5)], $jalur),
            'diam' => $diam,
        ];
        echo '<div id="lrPeta" style="height:440px" class="rounded-md border border-gray-200"></div>'
            . '<p class="mt-2 text-xs text-gray-500"><span class="inline-block h-2 w-4 rounded bg-blue-600 align-middle"></span> jalur · <span class="inline-block h-2 w-2 rounded-full bg-red-600 align-middle"></span> titik di luar radius · '
            . '<span class="inline-block h-2 w-2 rounded-full bg-purple-600 align-middle"></span> tempat diam (angka = urutan pada tabel di bawah).</p>';
        echo '<script>window.addEventListener("load",function(){var D=' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) . ';'
            . 'if(typeof L==="undefined"||typeof Peta==="undefined"){document.getElementById("lrPeta").textContent="Peta tidak dapat dimuat: berkas assets/vendor/leaflet belum ada di server.";return;}var first=D.titik[0];var map=Peta.buat("lrPeta",first[0],first[1],17);var b=[];'
            . 'if(D.sekolah){Peta.sekolah(map,D.sekolah);}D.zona.forEach(function(z){Peta.zona(map,z);});'
            . 'var ll=D.titik.map(function(p){return [p[0],p[1]];});L.polyline(ll,{color:"#2563eb",weight:3,opacity:.8}).addTo(map);b=b.concat(ll);'
            . 'D.titik.forEach(function(p){if(!p[2]){Peta.titik(map,p[0],p[1],"#dc2626","Di luar radius · "+p[3],4);}});'
            . 'Peta.titik(map,first[0],first[1],"#16a34a","Titik pertama · "+first[3],7);var last=D.titik[D.titik.length-1];Peta.titik(map,last[0],last[1],"#111827","Titik terakhir · "+last[3],7);'
            . 'D.diam.forEach(function(d,i){var m=Peta.titik(map,d.lat,d.lng,"#9333ea",(i+1)+". Diam di "+d.zona+" · "+d.dari+"–"+d.sampai+" ("+d.menit+" mnt)",10);b.push([d.lat,d.lng]);m.bindTooltip(String(i+1),{permanent:true,direction:"center",className:"lr-no"});});'
            . 'if(D.sekolah){b.push([D.sekolah.lat,D.sekolah.lng]);}map.fitBounds(b,{padding:[30,30],maxZoom:18});});</script>'
            . '<style>.lr-no{background:transparent;border:0;box-shadow:none;color:#fff;font-weight:700;font-size:11px}.lr-no:before{display:none}</style>';
    }
    ui_card_close();

    ui_card_open('Garis Waktu Kejadian');
    ui_table_open(['Waktu', 'Kejadian', 'Lokasi', 'Durasi', 'Keterangan']);
    $no = 0;
    foreach ($kej as $k) {
        $no += $k['jenis'] === 'diam' ? 1 : 0;
        $dur = $durMenit($k);
        echo '<tr><td class="px-3 py-2 whitespace-nowrap">' . e(substr($k['mulai'], 11, 5)) . '–' . e($k['berlangsung'] ? 'sekarang' : substr($k['selesai'], 11, 5)) . '</td>'
            . '<td class="px-3 py-2">' . lacak_badge_jenis($k['jenis'])
            . ($k['jenis'] === 'keluar' ? ($k['dalam_kbm'] ? ' ' . ui_badge('jam KBM', 'red') : ' ' . ui_badge('di luar jam KBM', 'gray')) : '')
            . ($k['berlangsung'] ? ' ' . ui_badge('berlangsung', 'green') : '') . '</td>'
            . '<td class="px-3 py-2">' . ($k['jenis'] === 'diam' ? '<b>' . $no . '.</b> ' : '') . e($k['zona'] ?? '-')
            . ($k['jarak_m'] !== null ? ' <span class="text-xs text-gray-500">(' . (int)$k['jarak_m'] . ' m dari titik sekolah)</span>' : '') . '</td>'
            . '<td class="px-3 py-2 whitespace-nowrap">' . e(lacak_durasi($dur)) . '</td>'
            . '<td class="px-3 py-2 text-gray-600">' . e($k['keterangan'] ?? '') . '</td></tr>';
    }
    ui_table_close(5, !$kej, 'Belum ada kejadian (diam ≥ ' . lacak_cfg()['diam_menit'] . ' menit, keluar radius, atau data terputus) pada tanggal ini.');
    ui_card_close();
}
