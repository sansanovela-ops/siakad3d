<?php
require_once __DIR__ . '/../includes/ui.php';
requireLogin(null, true);
$self = 'ganti_password.php';
$wajib = !empty($_SESSION['must_change_password']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $lama = (string)($_POST['password_lama'] ?? '');
    $baru = (string)($_POST['password_baru'] ?? '');
    $konf = (string)($_POST['password_konfirmasi'] ?? '');
    $u = db_one('SELECT username, password FROM user WHERE id_user = ?', [current_user_id()]);
    if (!$u || !password_verify($lama, $u['password'])) {
        set_flash_message('error', 'Password saat ini salah.');
    } elseif (strlen($baru) < 8) {
        set_flash_message('error', 'Password baru minimal 8 karakter.');
    } elseif (!preg_match('/[A-Za-z]/', $baru) || !preg_match('/\d/', $baru)) {
        set_flash_message('error', 'Password baru harus mengandung huruf dan angka.');
    } elseif (strcasecmp($baru, $u['username']) === 0 || $baru === $lama) {
        set_flash_message('error', 'Password baru tidak boleh sama dengan username atau password lama.');
    } elseif ($baru !== $konf) {
        set_flash_message('error', 'Konfirmasi password tidak cocok.');
    } else {
        db_exec('UPDATE user SET password = ?, must_change_password = 0 WHERE id_user = ?', [password_hash($baru, PASSWORD_DEFAULT), current_user_id()]);
        audit_log('ganti_password', 'user', current_user_id());
        $_SESSION['must_change_password'] = 0;
        session_regenerate_id(true);
        set_flash_message('success', 'Password berhasil diubah.');
        redirectToDashboard();
    }
    header('Location: ' . $self);
    exit;
}

ui_begin('Ubah Password', $wajib ? 'Anda harus mengganti password bawaan sebelum melanjutkan.' : 'Gunakan kombinasi huruf dan angka, minimal 8 karakter.');
ui_card_open('', 'max-w-lg');
ui_form_open($self, 'class="space-y-4"');
ui_field('password_lama', 'Password saat ini', '', ['type' => 'password', 'required' => true, 'attr' => ' autocomplete="current-password"']);
ui_field('password_baru', 'Password baru', '', ['type' => 'password', 'required' => true, 'minlength' => 8, 'attr' => ' autocomplete="new-password" minlength="8"']);
ui_field('password_konfirmasi', 'Ulangi password baru', '', ['type' => 'password', 'required' => true, 'attr' => ' autocomplete="new-password"']);
echo '<div>' . ui_submit('Simpan Password', 'primary', 'fa-key') . '</div>';
ui_form_close();
ui_card_close();
ui_end();
