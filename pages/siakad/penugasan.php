<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'penugasan.php';
$sem = semester_aktif();
$idSem = clamp_int($_REQUEST['semester'] ?? ($sem['id_semester'] ?? 0), 0, PHP_INT_MAX, 0);
$semRow = $idSem ? db_one('SELECT s.*, t.nama AS ta_nama FROM semester s JOIN tahun_ajaran t ON t.id_ta = s.id_ta WHERE s.id_semester = ?', [$idSem]) : null;
$idTa = (int)($semRow['id_ta'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        redirect_self(['semester' => $idSem]);
    }
    guard_post($self . '?semester=' . $idSem);
    $op = $_POST['op'] ?? '';
    if ($op === 'simpan' && $semRow) {
        $id = (int)($_POST['id'] ?? 0);
        $kelas = (int)($_POST['id_kelas'] ?? 0);
        $mapel = (int)($_POST['id_mapel'] ?? 0);
        $guru = post_str('id_guru', 15);
        $jam = clamp_int($_POST['jam_per_minggu'] ?? 0, 1, 40, 0);
        if (!db_val('SELECT 1 FROM kelas WHERE id_kelas = ? AND id_ta = ?', [$kelas, $idTa]) || !db_val('SELECT 1 FROM mapel WHERE id_mapel = ?', [$mapel])
            || !db_val("SELECT 1 FROM guru WHERE id_guru = ? AND status_aktif = 'Aktif'", [$guru]) || !$jam) {
            set_flash_message('error', 'Kelas, mapel, guru aktif, dan jam per minggu (1–40) wajib valid.');
        } elseif ((int)db_val('SELECT COUNT(*) FROM penugasan_mengajar WHERE id_semester = ? AND id_kelas = ? AND id_mapel = ? AND id <> ?', [$idSem, $kelas, $mapel, $id]) > 0) {
            set_flash_message('error', 'Mapel tersebut sudah ditugaskan pada kelas ini di semester ini.');
        } else {
            if ($id) {
                // jadwal harus tetap konsisten bila jam dikurangi / guru diganti → cek jadwal terpasang
                $terpasang = (int)db_val('SELECT COUNT(*) FROM jadwal_pelajaran WHERE id_penugasan = ?', [$id]);
                if ($terpasang > $jam) {
                    set_flash_message('error', "Sudah ada $terpasang jam terpasang di jadwal; kurangi jadwal dahulu sebelum menurunkan jam/minggu.");
                    redirect_self(['semester' => $idSem]);
                }
                db_exec('UPDATE penugasan_mengajar SET id_kelas=?, id_mapel=?, id_guru=?, jam_per_minggu=? WHERE id=? AND id_semester=?', [$kelas, $mapel, $guru, $jam, $id, $idSem]);
                audit_log('ubah_penugasan', 'penugasan_mengajar', $id);
            } else {
                db_exec('INSERT INTO penugasan_mengajar (id_semester, id_kelas, id_mapel, id_guru, jam_per_minggu) VALUES (?,?,?,?,?)', [$idSem, $kelas, $mapel, $guru, $jam]);
                audit_log('tambah_penugasan', 'penugasan_mengajar', db_insert_id());
            }
            set_flash_message('success', 'Penugasan disimpan. Total JTM guru ikut menjadi dasar tunjangan Per-JTM.');
        }
    } elseif ($op === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        if ((int)db_val('SELECT COUNT(*) FROM nilai_siswa WHERE id_penugasan = ? AND (nilai_akhir IS NOT NULL)', [$id]) > 0) {
            set_flash_message('error', 'Penugasan sudah memiliki nilai siswa dan tidak dapat dihapus. Ubah guru pengampunya bila perlu.');
        } else {
            db_exec('DELETE FROM penugasan_mengajar WHERE id = ? AND id_semester = ?', [$id, $idSem]);
            audit_log('hapus_penugasan', 'penugasan_mengajar', $id);
            set_flash_message('success', 'Penugasan dihapus (beserta jadwalnya).');
        }
    } elseif ($op === 'salin' && $semRow) {
        $dari = (int)($_POST['dari'] ?? 0);
        $n = 0;
        foreach (db_all('SELECT pm.*, k.nama_kelas FROM penugasan_mengajar pm JOIN kelas k ON k.id_kelas = pm.id_kelas WHERE pm.id_semester = ?', [$dari]) as $p) {
            $kBaru = db_val('SELECT id_kelas FROM kelas WHERE id_ta = ? AND nama_kelas = ?', [$idTa, $p['nama_kelas']]);
            $guruOk = db_val("SELECT 1 FROM guru WHERE id_guru = ? AND status_aktif = 'Aktif'", [$p['id_guru']]);
            if ($kBaru && $guruOk && !db_val('SELECT 1 FROM penugasan_mengajar WHERE id_semester=? AND id_kelas=? AND id_mapel=?', [$idSem, $kBaru, $p['id_mapel']])) {
                db_exec('INSERT INTO penugasan_mengajar (id_semester, id_kelas, id_mapel, id_guru, jam_per_minggu) VALUES (?,?,?,?,?)', [$idSem, $kBaru, $p['id_mapel'], $p['id_guru'], $p['jam_per_minggu']]);
                $n++;
            }
        }
        audit_log('salin_penugasan', 'penugasan_mengajar', $idSem, "$n baris dari semester $dari");
        set_flash_message('success', "$n penugasan disalin (hanya untuk kelas bernama sama dan guru yang masih aktif).");
    }
    redirect_self(['semester' => $idSem]);
}

ui_begin('Penugasan Mengajar', 'Siapa mengajar mapel apa di kelas mana. Jumlah jam per minggu (JTM) menjadi dasar tunjangan per-JTM pada payroll.');
ui_card_open();
echo '<form method="get" class="flex flex-wrap items-end gap-2 no-print">';
ui_field('semester', 'Semester', $idSem, ['type' => 'select', 'required' => true, 'options' => opsi_semester()]);
echo ui_submit('Tampilkan', 'secondary', 'fa-filter') . '</form>';
ui_card_close();
if (!$semRow) {
    echo '<p class="text-gray-500">Belum ada semester. Buat di menu Tahun Ajaran.</p>';
    ui_end();
    exit;
}

$edit = $admin && isset($_GET['edit']) ? db_one('SELECT * FROM penugasan_mengajar WHERE id = ? AND id_semester = ?', [(int)$_GET['edit'], $idSem]) : null;
if ($admin) {
    ui_card_open($edit ? 'Ubah Penugasan' : 'Tambah Penugasan');
    ui_form_open($self . '?semester=' . $idSem);
    echo '<input type="hidden" name="op" value="simpan"><input type="hidden" name="id" value="' . (int)($edit['id'] ?? 0) . '"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">';
    ui_field('id_kelas', 'Kelas', $edit['id_kelas'] ?? '', ['type' => 'select', 'required' => true, 'options' => opsi_kelas($idTa)]);
    ui_field('id_mapel', 'Mata pelajaran', $edit['id_mapel'] ?? '', ['type' => 'select', 'required' => true, 'options' => opsi_mapel()]);
    ui_field('id_guru', 'Guru pengampu', $edit['id_guru'] ?? '', ['type' => 'select', 'required' => true, 'options' => opsi_guru_aktif()]);
    ui_field('jam_per_minggu', 'Jam / minggu', $edit['jam_per_minggu'] ?? 2, ['type' => 'number', 'required' => true, 'min' => 1, 'max' => 40]);
    echo '</div><div class="mt-4 flex gap-2">' . ui_submit($edit ? 'Simpan Perubahan' : 'Tambah', 'primary', 'fa-floppy-disk') . ($edit ? ui_btn('Batal', 'penugasan.php?semester=' . $idSem, 'secondary') : '') . '</div>';
    ui_form_close();
    ui_card_close();
}

$rows = db_all('SELECT pm.*, k.nama_kelas, k.tingkat, m.nama_mapel, g.nama_guru, (SELECT COUNT(*) FROM jadwal_pelajaran j WHERE j.id_penugasan = pm.id) AS terpasang
    FROM penugasan_mengajar pm JOIN kelas k ON k.id_kelas = pm.id_kelas JOIN mapel m ON m.id_mapel = pm.id_mapel JOIN guru g ON g.id_guru = pm.id_guru
    WHERE pm.id_semester = ? ORDER BY k.tingkat, k.nama_kelas, m.urutan', [$idSem]);
ui_card_open('Daftar Penugasan · ' . $semRow['ta_nama'] . ' ' . $semRow['nama']);
ui_table_open(['Kelas', 'Mapel', 'Guru', ['t' => 'Jam/mgg', 'right' => true], ['t' => 'Di jadwal', 'right' => true], '']);
foreach ($rows as $r) {
    $warn = (int)$r['terpasang'] < (int)$r['jam_per_minggu'];
    echo '<tr><td class="px-3 py-2">' . e($r['nama_kelas']) . '</td><td class="px-3 py-2">' . e($r['nama_mapel']) . '</td><td class="px-3 py-2">' . e($r['nama_guru']) . '</td><td class="px-3 py-2 text-right">' . (int)$r['jam_per_minggu']
        . '</td><td class="px-3 py-2 text-right ' . ($warn ? 'text-amber-600' : 'text-green-700') . '">' . (int)$r['terpasang'] . '</td><td class="px-3 py-2 text-right space-x-3">';
    if ($admin) {
        echo '<a class="text-sm text-green-700 hover:underline" href="penugasan.php?semester=' . $idSem . '&edit=' . (int)$r['id'] . '">Ubah</a>'
            . ui_post_button($self . '?semester=' . $idSem, ['op' => 'hapus', 'id' => $r['id']], 'Hapus', 'danger', 'Hapus penugasan ini beserta jadwalnya?');
    }
    echo '</td></tr>';
}
ui_table_close(6, !$rows, 'Belum ada penugasan pada semester ini.');
ui_card_close();

$jtm = db_all('SELECT g.nama_guru, SUM(pm.jam_per_minggu) AS jtm, COUNT(*) AS n FROM penugasan_mengajar pm JOIN guru g ON g.id_guru = pm.id_guru WHERE pm.id_semester = ? GROUP BY g.id_guru, g.nama_guru ORDER BY jtm DESC', [$idSem]);
ui_card_open('Ringkasan JTM per Guru');
ui_table_open(['Guru', ['t' => 'Rombel/mapel', 'right' => true], ['t' => 'Total JTM', 'right' => true]]);
foreach ($jtm as $j) {
    $over = (int)$j['jtm'] > 40;
    echo '<tr><td class="px-3 py-2">' . e($j['nama_guru']) . '</td><td class="px-3 py-2 text-right">' . (int)$j['n'] . '</td><td class="px-3 py-2 text-right font-semibold' . ($over ? ' text-red-600' : '') . '">' . (int)$j['jtm'] . ($over ? ' ⚠' : '') . '</td></tr>';
}
ui_table_close(3, !$jtm, 'Belum ada data.');
ui_card_close();

if ($admin) {
    $lain = array_diff_key(opsi_semester(), [$idSem => 1]);
    if ($lain) {
        ui_card_open('Salin dari Semester Lain');
        ui_form_open($self . '?semester=' . $idSem, 'class="flex flex-wrap items-end gap-2"');
        echo '<input type="hidden" name="op" value="salin">';
        ui_field('dari', 'Salin dari', '', ['type' => 'select', 'required' => true, 'options' => $lain]);
        echo ui_submit('Salin', 'secondary', 'fa-copy') . '</form>';
        echo '<p class="mt-2 text-xs text-gray-500">Hanya menambah penugasan yang belum ada, pada kelas bernama sama dan guru yang masih aktif. Jadwal tidak ikut disalin.</p>';
        ui_card_close();
    }
}
ui_end();
