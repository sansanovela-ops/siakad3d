<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
$self = 'presensi_siswa.php';
perlu_ta_aktif();
$ta = ta_aktif();
$isGuru = has_role('guru') && !has_role('admin', 'kepala_sekolah');
$opsi = opsi_kelas((int)$ta['id_ta']);
if ($isGuru) { // guru hanya melihat kelas yang ia wali-i
    $opsi = array_filter($opsi, fn($id) => kelas_boleh_edit_wali((int)$id), ARRAY_FILTER_USE_KEY);
}
$idKelas = clamp_int($_REQUEST['kelas'] ?? 0, 0, PHP_INT_MAX, 0);
if (!isset($opsi[$idKelas])) {
    $idKelas = (int)(array_key_first($opsi) ?? 0);
}
$tgl = valid_date($_REQUEST['tanggal'] ?? '') ? $_REQUEST['tanggal'] : date('Y-m-d');
$bulan = valid_date($_GET['bulan'] ?? '') ? substr($_GET['bulan'], 0, 7) : substr($tgl, 0, 7);
$boleh = $idKelas && kelas_boleh_edit_wali($idKelas);
$qs = ['kelas' => $idKelas, 'tanggal' => $tgl];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self . '?' . http_build_query($qs));
    if (!$boleh) {
        set_flash_message('error', 'Hanya wali kelas atau admin yang dapat mengisi presensi siswa.');
        redirect_self($qs);
    }
    if ($tgl > date('Y-m-d')) {
        set_flash_message('error', 'Tanggal presensi tidak boleh di masa depan.');
        redirect_self($qs);
    }
    $ids = array_column(siswa_kelas($idKelas), 'id_siswa');
    $n = 0;
    db_tx(function () use ($ids, $idKelas, $tgl, &$n) {
        foreach ($ids as $idS) {
            $st = $_POST['status'][$idS] ?? 'Hadir';
            if (!in_array($st, ['Hadir', 'Sakit', 'Izin', 'Alfa'], true)) {
                $st = 'Hadir';
            }
            $ket = mb_substr(trim((string)($_POST['ket'][$idS] ?? '')), 0, 150) ?: null;
            db_exec('INSERT INTO presensi_siswa (id_siswa, id_kelas, tanggal, status, keterangan, dicatat_oleh) VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE id_kelas = VALUES(id_kelas), sumber = IF(VALUES(status) = status, sumber, \'Manual\'), jam_masuk = IF(VALUES(status) = \'Hadir\', jam_masuk, NULL),
                    status = VALUES(status), keterangan = VALUES(keterangan), dicatat_oleh = VALUES(dicatat_oleh)', [$idS, $idKelas, $tgl, $st, $ket, current_user_id()]);
            $n++;
        }
    });
    audit_log('presensi_siswa', 'presensi_siswa', $idKelas, "$tgl: $n siswa");
    set_flash_message('success', "Presensi $n siswa tanggal " . tgl_indo($tgl) . ' disimpan.');
    redirect_self($qs);
}

ui_begin('Presensi Siswa', 'Diisi oleh wali kelas setiap hari. Hadir adalah nilai awal; ubah hanya yang tidak masuk.', ui_btn('Rekap & Unduh Excel', 'rekap_presensi.php?' . http_build_query(['kelas' => $idKelas, 'tanggal' => $tgl]), 'secondary', 'fa-file-excel'));
ui_card_open();
echo '<form method="get" class="flex flex-wrap items-end gap-2 no-print">';
ui_field('kelas', 'Kelas', $idKelas, ['type' => 'select', 'required' => true, 'options' => $opsi]);
ui_field('tanggal', 'Tanggal', $tgl, ['type' => 'date', 'required' => true, 'max' => date('Y-m-d')]);
echo ui_submit('Tampilkan', 'secondary', 'fa-filter') . '</form>';
ui_card_close();
if (!$idKelas) {
    echo '<p class="text-gray-500">' . ($isGuru ? 'Anda bukan wali kelas pada tahun ajaran aktif.' : 'Belum ada kelas.') . '</p>';
    ui_end();
    exit;
}
$siswa = siswa_kelas($idKelas);
$ada = [];
$adaScan = false;
foreach (db_all('SELECT id_siswa, status, keterangan, jam_masuk, sumber FROM presensi_siswa WHERE id_kelas = ? AND tanggal = ?', [$idKelas, $tgl]) as $r) {
    $ada[$r['id_siswa']] = $r;
    $adaScan = $adaScan || $r['sumber'] === 'Barcode';
}
$libur = libur_map($tgl, $tgl);
$wd = (int)date('N', strtotime($tgl));
if (isset($libur[$tgl]) || !in_array($wd, hari_kerja_iso(), true)) {
    echo '<div class="mb-4 rounded-lg bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800">Tanggal ini bukan hari efektif' . (isset($libur[$tgl]) ? ' (' . e($libur[$tgl]) . ')' : '') . '. Presensi tetap dapat dicatat bila ada kegiatan.</div>';
}
ui_card_open('Kelas ' . $opsi[$idKelas] . ' · ' . tgl_indo($tgl, true) . ($ada ? ' — sudah diisi' : ' — belum diisi'));
if ($boleh) {
    ui_form_open($self . '?' . http_build_query($qs));
}
if ($adaScan) {
    echo '<div class="mb-3 rounded-md bg-blue-50 p-3 text-sm text-blue-900"><i class="fa-solid fa-barcode mr-1"></i>Presensi hari ini memakai scan barcode. Siswa yang <b>belum scan</b> ditampilkan sebagai <b>Alfa</b>; ubah menjadi Sakit/Izin bila ada keterangan, lalu simpan.</div>';
}
ui_table_open(['No', 'Nama', 'Status', 'Jam', 'Keterangan']);
foreach ($siswa as $i => $s) {
    $cur = $ada[$s['id_siswa']]['status'] ?? ($adaScan ? 'Alfa' : 'Hadir');
    echo '<tr><td class="px-3 py-2">' . ($s['no_absen'] ?: $i + 1) . '</td><td class="px-3 py-2">' . e($s['nama_siswa']) . '</td><td class="px-3 py-2 whitespace-nowrap">';
    foreach (['Hadir', 'Sakit', 'Izin', 'Alfa'] as $st) {
        echo '<label class="mr-3 inline-flex items-center gap-1 text-xs"><input type="radio" name="status[' . (int)$s['id_siswa'] . ']" value="' . $st . '"' . ($cur === $st ? ' checked' : '') . ($boleh ? '' : ' disabled') . '> ' . $st . '</label>';
    }
    echo '</td><td class="px-3 py-2 text-xs text-gray-500">' . e(!empty($ada[$s['id_siswa']]['jam_masuk']) ? substr($ada[$s['id_siswa']]['jam_masuk'], 0, 5) . (($ada[$s['id_siswa']]['sumber'] ?? '') === 'Barcode' ? ' (scan)' : '') : '') . '</td><td class="px-3 py-2"><input type="text" name="ket[' . (int)$s['id_siswa'] . ']" maxlength="150" value="' . e($ada[$s['id_siswa']]['keterangan'] ?? '') . '" class="' . UI_INPUT_CLS . '"' . ($boleh ? '' : ' disabled') . '></td></tr>';
}
ui_table_close(5, !$siswa, 'Belum ada siswa di kelas ini.');
if ($boleh && $siswa) {
    echo '<div class="mt-4">' . ui_submit('Simpan Presensi', 'primary', 'fa-floppy-disk') . '</div>';
}
if ($boleh) {
    ui_form_close();
}
ui_card_close();

// rekap bulan
$awal = $bulan . '-01';
$akhir = date('Y-m-t', strtotime($awal));
$rek = db_all("SELECT s.nama_siswa, SUM(p.status='Hadir') h, SUM(p.status='Sakit') s, SUM(p.status='Izin') i, SUM(p.status='Alfa') a, COUNT(p.id) t
    FROM siswa_kelas sk JOIN siswa s ON s.id_siswa = sk.id_siswa LEFT JOIN presensi_siswa p ON p.id_siswa = s.id_siswa AND p.tanggal BETWEEN ? AND ?
    WHERE sk.id_kelas = ? AND s.status = 'Aktif' GROUP BY s.id_siswa, s.nama_siswa ORDER BY s.nama_siswa", [$awal, $akhir, $idKelas]);
ui_card_open('Rekap ' . bulan_nama((int)substr($bulan, 5, 2)) . ' ' . substr($bulan, 0, 4));
echo '<form method="get" class="mb-3 flex items-end gap-2 no-print"><input type="hidden" name="kelas" value="' . $idKelas . '"><input type="hidden" name="tanggal" value="' . e($tgl) . '"><input type="month" name="bulan" value="' . e($bulan) . '" class="' . UI_INPUT_CLS . ' max-w-[11rem]">' . ui_submit('Lihat', 'secondary') . '</form>';
ui_table_open(['Nama', ['t' => 'Hadir', 'right' => true], ['t' => 'Sakit', 'right' => true], ['t' => 'Izin', 'right' => true], ['t' => 'Alfa', 'right' => true], ['t' => '% Hadir', 'right' => true]]);
foreach ($rek as $r) {
    $pct = (int)$r['t'] > 0 ? round($r['h'] / $r['t'] * 100) . '%' : '-';
    echo '<tr><td class="px-3 py-2">' . e($r['nama_siswa']) . '</td><td class="px-3 py-2 text-right">' . (int)$r['h'] . '</td><td class="px-3 py-2 text-right">' . (int)$r['s'] . '</td><td class="px-3 py-2 text-right">' . (int)$r['i']
        . '</td><td class="px-3 py-2 text-right ' . ($r['a'] > 0 ? 'text-red-600 font-semibold' : '') . '">' . (int)$r['a'] . '</td><td class="px-3 py-2 text-right">' . $pct . '</td></tr>';
}
ui_table_close(6, !$rek, 'Belum ada data.');
ui_card_close();
ui_end();
