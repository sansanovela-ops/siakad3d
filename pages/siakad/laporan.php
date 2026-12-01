<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah']);
$self = 'laporan.php';
$ta = ta_aktif();
$sem = semester_aktif();
$daftar = [
    'siswa' => 'Siswa per Kelas',
    'presensi' => 'Presensi Siswa (bulanan)',
    'nilai' => 'Rata-rata Nilai per Mapel',
    'jtm' => 'Beban Mengajar Guru (JTM)',
    'guru' => 'Guru & Status Kepegawaian',
    'kehadiran_guru' => 'Kehadiran Guru (bulanan)',
];
$r = isset($daftar[$_GET['r'] ?? '']) ? $_GET['r'] : 'siswa';
$idTa = clamp_int($_GET['ta'] ?? ($ta['id_ta'] ?? 0), 0, PHP_INT_MAX, 0);
$idSem = clamp_int($_GET['semester'] ?? ($sem['id_semester'] ?? 0), 0, PHP_INT_MAX, 0);
$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
[$by, $bm] = [(int)substr($bulan, 0, 4), (int)substr($bulan, 5, 2)];
$awal = $bulan . '-01';
$akhir = date('Y-m-t', strtotime($awal));
$H = [];
$R = [];
$judul = $daftar[$r];

switch ($r) {
    case 'siswa':
        $H = ['Kelas', 'Wali kelas', 'Laki-laki', 'Perempuan', 'Jumlah', 'Kapasitas'];
        foreach (db_all("SELECT k.nama_kelas, g.nama_guru, k.kapasitas, SUM(s.jenis_kelamin='L') l, SUM(s.jenis_kelamin='P') p, COUNT(s.id_siswa) n FROM kelas k LEFT JOIN guru g ON g.id_guru = k.id_wali
            LEFT JOIN siswa_kelas sk ON sk.id_kelas = k.id_kelas LEFT JOIN siswa s ON s.id_siswa = sk.id_siswa AND s.status = 'Aktif' WHERE k.id_ta = ? GROUP BY k.id_kelas, k.nama_kelas, g.nama_guru, k.kapasitas, k.tingkat ORDER BY k.tingkat, k.nama_kelas", [$idTa]) as $x) {
            $R[] = [$x['nama_kelas'], $x['nama_guru'] ?? '-', (int)$x['l'], (int)$x['p'], (int)$x['n'], (int)$x['kapasitas']];
        }
        break;
    case 'presensi':
        $H = ['Kelas', 'Hadir', 'Sakit', 'Izin', 'Alfa', '% Hadir'];
        foreach (db_all("SELECT k.nama_kelas, SUM(p.status='Hadir') h, SUM(p.status='Sakit') s, SUM(p.status='Izin') i, SUM(p.status='Alfa') a, COUNT(p.id) t FROM kelas k LEFT JOIN presensi_siswa p ON p.id_kelas = k.id_kelas AND p.tanggal BETWEEN ? AND ? WHERE k.id_ta = ? GROUP BY k.id_kelas, k.nama_kelas, k.tingkat ORDER BY k.tingkat, k.nama_kelas", [$awal, $akhir, $idTa]) as $x) {
            $R[] = [$x['nama_kelas'], (int)$x['h'], (int)$x['s'], (int)$x['i'], (int)$x['a'], $x['t'] > 0 ? round($x['h'] / $x['t'] * 100, 1) . '%' : '-'];
        }
        $judul .= ' · ' . bulan_nama($bm) . ' ' . $by;
        break;
    case 'nilai':
        $H = ['Kelas', 'Mapel', 'Guru', 'KKM', 'Siswa ternilai', 'Rata-rata', 'Di bawah KKM'];
        foreach (db_all('SELECT k.nama_kelas, m.nama_mapel, g.nama_guru, m.kkm, COUNT(n.nilai_akhir) c, AVG(n.nilai_akhir) a, SUM(n.nilai_akhir < m.kkm) b FROM penugasan_mengajar pm JOIN kelas k ON k.id_kelas = pm.id_kelas JOIN mapel m ON m.id_mapel = pm.id_mapel JOIN guru g ON g.id_guru = pm.id_guru
            LEFT JOIN nilai_siswa n ON n.id_penugasan = pm.id WHERE pm.id_semester = ? GROUP BY pm.id, k.nama_kelas, m.nama_mapel, g.nama_guru, m.kkm, k.tingkat, m.urutan ORDER BY k.tingkat, k.nama_kelas, m.urutan', [$idSem]) as $x) {
            $R[] = [$x['nama_kelas'], $x['nama_mapel'], $x['nama_guru'], (int)$x['kkm'], (int)$x['c'], $x['a'] === null ? '-' : number_format((float)$x['a'], 2, ',', '.'), (int)$x['b']];
        }
        break;
    case 'jtm':
        $H = ['Guru', 'Jumlah rombel/mapel', 'Total JTM', 'Terjadwal'];
        foreach (db_all('SELECT g.nama_guru, COUNT(pm.id) n, SUM(pm.jam_per_minggu) j, (SELECT COUNT(*) FROM jadwal_pelajaran jp JOIN penugasan_mengajar p2 ON p2.id = jp.id_penugasan WHERE p2.id_guru = g.id_guru AND jp.id_semester = ?) t
            FROM guru g JOIN penugasan_mengajar pm ON pm.id_guru = g.id_guru AND pm.id_semester = ? GROUP BY g.id_guru, g.nama_guru ORDER BY j DESC', [$idSem, $idSem]) as $x) {
            $R[] = [$x['nama_guru'], (int)$x['n'], (int)$x['j'], (int)$x['t']];
        }
        break;
    case 'guru':
        $H = ['Nama', 'Jabatan', 'Status kepegawaian', 'Tgl masuk', 'Akhir kontrak', 'Status'];
        foreach (db_all('SELECT g.nama_guru, j.nama_jabatan, g.status_kepegawaian, g.tgl_masuk, g.tgl_akhir_kontrak, g.status_aktif FROM guru g LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan ORDER BY g.status_aktif, g.nama_guru') as $x) {
            $R[] = [$x['nama_guru'], $x['nama_jabatan'] ?? '-', $x['status_kepegawaian'] ?? '-', $x['tgl_masuk'] ? tgl_indo($x['tgl_masuk']) : '-', $x['tgl_akhir_kontrak'] ? tgl_indo($x['tgl_akhir_kontrak']) : '-', $x['status_aktif']];
        }
        break;
    case 'kehadiran_guru':
        $H = ['Guru', 'Hari kerja', 'Hadir', 'Izin', 'Sakit', 'Cuti', 'Dinas', 'Alfa', 'Terlambat (x)'];
        foreach (db_all('SELECT g.nama_guru, r.* FROM rekap_kehadiran r JOIN guru g ON g.id_guru = r.id_guru WHERE r.bulan = ? AND r.tahun = ? ORDER BY g.nama_guru', [sprintf('%02d', $bm), $by]) as $x) {
            $R[] = [$x['nama_guru'], (int)$x['hari_kerja'], (int)$x['jml_hadir'], (int)$x['jml_izin'], (int)$x['jml_sakit'], (int)$x['jml_cuti'], (int)$x['jml_dinas'], (int)$x['jml_alfa'], (int)$x['jml_terlambat']];
        }
        $judul .= ' · ' . bulan_nama($bm) . ' ' . $by;
        break;
}

if (($_GET['export'] ?? '') === 'csv') {
    export_bersih();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-' . $r . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, $H, ',', '"', '');
    foreach ($R as $row) {
        fputcsv($o, $row, ',', '"', '');
    }
    exit;
}

$qs = $_GET;
$qs['export'] = 'csv';
ui_begin('Laporan Akademik & SDM', 'Ringkasan untuk pimpinan dan pelaporan (Dapodik/yayasan). Ekspor CSV dapat dibuka di Excel.', ui_btn('Ekspor CSV', '?' . http_build_query($qs), 'secondary', 'fa-file-csv') . ui_btn('Cetak', 'javascript:window.print()', 'secondary', 'fa-print'));
ui_card_open();
echo '<form method="get" class="flex flex-wrap items-end gap-2 no-print">';
ui_field('r', 'Laporan', $r, ['type' => 'select', 'required' => true, 'options' => $daftar]);
ui_field('ta', 'Tahun ajaran', $idTa, ['type' => 'select', 'required' => true, 'options' => opsi_ta()]);
ui_field('semester', 'Semester', $idSem, ['type' => 'select', 'required' => true, 'options' => opsi_semester()]);
ui_field('bulan', 'Bulan', $bulan, ['type' => 'month']);
echo ui_submit('Tampilkan', 'secondary', 'fa-filter') . '</form>';
ui_card_close();
ui_card_open($judul);
ui_table_open($H);
foreach ($R as $row) {
    echo '<tr>';
    foreach ($row as $c) {
        echo '<td class="px-3 py-2' . (is_int($c) ? ' text-right' : '') . '">' . e((string)$c) . '</td>';
    }
    echo '</tr>';
}
ui_table_close(count($H), !$R, 'Tidak ada data untuk filter ini.');
ui_card_close();
ui_end();
