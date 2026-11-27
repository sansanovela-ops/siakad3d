<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
$self = 'rapor.php';
perlu_ta_aktif();
$sem = semester_aktif();
$idSem = clamp_int($_REQUEST['semester'] ?? $sem['id_semester'], 0, PHP_INT_MAX, 0);
$semRow = db_one('SELECT s.*, t.nama AS ta_nama FROM semester s JOIN tahun_ajaran t ON t.id_ta = s.id_ta WHERE s.id_semester = ?', [$idSem]) ?: $sem;
$idSem = (int)$semRow['id_semester'];
$opsi = opsi_kelas((int)$semRow['id_ta']);
if (has_role('guru') && !has_role('admin', 'kepala_sekolah')) {
    $opsi = array_filter($opsi, fn($id) => kelas_boleh_edit_wali((int)$id), ARRAY_FILTER_USE_KEY);
}
$idKelas = clamp_int($_REQUEST['kelas'] ?? 0, 0, PHP_INT_MAX, 0);
if (!isset($opsi[$idKelas])) {
    $idKelas = (int)(array_key_first($opsi) ?? 0);
}
$boleh = $idKelas && kelas_boleh_edit_wali($idKelas);
$qs = ['semester' => $idSem, 'kelas' => $idKelas];
$SIKAP = ['Sangat Baik' => 'Sangat Baik', 'Baik' => 'Baik', 'Cukup' => 'Cukup', 'Perlu Bimbingan' => 'Perlu Bimbingan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self . '?' . http_build_query($qs));
    if (!$boleh) {
        set_flash_message('error', 'Hanya wali kelas atau admin yang dapat mengisi catatan rapor.');
        redirect_self($qs);
    }
    $n = 0;
    db_tx(function () use ($idKelas, $idSem, $SIKAP, &$n) {
        foreach (siswa_kelas($idKelas) as $s) {
            $i = $s['id_siswa'];
            $sp = $_POST['spiritual'][$i] ?? '';
            $so = $_POST['sosial'][$i] ?? '';
            $kep = $_POST['keputusan'][$i] ?? '';
            db_exec('INSERT INTO rapor_catatan (id_semester, id_siswa, sikap_spiritual, sikap_sosial, catatan_wali, keputusan) VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE sikap_spiritual=VALUES(sikap_spiritual), sikap_sosial=VALUES(sikap_sosial), catatan_wali=VALUES(catatan_wali), keputusan=VALUES(keputusan)',
                [$idSem, $i, isset($SIKAP[$sp]) ? $sp : null, isset($SIKAP[$so]) ? $so : null, mb_substr(trim((string)($_POST['catatan'][$i] ?? '')), 0, 1000) ?: null, in_array($kep, ['Naik', 'Tinggal'], true) ? $kep : '']);
            $n++;
        }
    });
    audit_log('catatan_rapor', 'rapor_catatan', $idKelas, "$n siswa");
    set_flash_message('success', "Catatan rapor $n siswa disimpan.");
    redirect_self($qs);
}

ui_begin('Rapor', 'Catatan wali kelas, sikap, dan keputusan kenaikan kelas. Nilai mapel diisi guru pengampu di menu Input Nilai.',
    $idKelas ? ui_btn('Cetak Semua', 'rapor_cetak.php?' . http_build_query($qs), 'secondary', 'fa-print') : '');
ui_card_open();
echo '<form method="get" class="flex flex-wrap items-end gap-2 no-print">';
ui_field('semester', 'Semester', $idSem, ['type' => 'select', 'required' => true, 'options' => opsi_semester()]);
ui_field('kelas', 'Kelas', $idKelas, ['type' => 'select', 'required' => true, 'options' => $opsi]);
echo ui_submit('Tampilkan', 'secondary', 'fa-filter') . '</form>';
ui_card_close();
if (!$idKelas) {
    echo '<p class="text-gray-500">Tidak ada kelas yang dapat Anda akses pada semester ini.</p>';
    ui_end();
    exit;
}
$cat = [];
foreach (db_all('SELECT * FROM rapor_catatan WHERE id_semester = ?', [$idSem]) as $r) {
    $cat[$r['id_siswa']] = $r;
}
$kelengkapan = [];
foreach (db_all('SELECT n.id_siswa, COUNT(*) AS terisi FROM nilai_siswa n JOIN penugasan_mengajar pm ON pm.id = n.id_penugasan WHERE pm.id_semester = ? AND pm.id_kelas = ? AND n.nilai_akhir IS NOT NULL GROUP BY n.id_siswa', [$idSem, $idKelas]) as $r) {
    $kelengkapan[$r['id_siswa']] = (int)$r['terisi'];
}
$totalMapel = (int)db_val('SELECT COUNT(*) FROM penugasan_mengajar WHERE id_semester = ? AND id_kelas = ?', [$idSem, $idKelas]);
$siswa = siswa_kelas($idKelas);
ui_card_open('Kelas ' . $opsi[$idKelas] . ' · ' . $semRow['ta_nama'] . ' ' . $semRow['nama']);
if ($boleh) {
    ui_form_open($self . '?' . http_build_query($qs));
}
ui_table_open(['Nama', 'Nilai', 'Sikap spiritual', 'Sikap sosial', 'Catatan wali', 'Keputusan', '']);
$sel = function ($name, $idS, $cur, $opts, $boleh) {
    $h = '<select name="' . $name . '[' . (int)$idS . ']" class="rounded border-gray-300 text-sm py-1"' . ($boleh ? '' : ' disabled') . '><option value="">—</option>';
    foreach ($opts as $k => $v) {
        $h .= '<option value="' . e($k) . '"' . ((string)$cur === (string)$k ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $h . '</select>';
};
foreach ($siswa as $s) {
    $c = $cat[$s['id_siswa']] ?? [];
    $t = $kelengkapan[$s['id_siswa']] ?? 0;
    $ok = $totalMapel > 0 && $t >= $totalMapel;
    echo '<tr><td class="px-3 py-2">' . e($s['nama_siswa']) . '</td><td class="px-3 py-2 text-xs ' . ($ok ? 'text-green-700' : 'text-amber-600') . '">' . $t . '/' . $totalMapel . '</td><td class="px-3 py-2">' . $sel('spiritual', $s['id_siswa'], $c['sikap_spiritual'] ?? '', $SIKAP, $boleh)
        . '</td><td class="px-3 py-2">' . $sel('sosial', $s['id_siswa'], $c['sikap_sosial'] ?? '', $SIKAP, $boleh) . '</td><td class="px-3 py-2"><textarea name="catatan[' . (int)$s['id_siswa'] . ']" rows="2" maxlength="1000" class="' . UI_INPUT_CLS . '"' . ($boleh ? '' : ' disabled') . '>' . e($c['catatan_wali'] ?? '') . '</textarea></td><td class="px-3 py-2">'
        . $sel('keputusan', $s['id_siswa'], $c['keputusan'] ?? '', ['Naik' => 'Naik kelas', 'Tinggal' => 'Tinggal kelas'], $boleh) . '</td><td class="px-3 py-2"><a class="text-green-700 hover:underline" target="_blank" href="rapor_cetak.php?semester=' . $idSem . '&kelas=' . $idKelas . '&siswa=' . (int)$s['id_siswa'] . '">Cetak</a></td></tr>';
}
ui_table_close(7, !$siswa, 'Belum ada siswa di kelas ini.');
if ($boleh && $siswa) {
    echo '<div class="mt-4">' . ui_submit('Simpan Catatan', 'primary', 'fa-floppy-disk') . '</div>';
}
if ($boleh) {
    ui_form_close();
}
echo '<p class="mt-3 text-xs text-gray-500">Kolom "Nilai" menunjukkan jumlah mapel yang sudah bernilai dari seluruh mapel kelas. Keputusan kenaikan kelas dipakai oleh menu Naik Kelas.</p>';
ui_card_close();
ui_end();
