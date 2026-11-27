<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/upload.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');

const JENIS_DOKUMEN = ['SK Pengangkatan', 'Kontrak Kerja', 'Ijazah', 'Sertifikat Pendidik', 'KTP', 'NPWP', 'KK', 'Lainnya'];
const STATUS_KEPEGAWAIAN = ['GTY' => 'GTY (Guru Tetap Yayasan)', 'GTT' => 'GTT (Guru Tidak Tetap)', 'Kontrak' => 'Kontrak', 'Honorer' => 'Honorer', 'PNS/DPK' => 'PNS/DPK', 'Tendik' => 'Tenaga Kependidikan'];
const JENJANG = ['SMA/SMK' => 'SMA/SMK', 'D3' => 'D3', 'S1' => 'S1', 'S2' => 'S2', 'S3' => 'S3'];

$baru = isset($_GET['baru']);
$id = trim((string)($_GET['id'] ?? ''));
$tab = $_GET['tab'] ?? 'identitas';
$tabs = ['identitas' => 'Identitas', 'kepegawaian' => 'Kepegawaian', 'pendidikan' => 'Pendidikan', 'sk' => 'Riwayat SK', 'pelatihan' => 'Pelatihan', 'dokumen' => 'Dokumen', 'komponen' => 'Komponen Gaji', 'kehadiran' => 'Kehadiran'];
if (!isset($tabs[$tab])) {
    $tab = 'identitas';
}
$g = $baru ? null : db_one('SELECT g.*, j.nama_jabatan FROM guru g LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan WHERE g.id_guru = ?', [$id]);
if (!$baru && !$g) {
    set_flash_message('error', 'Data guru tidak ditemukan.');
    header('Location: ../guru.php');
    exit;
}
if ($baru && !$admin) {
    header('Location: ../guru.php');
    exit;
}
$self = 'profil.php';
$back = fn(?string $t = null) => $self . '?id=' . urlencode($id) . '&tab=' . ($t ?? $tab);

function tgl_or_null($v): ?string
{
    $v = trim((string)$v);
    return $v !== '' && valid_date($v) ? $v : null;
}

// =====================================================================
// POST
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        header('Location: ' . $back());
        exit;
    }
    guard_post($baru ? $self . '?baru=1' : $back());
    $op = $_POST['op'] ?? '';
    $err = null;

    if ($op === 'identitas' || $op === 'buat') {
        $nama = post_str('nama_guru', 100);
        $nipm = post_str('nipm', 20);
        $tglMasuk = tgl_or_null($_POST['tgl_masuk'] ?? '');
        $jk = in_array($_POST['jenis_kelamin'] ?? '', ['Laki-laki', 'Perempuan'], true) ? $_POST['jenis_kelamin'] : null;
        $kawin = in_array($_POST['status_kawin'] ?? '', ['Belum Kawin', 'Kawin', 'Cerai'], true) ? $_POST['status_kawin'] : 'Belum Kawin';
        $anak = clamp_int($_POST['jml_anak'] ?? 0, 0, 30, 0);
        if ($nama === '' || $nipm === '' || !$tglMasuk) {
            $err = 'Nama, NIPM, dan tanggal masuk wajib diisi dengan benar.';
        } elseif ((int)db_val('SELECT COUNT(*) FROM guru WHERE nipm = ? AND id_guru <> ?', [$nipm, $id]) > 0) {
            $err = 'NIPM sudah dipakai guru lain.';
        }
        $cols = [
            'nama_guru' => $nama, 'nipm' => $nipm, 'jenis_kelamin' => $jk, 'nik' => post_str('nik', 20) ?: null, 'nuptk' => post_str('nuptk', 20) ?: null,
            'npwp' => post_str('npwp', 25) ?: null, 'tempat_lahir' => post_str('tempat_lahir', 60) ?: null, 'tgl_lahir' => tgl_or_null($_POST['tgl_lahir'] ?? ''),
            'agama' => post_str('agama', 20) ?: null, 'alamat' => post_str('alamat', 500) ?: null, 'no_hp' => post_str('no_hp', 20) ?: null,
            'email' => post_str('email', 100) ?: null, 'status_kawin' => $kawin, 'jml_anak' => $anak, 'pendidikan_terakhir' => post_str('pendidikan_terakhir', 30) ?: null,
            'tgl_masuk' => $tglMasuk,
        ];
        if (!$err && $cols['email'] && !filter_var($cols['email'], FILTER_VALIDATE_EMAIL)) {
            $err = 'Format email tidak valid.';
        }
        if (!$err) {
            if ($op === 'buat') {
                $idBaru = new_id('G', 2);
                $cols = ['id_guru' => $idBaru, 'id_jabatan' => post_str('id_jabatan', 15) ?: null] + $cols;
                db_exec('INSERT INTO guru (' . implode(',', array_keys($cols)) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($cols));
                audit_log('tambah_guru', 'guru', $idBaru, $nama);
                $msg = "Guru \"$nama\" ditambahkan. Lengkapi data kepegawaian pada tab berikutnya.";
                if (($_POST['buat_akun'] ?? '') === '1') {
                    $username = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $nipm)) ?: strtolower(preg_replace('/\W/', '', $nama));
                    if ((int)db_val('SELECT COUNT(*) FROM user WHERE username = ?', [$username]) > 0) {
                        $msg .= " Akun TIDAK dibuat: username \"$username\" sudah ada.";
                    } else {
                        $pass = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8) . random_int(10, 99);
                        $uid = new_id('U', 2);
                        db_exec("INSERT INTO user (id_user, username, password, akses, must_change_password) VALUES (?,?,?,'Guru',1)", [$uid, $username, password_hash($pass, PASSWORD_DEFAULT)]);
                        db_exec('UPDATE guru SET id_user = ? WHERE id_guru = ?', [$uid, $idBaru]);
                        audit_log('buat_akun_guru', 'user', $uid, $username);
                        $msg .= " Akun login: username \"$username\", password sementara \"$pass\" (catat sekarang; wajib diganti saat login pertama).";
                    }
                }
                set_flash_message('success', $msg);
                header('Location: ' . $self . '?id=' . urlencode($idBaru) . '&tab=kepegawaian');
                exit;
            }
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($cols)));
            db_exec("UPDATE guru SET $set WHERE id_guru = ?", [...array_values($cols), $id]);
            audit_log('ubah_guru', 'guru', $id, 'identitas');
            set_flash_message('success', 'Identitas disimpan.');
            header('Location: ' . $back());
            exit;
        }
    } elseif ($op === 'kepegawaian') {
        $stat = array_key_exists($_POST['status_kepegawaian'] ?? '', STATUS_KEPEGAWAIAN) ? $_POST['status_kepegawaian'] : 'GTY';
        $idJab = post_str('id_jabatan', 15) ?: null;
        $idTun = post_str('id_tunjangan', 15) ?: null;
        if ($idJab && !db_val('SELECT 1 FROM jabatan WHERE id_jabatan = ?', [$idJab])) {
            $err = 'Jabatan tidak valid.';
        }
        if ($idTun && !db_val('SELECT 1 FROM tunjangan WHERE id_tunjangan = ?', [$idTun])) {
            $err = 'Paket tunjangan tidak valid.';
        }
        $tglMasuk = tgl_or_null($_POST['tgl_masuk'] ?? '');
        if (!$tglMasuk) {
            $err = 'Tanggal masuk wajib diisi.';
        }
        if (!$err) {
            db_exec('UPDATE guru SET status_kepegawaian=?, id_jabatan=?, id_tunjangan=?, tgl_masuk=?, tgl_akhir_kontrak=?, tugas_tambahan=?, sertifikasi=?, no_sertifikat_pendidik=?, nama_bank=?, no_rekening=?, atas_nama_rekening=? WHERE id_guru=?',
                [$stat, $idJab, $idTun, $tglMasuk, tgl_or_null($_POST['tgl_akhir_kontrak'] ?? ''), post_str('tugas_tambahan', 100) ?: null,
                    ($_POST['sertifikasi'] ?? '') === 'Sudah' ? 'Sudah' : 'Belum', post_str('no_sertifikat_pendidik', 50) ?: null,
                    post_str('nama_bank', 40) ?: null, post_str('no_rekening', 40) ?: null, post_str('atas_nama_rekening', 100) ?: null, $id]);
            audit_log('ubah_guru', 'guru', $id, 'kepegawaian');
            set_flash_message('success', 'Data kepegawaian disimpan.');
            header('Location: ' . $back());
            exit;
        }
    } elseif ($op === 'nonaktif_detail') {
        db_exec("UPDATE guru SET status_aktif='Non-Aktif', tgl_nonaktif=?, alasan_nonaktif=? WHERE id_guru=?", [tgl_or_null($_POST['tgl_nonaktif'] ?? '') ?: date('Y-m-d'), post_str('alasan_nonaktif', 200) ?: null, $id]);
        if ($g['id_user']) {
            db_exec('UPDATE user SET aktif = 0 WHERE id_user = ?', [$g['id_user']]);
        }
        audit_log('nonaktifkan_guru', 'guru', $id);
        set_flash_message('success', 'Guru dinonaktifkan. Akun login ikut dinonaktifkan.');
        header('Location: ' . $back());
        exit;
    } elseif ($op === 'aktif') {
        db_exec("UPDATE guru SET status_aktif='Aktif', tgl_nonaktif=NULL, alasan_nonaktif=NULL WHERE id_guru=?", [$id]);
        if ($g['id_user']) {
            db_exec('UPDATE user SET aktif = 1 WHERE id_user = ?', [$g['id_user']]);
        }
        audit_log('aktifkan_guru', 'guru', $id);
        set_flash_message('success', 'Guru diaktifkan kembali.');
        header('Location: ' . $back());
        exit;
    } elseif ($op === 'buat_akun' && !$g['id_user']) {
        $username = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $g['nipm']));
        if ($username === '' || (int)db_val('SELECT COUNT(*) FROM user WHERE username = ?', [$username]) > 0) {
            $err = 'Username (dari NIPM) kosong atau sudah dipakai. Buat akun lewat menu Akun Pengguna.';
        } else {
            $pass = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8) . random_int(10, 99);
            $uid = new_id('U', 2);
            db_exec("INSERT INTO user (id_user, username, password, akses, must_change_password) VALUES (?,?,?,'Guru',1)", [$uid, $username, password_hash($pass, PASSWORD_DEFAULT)]);
            db_exec('UPDATE guru SET id_user = ? WHERE id_guru = ?', [$uid, $id]);
            audit_log('buat_akun_guru', 'user', $uid, $username);
            set_flash_message('success', "Akun dibuat. Username \"$username\", password sementara \"$pass\" (catat sekarang; wajib diganti saat login pertama).");
            header('Location: ' . $back());
            exit;
        }
    } elseif ($op === 'reset_password' && $g['id_user']) {
        $pass = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8) . random_int(10, 99);
        db_exec('UPDATE user SET password = ?, must_change_password = 1 WHERE id_user = ?', [password_hash($pass, PASSWORD_DEFAULT), $g['id_user']]);
        audit_log('reset_password', 'user', $g['id_user']);
        set_flash_message('success', "Password direset. Password sementara: \"$pass\" (catat sekarang; wajib diganti saat login berikutnya).");
        header('Location: ' . $back());
        exit;
    } elseif (in_array($op, ['tambah_pendidikan', 'tambah_sk', 'tambah_pelatihan'], true)) {
        if ($op === 'tambah_pendidikan') {
            if (post_str('institusi') === '') {
                $err = 'Institusi wajib diisi.';
            } else {
                db_exec('INSERT INTO guru_pendidikan (id_guru, jenjang, institusi, jurusan, tahun_lulus, no_ijazah) VALUES (?,?,?,?,?,?)',
                    [$id, post_str('jenjang', 20) ?: 'S1', post_str('institusi', 120), post_str('jurusan', 100) ?: null, clamp_int($_POST['tahun_lulus'] ?? 0, 1950, 2100, 0) ?: null, post_str('no_ijazah', 60) ?: null]);
            }
        } elseif ($op === 'tambah_sk') {
            if (post_str('no_sk') === '') {
                $err = 'Nomor SK wajib diisi.';
            } else {
                db_exec('INSERT INTO guru_riwayat_sk (id_guru, jenis, no_sk, tgl_sk, tmt, keterangan) VALUES (?,?,?,?,?,?)',
                    [$id, post_str('jenis', 40) ?: 'SK Pengangkatan', post_str('no_sk', 80), tgl_or_null($_POST['tgl_sk'] ?? ''), tgl_or_null($_POST['tmt'] ?? ''), post_str('keterangan', 200) ?: null]);
            }
        } else {
            if (post_str('nama_pelatihan') === '') {
                $err = 'Nama pelatihan wajib diisi.';
            } else {
                db_exec('INSERT INTO guru_pelatihan (id_guru, nama_pelatihan, penyelenggara, tahun, jam, no_sertifikat) VALUES (?,?,?,?,?,?)',
                    [$id, post_str('nama_pelatihan', 150), post_str('penyelenggara', 120) ?: null, clamp_int($_POST['tahun'] ?? 0, 1950, 2100, 0) ?: null, clamp_int($_POST['jam'] ?? 0, 0, 5000, 0) ?: null, post_str('no_sertifikat', 80) ?: null]);
            }
        }
        if (!$err) {
            audit_log('ubah_guru', 'guru', $id, $op);
            set_flash_message('success', 'Data ditambahkan.');
            header('Location: ' . $back());
            exit;
        }
    } elseif (in_array($op, ['hapus_pendidikan', 'hapus_sk', 'hapus_pelatihan'], true)) {
        $tbl = ['hapus_pendidikan' => 'guru_pendidikan', 'hapus_sk' => 'guru_riwayat_sk', 'hapus_pelatihan' => 'guru_pelatihan'][$op];
        db_exec("DELETE FROM $tbl WHERE id = ? AND id_guru = ?", [(int)($_POST['rid'] ?? 0), $id]);
        set_flash_message('success', 'Data dihapus.');
        header('Location: ' . $back());
        exit;
    } elseif ($op === 'upload_dokumen') {
        $jenis = in_array($_POST['jenis'] ?? '', JENIS_DOKUMEN, true) ? $_POST['jenis'] : 'Lainnya';
        $res = upload_simpan('berkas', 'guru');
        if (is_string($res)) {
            $err = $res;
        } else {
            db_exec('INSERT INTO guru_dokumen (id_guru, jenis, nomor, tgl_terbit, berlaku_sampai, file_path, file_asli, ukuran, diunggah_oleh) VALUES (?,?,?,?,?,?,?,?,?)',
                [$id, $jenis, post_str('nomor', 80) ?: null, tgl_or_null($_POST['tgl_terbit'] ?? ''), tgl_or_null($_POST['berlaku_sampai'] ?? ''), $res['path'], $res['asli'], $res['ukuran'], current_user_id()]);
            audit_log('unggah_dokumen', 'guru_dokumen', $id, $jenis);
            set_flash_message('success', 'Dokumen diunggah.');
            header('Location: ' . $back());
            exit;
        }
    } elseif ($op === 'hapus_dokumen') {
        $d = db_one('SELECT id, file_path FROM guru_dokumen WHERE id = ? AND id_guru = ?', [(int)($_POST['rid'] ?? 0), $id]);
        if ($d) {
            db_exec('DELETE FROM guru_dokumen WHERE id = ?', [$d['id']]);
            upload_hapus($d['file_path']);
            audit_log('hapus_dokumen', 'guru_dokumen', $id);
            set_flash_message('success', 'Dokumen dihapus.');
        }
        header('Location: ' . $back());
        exit;
    } elseif ($op === 'simpan_komponen') {
        $idk = (int)($_POST['id_komponen'] ?? 0);
        if (!db_val('SELECT 1 FROM komponen_gaji WHERE id = ?', [$idk])) {
            $err = 'Komponen tidak valid.';
        } else {
            $ov = trim((string)($_POST['nilai_override'] ?? '')) === '' ? null : max(0, parse_num($_POST['nilai_override']));
            db_exec('INSERT INTO guru_komponen (id_guru, id_komponen, nilai_override, berlaku_dari, berlaku_sampai, catatan) VALUES (?,?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE nilai_override = VALUES(nilai_override), berlaku_dari = VALUES(berlaku_dari), berlaku_sampai = VALUES(berlaku_sampai), catatan = VALUES(catatan)',
                [$id, $idk, $ov, tgl_or_null($_POST['berlaku_dari'] ?? ''), tgl_or_null($_POST['berlaku_sampai'] ?? ''), post_str('catatan', 150) ?: null]);
            audit_log('ubah_komponen_guru', 'guru_komponen', $id, "komponen $idk");
            set_flash_message('success', 'Komponen gaji guru disimpan.');
            header('Location: ' . $back());
            exit;
        }
    } elseif ($op === 'hapus_komponen') {
        db_exec('DELETE FROM guru_komponen WHERE id = ? AND id_guru = ?', [(int)($_POST['rid'] ?? 0), $id]);
        set_flash_message('success', 'Komponen dilepas dari guru.');
        header('Location: ' . $back());
        exit;
    }
    if ($err) {
        set_flash_message('error', $err);
        $_SESSION['old_post'] = $_POST;
        header('Location: ' . ($baru ? $self . '?baru=1' : $back()));
        exit;
    }
}

// =====================================================================
// TAMPILAN
// =====================================================================
$old = $_SESSION['old_post'] ?? [];
unset($_SESSION['old_post']);
$v = fn(string $k, $def = '') => $old[$k] ?? ($g[$k] ?? $def);

ui_begin($baru ? 'Tambah Guru Baru' : $g['nama_guru'],
    $baru ? 'Isi identitas dasar. Data lain dapat dilengkapi setelah disimpan.' : ($g['nipm'] . ' · ' . ($g['nama_jabatan'] ?? 'Tanpa jabatan') . ' · ' . $g['status_kepegawaian']),
    ui_btn('Kembali', '../guru.php', 'secondary', 'fa-arrow-left'));

if (!$baru) {
    if ($g['status_aktif'] !== 'Aktif') {
        echo '<div class="mb-4 rounded-lg bg-red-50 border-l-4 border-red-400 p-3 text-sm text-red-800">Guru ini <b>non-aktif</b>' . ($g['tgl_nonaktif'] ? ' sejak ' . e(tgl_indo($g['tgl_nonaktif'])) : '') . ($g['alasan_nonaktif'] ? ' — ' . e($g['alasan_nonaktif']) : '') . '.</div>';
    }
    echo '<div class="mb-4 flex flex-wrap gap-2 no-print">';
    foreach ($tabs as $k => $label) {
        echo '<a href="' . e($back($k)) . '" class="rounded-md px-3 py-1.5 text-sm font-medium ' . ($tab === $k ? 'bg-green-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50') . '">' . e($label) . '</a>';
    }
    echo '</div>';
}

$dis = $admin ? '' : ' disabled';
$jabOpts = array_column(db_all('SELECT id_jabatan, nama_jabatan FROM jabatan ORDER BY nama_jabatan'), 'nama_jabatan', 'id_jabatan');

if ($baru || $tab === 'identitas') {
    ui_card_open($baru ? '' : 'Identitas');
    ui_form_open($baru ? $self . '?baru=1' : $back(), $admin ? '' : 'onsubmit="return false"');
    echo '<input type="hidden" name="op" value="' . ($baru ? 'buat' : 'identitas') . '"><fieldset' . $dis . '><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
    ui_field('nama_guru', 'Nama lengkap (beserta gelar)', $v('nama_guru'), ['required' => true, 'maxlength' => 100]);
    ui_field('nipm', 'NIPM', $v('nipm'), ['required' => true, 'maxlength' => 20]);
    ui_field('jenis_kelamin', 'Jenis kelamin', $v('jenis_kelamin'), ['type' => 'select', 'options' => ['Laki-laki' => 'Laki-laki', 'Perempuan' => 'Perempuan']]);
    ui_field('nik', 'NIK', $v('nik'), ['maxlength' => 20]);
    ui_field('nuptk', 'NUPTK', $v('nuptk'), ['maxlength' => 20]);
    ui_field('npwp', 'NPWP', $v('npwp'), ['maxlength' => 25]);
    ui_field('tempat_lahir', 'Tempat lahir', $v('tempat_lahir'));
    ui_field('tgl_lahir', 'Tanggal lahir', $v('tgl_lahir'), ['type' => 'date']);
    ui_field('agama', 'Agama', $v('agama', 'Islam'));
    ui_field('no_hp', 'No. HP', $v('no_hp'), ['type' => 'tel']);
    ui_field('email', 'Email', $v('email'), ['type' => 'email']);
    ui_field('pendidikan_terakhir', 'Pendidikan terakhir', $v('pendidikan_terakhir'), ['type' => 'select', 'options' => JENJANG]);
    ui_field('status_kawin', 'Status perkawinan', $v('status_kawin', 'Belum Kawin'), ['type' => 'select', 'required' => true, 'options' => ['Belum Kawin' => 'Belum Kawin', 'Kawin' => 'Kawin', 'Cerai' => 'Cerai']]);
    ui_field('jml_anak', 'Jumlah anak', $v('jml_anak', 0), ['type' => 'number', 'min' => 0, 'max' => 30]);
    ui_field('tgl_masuk', 'Tanggal mulai bekerja', $v('tgl_masuk', date('Y-m-d')), ['type' => 'date', 'required' => true]);
    if ($baru) {
        ui_field('id_jabatan', 'Jabatan', $v('id_jabatan'), ['type' => 'select', 'options' => $jabOpts]);
        ui_field('buat_akun', 'Buatkan akun login guru (username = NIPM)', '1', ['type' => 'checkbox']);
    }
    ui_field('alamat', 'Alamat', $v('alamat'), ['type' => 'textarea', 'col' => 'sm:col-span-2 lg:col-span-3', 'maxlength' => 500]);
    echo '</div></fieldset>';
    if ($admin) {
        echo '<div class="mt-6">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>';
    }
    ui_form_close();
    ui_card_close();
} elseif ($tab === 'kepegawaian') {
    $tunOpts = [];
    foreach (db_all('SELECT * FROM tunjangan ORDER BY id_tunjangan') as $t) {
        $tunOpts[$t['id_tunjangan']] = $t['id_tunjangan'] . ' — Pasangan ' . rupiah($t['tunjangan_suami_istri']) . ', Anak ' . rupiah($t['tunjangan_anak']) . ', Beras ' . rupiah($t['tunjangan_beras']);
    }
    ui_card_open('Data Kepegawaian & Rekening Gaji');
    ui_form_open($back(), $admin ? '' : 'onsubmit="return false"');
    echo '<input type="hidden" name="op" value="kepegawaian"><fieldset' . $dis . '><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
    ui_field('status_kepegawaian', 'Status kepegawaian', $v('status_kepegawaian', 'GTY'), ['type' => 'select', 'required' => true, 'options' => STATUS_KEPEGAWAIAN]);
    ui_field('id_jabatan', 'Jabatan (menentukan gaji pokok)', $v('id_jabatan'), ['type' => 'select', 'options' => $jabOpts]);
    ui_field('id_tunjangan', 'Paket tunjangan', $v('id_tunjangan'), ['type' => 'select', 'options' => $tunOpts]);
    ui_field('tgl_masuk', 'Tanggal masuk', $v('tgl_masuk'), ['type' => 'date', 'required' => true]);
    ui_field('tgl_akhir_kontrak', 'Akhir kontrak (bila kontrak)', $v('tgl_akhir_kontrak'), ['type' => 'date', 'help' => 'Dipantau di menu Dokumen & Kontrak.']);
    ui_field('tugas_tambahan', 'Tugas tambahan', $v('tugas_tambahan'), ['placeholder' => 'mis. Wali Kelas 3A, Operator, Waka Kurikulum']);
    ui_field('sertifikasi', 'Sertifikasi pendidik', $v('sertifikasi', 'Belum'), ['type' => 'select', 'required' => true, 'options' => ['Belum' => 'Belum', 'Sudah' => 'Sudah']]);
    ui_field('no_sertifikat_pendidik', 'No. sertifikat pendidik', $v('no_sertifikat_pendidik'));
    ui_field('nama_bank', 'Bank', $v('nama_bank'));
    ui_field('no_rekening', 'No. rekening', $v('no_rekening'));
    ui_field('atas_nama_rekening', 'Atas nama', $v('atas_nama_rekening'));
    echo '</div></fieldset>';
    if ($admin) {
        echo '<div class="mt-6">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>';
    }
    ui_form_close();
    ui_card_close();

    ui_card_open('Akun Login');
    if ($g['id_user']) {
        $u = db_one('SELECT username, aktif, last_login FROM user WHERE id_user = ?', [$g['id_user']]);
        echo '<p class="text-sm text-gray-700">Username: <b>' . e($u['username'] ?? '-') . '</b> · ' . ($u && $u['aktif'] ? ui_badge('Aktif', 'green') : ui_badge('Nonaktif', 'red')) . ' · Login terakhir: ' . e($u['last_login'] ?? 'belum pernah') . '</p>';
        if ($admin) {
            echo '<div class="mt-3">' . ui_post_button($back(), ['op' => 'reset_password'], 'Reset password', 'warn', 'Reset password guru ini? Password sementara akan ditampilkan sekali.', 'fa-key') . '</div>';
        }
    } else {
        echo '<p class="text-sm text-gray-700">Guru ini belum punya akun login.</p>';
        if ($admin) {
            echo '<div class="mt-3">' . ui_post_button($back(), ['op' => 'buat_akun'], 'Buatkan akun (username = NIPM)', 'primary', '', 'fa-user-plus') . '</div>';
        }
    }
    ui_card_close();

    if ($admin) {
        ui_card_open('Status Keaktifan');
        if ($g['status_aktif'] === 'Aktif') {
            ui_form_open($back(), 'class="flex flex-wrap items-end gap-3" onsubmit="return confirm(\'Nonaktifkan guru ini? Akun login ikut dinonaktifkan.\')"');
            echo '<input type="hidden" name="op" value="nonaktif_detail">';
            ui_field('tgl_nonaktif', 'Tanggal berhenti', date('Y-m-d'), ['type' => 'date']);
            ui_field('alasan_nonaktif', 'Alasan', '', ['placeholder' => 'Purna tugas / pindah / habis kontrak']);
            echo ui_submit('Nonaktifkan', 'danger', 'fa-user-slash');
            ui_form_close();
        } else {
            echo ui_post_button($back(), ['op' => 'aktif'], 'Aktifkan kembali', 'primary', '', 'fa-user-check');
        }
        ui_card_close();
    }
} elseif (in_array($tab, ['pendidikan', 'sk', 'pelatihan'], true)) {
    $cfg = [
        'pendidikan' => ['guru_pendidikan', 'Riwayat Pendidikan', ['Jenjang', 'Institusi', 'Jurusan', 'Tahun lulus', 'No. ijazah'], ['jenjang', 'institusi', 'jurusan', 'tahun_lulus', 'no_ijazah'], 'ORDER BY tahun_lulus DESC'],
        'sk' => ['guru_riwayat_sk', 'Riwayat SK & Kepegawaian', ['Jenis', 'No. SK', 'Tgl SK', 'TMT', 'Keterangan'], ['jenis', 'no_sk', 'tgl_sk', 'tmt', 'keterangan'], 'ORDER BY tmt DESC, tgl_sk DESC'],
        'pelatihan' => ['guru_pelatihan', 'Pelatihan & Pengembangan Diri', ['Pelatihan', 'Penyelenggara', 'Tahun', 'Jam', 'No. sertifikat'], ['nama_pelatihan', 'penyelenggara', 'tahun', 'jam', 'no_sertifikat'], 'ORDER BY tahun DESC'],
    ][$tab];
    [$tbl, $judul, $heads, $cols, $ord] = $cfg;
    ui_card_open($judul);
    $rows = db_all("SELECT * FROM $tbl WHERE id_guru = ? $ord", [$id]);
    ui_table_open(array_merge($heads, $admin ? [['t' => 'Aksi', 'right' => true]] : []));
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($cols as $c) {
            $val = $r[$c] ?? '';
            echo '<td class="px-3 py-2">' . e(in_array($c, ['tgl_sk', 'tmt'], true) && $val ? tgl_indo($val) : $val) . '</td>';
        }
        if ($admin) {
            echo '<td class="px-3 py-2 text-right">' . ui_post_button($back(), ['op' => 'hapus_' . $tab, 'rid' => $r['id']], 'Hapus', 'danger', 'Hapus baris ini?', 'fa-trash') . '</td>';
        }
        echo '</tr>';
    }
    ui_table_close(count($heads) + 1, !$rows);
    ui_card_close();
    if ($admin) {
        ui_card_open('Tambah');
        ui_form_open($back());
        echo '<input type="hidden" name="op" value="tambah_' . $tab . '"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
        if ($tab === 'pendidikan') {
            ui_field('jenjang', 'Jenjang', 'S1', ['type' => 'select', 'required' => true, 'options' => JENJANG]);
            ui_field('institusi', 'Institusi', '', ['required' => true]);
            ui_field('jurusan', 'Jurusan', '');
            ui_field('tahun_lulus', 'Tahun lulus', '', ['type' => 'number', 'min' => 1950, 'max' => 2100]);
            ui_field('no_ijazah', 'No. ijazah', '');
        } elseif ($tab === 'sk') {
            ui_field('jenis', 'Jenis', 'SK Pengangkatan', ['type' => 'select', 'required' => true, 'options' => array_combine(['SK Pengangkatan', 'SK Kenaikan Gaji', 'SK Mutasi/Penugasan', 'SK Tugas Tambahan', 'Kontrak', 'Lainnya'], ['SK Pengangkatan', 'SK Kenaikan Gaji', 'SK Mutasi/Penugasan', 'SK Tugas Tambahan', 'Kontrak', 'Lainnya'])]);
            ui_field('no_sk', 'Nomor SK', '', ['required' => true]);
            ui_field('tgl_sk', 'Tanggal SK', '', ['type' => 'date']);
            ui_field('tmt', 'TMT (terhitung mulai tanggal)', '', ['type' => 'date']);
            ui_field('keterangan', 'Keterangan', '');
        } else {
            ui_field('nama_pelatihan', 'Nama pelatihan', '', ['required' => true]);
            ui_field('penyelenggara', 'Penyelenggara', '');
            ui_field('tahun', 'Tahun', '', ['type' => 'number', 'min' => 1950, 'max' => 2100]);
            ui_field('jam', 'Jam pelajaran', '', ['type' => 'number', 'min' => 0]);
            ui_field('no_sertifikat', 'No. sertifikat', '');
        }
        echo '</div><div class="mt-4">' . ui_submit('Tambah', 'primary', 'fa-plus') . '</div>';
        ui_form_close();
        ui_card_close();
    }
} elseif ($tab === 'dokumen') {
    $docs = db_all('SELECT * FROM guru_dokumen WHERE id_guru = ? ORDER BY created_at DESC', [$id]);
    ui_card_open('Dokumen Kepegawaian');
    ui_table_open(['Jenis', 'Nomor', 'Berlaku sampai', 'Berkas', ['t' => 'Aksi', 'right' => true]]);
    foreach ($docs as $d) {
        $exp = $d['berlaku_sampai'];
        $badge = $exp ? ($exp < date('Y-m-d') ? ui_badge('Kedaluwarsa', 'red') : ($exp <= date('Y-m-d', strtotime('+60 days')) ? ui_badge('Segera habis', 'orange') : '')) : '';
        echo '<tr><td class="px-3 py-2">' . e($d['jenis']) . '</td><td class="px-3 py-2">' . e($d['nomor']) . '</td><td class="px-3 py-2">' . e($exp ? tgl_indo($exp) : '-') . ' ' . $badge . '</td>'
            . '<td class="px-3 py-2"><a class="text-green-700 hover:underline" target="_blank" rel="noopener" href="dokumen.php?id=' . (int)$d['id'] . '"><i class="fa-solid fa-file mr-1"></i>' . e($d['file_asli']) . '</a> <span class="text-xs text-gray-400">' . round($d['ukuran'] / 1024) . ' KB</span></td>'
            . '<td class="px-3 py-2 text-right">' . ($admin ? ui_post_button($back(), ['op' => 'hapus_dokumen', 'rid' => $d['id']], 'Hapus', 'danger', 'Hapus dokumen ini?', 'fa-trash') : '') . '</td></tr>';
    }
    ui_table_close(5, !$docs, 'Belum ada dokumen.');
    ui_card_close();
    if ($admin) {
        ui_card_open('Unggah Dokumen (PDF/JPG/PNG, maks. 3 MB)');
        ui_form_open($back(), '', 'multipart/form-data');
        echo '<input type="hidden" name="op" value="upload_dokumen"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
        ui_field('jenis', 'Jenis', 'SK Pengangkatan', ['type' => 'select', 'required' => true, 'options' => array_combine(JENIS_DOKUMEN, JENIS_DOKUMEN)]);
        ui_field('nomor', 'Nomor dokumen', '');
        ui_field('tgl_terbit', 'Tanggal terbit', '', ['type' => 'date']);
        ui_field('berlaku_sampai', 'Berlaku sampai', '', ['type' => 'date', 'help' => 'Kosongkan bila tidak ada masa berlaku.']);
        ui_field('berkas', 'Berkas', '', ['type' => 'file', 'required' => true, 'attr' => ' accept=".pdf,.jpg,.jpeg,.png"']);
        echo '</div><div class="mt-4">' . ui_submit('Unggah', 'primary', 'fa-upload') . '</div>';
        ui_form_close();
        ui_card_close();
    }
} elseif ($tab === 'komponen') {
    $assigned = db_all('SELECT gk.*, k.kode, k.nama, k.jenis, k.metode, k.nilai FROM guru_komponen gk JOIN komponen_gaji k ON k.id = gk.id_komponen WHERE gk.id_guru = ? ORDER BY k.urutan', [$id]);
    ui_card_open('Komponen Gaji Tambahan Guru Ini');
    echo '<p class="mb-3 text-sm text-gray-600">Komponen di bawah otomatis masuk ke perhitungan gaji sesuai masa berlakunya. Nilai khusus (override) menggantikan nilai standar komponen. Kelola daftar komponen di menu <a class="text-green-700 underline" href="../komponen_gaji.php">Komponen Gaji</a>.</p>';
    ui_table_open(['Komponen', 'Jenis', 'Metode', 'Nilai standar', 'Nilai khusus', 'Berlaku', ['t' => 'Aksi', 'right' => true]]);
    foreach ($assigned as $a) {
        echo '<tr><td class="px-3 py-2">' . e($a['nama']) . '</td><td class="px-3 py-2">' . ui_badge($a['jenis'], $a['jenis'] === 'Potongan' ? 'red' : 'green') . '</td><td class="px-3 py-2">' . e(str_replace('_', ' ', $a['metode'])) . '</td>'
            . '<td class="px-3 py-2">' . e($a['metode'] === 'Persen_Pokok' ? $a['nilai'] . '%' : rupiah($a['nilai'])) . '</td><td class="px-3 py-2">' . e($a['nilai_override'] !== null ? ($a['metode'] === 'Persen_Pokok' ? $a['nilai_override'] . '%' : rupiah($a['nilai_override'])) : '—') . '</td>'
            . '<td class="px-3 py-2">' . e(($a['berlaku_dari'] ? tgl_indo($a['berlaku_dari']) : 'awal') . ' s/d ' . ($a['berlaku_sampai'] ? tgl_indo($a['berlaku_sampai']) : 'seterusnya')) . '</td>'
            . '<td class="px-3 py-2 text-right">' . ($admin ? ui_post_button($back(), ['op' => 'hapus_komponen', 'rid' => $a['id']], 'Lepas', 'danger', 'Lepas komponen dari guru ini?', 'fa-link-slash') : '') . '</td></tr>';
    }
    ui_table_close(7, !$assigned, 'Belum ada komponen tambahan.');
    ui_card_close();
    if ($admin) {
        $kOpts = [];
        foreach (db_all('SELECT id, nama, jenis FROM komponen_gaji WHERE aktif = 1 ORDER BY urutan') as $k) {
            $kOpts[$k['id']] = $k['nama'] . ' (' . $k['jenis'] . ')';
        }
        ui_card_open('Pasang / Ubah Komponen');
        ui_form_open($back());
        echo '<input type="hidden" name="op" value="simpan_komponen"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
        ui_field('id_komponen', 'Komponen', '', ['type' => 'select', 'required' => true, 'options' => $kOpts]);
        ui_field('nilai_override', 'Nilai khusus (kosong = standar)', '', ['type' => 'number', 'step' => 'any', 'min' => 0]);
        ui_field('catatan', 'Catatan', '');
        ui_field('berlaku_dari', 'Berlaku dari', '', ['type' => 'date']);
        ui_field('berlaku_sampai', 'Berlaku sampai', '', ['type' => 'date']);
        echo '</div><div class="mt-4">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>';
        ui_form_close();
        ui_card_close();
    }
} else { // kehadiran
    $rekap = db_all('SELECT * FROM rekap_kehadiran WHERE id_guru = ? ORDER BY tahun DESC, bulan DESC LIMIT 12', [$id]);
    ui_card_open('Rekap Kehadiran 12 Bulan Terakhir');
    ui_table_open(['Periode', 'Hadir', 'Terlambat', 'Alfa', 'Izin', 'Sakit', 'Cuti', 'Dinas', 'Hari kerja', 'Sumber']);
    foreach ($rekap as $r) {
        echo '<tr><td class="px-3 py-2">' . e(bulan_nama($r['bulan']) . ' ' . $r['tahun']) . '</td><td class="px-3 py-2">' . (int)$r['jml_hadir'] . '</td><td class="px-3 py-2">' . (int)$r['jml_terlambat'] . '</td><td class="px-3 py-2">' . (int)$r['jml_alfa']
            . '</td><td class="px-3 py-2">' . (int)$r['jml_izin'] . '</td><td class="px-3 py-2">' . (int)$r['jml_sakit'] . '</td><td class="px-3 py-2">' . (int)$r['jml_cuti'] . '</td><td class="px-3 py-2">' . (int)$r['jml_dinas']
            . '</td><td class="px-3 py-2">' . (int)$r['hari_kerja'] . '</td><td class="px-3 py-2">' . e($r['sumber']) . '</td></tr>';
    }
    ui_table_close(10, !$rekap, 'Belum ada rekap kehadiran.');
    ui_card_close();
}
ui_end();
