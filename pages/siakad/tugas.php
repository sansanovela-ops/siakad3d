<?php
require_once __DIR__ . '/../../includes/siswa.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
$self = 'tugas.php';
perlu_ta_aktif();
$sem = semester_aktif();
$idSem = (int)$sem['id_semester'];
$guruSaja = has_role('guru') && !has_role('admin', 'kepala_sekolah');
$idGuru = current_guru_id();

$sql = 'SELECT pm.id, pm.id_guru, k.nama_kelas, m.nama_mapel, g.nama_guru FROM penugasan_mengajar pm JOIN kelas k ON k.id_kelas = pm.id_kelas JOIN mapel m ON m.id_mapel = pm.id_mapel JOIN guru g ON g.id_guru = pm.id_guru WHERE pm.id_semester = ?';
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
$boleh = $P && (has_role('admin') || ($idGuru && $P['id_guru'] === $idGuru));
$qs = ['p' => $idP];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self . '?' . http_build_query($qs));
    if (!$boleh) {
        set_flash_message('error', 'Anda hanya dapat mengelola tugas pada mapel yang Anda ampu.');
        redirect_self($qs);
    }
    $op = $_POST['op'] ?? '';
    $idT = (int)($_POST['id'] ?? 0);
    $t = $idT ? db_one('SELECT * FROM tugas WHERE id = ? AND id_penugasan = ?', [$idT, $idP]) : null;
    if ($op === 'hapus' && $t) {
        db_exec('DELETE FROM tugas WHERE id = ?', [$idT]);
        upload_hapus($t['lampiran']);
        audit_log('hapus_tugas', 'tugas', $idT, $t['judul']);
        set_flash_message('success', 'Tugas dihapus.');
    } elseif ($op === 'simpan') {
        $judul = post_str('judul', 150);
        $desk = mb_substr(trim((string)($_POST['deskripsi'] ?? '')), 0, 3000);
        $tgl = valid_date($_POST['tgl_diberikan'] ?? '') ? $_POST['tgl_diberikan'] : date('Y-m-d');
        $tenggat = valid_date($_POST['tenggat'] ?? '') ? $_POST['tenggat'] : null;
        if ($judul === '') {
            set_flash_message('error', 'Judul tugas wajib diisi.');
            redirect_self($qs + ($t ? ['edit' => $idT] : []));
        }
        if ($tenggat && $tenggat < $tgl) {
            set_flash_message('error', 'Tenggat tidak boleh sebelum tanggal diberikan.');
            redirect_self($qs + ($t ? ['edit' => $idT] : []));
        }
        $lamp = $t['lampiran'] ?? null;
        $lampNama = $t['lampiran_nama'] ?? null;
        if (!empty($_FILES['lampiran']) && $_FILES['lampiran']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = upload_simpan('lampiran', 'tugas');
            if (is_string($res)) {
                set_flash_message('error', $res);
                redirect_self($qs + ($t ? ['edit' => $idT] : []));
            }
            upload_hapus($lamp);
            $lamp = $res['path'];
            $lampNama = $res['asli'];
        }
        if ($t) {
            db_exec('UPDATE tugas SET judul=?, deskripsi=?, tgl_diberikan=?, tenggat=?, lampiran=?, lampiran_nama=? WHERE id=?', [$judul, $desk ?: null, $tgl, $tenggat, $lamp, $lampNama, $idT]);
            audit_log('ubah_tugas', 'tugas', $idT, $judul);
        } else {
            db_exec('INSERT INTO tugas (id_penugasan, judul, deskripsi, tgl_diberikan, tenggat, lampiran, lampiran_nama, dibuat_oleh) VALUES (?,?,?,?,?,?,?,?)', [$idP, $judul, $desk ?: null, $tgl, $tenggat, $lamp, $lampNama, current_user_id()]);
            audit_log('buat_tugas', 'tugas', db_insert_id(), $judul);
        }
        set_flash_message('success', 'Tugas disimpan.');
    }
    redirect_self($qs);
}

$edit = ($boleh && !empty($_GET['edit'])) ? db_one('SELECT * FROM tugas WHERE id = ? AND id_penugasan = ?', [(int)$_GET['edit'], $idP]) : null;
$rows = $P ? db_all('SELECT * FROM tugas WHERE id_penugasan = ? ORDER BY tgl_diberikan DESC, id DESC', [$idP]) : [];
$opsiP = [];
foreach ($daftar as $id => $d) {
    $opsiP[$id] = 'Kelas ' . $d['nama_kelas'] . ' — ' . $d['nama_mapel'] . (!$guruSaja ? ' (' . $d['nama_guru'] . ')' : '');
}

ui_begin('Tugas untuk Siswa', 'Tugas yang dibuat di sini langsung tampil di akun siswa kelas terkait (semester ' . $sem['ta_nama'] . ').');
if (!$daftar) {
    ui_card_open();
    echo '<p class="text-sm text-gray-600">' . ($guruSaja ? 'Anda belum memiliki penugasan mengajar pada semester aktif. Hubungi admin.' : 'Belum ada penugasan mengajar.') . '</p>';
    ui_card_close();
    ui_end();
    exit;
}
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('p', 'Kelas & mata pelajaran', $idP, ['type' => 'select', 'required' => true, 'options' => $opsiP]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';

if ($boleh) {
    ui_card_open($edit ? 'Ubah Tugas' : 'Tugas Baru');
    ui_form_open($self . '?' . http_build_query($qs), '', 'multipart/form-data');
    echo '<input type="hidden" name="op" value="simpan"><input type="hidden" name="id" value="' . (int)($edit['id'] ?? 0) . '"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2">';
    ui_field('judul', 'Judul tugas', $edit['judul'] ?? '', ['required' => true, 'maxlength' => 150, 'col' => 'sm:col-span-2']);
    ui_field('deskripsi', 'Petunjuk / deskripsi', $edit['deskripsi'] ?? '', ['type' => 'textarea', 'rows' => 4, 'maxlength' => 3000, 'col' => 'sm:col-span-2']);
    ui_field('tgl_diberikan', 'Tanggal diberikan', $edit['tgl_diberikan'] ?? date('Y-m-d'), ['type' => 'date', 'required' => true]);
    ui_field('tenggat', 'Tenggat (opsional)', $edit['tenggat'] ?? '', ['type' => 'date']);
    ui_field('lampiran', 'Lampiran (PDF/JPG/PNG, maks 3 MB)', '', ['type' => 'file', 'attr' => ' accept=".pdf,.jpg,.jpeg,.png"', 'help' => $edit && $edit['lampiran'] ? 'Lampiran saat ini: ' . $edit['lampiran_nama'] . ' (unggah baru untuk mengganti)' : '', 'col' => 'sm:col-span-2']);
    echo '</div><div class="mt-4 flex gap-2">' . ui_submit($edit ? 'Simpan Perubahan' : 'Buat Tugas', 'primary', 'fa-floppy-disk') . ($edit ? ui_btn('Batal', $self . '?' . http_build_query($qs), 'secondary') : '') . '</div>';
    ui_form_close();
    ui_card_close();
}
ui_card_open('Daftar Tugas — Kelas ' . $P['nama_kelas'] . ' · ' . $P['nama_mapel']);
ui_table_open(['Judul', 'Diberikan', 'Tenggat', 'Lampiran', ['t' => 'Aksi', 'right' => true]]);
foreach ($rows as $t) {
    echo '<tr><td class="px-3 py-2 font-medium">' . e($t['judul']) . ($t['deskripsi'] ? '<div class="max-w-md truncate text-xs text-gray-500">' . e($t['deskripsi']) . '</div>' : '') . '</td><td class="px-3 py-2">' . e(tgl_indo($t['tgl_diberikan'], true)) . '</td>'
        . '<td class="px-3 py-2">' . e($t['tenggat'] ? tgl_indo($t['tenggat'], true) : '—') . '</td>'
        . '<td class="px-3 py-2">' . ($t['lampiran'] ? '<a class="text-green-700 hover:underline" target="_blank" href="' . e(BASE_URL . '/pages/siswa/tugas_lampiran.php?id=' . (int)$t['id']) . '"><i class="fa-solid fa-paperclip mr-1"></i>' . e($t['lampiran_nama']) . '</a>' : '—') . '</td>'
        . '<td class="px-3 py-2 text-right whitespace-nowrap">' . ($boleh ? '<a class="text-sm font-medium text-green-700 hover:text-green-900" href="?' . e(http_build_query($qs + ['edit' => $t['id']])) . '">Ubah</a> · '
            . ui_post_button($self . '?' . http_build_query($qs), ['op' => 'hapus', 'id' => $t['id']], 'Hapus', 'danger', 'Hapus tugas ini?') : '') . '</td></tr>';
}
ui_table_close(5, !$rows, 'Belum ada tugas untuk mapel ini.');
ui_card_close();
ui_end();
