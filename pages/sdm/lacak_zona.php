<?php
require_once __DIR__ . '/../../includes/lacak_view.php';
requireRole(['admin']);
$self = 'lacak_zona.php';
$sch = lacak_sekolah();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($aksi === 'hapus' && $id > 0) {
        db_exec('DELETE FROM lacak_zona WHERE id = ?', [$id]);
        audit_log('hapus_zona_lokasi', 'lacak_zona', $id);
        set_flash_message('success', 'Zona dihapus.');
    } else {
        $nama = post_str('nama', 80);
        $lat = $_POST['lat'] ?? '';
        $lng = $_POST['lng'] ?? '';
        $rad = (int)($_POST['radius_m'] ?? 0);
        $err = null;
        if ($nama === '') {
            $err = 'Nama zona wajib diisi.';
        } elseif (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180) {
            $err = 'Koordinat tidak valid.';
        } elseif ($rad < 5 || $rad > 500) {
            $err = 'Radius zona 5–500 meter.';
        }
        if ($err) {
            set_flash_message('error', $err);
        } else {
            $aktif = ($_POST['aktif'] ?? '0') === '1' ? 1 : 0;
            if ($id > 0) {
                db_exec('UPDATE lacak_zona SET nama = ?, lat = ?, lng = ?, radius_m = ?, aktif = ? WHERE id = ?', [$nama, round((float)$lat, 7), round((float)$lng, 7), $rad, $aktif, $id]);
            } else {
                db_exec('INSERT INTO lacak_zona (nama, lat, lng, radius_m, aktif) VALUES (?,?,?,?,?)', [$nama, round((float)$lat, 7), round((float)$lng, 7), $rad, $aktif]);
            }
            audit_log('simpan_zona_lokasi', 'lacak_zona', $id ?: db_insert_id(), $nama);
            set_flash_message('success', 'Zona disimpan.');
        }
    }
    redirect_self();
}

$edit = isset($_GET['edit']) ? db_one('SELECT * FROM lacak_zona WHERE id = ?', [(int)$_GET['edit']]) : null;
$zona = db_all('SELECT * FROM lacak_zona ORDER BY nama');
ui_begin('Zona Lokasi', 'Beri nama titik penting di sekolah (Ruang Guru, Lapangan, Perpustakaan, Kantin) agar riwayat guru "diam di mana" mudah dibaca.');
if (!$sch) {
    ui_card_open();
    echo '<p class="text-sm text-amber-700">Atur titik lokasi sekolah terlebih dahulu di Pengaturan &gt; Kehadiran Guru.</p>';
    ui_card_close();
    ui_end();
    exit;
}
echo lacak_leaflet_assets();
ui_card_open($edit ? 'Ubah Zona' : 'Tambah Zona');
echo '<p class="mb-2 text-sm text-gray-600">Klik peta untuk mengisi koordinat, atau ketik manual.</p>';
echo '<div id="lzPeta" style="height:340px" class="mb-4 rounded-md border border-gray-200"></div>';
ui_form_open($self);
echo '<input type="hidden" name="id" value="' . (int)($edit['id'] ?? 0) . '"><div class="grid gap-3 sm:grid-cols-5">';
ui_field('nama', 'Nama zona', $edit['nama'] ?? '', ['required' => true, 'maxlength' => 80, 'col' => 'sm:col-span-2']);
ui_field('lat', 'Latitude', $edit['lat'] ?? '', ['required' => true]);
ui_field('lng', 'Longitude', $edit['lng'] ?? '', ['required' => true]);
ui_field('radius_m', 'Radius (m)', $edit['radius_m'] ?? 20, ['type' => 'number', 'min' => 5, 'max' => 500, 'required' => true]);
ui_field('aktif', 'Aktif', $edit['aktif'] ?? 1, ['type' => 'checkbox']);
echo '</div><div class="mt-4 flex gap-2">' . ui_submit($edit ? 'Simpan perubahan' : 'Tambah zona', 'primary', 'fa-floppy-disk') . ($edit ? ui_btn('Batal', $self, 'secondary') : '') . '</div>';
ui_form_close();
ui_card_close();

ui_card_open('Daftar Zona');
ui_table_open(['Nama', 'Koordinat', 'Radius', 'Status', '']);
foreach ($zona as $z) {
    echo '<tr><td class="px-3 py-2 font-medium">' . e($z['nama']) . '</td><td class="px-3 py-2">' . e($z['lat'] . ', ' . $z['lng']) . '</td><td class="px-3 py-2">' . (int)$z['radius_m'] . ' m</td>'
        . '<td class="px-3 py-2">' . ($z['aktif'] ? ui_badge('Aktif', 'green') : ui_badge('Nonaktif', 'gray')) . '</td>'
        . '<td class="px-3 py-2 text-right whitespace-nowrap"><a class="mr-3 text-sm font-medium text-green-700 hover:underline" href="?edit=' . (int)$z['id'] . '">Ubah</a>'
        . ui_post_button($self, ['aksi' => 'hapus', 'id' => $z['id']], 'Hapus', 'danger', 'Hapus zona ini?') . '</td></tr>';
}
ui_table_close(5, !$zona, 'Belum ada zona. Tanpa zona, tempat diam diberi label "Area sekolah" atau "Di luar area sekolah".');
ui_card_close();
?>
<script>
window.addEventListener('load', function () {
    var S = <?= json_encode($sch) ?>, Z = <?= json_encode(array_map(fn($z) => ['nama' => $z['nama'], 'lat' => (float)$z['lat'], 'lng' => (float)$z['lng'], 'radius_m' => (int)$z['radius_m']], $zona), JSON_UNESCAPED_UNICODE) ?>;
    if (typeof L === 'undefined' || typeof Peta === 'undefined') { document.getElementById('lzPeta').textContent = 'Peta tidak dapat dimuat: berkas assets/vendor/leaflet dan assets/js/peta.js belum ada di server. Anda tetap bisa mengisi latitude/longitude secara manual.'; return; }
    var map = Peta.buat('lzPeta', S.lat, S.lng, 18); Peta.sekolah(map, S); Z.forEach(function (z) { Peta.zona(map, z); });
    var pin = null, la = document.getElementById('f_lat'), lo = document.getElementById('f_lng');
    function taruh(lat, lng) { if (pin) pin.setLatLng([lat, lng]); else pin = Peta.titik(map, lat, lng, '#9333ea', 'Zona baru', 9); }
    if (la.value && lo.value) { taruh(parseFloat(la.value), parseFloat(lo.value)); }
    map.on('click', function (e) { la.value = e.latlng.lat.toFixed(7); lo.value = e.latlng.lng.toFixed(7); taruh(e.latlng.lat, e.latlng.lng); });
});
</script>
<?php
ui_end();
