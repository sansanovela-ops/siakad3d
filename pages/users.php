<?php
require_once __DIR__ . '/../includes/ui.php';
requireRole(['admin']);
$self = 'users.php';
const AKSES = ['Admin' => 'Admin', 'Kepala Sekolah' => 'Kepala Sekolah', 'Guru' => 'Guru'];

function pass_acak(): string
{
    return substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8) . random_int(10, 99);
}
function admin_aktif_lain(string $idUser): int
{
    return (int)db_val("SELECT COUNT(*) FROM user WHERE akses = 'Admin' AND aktif = 1 AND id_user <> ?", [$idUser]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $op = $_POST['op'] ?? '';
    $id = post_str('id_user', 15);
    $u = $id ? db_one("SELECT * FROM user WHERE id_user = ? AND akses <> 'Siswa'", [$id]) : null; // akun siswa dikelola di Akun Siswa

    if ($op === 'buat') {
        $un = strtolower(post_str('username', 50));
        $ak = array_key_exists($_POST['akses'] ?? '', AKSES) ? $_POST['akses'] : 'Guru';
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $un)) {
            set_flash_message('error', 'Username 3–50 karakter: huruf kecil, angka, titik, garis bawah, atau strip.');
        } elseif (db_val('SELECT 1 FROM user WHERE username = ?', [$un])) {
            set_flash_message('error', 'Username sudah dipakai.');
        } else {
            $pw = pass_acak();
            db_exec('INSERT INTO user (id_user, username, password, akses, must_change_password) VALUES (?,?,?,?,1)', [new_id('U', 2), $un, password_hash($pw, PASSWORD_DEFAULT), $ak]);
            audit_log('buat_akun', 'user', $un, $ak);
            set_flash_message('success', "Akun \"$un\" dibuat. Password sementara: \"$pw\" (catat sekarang; wajib diganti saat login pertama).");
        }
    } elseif ($u && $op === 'reset') {
        $pw = pass_acak();
        db_exec('UPDATE user SET password = ?, must_change_password = 1 WHERE id_user = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        audit_log('reset_password', 'user', $id);
        set_flash_message('success', "Password \"{$u['username']}\" direset. Password sementara: \"$pw\" (catat sekarang).");
    } elseif ($u && $op === 'toggle') {
        $baru = $u['aktif'] ? 0 : 1;
        if (!$baru && $id === current_user_id()) {
            set_flash_message('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        } elseif (!$baru && $u['akses'] === 'Admin' && admin_aktif_lain($id) === 0) {
            set_flash_message('error', 'Tidak dapat menonaktifkan satu-satunya admin aktif.');
        } else {
            db_exec('UPDATE user SET aktif = ? WHERE id_user = ?', [$baru, $id]);
            audit_log($baru ? 'aktifkan_akun' : 'nonaktifkan_akun', 'user', $id);
            set_flash_message('success', 'Status akun diperbarui.');
        }
    } elseif ($u && $op === 'akses') {
        $ak = array_key_exists($_POST['akses'] ?? '', AKSES) ? $_POST['akses'] : $u['akses'];
        if ($u['akses'] === 'Admin' && $ak !== 'Admin' && admin_aktif_lain($id) === 0) {
            set_flash_message('error', 'Tidak dapat menurunkan hak satu-satunya admin aktif.');
        } else {
            db_exec('UPDATE user SET akses = ? WHERE id_user = ?', [$ak, $id]);
            audit_log('ubah_akses', 'user', $id, $ak);
            set_flash_message('success', 'Hak akses diperbarui (berlaku pada login berikutnya).');
        }
    } elseif ($u && $op === 'hapus') {
        $terkait = (int)db_val('SELECT COUNT(*) FROM guru WHERE id_user = ?', [$id]);
        if ($id === current_user_id()) {
            set_flash_message('error', 'Anda tidak dapat menghapus akun sendiri.');
        } elseif ($u['akses'] === 'Admin' && admin_aktif_lain($id) === 0) {
            set_flash_message('error', 'Tidak dapat menghapus satu-satunya admin.');
        } elseif ($terkait) {
            set_flash_message('error', 'Akun terhubung dengan data guru. Nonaktifkan saja.');
        } else {
            db_exec('DELETE FROM user WHERE id_user = ?', [$id]);
            audit_log('hapus_akun', 'user', $u['username']);
            set_flash_message('success', 'Akun dihapus.');
        }
    }
    header('Location: ' . $self);
    exit;
}

$rows = db_all("SELECT u.*, g.nama_guru FROM user u LEFT JOIN guru g ON g.id_user = u.id_user WHERE u.akses <> 'Siswa' ORDER BY u.akses, u.username");
$jmlSiswa = (int)db_val("SELECT COUNT(*) FROM user WHERE akses = 'Siswa'");
ui_begin('Akun Pengguna', 'Kelola akun login staf. Password sementara ditampilkan sekali dan wajib diganti saat login pertama. Akun siswa (' . $jmlSiswa . ') dikelola di menu Akademik > Akun Siswa.');
ui_card_open();
ui_table_open(['Username', 'Terhubung ke', 'Hak akses', 'Status', 'Login terakhir', ['t' => 'Aksi', 'right' => true]]);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2 font-medium">' . e($r['username']) . ($r['must_change_password'] ? ' ' . ui_badge('wajib ganti password', 'yellow') : '') . '</td><td class="px-3 py-2">' . e($r['nama_guru'] ?? '—') . '</td>'
        . '<td class="px-3 py-2"><form method="post" action="' . $self . '" class="flex items-center gap-1">';
    csrf_input();
    echo '<input type="hidden" name="op" value="akses"><input type="hidden" name="id_user" value="' . e($r['id_user']) . '"><select name="akses" class="' . UI_INPUT_CLS . ' !py-1 !w-auto" onchange="this.form.submit()">';
    foreach (AKSES as $k => $v) {
        echo '<option value="' . e($k) . '"' . ($r['akses'] === $k ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    echo '</select></form></td><td class="px-3 py-2">' . ($r['aktif'] ? ui_badge('Aktif', 'green') : ui_badge('Nonaktif', 'red')) . '</td><td class="px-3 py-2">' . e($r['last_login'] ?? 'belum pernah') . '</td><td class="px-3 py-2 text-right whitespace-nowrap">'
        . ui_post_button($self, ['op' => 'reset', 'id_user' => $r['id_user']], 'Reset password', 'warn', 'Reset password akun ini?') . ' · '
        . ui_post_button($self, ['op' => 'toggle', 'id_user' => $r['id_user']], $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan', $r['aktif'] ? 'secondary' : 'primary') . ' · '
        . ui_post_button($self, ['op' => 'hapus', 'id_user' => $r['id_user']], 'Hapus', 'danger', 'Hapus akun ini permanen?') . '</td></tr>';
}
ui_table_close(6, !$rows);
ui_card_close();
ui_card_open('Tambah Akun');
ui_form_open($self);
echo '<input type="hidden" name="op" value="buat"><div class="grid grid-cols-1 gap-4 sm:grid-cols-3">';
ui_field('username', 'Username', '', ['required' => true, 'pattern' => '[a-z0-9._-]{3,50}', 'help' => 'Akun guru lebih mudah dibuat dari Profil Guru agar langsung terhubung.']);
ui_field('akses', 'Hak akses', 'Guru', ['type' => 'select', 'required' => true, 'options' => AKSES]);
echo '</div><div class="mt-4">' . ui_submit('Buat Akun', 'primary', 'fa-user-plus') . '</div>';
ui_form_close();
ui_card_close();
ui_end();
