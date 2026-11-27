<?php
require_once __DIR__ . '/../../includes/siswa.php';
$s = siswa_wajib();
$sa = semester_aktif();
$opsi = opsi_semester();
$idSem = clamp_int($_GET['semester'] ?? ($sa['id_semester'] ?? 0), 0, PHP_INT_MAX, 0);
if (!isset($opsi[$idSem])) {
    $idSem = (int)($sa['id_semester'] ?? array_key_first($opsi) ?? 0);
}
// kelas siswa pada tahun ajaran semester yang dipilih
$kls = db_one('SELECT k.id_kelas, k.nama_kelas FROM semester sm JOIN siswa_kelas sk ON sk.id_ta = sm.id_ta AND sk.id_siswa = ? JOIN kelas k ON k.id_kelas = sk.id_kelas WHERE sm.id_semester = ?', [$s['id_siswa'], $idSem]);
$rows = $kls ? db_all(
    'SELECT m.nama_mapel, m.kkm, g.nama_guru, n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_akhir, n.predikat, n.deskripsi
       FROM penugasan_mengajar pm JOIN mapel m ON m.id_mapel = pm.id_mapel JOIN guru g ON g.id_guru = pm.id_guru
       LEFT JOIN nilai_siswa n ON n.id_penugasan = pm.id AND n.id_siswa = ?
      WHERE pm.id_semester = ? AND pm.id_kelas = ? ORDER BY m.urutan, m.nama_mapel',
    [$s['id_siswa'], $idSem, $kls['id_kelas']]
) : [];
$nil = array_filter(array_column($rows, 'nilai_akhir'), fn($v) => $v !== null);
$fmt = fn($v) => $v === null ? '—' : rtrim(rtrim(number_format((float)$v, 2, ',', '.'), '0'), ',');

ui_begin('Nilai Saya', $s['nama_siswa'] . ($kls ? ' · Kelas ' . $kls['nama_kelas'] : ''));
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('semester', 'Semester', $idSem, ['type' => 'select', 'required' => true, 'options' => $opsi]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';
ui_card_open('Nilai per Mata Pelajaran' . ($nil ? ' — rata-rata ' . $fmt(array_sum($nil) / count($nil)) : ''));
ui_table_open(['Mata pelajaran', 'Guru', ['t' => 'Tugas', 'right' => true], ['t' => 'UTS', 'right' => true], ['t' => 'UAS', 'right' => true], ['t' => 'Nilai akhir', 'right' => true], 'Predikat', 'Keterangan']);
foreach ($rows as $r) {
    $bawah = $r['nilai_akhir'] !== null && (float)$r['nilai_akhir'] < (float)$r['kkm'];
    echo '<tr><td class="px-3 py-2 font-medium">' . e($r['nama_mapel']) . '<div class="text-xs text-gray-400">KKM ' . e($fmt($r['kkm'])) . '</div></td><td class="px-3 py-2">' . e($r['nama_guru']) . '</td>'
        . '<td class="px-3 py-2 text-right">' . e($fmt($r['nilai_tugas'])) . '</td><td class="px-3 py-2 text-right">' . e($fmt($r['nilai_uts'])) . '</td><td class="px-3 py-2 text-right">' . e($fmt($r['nilai_uas'])) . '</td>'
        . '<td class="px-3 py-2 text-right font-semibold">' . e($fmt($r['nilai_akhir'])) . '</td><td class="px-3 py-2">' . ($r['predikat'] ? ui_badge($r['predikat'], $bawah ? 'red' : 'green') : '') . '</td>'
        . '<td class="px-3 py-2 text-xs text-gray-600">' . ($bawah ? '<span class="text-red-600">di bawah KKM</span> ' : '') . e($r['deskripsi'] ?? '') . '</td></tr>';
}
ui_table_close(8, !$rows, $kls ? 'Belum ada mata pelajaran pada semester ini.' : 'Anda belum terdaftar di kelas pada semester ini.');
ui_card_close();
echo '<p class="text-xs text-gray-500">Nilai bersifat sementara sampai rapor dibagikan. Jika ada yang tidak sesuai, tanyakan kepada guru mata pelajaran.</p>';
ui_end();
