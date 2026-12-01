<?php
require_once __DIR__ . '/../../includes/siakad.php';
require_once __DIR__ . '/../../includes/rekap_siswa.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
$self = 'rekap_presensi.php';
perlu_ta_aktif();
$ta = ta_aktif();
$isGuru = has_role('guru') && !has_role('admin', 'kepala_sekolah');
$opsi = opsi_kelas((int)$ta['id_ta']);
if ($isGuru) {
    $opsi = array_filter($opsi, fn($id) => kelas_boleh_lihat((int)$id), ARRAY_FILTER_USE_KEY);
}
$mode = ($_GET['mode'] ?? 'harian') === 'mingguan' ? 'mingguan' : 'harian';
$tgl = valid_date($_GET['tanggal'] ?? '') ? $_GET['tanggal'] : date('Y-m-d');
$kelasF = clamp_int($_GET['kelas'] ?? 0, 0, PHP_INT_MAX, 0);
$idKelas = $kelasF && isset($opsi[$kelasF]) ? [$kelasF] : array_map('intval', array_keys($opsi));
[$awal, $akhir] = $mode === 'mingguan' ? rekap_pekan($tgl) : [$tgl, $tgl];
$d = rekap_presensi_siswa($awal, $akhir, $idKelas, $mode === 'harian');
$sheets = $mode === 'harian' ? rekap_sheet_harian($d, $tgl) : rekap_sheet_mingguan($d);
$labelKelas = $kelasF && isset($opsi[$kelasF]) ? $opsi[$kelasF] : 'semua-kelas';

if (($_GET['export'] ?? '') === 'xlsx') {
    audit_log('ekspor_rekap_presensi_siswa', 'presensi_siswa', '', "$mode $awal s/d $akhir");
    xlsx_kirim('rekap-presensi-siswa-' . $mode . '-' . ($mode === 'harian' ? $tgl : $awal . '_sd_' . $akhir) . '-' . $labelKelas, $sheets);
}

$qs = ['mode' => $mode, 'tanggal' => $tgl, 'kelas' => $kelasF];
$judulPeriode = $mode === 'harian' ? tgl_indo($tgl, true) : 'Minggu ' . tgl_indo($awal) . ' – ' . tgl_indo($akhir);
ui_begin('Rekap Presensi Siswa', 'Rekap kehadiran siswa per hari atau per minggu. Unduh sebagai Excel untuk laporan.',
    ui_btn('Unduh Excel', $self . '?' . http_build_query($qs + ['export' => 'xlsx']), 'primary', 'fa-file-excel') . ui_btn('Presensi Harian', 'presensi_siswa.php', 'secondary', 'fa-user-check'));
ui_card_open();
echo '<form method="get" class="flex flex-wrap items-end gap-2 no-print">';
ui_field('mode', 'Rekap', $mode, ['type' => 'select', 'options' => ['harian' => 'Per hari', 'mingguan' => 'Per minggu']]);
ui_field('tanggal', $mode === 'mingguan' ? 'Tanggal dalam pekan' : 'Tanggal', $tgl, ['type' => 'date', 'required' => true]);
ui_field('kelas', 'Kelas', $kelasF, ['type' => 'select', 'options' => [0 => 'Semua kelas'] + $opsi]);
echo ui_submit('Tampilkan', 'secondary', 'fa-filter') . '</form>';
ui_card_close();

ui_card_open('Ringkasan per kelas · ' . $judulPeriode);
ui_table_open(array_merge(['Kelas', ['t' => 'Siswa', 'right' => true]], array_map(fn($x) => ['t' => $x, 'right' => true], REKAP_STATUS), $mode === 'harian' ? [['t' => 'Belum diisi', 'right' => true]] : [], [['t' => '% Hadir', 'right' => true]]));
foreach ($d['ringkas'] as $r) {
    echo '<tr><td class="px-3 py-2 font-medium">' . e($r['kelas']) . '</td><td class="px-3 py-2 text-right">' . (int)$r['siswa'] . '</td><td class="px-3 py-2 text-right">' . (int)$r['Hadir'] . '</td><td class="px-3 py-2 text-right">' . (int)$r['Sakit'] . '</td><td class="px-3 py-2 text-right">' . (int)$r['Izin']
        . '</td><td class="px-3 py-2 text-right ' . ($r['Alfa'] > 0 ? 'font-semibold text-red-600' : '') . '">' . (int)$r['Alfa'] . '</td>'
        . ($mode === 'harian' ? '<td class="px-3 py-2 text-right ' . ($r['belum'] > 0 ? 'text-amber-600' : '') . '">' . (int)$r['belum'] . '</td>' : '')
        . '<td class="px-3 py-2 text-right">' . ($r['pct'] === null ? '-' : e((string)$r['pct']) . '%') . '</td></tr>';
}
ui_table_close($mode === 'harian' ? 8 : 7, !$d['ringkas'], 'Belum ada kelas.');
ui_card_close();

$warna = ['Hadir' => 'bg-green-100 text-green-800', 'Sakit' => 'bg-blue-100 text-blue-800', 'Izin' => 'bg-yellow-100 text-yellow-800', 'Alfa' => 'bg-red-100 text-red-800'];
$kode = ['Hadir' => 'H', 'Sakit' => 'S', 'Izin' => 'I', 'Alfa' => 'A'];
ui_card_open('Detail per siswa');
if ($mode === 'harian') {
    ui_table_open(['Kelas', 'No', 'NIS', 'Nama', 'Status', 'Jam', 'Keterangan']);
    foreach ($d['siswa'] as $r) {
        $c = $r['per'][$tgl] ?? null;
        echo '<tr><td class="px-3 py-2">' . e($r['kelas']) . '</td><td class="px-3 py-2">' . (int)$r['no'] . '</td><td class="px-3 py-2">' . e($r['nis']) . '</td><td class="px-3 py-2">' . e($r['nama']) . '</td><td class="px-3 py-2">'
            . ($c ? '<span class="rounded-full px-2 py-0.5 text-xs font-semibold ' . $warna[$c[0]] . '">' . e($c[0]) . '</span>' : '<span class="text-xs text-gray-400">Belum diisi</span>')
            . '</td><td class="px-3 py-2 text-xs text-gray-500">' . e($c[1] ?? '') . '</td><td class="px-3 py-2 text-xs">' . e($c[2] ?? '') . '</td></tr>';
    }
    ui_table_close(7, !$d['siswa'], 'Tidak ada siswa.');
} else {
    $hd = ['Kelas', 'Nama'];
    foreach ($d['hari'] as $t => $_) {
        $hd[] = ['t' => rekap_nama_hari($t) . ' ' . date('d/m', strtotime($t)), 'right' => false];
    }
    array_push($hd, ['t' => 'H', 'right' => true], ['t' => 'S', 'right' => true], ['t' => 'I', 'right' => true], ['t' => 'A', 'right' => true], ['t' => '%', 'right' => true]);
    ui_table_open($hd);
    foreach ($d['siswa'] as $r) {
        echo '<tr><td class="px-3 py-2">' . e($r['kelas']) . '</td><td class="px-3 py-2">' . e($r['nama']) . '</td>';
        foreach ($d['hari'] as $t => $lb) {
            $c = $r['per'][$t];
            echo '<td class="px-2 py-2 text-center">' . ($c ? '<span class="rounded px-1.5 py-0.5 text-xs font-bold ' . $warna[$c[0]] . '">' . $kode[$c[0]] . '</span>' : ($lb !== null ? '<span class="text-[10px] text-gray-400" title="' . e($lb) . '">Libur</span>' : '<span class="text-gray-300">-</span>')) . '</td>';
        }
        echo '<td class="px-3 py-2 text-right">' . $r['Hadir'] . '</td><td class="px-3 py-2 text-right">' . $r['Sakit'] . '</td><td class="px-3 py-2 text-right">' . $r['Izin'] . '</td><td class="px-3 py-2 text-right ' . ($r['Alfa'] > 0 ? 'font-semibold text-red-600' : '') . '">' . $r['Alfa'] . '</td><td class="px-3 py-2 text-right">' . ($r['pct'] === null ? '-' : e((string)$r['pct']) . '%') . '</td></tr>';
    }
    ui_table_close(count($d['hari']) + 7, !$d['siswa'], 'Tidak ada siswa.');
    echo '<p class="mt-3 text-xs text-gray-500">H = Hadir, S = Sakit, I = Izin, A = Alfa, - = belum diisi. Hanya hari kerja sekolah yang ditampilkan.</p>';
}
ui_card_close();
ui_end();
