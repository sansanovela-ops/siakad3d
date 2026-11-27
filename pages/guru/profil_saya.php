<?php
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['guru']);
$self = 'profil_saya.php';
$idg = current_guru_id();
$g = $idg ? db_one('SELECT g.*, j.nama_jabatan FROM guru g LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan WHERE g.id_guru = ?', [$idg]) : null;
if (!$g) {
    set_flash_message('error', 'Akun Anda belum terhubung dengan data guru. Hubungi admin.');
    redirectToDashboard();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $email = post_str('email', 100);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash_message('error', 'Format email tidak valid.');
    } else {
        db_exec('UPDATE guru SET no_hp = ?, email = ?, alamat = ? WHERE id_guru = ?', [post_str('no_hp', 20) ?: null, $email ?: null, post_str('alamat', 500) ?: null, $idg]);
        audit_log('ubah_kontak_sendiri', 'guru', $idg);
        set_flash_message('success', 'Kontak diperbarui. Perubahan data kepegawaian lainnya melalui admin.');
    }
    header('Location: ' . $self);
    exit;
}

$row = function (string $l, $v) {
    echo '<div><dt class="text-xs uppercase tracking-wide text-gray-500">' . e($l) . '</dt><dd class="mt-0.5 text-sm text-gray-900">' . e($v === null || $v === '' ? '-' : $v) . '</dd></div>';
};
ui_begin('Profil Saya', $g['nama_guru']);
ui_card_open('Data Kepegawaian (hanya admin yang dapat mengubah)');
echo '<dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
$row('NIPM', $g['nipm']); $row('NUPTK', $g['nuptk']); $row('Jabatan', $g['nama_jabatan']); $row('Status kepegawaian', $g['status_kepegawaian']);
$row('Tugas tambahan', $g['tugas_tambahan']); $row('Tanggal masuk', tgl_indo($g['tgl_masuk'])); $row('Akhir kontrak', $g['tgl_akhir_kontrak'] ? tgl_indo($g['tgl_akhir_kontrak']) : null);
$row('Sertifikasi', $g['sertifikasi']); $row('Pendidikan terakhir', $g['pendidikan_terakhir']); $row('Status perkawinan', $g['status_kawin'] . ($g['jml_anak'] ? ', ' . $g['jml_anak'] . ' anak' : ''));
echo '</dl>';
ui_card_close();
ui_card_open('Kontak (dapat Anda ubah)');
ui_form_open($self);
echo '<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">';
ui_field('no_hp', 'No. HP', $g['no_hp'], ['type' => 'tel']);
ui_field('email', 'Email', $g['email'], ['type' => 'email']);
ui_field('alamat', 'Alamat', $g['alamat'], ['type' => 'textarea', 'col' => 'sm:col-span-2']);
echo '</div><div class="mt-4">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>';
ui_form_close();
ui_card_close();

$docs = db_all('SELECT * FROM guru_dokumen WHERE id_guru = ? ORDER BY created_at DESC', [$idg]);
ui_card_open('Dokumen Saya');
ui_table_open(['Jenis', 'Nomor', 'Berlaku sampai', 'Berkas']);
foreach ($docs as $d) {
    echo '<tr><td class="px-3 py-2">' . e($d['jenis']) . '</td><td class="px-3 py-2">' . e($d['nomor']) . '</td><td class="px-3 py-2">' . e($d['berlaku_sampai'] ? tgl_indo($d['berlaku_sampai']) : '-') . '</td><td class="px-3 py-2"><a class="text-green-700 hover:underline" target="_blank" rel="noopener" href="../sdm/dokumen.php?id=' . (int)$d['id'] . '">' . e($d['file_asli']) . '</a></td></tr>';
}
ui_table_close(4, !$docs, 'Belum ada dokumen. Serahkan berkas ke admin untuk diunggah.');
ui_card_close();
ui_end();
