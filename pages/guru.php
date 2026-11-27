<?php
require_once __DIR__ . '/../includes/ui.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'guru.php';

// Aktif/nonaktifkan dari daftar (data guru tidak pernah dihapus agar riwayat gaji & presensi aman)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        header('Location: ' . $self);
        exit;
    }
    guard_post($self);
    $id = post_str('id_guru', 15);
    $g = db_one('SELECT id_guru, nama_guru, status_aktif, id_user FROM guru WHERE id_guru = ?', [$id]);
    if (!$g) {
        set_flash_message('error', 'Data guru tidak ditemukan.');
    } elseif (($_POST['op'] ?? '') === 'nonaktif') {
        db_exec("UPDATE guru SET status_aktif = 'Non-Aktif', tgl_nonaktif = CURDATE() WHERE id_guru = ?", [$id]);
        if ($g['id_user']) {
            db_exec('UPDATE user SET aktif = 0 WHERE id_user = ?', [$g['id_user']]);
        }
        audit_log('nonaktifkan_guru', 'guru', $id, $g['nama_guru']);
        set_flash_message('success', "{$g['nama_guru']} dinonaktifkan. Riwayat gaji dan presensi tetap tersimpan; akun login ikut dinonaktifkan.");
    } elseif (($_POST['op'] ?? '') === 'aktif') {
        db_exec("UPDATE guru SET status_aktif = 'Aktif', tgl_nonaktif = NULL, alasan_nonaktif = NULL WHERE id_guru = ?", [$id]);
        if ($g['id_user']) {
            db_exec('UPDATE user SET aktif = 1 WHERE id_user = ?', [$g['id_user']]);
        }
        audit_log('aktifkan_guru', 'guru', $id, $g['nama_guru']);
        set_flash_message('success', "{$g['nama_guru']} diaktifkan kembali.");
    }
    header('Location: ' . $self . '?' . http_build_query(array_intersect_key($_GET, array_flip(['q', 'status', 'kepeg', 'hal']))));
    exit;
}

$q = trim((string)($_GET['q'] ?? ''));
$status = $_GET['status'] ?? 'Aktif';
$kepeg = trim((string)($_GET['kepeg'] ?? ''));
$page = clamp_int($_GET['hal'] ?? 1, 1, 100000, 1);
$per = 15;
$where = '1=1';
$p = [];
if ($q !== '') {
    $where .= ' AND (g.nama_guru LIKE ? OR g.nipm LIKE ? OR g.nuptk LIKE ?)';
    array_push($p, "%$q%", "%$q%", "%$q%");
}
if (in_array($status, ['Aktif', 'Non-Aktif'], true)) {
    $where .= ' AND g.status_aktif = ?';
    $p[] = $status;
}
if ($kepeg !== '') {
    $where .= ' AND g.status_kepegawaian = ?';
    $p[] = $kepeg;
}
$total = (int)db_val("SELECT COUNT(*) FROM guru g WHERE $where", $p);
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$rows = db_all("SELECT g.*, j.nama_jabatan, u.username FROM guru g LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan LEFT JOIN user u ON u.id_user = g.id_user
    WHERE $where ORDER BY g.nama_guru LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$kepegOpts = array_column(db_all('SELECT DISTINCT status_kepegawaian FROM guru ORDER BY 1'), 'status_kepegawaian');

ui_begin('Data Guru & Tenaga Kependidikan', 'Induk data kepegawaian. Klik nama untuk melihat profil lengkap.',
    $admin ? ui_btn('Tambah Guru', 'sdm/profil.php?baru=1', 'primary', 'fa-plus') : '<span class="rounded-lg bg-blue-100 px-3 py-2 text-sm text-blue-800"><i class="fa-solid fa-eye mr-1"></i>Mode lihat saja</span>');
ui_card_open();
echo '<form method="get" class="mb-4 flex flex-wrap gap-2 no-print"><input type="search" name="q" value="' . e($q) . '" placeholder="Cari nama / NIPM / NUPTK" class="' . UI_INPUT_CLS . ' max-w-xs">';
echo '<select name="status" class="' . UI_INPUT_CLS . ' max-w-[10rem]">';
foreach (['Aktif' => 'Aktif', 'Non-Aktif' => 'Non-Aktif', 'semua' => 'Semua'] as $k => $v) {
    echo '<option value="' . e($k) . '"' . ($status === $k ? ' selected' : '') . '>' . e($v) . '</option>';
}
echo '</select><select name="kepeg" class="' . UI_INPUT_CLS . ' max-w-[12rem]"><option value="">Semua status kepegawaian</option>';
foreach ($kepegOpts as $k) {
    echo '<option value="' . e($k) . '"' . ($kepeg === $k ? ' selected' : '') . '>' . e($k) . '</option>';
}
echo '</select>' . ui_submit('Filter', 'secondary', 'fa-filter') . '</form>';

ui_table_open(['Nama', 'NIPM', 'Jabatan', 'Kepegawaian', 'Masa kerja', 'Akun', 'Status', ['t' => 'Aksi', 'right' => true]]);
foreach ($rows as $r) {
    $masa = (int)floor((time() - strtotime($r['tgl_masuk'])) / (365.25 * 86400));
    $kontrakHabis = $r['tgl_akhir_kontrak'] && $r['tgl_akhir_kontrak'] <= date('Y-m-d', strtotime('+60 days'));
    echo '<tr class="hover:bg-gray-50"><td class="px-3 py-2"><a class="font-medium text-green-700 hover:underline" href="sdm/profil.php?id=' . e(urlencode($r['id_guru'])) . '">' . e($r['nama_guru']) . '</a>'
        . ($r['tugas_tambahan'] ? '<div class="text-xs text-gray-500">' . e($r['tugas_tambahan']) . '</div>' : '') . '</td>'
        . '<td class="px-3 py-2">' . e($r['nipm']) . '</td><td class="px-3 py-2">' . e($r['nama_jabatan'] ?? '-') . '</td>'
        . '<td class="px-3 py-2">' . e($r['status_kepegawaian']) . ($kontrakHabis ? ' ' . ui_badge('Kontrak ' . tgl_indo($r['tgl_akhir_kontrak']), 'orange') : '') . '</td>'
        . '<td class="px-3 py-2">' . $masa . ' th</td><td class="px-3 py-2">' . e($r['username'] ?? '—') . '</td>'
        . '<td class="px-3 py-2">' . ui_status_badge($r['status_aktif']) . '</td><td class="px-3 py-2 text-right whitespace-nowrap">'
        . '<a class="text-sm font-medium text-green-700 hover:text-green-900 mr-3" href="sdm/profil.php?id=' . e(urlencode($r['id_guru'])) . '">Profil</a>';
    if ($admin) {
        echo $r['status_aktif'] === 'Aktif'
            ? ui_post_button($self, ['op' => 'nonaktif', 'id_guru' => $r['id_guru']], 'Nonaktifkan', 'danger', 'Nonaktifkan guru ini? Akun login ikut dinonaktifkan; riwayat tetap tersimpan.')
            : ui_post_button($self, ['op' => 'aktif', 'id_guru' => $r['id_guru']], 'Aktifkan', 'primary');
    }
    echo '</td></tr>';
}
ui_table_close(8, !$rows, 'Belum ada data guru.');
ui_pager($page, $pages, ['q' => $q, 'status' => $status, 'kepeg' => $kepeg]);
echo '<p class="mt-3 text-xs text-gray-500">Total ' . $total . ' orang.</p>';
ui_card_close();
ui_end();
