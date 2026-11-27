<?php
require_once __DIR__ . '/../includes/ui.php';
requireRole(['admin']);
$self = 'pengaturan.php';

$grup = [
    'sekolah' => ['Identitas Sekolah', [
        ['nama_sekolah', 'Nama sekolah', 'text'], ['npsn', 'NPSN', 'text'], ['alamat_sekolah', 'Alamat', 'text'], ['kota', 'Kota (untuk tanda tangan dokumen)', 'text'],
        ['telepon_sekolah', 'Telepon', 'text'], ['email_sekolah', 'Email', 'text'], ['nama_kepsek', 'Nama kepala sekolah', 'text'], ['nipm_kepsek', 'NIPM kepala sekolah', 'text'],
    ]],
    'presensi' => ['Kehadiran Guru', [
        ['jam_masuk', 'Jam masuk', 'time'], ['toleransi_menit', 'Toleransi keterlambatan (menit)', 'number'], ['jam_pulang', 'Jam pulang', 'time'],
        ['presensi_mandiri', 'Guru boleh presensi mandiri (check-in sendiri)', 'checkbox'],
        ['batas_ip', 'Batasi alamat IP (pisahkan koma; kosong = bebas). Contoh: 192.168.1.', 'text'],
        ['geofence_lat', 'Latitude sekolah (WAJIB untuk presensi mandiri)', 'text'], ['geofence_lng', 'Longitude sekolah (WAJIB untuk presensi mandiri)', 'text'],
        ['geofence_radius', 'Radius area sekolah (meter) — di luar radius presensi ditolak', 'number'],
        ['geofence_akurasi_maks', 'Akurasi GPS maksimal yang diterima (meter)', 'number'],
        ['wajah_ambang', 'Ambang kecocokan wajah (0.30–0.80; makin kecil makin ketat, bawaan 0.50)', 'number'],
        ['jam_masuk_siswa', 'Batas jam masuk siswa (scan setelah jam ini = terlambat)', 'time'],
        ['scan_siswa_aktif', 'Aktifkan presensi siswa lewat scan barcode', 'checkbox'],
    ]],
    'lacak' => ['Live Tracking KBM', [
        ['lacak_aktif', 'Aktifkan live tracking guru selama jam KBM (setelah presensi masuk)', 'checkbox'],
        ['kbm_mulai', 'Jam KBM mulai (peringatan keluar radius aktif sejak jam ini)', 'time'], ['kbm_selesai', 'Jam KBM selesai (pelacakan berhenti setelah jam ini)', 'time'],
        ['lacak_interval_detik', 'Interval pengiriman lokasi (detik, 10–300)', 'number'],
        ['lacak_toleransi_keluar_detik', 'Toleransi di luar radius sebelum diperingatkan (detik, 15–900)', 'number'],
        ['lacak_diam_menit', 'Dianggap "diam" bila bertahan di satu tempat (menit, 2–120)', 'number'],
        ['lacak_diam_radius', 'Radius tempat diam (meter, 10–200)', 'number'],
        ['lacak_hilang_menit', 'Dianggap "tidak ada data" bila tanpa kiriman (menit, 2–60)', 'number'],
        ['lacak_simpan_hari', 'Masa simpan data lokasi (hari, 7–730)', 'number'],
    ]],
    'checkin' => ['Check-in Kelas (per jam pelajaran)', [
        ['checkin_aktif', 'Aktifkan check-in kelas dengan foto selfie kelas', 'checkbox'],
        ['checkin_awal_menit', 'Check-in dibuka berapa menit sebelum jam pelajaran mulai (0–30)', 'number'],
        ['checkin_toleransi_menit', 'Toleransi terlambat check-in setelah jam pelajaran mulai (menit, 0–60)', 'number'],
        ['checkin_butuh_presensi', 'Guru wajib sudah presensi masuk hari ini', 'checkbox'],
        ['checkin_pengganti', 'Izinkan guru pengganti check-in di kelas guru lain', 'checkbox'],
    ]],
    'payroll' => ['Penggajian', [
        ['persen_bpjs', 'Potongan BPJS (% gaji pokok)', 'number'], ['persen_infak', 'Infak (% gaji pokok)', 'number'],
        ['maks_anak_tunjangan', 'Maksimal anak yang mendapat tunjangan', 'number'], ['kenaikan_default', 'Kenaikan gaji per tahun bila jabatan belum diisi (Rp)', 'number'],
        ['mode_tunj_kehadiran', 'Tunjangan kehadiran', 'select', ['tetap' => 'Tetap (seperti program lama)', 'penuh_jika_tanpa_alfa' => 'Hilang jika ada alfa', 'proporsional' => 'Proporsional terhadap alfa']],
        ['mode_potongan_alfa', 'Potongan alfa', 'select', ['nonaktif' => 'Tidak ada (seperti program lama)', 'tetap' => 'Nominal tetap per hari alfa', 'proporsional' => 'Proporsional gaji pokok / hari kerja']],
        ['potongan_alfa_nominal', 'Nominal potongan per hari alfa (mode tetap)', 'number'],
        ['admin_boleh_setujui', 'Admin boleh menyetujui gaji (tanpa Kepala Sekolah)', 'checkbox'],
    ]],
    'akademik' => ['Akademik', [
        ['bobot_tugas', 'Bobot tugas (%)', 'number'], ['bobot_uts', 'Bobot UTS (%)', 'number'], ['bobot_uas', 'Bobot UAS (%)', 'number'],
        ['batas_a', 'Batas predikat A (≥)', 'number'], ['batas_b', 'Batas predikat B (≥)', 'number'], ['batas_c', 'Batas predikat C (≥)', 'number'],
        ['kkm_default', 'KKM bawaan', 'number'], ['kapasitas_kelas', 'Kapasitas kelas bawaan', 'number'],
    ]],
];
$tab = $_GET['tab'] ?? 'sekolah';
if (!isset($grup[$tab]) && !in_array($tab, ['tier', 'tampilan'], true)) {
    $tab = 'sekolah';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self . '?tab=' . urlencode($tab));
    $err = null;
    if ($tab === 'tampilan') {
        $aksi = (string)($_POST['aksi'] ?? '');
        $jenis = (string)($_POST['jenis'] ?? '');
        if ($aksi === 'hapus' && isset(BRAND_JENIS[$jenis])) {
            brand_hapus($jenis);
            audit_log('hapus_' . $jenis, 'pengaturan', $jenis . '_file');
            set_flash_message('success', BRAND_JENIS[$jenis] . ' dikembalikan ke bawaan.');
        } elseif ($aksi === 'unggah' && isset(BRAND_JENIS[$jenis])) {
            $err = brand_simpan($jenis, 'berkas');
            if (!$err) {
                audit_log('ubah_' . $jenis, 'pengaturan', $jenis . '_file');
            }
            set_flash_message($err ? 'error' : 'success', $err ?: BRAND_JENIS[$jenis] . ' diperbarui. Bila favicon belum berubah di tab browser, muat ulang dengan Ctrl+F5.');
        } else {
            set_flash_message('error', 'Permintaan tidak dikenal.');
        }
        header('Location: ' . $self . '?tab=tampilan');
        exit;
    }
    if ($tab === 'tier') {
        $tiers = [];
        foreach ((array)($_POST['tier'] ?? []) as $t) {
            $min = (int)($t['min'] ?? 0);
            $max = (int)($t['max'] ?? 0);
            if ($min <= 0 && $max <= 0) {
                continue;
            }
            $tipe = ($t['tipe'] ?? '') === 'per_kali' ? 'per_kali' : 'tetap';
            if ($min < 1 || $max < $min) {
                $err = 'Rentang tingkat tidak valid (min ≥ 1 dan maks ≥ min).';
            }
            $tiers[] = ['min' => $min, 'max' => $max, 'tipe' => $tipe, 'nilai' => max(0, parse_num($t['nilai'] ?? 0))];
        }
        usort($tiers, fn($a, $b) => $a['min'] <=> $b['min']);
        for ($i = 1; $i < count($tiers); $i++) {
            if ($tiers[$i]['min'] <= $tiers[$i - 1]['max']) {
                $err = 'Rentang tingkat tidak boleh saling tumpang tindih.';
            }
        }
        if (!$err) {
            setting_set('tier_terlambat', json_encode($tiers), 'payroll');
            audit_log('ubah_pengaturan', 'pengaturan', 'tier_terlambat');
        }
    } else {
        $vals = [];
        foreach ($grup[$tab][1] as $f) {
            [$k, $label, $type] = $f;
            $v = trim((string)($_POST[$k] ?? ''));
            if ($type === 'checkbox') {
                $v = ($_POST[$k] ?? '0') === '1' ? '1' : '0';
            } elseif ($type === 'number') {
                if ($v !== '' && (!is_numeric($v) || (float)$v < 0)) {
                    $err = "\"$label\" harus berupa angka ≥ 0.";
                }
            } elseif ($type === 'time' && !preg_match('/^\d{2}:\d{2}$/', $v)) {
                $err = "\"$label\" tidak valid.";
            } elseif ($type === 'select' && !array_key_exists($v, $f[3])) {
                $err = "Pilihan \"$label\" tidak valid.";
            }
            $vals[$k] = mb_substr($v, 0, 255);
        }
        if ($tab === 'akademik' && !$err) {
            if ((float)$vals['bobot_tugas'] + (float)$vals['bobot_uts'] + (float)$vals['bobot_uas'] != 100.0) {
                $err = 'Jumlah bobot tugas + UTS + UAS harus tepat 100%.';
            } elseif (!((float)$vals['batas_a'] > (float)$vals['batas_b'] && (float)$vals['batas_b'] > (float)$vals['batas_c'])) {
                $err = 'Batas predikat harus berurutan: A > B > C.';
            }
        }
        if ($tab === 'lacak' && !$err) {
            $rng = ['lacak_interval_detik' => [10, 300], 'lacak_toleransi_keluar_detik' => [15, 900], 'lacak_diam_menit' => [2, 120], 'lacak_diam_radius' => [10, 200], 'lacak_hilang_menit' => [2, 60], 'lacak_simpan_hari' => [7, 730]];
            foreach ($rng as $k => [$lo, $hi]) {
                if ((int)$vals[$k] < $lo || (int)$vals[$k] > $hi) {
                    $err = 'Nilai "' . $k . '" harus antara ' . $lo . ' dan ' . $hi . '.';
                    break;
                }
            }
            if (!$err && $vals['kbm_selesai'] <= $vals['kbm_mulai']) {
                $err = 'Jam KBM selesai harus setelah jam KBM mulai.';
            }
        }
        if ($tab === 'checkin' && !$err) {
            if ((int)$vals['checkin_awal_menit'] > 30 || (int)$vals['checkin_toleransi_menit'] > 60) {
                $err = 'Check-in dibuka maksimal 30 menit sebelum jam pelajaran dan toleransi terlambat maksimal 60 menit.';
            }
        }
        if ($tab === 'presensi' && !$err) {
            $la = $vals['geofence_lat'];
            $lo = $vals['geofence_lng'];
            if (($la !== '' || $lo !== '') && (!is_numeric($la) || !is_numeric($lo) || abs((float)$la) > 90 || abs((float)$lo) > 180)) {
                $err = 'Latitude (−90..90) dan longitude (−180..180) sekolah harus berupa angka yang valid.';
            } elseif ($vals['presensi_mandiri'] === '1' && ($la === '' || $lo === '')) {
                $err = 'Isi titik lokasi sekolah (latitude & longitude) — presensi mandiri hanya boleh dilakukan di area sekolah.';
            } elseif ((float)$vals['wajah_ambang'] < 0.3 || (float)$vals['wajah_ambang'] > 0.8) {
                $err = 'Ambang kecocokan wajah harus antara 0.30 dan 0.80.';
            } elseif ((int)$vals['geofence_radius'] < 10) {
                $err = 'Radius minimal 10 meter.';
            }
        }
        if (!$err) {
            foreach ($vals as $k => $v) {
                setting_set($k, $v, $tab);
            }
            audit_log('ubah_pengaturan', 'pengaturan', $tab);
        }
    }
    set_flash_message($err ? 'error' : 'success', $err ?: 'Pengaturan disimpan.');
    header('Location: ' . $self . '?tab=' . urlencode($tab));
    exit;
}

ui_begin('Pengaturan', 'Parameter sekolah, kehadiran, penggajian, dan akademik.');
echo '<div class="mb-4 flex flex-wrap gap-2 no-print">';
$tabs = array_map(fn($g) => $g[0], $grup) + ['tier' => 'Potongan Keterlambatan', 'tampilan' => 'Logo & Favicon'];
foreach ($tabs as $k => $label) {
    echo '<a href="?tab=' . e($k) . '" class="rounded-md px-3 py-1.5 text-sm font-medium ' . ($tab === $k ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50') . '">' . e($label) . '</a>';
}
echo '</div>';

if ($tab === 'tampilan') {
    ui_card_open($tabs[$tab]);
    echo '<p class="mb-5 text-sm text-gray-600">Logo tampil di menu atas, halaman login, slip gaji, dan rapor. Favicon adalah ikon kecil di tab browser. Bila favicon belum diunggah, aplikasi memakai logo; bila logo juga belum ada, memakai huruf awal nama sekolah.</p>';
    echo '<div class="grid grid-cols-1 gap-6 md:grid-cols-2">';
    $info = [
        'logo' => ['Logo aplikasi', 'PNG, JPG, atau WEBP · maksimal 2 MB · disarankan persegi/transparan, minimal 128×128 piksel.', 'rounded-2xl'],
        'favicon' => ['Favicon', 'PNG, JPG, WEBP, atau ICO · maksimal 512 KB · disarankan persegi, minimal 64×64 piksel.', 'rounded-lg'],
    ];
    foreach ($info as $jn => [$jl, $jt, $rd]) {
        $u = brand_url($jn);
        echo '<div class="rounded-3xl bg-[#F6F4EF] p-5"><h3 class="font-extrabold text-gray-900">' . e($jl) . '</h3><p class="mt-1 text-xs text-gray-600">' . e($jt) . '</p>';
        echo '<div class="my-4 flex h-28 items-center justify-center rounded-2xl bg-white ring-1 ring-gray-200">'
            . ($u ? '<img src="' . e($u) . '" alt="Pratinjau ' . e($jl) . '" class="max-h-24 max-w-[80%] object-contain ' . $rd . '">'
                : '<span class="text-sm text-gray-500">Belum diunggah (memakai bawaan)</span>') . '</div>';
        ui_form_open($self . '?tab=tampilan', 'class="flex flex-wrap items-center gap-2"', 'multipart/form-data');
        echo '<input type="hidden" name="aksi" value="unggah"><input type="hidden" name="jenis" value="' . e($jn) . '">'
            . '<input type="file" name="berkas" accept="' . ($jn === 'favicon' ? 'image/png,image/jpeg,image/webp,.ico,image/x-icon' : 'image/png,image/jpeg,image/webp') . '" required aria-label="Pilih berkas ' . e($jl) . '" class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-full file:border-0 file:bg-green-100 file:px-4 file:py-2 file:text-sm file:font-bold file:text-green-800 hover:file:bg-green-200">'
            . ui_submit('Unggah', 'primary', 'fa-upload');
        ui_form_close();
        if ($u) {
            ui_form_open($self . '?tab=tampilan', 'class="mt-2" onsubmit="return confirm(\'Kembalikan ke bawaan?\')"');
            echo '<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="jenis" value="' . e($jn) . '"><button type="submit" class="text-sm font-semibold text-red-700 hover:underline"><i class="fa-regular fa-trash-can mr-1"></i>Hapus &amp; kembali ke bawaan</button>';
            ui_form_close();
        }
        echo '</div>';
    }
    echo '</div>';
    ui_card_close();
    ui_end();
    exit;
}

ui_card_open($tabs[$tab]);
ui_form_open($self . '?tab=' . urlencode($tab));
if ($tab === 'tier') {
    $tiers = json_decode((string)setting('tier_terlambat', '[]'), true) ?: [];
    while (count($tiers) < 6) {
        $tiers[] = ['min' => '', 'max' => '', 'tipe' => 'tetap', 'nilai' => ''];
    }
    echo '<p class="mb-3 text-sm text-gray-600">Potongan dihitung dari <b>jumlah keterlambatan dalam sebulan</b>. "Per kali" = jumlah × nilai; "Tetap" = satu nominal untuk seluruh rentang. Jumlah di atas rentang tertinggi memakai tingkat tertinggi. Kosongkan baris yang tidak dipakai.</p>';
    ui_table_open(['Dari (kali)', 'Sampai (kali)', 'Jenis', 'Nilai (Rp)']);
    foreach ($tiers as $i => $t) {
        echo '<tr><td class="px-2 py-1"><input class="' . UI_INPUT_CLS . '" type="number" min="1" name="tier[' . $i . '][min]" value="' . e($t['min']) . '"></td>'
            . '<td class="px-2 py-1"><input class="' . UI_INPUT_CLS . '" type="number" min="1" name="tier[' . $i . '][max]" value="' . e($t['max']) . '"></td>'
            . '<td class="px-2 py-1"><select class="' . UI_INPUT_CLS . '" name="tier[' . $i . '][tipe]"><option value="per_kali"' . ($t['tipe'] === 'per_kali' ? ' selected' : '') . '>Per kali</option><option value="tetap"' . ($t['tipe'] === 'tetap' ? ' selected' : '') . '>Tetap</option></select></td>'
            . '<td class="px-2 py-1"><input class="' . UI_INPUT_CLS . '" type="number" min="0" step="1" name="tier[' . $i . '][nilai]" value="' . e($t['nilai']) . '"></td></tr>';
    }
    ui_table_close();
} else {
    echo '<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">';
    foreach ($grup[$tab][1] as $f) {
        [$k, $label, $type] = $f;
        $o = ['type' => $type];
        if ($type === 'select') {
            $o['options'] = $f[3];
            $o['required'] = true;
        }
        if ($type === 'number') {
            $o['step'] = 'any';
            $o['min'] = 0;
        }
        ui_field($k, $label, setting($k, ''), $o);
    }
    echo '</div>';
}
if ($tab === 'presensi') {
    echo '<div class="mt-4 rounded-md bg-blue-50 p-3 text-sm text-blue-900"><b>Cara mudah menentukan titik sekolah:</b> buka halaman ini dari HP/laptop saat berada di sekolah (HTTPS), lalu tekan tombol di bawah. '
        . '<button type="button" id="pakaiLokasi" class="ml-1 rounded-full bg-green-600 px-4 py-1.5 font-bold text-white hover:bg-green-700"><i class="fa-solid fa-location-crosshairs mr-1"></i>Pakai lokasi saya saat ini</button> <span id="infoLokasi" class="ml-2"></span></div>'
        . '<script>document.getElementById("pakaiLokasi").addEventListener("click",function(){var i=document.getElementById("infoLokasi");if(!navigator.geolocation||!window.isSecureContext){i.textContent="Butuh HTTPS dan dukungan lokasi.";return;}i.textContent="Membaca lokasi…";navigator.geolocation.getCurrentPosition(function(p){document.querySelector("[name=geofence_lat]").value=p.coords.latitude.toFixed(7);document.querySelector("[name=geofence_lng]").value=p.coords.longitude.toFixed(7);i.textContent="Terisi (akurasi ±"+Math.round(p.coords.accuracy)+" m). Jangan lupa tekan Simpan.";},function(){i.textContent="Lokasi tidak dapat dibaca / izin ditolak.";},{enableHighAccuracy:true,timeout:20000});});</script>';
}
echo '<div class="mt-6">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>';
ui_form_close();
ui_card_close();
ui_end();
