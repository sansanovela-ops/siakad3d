<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
$admin = has_role('admin');
$self = 'jadwal.php';
$sem = semester_aktif();
$idSem = clamp_int($_REQUEST['semester'] ?? ($sem['id_semester'] ?? 0), 0, PHP_INT_MAX, 0);
$semRow = $idSem ? db_one('SELECT s.*, t.nama AS ta_nama FROM semester s JOIN tahun_ajaran t ON t.id_ta = s.id_ta WHERE s.id_semester = ?', [$idSem]) : null;
$idTa = (int)($semRow['id_ta'] ?? 0);
$kelasOpsi = opsi_kelas($idTa);
$idKelas = clamp_int($_REQUEST['kelas'] ?? 0, 0, PHP_INT_MAX, 0);
if (!isset($kelasOpsi[$idKelas])) {
    $idKelas = (int)(array_key_first($kelasOpsi) ?? 0);
}
$hariNama = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
$hari = hari_kerja_iso();
$slots = slot_jam();
$qs = ['semester' => $idSem, 'kelas' => $idKelas];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin || !$semRow) {
        set_flash_message('error', 'Hanya admin yang dapat mengubah jadwal.');
        redirect_self($qs);
    }
    guard_post($self . '?' . http_build_query($qs));
    $op = $_POST['op'] ?? '';
    if ($op === 'slot') {
        $new = [];
        foreach (preg_split('/\R/', (string)($_POST['slot'] ?? '')) as $line) {
            if (trim($line) === '') {
                continue;
            }
            if (!preg_match('/^\s*(\d{1,2})\s*[,;]\s*(\d{1,2}[:.]\d{2})\s*[,;-]\s*(\d{1,2}[:.]\d{2})\s*$/', $line, $m)) {
                set_flash_message('error', 'Format tiap baris: nomor,mulai,selesai — contoh 1,07:00,07:35');
                redirect_self($qs);
            }
            $a = str_replace('.', ':', $m[2]);
            $b = str_replace('.', ':', $m[3]);
            if (strtotime($a) === false || strtotime($b) === false || strtotime($b) <= strtotime($a)) {
                set_flash_message('error', "Jam pada baris \"" . trim($line) . "\" tidak valid.");
                redirect_self($qs);
            }
            $new[(int)$m[1]] = [date('H:i', strtotime($a)), date('H:i', strtotime($b))];
        }
        ksort($new);
        if (!$new || count($new) > 14) {
            set_flash_message('error', 'Isi 1–14 jam pelajaran.');
            redirect_self($qs);
        }
        setting_set('slot_jam', json_encode($new), 'akademik');
        audit_log('ubah_slot_jam', 'pengaturan', 'slot_jam');
        set_flash_message('success', 'Jam pelajaran disimpan. Jadwal yang sudah ada memakai jam tersimpan masing-masing; simpan ulang jadwal kelas untuk menyesuaikan.');
        redirect_self($qs);
    }
    if ($op === 'jadwal' && $idKelas) {
        $cell = $_POST['cell'] ?? [];
        $pen = [];
        foreach (db_all('SELECT pm.id, pm.id_guru, pm.jam_per_minggu, m.nama_mapel FROM penugasan_mengajar pm JOIN mapel m ON m.id_mapel = pm.id_mapel WHERE pm.id_semester = ? AND pm.id_kelas = ?', [$idSem, $idKelas]) as $p) {
            $pen[$p['id']] = $p;
        }
        $rencana = [];
        $hitung = [];
        $err = [];
        foreach ($hari as $h) {
            foreach ($slots as $jam => $_) {
                $v = (int)($cell[$h][$jam] ?? 0);
                if (!$v) {
                    continue;
                }
                if (!isset($pen[$v])) {
                    $err[] = 'Penugasan tidak valid pada ' . $hariNama[$h] . ' jam ' . $jam;
                    continue;
                }
                $hitung[$v] = ($hitung[$v] ?? 0) + 1;
                $rencana[] = [$h, $jam, $v];
            }
        }
        foreach ($hitung as $idP => $n) {
            if ($n > (int)$pen[$idP]['jam_per_minggu']) {
                $err[] = $pen[$idP]['nama_mapel'] . ": $n jam dijadwalkan, batas {$pen[$idP]['jam_per_minggu']} jam/minggu";
            }
        }
        // bentrok guru: guru yang sama pada hari & jam yang sama di kelas lain
        foreach ($rencana as [$h, $jam, $idP]) {
            $bentrok = db_one('SELECT k.nama_kelas, g.nama_guru FROM jadwal_pelajaran j JOIN penugasan_mengajar pm ON pm.id = j.id_penugasan JOIN kelas k ON k.id_kelas = j.id_kelas JOIN guru g ON g.id_guru = pm.id_guru
                WHERE j.id_semester = ? AND j.hari = ? AND j.jam_ke = ? AND j.id_kelas <> ? AND pm.id_guru = ?', [$idSem, $h, $jam, $idKelas, $pen[$idP]['id_guru']]);
            if ($bentrok) {
                $err[] = "Bentrok: {$bentrok['nama_guru']} sudah mengajar di {$bentrok['nama_kelas']} pada " . $hariNama[$h] . " jam $jam";
            }
        }
        if ($err) {
            set_flash_message('error', 'Jadwal tidak disimpan. ' . implode('; ', array_slice(array_unique($err), 0, 6)));
            redirect_self($qs);
        }
        db_tx(function () use ($idSem, $idKelas, $rencana, $slots) {
            db_exec('DELETE FROM jadwal_pelajaran WHERE id_semester = ? AND id_kelas = ?', [$idSem, $idKelas]);
            foreach ($rencana as [$h, $jam, $idP]) {
                db_exec('INSERT INTO jadwal_pelajaran (id_semester, id_kelas, hari, jam_ke, jam_mulai, jam_selesai, id_penugasan) VALUES (?,?,?,?,?,?,?)',
                    [$idSem, $idKelas, $h, $jam, $slots[$jam][0] . ':00', $slots[$jam][1] . ':00', $idP]);
            }
        });
        audit_log('simpan_jadwal', 'jadwal_pelajaran', $idKelas, count($rencana) . ' jam');
        set_flash_message('success', 'Jadwal kelas disimpan (' . count($rencana) . ' jam pelajaran).');
        redirect_self($qs);
    }
    redirect_self($qs);
}

ui_begin('Jadwal Pelajaran', 'Susun jadwal per kelas. Sistem menolak guru yang mengajar di dua kelas pada jam yang sama.', ui_btn('Cetak', '#', 'secondary', 'fa-print') );
echo '<script>document.querySelectorAll("a[href=\'#\']").forEach(a=>a.addEventListener("click",e=>{e.preventDefault();window.print()}))</script>';
ui_card_open();
echo '<form method="get" class="flex flex-wrap items-end gap-2 no-print">';
ui_field('semester', 'Semester', $idSem, ['type' => 'select', 'required' => true, 'options' => opsi_semester()]);
ui_field('kelas', 'Kelas', $idKelas, ['type' => 'select', 'required' => true, 'options' => $kelasOpsi]);
echo ui_submit('Tampilkan', 'secondary', 'fa-filter') . '</form>';
ui_card_close();
if (!$semRow || !$idKelas) {
    echo '<p class="text-gray-500">Pilih semester yang memiliki kelas. Buat kelas dan penugasan mengajar terlebih dahulu.</p>';
    ui_end();
    exit;
}

$pen = db_all('SELECT pm.id, pm.jam_per_minggu, m.nama_mapel, g.nama_guru FROM penugasan_mengajar pm JOIN mapel m ON m.id_mapel = pm.id_mapel JOIN guru g ON g.id_guru = pm.id_guru WHERE pm.id_semester = ? AND pm.id_kelas = ? ORDER BY m.urutan', [$idSem, $idKelas]);
$cur = [];
foreach (db_all('SELECT hari, jam_ke, id_penugasan FROM jadwal_pelajaran WHERE id_semester = ? AND id_kelas = ?', [$idSem, $idKelas]) as $r) {
    $cur[$r['hari']][$r['jam_ke']] = (int)$r['id_penugasan'];
}
$penMap = array_column($pen, null, 'id');
if (!$pen) {
    echo '<div class="mb-4 rounded-lg bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800">Kelas ini belum memiliki penugasan mengajar. <a class="underline" href="penugasan.php?semester=' . $idSem . '">Atur penugasan</a>.</div>';
}
ui_card_open('Jadwal ' . ($kelasOpsi[$idKelas] ?? ''));
if ($admin) {
    ui_form_open($self . '?' . http_build_query($qs));
    echo '<input type="hidden" name="op" value="jadwal">';
}
echo '<div class="overflow-x-auto"><table class="min-w-full border border-gray-200 text-sm"><thead class="bg-gray-50"><tr><th class="border px-2 py-2 text-left">Jam</th>';
foreach ($hari as $h) {
    echo '<th class="border px-2 py-2 text-left">' . e($hariNama[$h]) . '</th>';
}
echo '</tr></thead><tbody>';
foreach ($slots as $jam => [$a, $b]) {
    echo '<tr><td class="border bg-gray-50 px-2 py-1 whitespace-nowrap">' . (int)$jam . '<div class="text-xs text-gray-500">' . e($a) . '–' . e($b) . '</div></td>';
    foreach ($hari as $h) {
        $v = $cur[$h][$jam] ?? 0;
        echo '<td class="border px-1 py-1">';
        if ($admin) {
            echo '<select name="cell[' . (int)$h . '][' . (int)$jam . ']" class="w-full rounded border-gray-300 text-xs py-1"><option value="">—</option>';
            foreach ($pen as $p) {
                echo '<option value="' . (int)$p['id'] . '"' . ($v === (int)$p['id'] ? ' selected' : '') . '>' . e($p['nama_mapel']) . ' · ' . e($p['nama_guru']) . '</option>';
            }
            echo '</select>';
        } elseif ($v && isset($penMap[$v])) {
            echo '<div class="px-1">' . e($penMap[$v]['nama_mapel']) . '<div class="text-xs text-gray-500">' . e($penMap[$v]['nama_guru']) . '</div></div>';
        }
        echo '</td>';
    }
    echo '</tr>';
}
echo '</tbody></table></div>';
if ($admin) {
    echo '<div class="mt-4 no-print">' . ui_submit('Simpan Jadwal', 'primary', 'fa-floppy-disk') . '</div>';
    ui_form_close();
}
ui_card_close();

ui_card_open('Kelengkapan Jam');
ui_table_open(['Mapel', 'Guru', ['t' => 'Target', 'right' => true], ['t' => 'Terpasang', 'right' => true]]);
$pasang = [];
foreach ($cur as $perHari) {
    foreach ($perHari as $idP) {
        $pasang[$idP] = ($pasang[$idP] ?? 0) + 1;
    }
}
foreach ($pen as $p) {
    $n = $pasang[$p['id']] ?? 0;
    echo '<tr><td class="px-3 py-2">' . e($p['nama_mapel']) . '</td><td class="px-3 py-2">' . e($p['nama_guru']) . '</td><td class="px-3 py-2 text-right">' . (int)$p['jam_per_minggu'] . '</td><td class="px-3 py-2 text-right ' . ($n < $p['jam_per_minggu'] ? 'text-amber-600' : 'text-green-700') . '">' . $n . '</td></tr>';
}
ui_table_close(4, !$pen, 'Belum ada penugasan.');
ui_card_close();

if ($admin) {
    ui_card_open('Pengaturan Jam Pelajaran');
    ui_form_open($self . '?' . http_build_query($qs));
    echo '<input type="hidden" name="op" value="slot">';
    $txt = '';
    foreach ($slots as $j => [$a, $b]) {
        $txt .= "$j,$a,$b\n";
    }
    ui_field('slot', 'Satu baris per jam: nomor,mulai,selesai', trim($txt), ['type' => 'textarea', 'rows' => 10, 'help' => 'Termasuk jam istirahat dengan melewati nomor / memberi jeda waktu.']);
    echo '<div class="mt-3">' . ui_submit('Simpan Jam', 'secondary', 'fa-clock') . '</div>';
    ui_form_close();
    ui_card_close();
}
ui_end();
