<?php
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'presensi_harian.php';
$tgl = valid_date($_GET['tgl'] ?? '') ? $_GET['tgl'] : date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        header('Location: ' . $self);
        exit;
    }
    $tglP = valid_date($_POST['tgl'] ?? '') ? $_POST['tgl'] : $tgl;
    guard_post($self . '?tgl=' . $tglP);
    $bulan = date('m', strtotime($tglP));
    $tahun = (int)date('Y', strtotime($tglP));
    $saved = $skipped = $locked = 0;
    $isMassal = ($_POST['op'] ?? '') === 'hadirkan_semua';

    $gurus = db_all("SELECT id_guru FROM guru WHERE status_aktif='Aktif' AND tgl_masuk <= ?", [$tglP]);
    foreach ($gurus as $gr) {
        $idg = $gr['id_guru'];
        $row = $_POST['p'][$idg] ?? [];
        $st = $isMassal ? 'Hadir' : ($row['status'] ?? '');
        if ($st === '') {
            $skipped++;
            continue;
        }
        if (!in_array($st, STATUS_PRESENSI, true)) {
            continue;
        }
        $exist = db_one('SELECT status, sumber FROM presensi_guru WHERE id_guru = ? AND tanggal = ?', [$idg, $tglP]);
        if ($isMassal && $exist) {
            continue; // jangan menimpa yang sudah terisi
        }
        if (rekap_terkunci($idg, $bulan, $tahun)) {
            $locked++;
            continue;
        }
        $jm = $isMassal ? setting('jam_masuk', '07:00') : trim((string)($row['masuk'] ?? ''));
        $jp = $isMassal ? null : trim((string)($row['pulang'] ?? ''));
        $jm = preg_match('/^\d{2}:\d{2}$/', (string)$jm) ? $jm : null;
        $jp = preg_match('/^\d{2}:\d{2}$/', (string)$jp) ? $jp : null;
        if ($st === 'Hadir' && !$jm) {
            $jm = setting('jam_masuk', '07:00');
        }
        presensi_simpan($idg, $tglP, $st, $jm, $jp, mb_substr(trim((string)($row['ket'] ?? '')), 0, 200), 'Manual');
        $saved++;
    }
    audit_log('presensi_harian', 'presensi_guru', $tglP, "disimpan $saved");
    $msg = "$saved presensi disimpan." . ($locked ? " $locked dilewati karena gaji periode itu sudah disetujui." : '');
    set_flash_message($locked ? 'warning' : 'success', $msg);
    header('Location: ' . $self . '?tgl=' . $tglP);
    exit;
}

$gurus = db_all("SELECT g.id_guru, g.nama_guru, g.nipm FROM guru g WHERE g.status_aktif='Aktif' AND g.tgl_masuk <= ? ORDER BY g.nama_guru", [$tgl]);
$pres = [];
foreach (db_all('SELECT * FROM presensi_guru WHERE tanggal = ?', [$tgl]) as $r) {
    $pres[$r['id_guru']] = $r;
}
$libur = libur_map($tgl, $tgl);
$kerja = is_hari_kerja($tgl);
$ringkas = array_count_values(array_column($pres, 'status'));
$belum = count($gurus) - count(array_intersect_key($pres, array_column($gurus, null, 'id_guru')));
$bln = date('m', strtotime($tgl));
$thn = (int)date('Y', strtotime($tgl));

ui_begin('Presensi Harian Guru', tgl_indo($tgl, true));
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print"><div><label class="block text-sm font-medium text-gray-900">Tanggal</label><input type="date" name="tgl" value="' . e($tgl) . '" class="' . UI_INPUT_CLS . '"></div>'
    . ui_submit('Tampilkan', 'secondary', 'fa-calendar') . '<a class="text-sm text-green-700 underline ml-2" href="?tgl=' . e(date('Y-m-d', strtotime($tgl . ' -1 day'))) . '">‹ Kemarin</a><a class="text-sm text-green-700 underline ml-2" href="?tgl=' . e(date('Y-m-d', strtotime($tgl . ' +1 day'))) . '">Besok ›</a></form>';
if (!$kerja) {
    echo '<div class="mb-4 rounded-lg bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800">Hari ini <b>bukan hari kerja</b>' . (isset($libur[$tgl]) ? ' (libur: ' . e($libur[$tgl]) . ')' : '') . '. Presensi tetap dapat dicatat bila ada kegiatan, tetapi tidak dihitung sebagai hari kerja pada rekap.</div>';
}
echo '<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">';
foreach (STATUS_PRESENSI as $s) {
    echo ui_stat($s, $ringkas[$s] ?? 0, 'fa-user', ['Hadir' => 'green', 'Alfa' => 'red', 'Sakit' => 'orange', 'Izin' => 'yellow', 'Cuti' => 'purple', 'Dinas' => 'blue'][$s]);
}
echo ui_stat('Belum diisi', max(0, $belum), 'fa-circle-question', 'gray') . '</div>';

ui_card_open();
ui_form_open($self . '?tgl=' . e($tgl));
echo '<input type="hidden" name="tgl" value="' . e($tgl) . '">';
ui_table_open(['Guru', 'Status', 'Masuk', 'Pulang', 'Terlambat', 'Bukti Wajah/Lokasi', 'Keterangan']);
foreach ($gurus as $g) {
    $r = $pres[$g['id_guru']] ?? null;
    $kunci = rekap_terkunci($g['id_guru'], $bln, $thn);
    $dis = (!$admin || $kunci) ? ' disabled' : '';
    $n = 'p[' . e($g['id_guru']) . ']';
    echo '<tr><td class="px-3 py-2"><div class="font-medium">' . e($g['nama_guru']) . '</div><div class="text-xs text-gray-500">' . e($g['nipm']) . ($kunci ? ' · <span class="text-orange-600">gaji terkunci</span>' : '') . '</div></td>'
        . '<td class="px-3 py-2"><select name="' . $n . '[status]" class="' . UI_INPUT_CLS . ' !py-1"' . $dis . '><option value="">—</option>';
    foreach (STATUS_PRESENSI as $s) {
        echo '<option' . ($r && $r['status'] === $s ? ' selected' : '') . '>' . e($s) . '</option>';
    }
    echo '</select>' . ($r && $r['sumber'] !== 'Manual' ? '<div class="text-xs text-gray-400">' . e($r['sumber']) . '</div>' : '') . '</td>'
        . '<td class="px-3 py-2"><input type="time" name="' . $n . '[masuk]" value="' . e($r && $r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) : '') . '" class="' . UI_INPUT_CLS . ' !py-1"' . $dis . '></td>'
        . '<td class="px-3 py-2"><input type="time" name="' . $n . '[pulang]" value="' . e($r && $r['jam_pulang'] ? substr($r['jam_pulang'], 0, 5) : '') . '" class="' . UI_INPUT_CLS . ' !py-1"' . $dis . '></td>'
        . '<td class="px-3 py-2">' . ($r && $r['menit_terlambat'] > 0 ? ui_badge($r['menit_terlambat'] . ' mnt', 'orange') : '') . '</td>'
        . '<td class="px-3 py-2 text-xs">' . bukti_html($r) . '</td>'
        . '<td class="px-3 py-2"><input type="text" maxlength="200" name="' . $n . '[ket]" value="' . e($r['keterangan'] ?? '') . '" class="' . UI_INPUT_CLS . ' !py-1"' . $dis . '></td></tr>';
}
ui_table_close(7, !$gurus, 'Tidak ada guru aktif pada tanggal ini.');
if ($admin && $gurus) {
    echo '<div class="mt-4 flex flex-wrap gap-3">' . ui_submit('Simpan Presensi', 'primary', 'fa-floppy-disk')
        . '<button type="submit" name="op" value="hadirkan_semua" onclick="return confirm(\'Tandai SEMUA guru yang belum terisi sebagai Hadir tepat waktu?\')" class="inline-flex items-center rounded-md px-3 py-2 text-sm font-medium bg-white text-gray-700 border border-gray-300 hover:bg-gray-50"><i class="fa-solid fa-check-double mr-2"></i>Hadirkan semua yang belum terisi</button></div>';
}
ui_form_close();
ui_card_close();
ui_end();
