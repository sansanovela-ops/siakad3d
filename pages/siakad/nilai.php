<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
$self = 'nilai.php';
perlu_ta_aktif();
$sem = semester_aktif();
$idSem = clamp_int($_REQUEST['semester'] ?? $sem['id_semester'], 0, PHP_INT_MAX, 0);
$guruSaja = has_role('guru') && !has_role('admin', 'kepala_sekolah');
$idGuru = current_guru_id();

$sql = 'SELECT pm.id, pm.id_kelas, k.nama_kelas, m.nama_mapel, m.kkm, g.nama_guru FROM penugasan_mengajar pm JOIN kelas k ON k.id_kelas = pm.id_kelas JOIN mapel m ON m.id_mapel = pm.id_mapel JOIN guru g ON g.id_guru = pm.id_guru WHERE pm.id_semester = ?';
$par = [$idSem];
if ($guruSaja) {
    $sql .= ' AND pm.id_guru = ?';
    $par[] = $idGuru;
}
$daftar = [];
foreach (db_all($sql . ' ORDER BY k.tingkat, k.nama_kelas, m.urutan', $par) as $r) {
    $daftar[$r['id']] = $r;
}
$idP = clamp_int($_REQUEST['p'] ?? 0, 0, PHP_INT_MAX, 0);
if (!isset($daftar[$idP])) {
    $idP = (int)(array_key_first($daftar) ?? 0);
}
$P = $daftar[$idP] ?? null;
$boleh = $P && (has_role('admin') || ($idGuru && db_val('SELECT 1 FROM penugasan_mengajar WHERE id = ? AND id_guru = ?', [$idP, $idGuru])));
$qs = ['semester' => $idSem, 'p' => $idP];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self . '?' . http_build_query($qs));
    if (!$boleh) {
        set_flash_message('error', 'Anda hanya dapat mengisi nilai pada mapel yang Anda ampu.');
        redirect_self($qs);
    }
    $ids = array_column(siswa_kelas((int)$P['id_kelas']), 'id_siswa');
    $n = 0;
    $bad = 0;
    db_tx(function () use ($ids, $idP, &$n, &$bad) {
        foreach ($ids as $idS) {
            $in = [];
            foreach (['tugas', 'uts', 'uas'] as $k) {
                $raw = trim((string)($_POST[$k][$idS] ?? ''));
                if ($raw === '') {
                    $in[$k] = null;
                    continue;
                }
                $v = parse_num($raw, -1);
                if ($v < 0 || $v > 100) {
                    $bad++;
                    $in[$k] = null;
                    continue;
                }
                $in[$k] = round($v, 2);
            }
            $na = nilai_akhir($in['tugas'], $in['uts'], $in['uas']);
            db_exec('INSERT INTO nilai_siswa (id_siswa, id_penugasan, nilai_tugas, nilai_uts, nilai_uas, nilai_akhir, predikat, deskripsi, dinilai_oleh) VALUES (?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE nilai_tugas=VALUES(nilai_tugas), nilai_uts=VALUES(nilai_uts), nilai_uas=VALUES(nilai_uas), nilai_akhir=VALUES(nilai_akhir), predikat=VALUES(predikat), deskripsi=VALUES(deskripsi), dinilai_oleh=VALUES(dinilai_oleh)',
                [$idS, $idP, $in['tugas'], $in['uts'], $in['uas'], $na, $na === null ? null : predikat($na), mb_substr(trim((string)($_POST['desk'][$idS] ?? '')), 0, 255) ?: null, current_user_id()]);
            $n++;
        }
    });
    audit_log('input_nilai', 'nilai_siswa', $idP, "$n siswa");
    set_flash_message($bad ? 'warning' : 'success', "Nilai $n siswa disimpan." . ($bad ? " $bad isian di luar 0–100 dikosongkan." : ''));
    redirect_self($qs);
}

[$bt, $bu, $bs] = siakad_bobot();
ui_begin('Input Nilai', 'Nilai akhir = tugas ' . $bt . '% + UTS ' . $bu . '% + UAS ' . $bs . '% (komponen kosong dilewati). Bobot dan batas predikat diatur di Pengaturan.');
ui_card_open();
echo '<form method="get" class="flex flex-wrap items-end gap-2 no-print">';
ui_field('semester', 'Semester', $idSem, ['type' => 'select', 'required' => true, 'options' => opsi_semester()]);
$o = [];
foreach ($daftar as $d) {
    $o[$d['id']] = $d['nama_kelas'] . ' · ' . $d['nama_mapel'] . ($guruSaja ? '' : ' (' . $d['nama_guru'] . ')');
}
ui_field('p', 'Kelas & mapel', $idP, ['type' => 'select', 'required' => true, 'options' => $o]);
echo ui_submit('Tampilkan', 'secondary', 'fa-filter') . '</form>';
ui_card_close();
if (!$P) {
    echo '<p class="text-gray-500">' . ($guruSaja ? 'Anda belum memiliki penugasan mengajar pada semester ini.' : 'Belum ada penugasan pada semester ini.') . '</p>';
    ui_end();
    exit;
}
$nilai = [];
foreach (db_all('SELECT * FROM nilai_siswa WHERE id_penugasan = ?', [$idP]) as $r) {
    $nilai[$r['id_siswa']] = $r;
}
$siswa = siswa_kelas((int)$P['id_kelas']);
ui_card_open($P['nama_kelas'] . ' · ' . $P['nama_mapel'] . ' (KKM ' . (int)$P['kkm'] . ')');
if ($boleh) {
    ui_form_open($self . '?' . http_build_query($qs));
}
ui_table_open(['No', 'Nama', ['t' => 'Tugas', 'right' => true], ['t' => 'UTS', 'right' => true], ['t' => 'UAS', 'right' => true], ['t' => 'Akhir', 'right' => true], 'Pred.', 'Deskripsi']);
$inp = fn($k, $idS, $v) => '<input type="number" step="0.01" min="0" max="100" name="' . $k . '[' . (int)$idS . ']" value="' . e($v) . '" class="w-20 rounded border-gray-300 text-right text-sm py-1"' . ($boleh ? '' : ' disabled') . '>';
$rata = [];
foreach ($siswa as $i => $s) {
    $n = $nilai[$s['id_siswa']] ?? [];
    $akhir = $n['nilai_akhir'] ?? null;
    if ($akhir !== null) {
        $rata[] = (float)$akhir;
    }
    $di_bawah = $akhir !== null && (float)$akhir < (int)$P['kkm'];
    echo '<tr><td class="px-3 py-2">' . ($s['no_absen'] ?: $i + 1) . '</td><td class="px-3 py-2">' . e($s['nama_siswa']) . '</td><td class="px-3 py-2 text-right">' . $inp('tugas', $s['id_siswa'], $n['nilai_tugas'] ?? '')
        . '</td><td class="px-3 py-2 text-right">' . $inp('uts', $s['id_siswa'], $n['nilai_uts'] ?? '') . '</td><td class="px-3 py-2 text-right">' . $inp('uas', $s['id_siswa'], $n['nilai_uas'] ?? '')
        . '</td><td class="px-3 py-2 text-right font-semibold' . ($di_bawah ? ' text-red-600' : '') . '">' . ($akhir === null ? '-' : e(number_format((float)$akhir, 2, ',', '.'))) . '</td><td class="px-3 py-2">' . e($n['predikat'] ?? '')
        . '</td><td class="px-3 py-2"><input type="text" maxlength="255" name="desk[' . (int)$s['id_siswa'] . ']" value="' . e($n['deskripsi'] ?? '') . '" class="' . UI_INPUT_CLS . '"' . ($boleh ? '' : ' disabled') . '></td></tr>';
}
ui_table_close(8, !$siswa, 'Belum ada siswa di kelas ini.');
if ($boleh && $siswa) {
    echo '<div class="mt-4">' . ui_submit('Simpan Nilai', 'primary', 'fa-floppy-disk') . '</div>';
}
if ($boleh) {
    ui_form_close();
}
if ($rata) {
    $tuntas = count(array_filter($rata, fn($x) => $x >= (int)$P['kkm']));
    echo '<p class="mt-3 text-sm text-gray-600">Rata-rata kelas ' . number_format(array_sum($rata) / count($rata), 2, ',', '.') . ' · tuntas ' . $tuntas . ' dari ' . count($rata) . ' siswa ternilai.</p>';
}
ui_card_close();
ui_end();
