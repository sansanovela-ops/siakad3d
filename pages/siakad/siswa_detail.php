<?php
require_once __DIR__ . '/../../includes/siakad.php';
require_once __DIR__ . '/../../includes/siswa.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'siswa_detail.php';
$baru = isset($_GET['baru']);
$id = (int)($_GET['id'] ?? 0);
$s = $baru ? [] : db_one('SELECT * FROM siswa WHERE id_siswa = ?', [$id]);
if (!$baru && !$s) {
    set_flash_message('error', 'Siswa tidak ditemukan.');
    header('Location: siswa.php');
    exit;
}
if ($baru && !$admin) {
    header('Location: siswa.php');
    exit;
}
$qs = $baru ? '?baru=1' : '?id=' . $id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        header('Location: ' . $self . $qs);
        exit;
    }
    guard_post($self . $qs);
    if (!$baru && ($_POST['op'] ?? '') === 'hapus') {
        siswa_hapus([$id]);
        audit_log('hapus_siswa', 'siswa', $id, (string)$s['nama_siswa']);
        set_flash_message('success', 'Siswa "' . $s['nama_siswa'] . '" beserta data turunannya dihapus.');
        header('Location: siswa.php');
        exit;
    }
    $nis = post_str('nis', 20);
    $nama = post_str('nama_siswa', 100);
    $jk = in_array($_POST['jenis_kelamin'] ?? '', ['L', 'P'], true) ? $_POST['jenis_kelamin'] : '';
    $tgl = fn($k) => valid_date($_POST[$k] ?? '') ? $_POST[$k] : null;
    $err = null;
    if ($nama === '' || $jk === '') {
        $err = 'Nama dan jenis kelamin wajib diisi.';
    } elseif ($nis !== '' && (int)db_val('SELECT COUNT(*) FROM siswa WHERE nis = ? AND id_siswa <> ?', [$nis, $id]) > 0) {
        $err = 'NIS sudah dipakai siswa lain.';
    }
    if ($err) {
        set_flash_message('error', $err);
        $_SESSION['old_post'] = $_POST;
        header('Location: ' . $self . $qs);
        exit;
    }
    $vals = [$nis ?: null, post_str('nisn', 20) ?: null, post_str('nik', 20) ?: null, $nama, $jk, post_str('tempat_lahir', 60) ?: null, $tgl('tgl_lahir'), post_str('agama', 20) ?: 'Islam', post_str('alamat', 500) ?: null,
        post_str('nama_ayah', 100) ?: null, post_str('pekerjaan_ayah', 80) ?: null, post_str('nama_ibu', 100) ?: null, post_str('pekerjaan_ibu', 80) ?: null, post_str('nama_wali', 100) ?: null,
        post_str('no_hp_ortu', 20) ?: null, $tgl('tgl_masuk'), post_str('catatan', 300) ?: null];
    if ($baru) {
        db_exec('INSERT INTO siswa (nis, nisn, nik, nama_siswa, jenis_kelamin, tempat_lahir, tgl_lahir, agama, alamat, nama_ayah, pekerjaan_ayah, nama_ibu, pekerjaan_ibu, nama_wali, no_hp_ortu, tgl_masuk, catatan) VALUES (' . implode(',', array_fill(0, 17, '?')) . ')', $vals);
        $id = db_insert_id();
        db_exec("INSERT INTO mutasi_siswa (id_siswa, jenis, tanggal, sekolah_asal_tujuan, dicatat_oleh) VALUES (?, 'Masuk', ?, ?, ?)", [$id, $tgl('tgl_masuk') ?: date('Y-m-d'), post_str('sekolah_asal', 150) ?: null, current_user_id()]);
        audit_log('tambah_siswa', 'siswa', $id, $nama);
        set_flash_message('success', 'Siswa ditambahkan. Tempatkan ke kelas lewat menu Kelas.');
    } else {
        db_exec('UPDATE siswa SET nis=?, nisn=?, nik=?, nama_siswa=?, jenis_kelamin=?, tempat_lahir=?, tgl_lahir=?, agama=?, alamat=?, nama_ayah=?, pekerjaan_ayah=?, nama_ibu=?, pekerjaan_ibu=?, nama_wali=?, no_hp_ortu=?, tgl_masuk=?, catatan=? WHERE id_siswa=?', [...$vals, $id]);
        audit_log('ubah_siswa', 'siswa', $id);
        set_flash_message('success', 'Data siswa disimpan.');
    }
    header('Location: ' . $self . '?id=' . $id);
    exit;
}

$old = $_SESSION['old_post'] ?? [];
unset($_SESSION['old_post']);
$v = fn($k, $d = '') => $old[$k] ?? ($s[$k] ?? $d);
ui_begin($baru ? 'Tambah Siswa' : $s['nama_siswa'], $baru ? '' : 'NIS ' . ($s['nis'] ?? '-') . ' · ' . $s['status'], ui_btn('Kembali', 'siswa.php', 'secondary', 'fa-arrow-left')
    . (!$baru && $admin ? ui_post_button($self . $qs, ['op' => 'hapus'], 'Hapus Siswa', 'danger', 'Hapus siswa "' . $s['nama_siswa'] . '"? Nilai, presensi, riwayat kelas, mutasi, dan akun login ikut terhapus permanen.', 'fa-trash') : ''));
ui_card_open();
ui_form_open($self . $qs);
echo '<fieldset' . ($admin ? '' : ' disabled') . '><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
ui_field('nama_siswa', 'Nama lengkap', $v('nama_siswa'), ['required' => true, 'maxlength' => 100]);
ui_field('nis', 'NIS', $v('nis'), ['maxlength' => 20]);
ui_field('nisn', 'NISN', $v('nisn'), ['maxlength' => 20]);
ui_field('nik', 'NIK', $v('nik'), ['maxlength' => 20]);
ui_field('jenis_kelamin', 'Jenis kelamin', $v('jenis_kelamin'), ['type' => 'select', 'required' => true, 'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan']]);
ui_field('agama', 'Agama', $v('agama', 'Islam'));
ui_field('tempat_lahir', 'Tempat lahir', $v('tempat_lahir'));
ui_field('tgl_lahir', 'Tanggal lahir', $v('tgl_lahir'), ['type' => 'date']);
ui_field('tgl_masuk', 'Tanggal masuk sekolah', $v('tgl_masuk', date('Y-m-d')), ['type' => 'date']);
ui_field('nama_ayah', 'Nama ayah', $v('nama_ayah'));
ui_field('pekerjaan_ayah', 'Pekerjaan ayah', $v('pekerjaan_ayah'));
ui_field('nama_ibu', 'Nama ibu', $v('nama_ibu'));
ui_field('pekerjaan_ibu', 'Pekerjaan ibu', $v('pekerjaan_ibu'));
ui_field('nama_wali', 'Nama wali (bila ada)', $v('nama_wali'));
ui_field('no_hp_ortu', 'No. HP orang tua/wali', $v('no_hp_ortu'), ['type' => 'tel']);
if ($baru) {
    ui_field('sekolah_asal', 'Sekolah asal (bila pindahan)', $v('sekolah_asal'));
}
ui_field('alamat', 'Alamat', $v('alamat'), ['type' => 'textarea', 'col' => 'sm:col-span-2 lg:col-span-3']);
ui_field('catatan', 'Catatan', $v('catatan'), ['col' => 'sm:col-span-2 lg:col-span-3']);
echo '</div></fieldset>' . ($admin ? '<div class="mt-6">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>' : '');
ui_form_close();
ui_card_close();

if (!$baru) {
    ui_card_open('Riwayat Kelas');
    $rk = db_all('SELECT t.nama AS ta, k.nama_kelas, sk.hasil, g.nama_guru AS wali FROM siswa_kelas sk JOIN kelas k ON k.id_kelas = sk.id_kelas JOIN tahun_ajaran t ON t.id_ta = sk.id_ta LEFT JOIN guru g ON g.id_guru = k.id_wali WHERE sk.id_siswa = ? ORDER BY t.nama DESC', [$id]);
    ui_table_open(['Tahun ajaran', 'Kelas', 'Wali kelas', 'Hasil']);
    foreach ($rk as $r) {
        echo '<tr><td class="px-3 py-2">' . e($r['ta']) . '</td><td class="px-3 py-2">' . e($r['nama_kelas']) . '</td><td class="px-3 py-2">' . e($r['wali'] ?? '-') . '</td><td class="px-3 py-2">' . ui_status_badge($r['hasil']) . '</td></tr>';
    }
    ui_table_close(4, !$rk, 'Belum ditempatkan di kelas.');
    ui_card_close();
    ui_card_open('Riwayat Mutasi');
    $rm = db_all('SELECT * FROM mutasi_siswa WHERE id_siswa = ? ORDER BY tanggal DESC, id DESC', [$id]);
    ui_table_open(['Tanggal', 'Jenis', 'Asal/Tujuan', 'Alasan', 'No. surat']);
    foreach ($rm as $r) {
        echo '<tr><td class="px-3 py-2">' . e(tgl_indo($r['tanggal'])) . '</td><td class="px-3 py-2">' . ui_status_badge($r['jenis']) . '</td><td class="px-3 py-2">' . e($r['sekolah_asal_tujuan']) . '</td><td class="px-3 py-2">' . e($r['alasan']) . '</td><td class="px-3 py-2">' . e($r['no_surat']) . '</td></tr>';
    }
    ui_table_close(5, !$rm, 'Belum ada mutasi.');
    ui_card_close();
}
ui_end();
