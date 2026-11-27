<?php
require_once __DIR__ . '/../../includes/siswa.php';
requireRole(['admin']);
$self = 'akun_siswa.php';
perlu_ta_aktif();
$ta = ta_aktif();
$opsi = opsi_kelas((int)$ta['id_ta']);
$idKelas = clamp_int($_REQUEST['kelas'] ?? 0, 0, PHP_INT_MAX, 0);
if (!isset($opsi[$idKelas])) {
    $idKelas = 0;
}
$q = trim((string)($_GET['q'] ?? ''));
$hasil = [];

/** Siswa aktif pada tahun ajaran aktif (opsional per kelas) beserta akunnya. */
$ambil = function (int $kelas, string $cari = '', ?string $idSiswa = null) use ($ta) {
    $sql = "SELECT s.id_siswa, s.nis, s.nama_siswa, s.id_user, k.nama_kelas, u.username, u.aktif, u.last_login
              FROM siswa s JOIN siswa_kelas sk ON sk.id_siswa = s.id_siswa AND sk.id_ta = ? JOIN kelas k ON k.id_kelas = sk.id_kelas
              LEFT JOIN user u ON u.id_user = s.id_user WHERE s.status = 'Aktif'";
    $p = [$ta['id_ta']];
    if ($kelas) {
        $sql .= ' AND k.id_kelas = ?';
        $p[] = $kelas;
    }
    if ($cari !== '') {
        $sql .= ' AND (s.nama_siswa LIKE ? OR s.nis LIKE ?)';
        $p[] = '%' . $cari . '%';
        $p[] = '%' . $cari . '%';
    }
    if ($idSiswa !== null) {
        $sql .= ' AND s.id_siswa = ?';
        $p[] = (int)$idSiswa;
    }
    return db_all($sql . ' ORDER BY k.tingkat, k.nama_kelas, s.nama_siswa', $p);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self . '?kelas=' . $idKelas);
    $op = $_POST['op'] ?? '';
    if ($op === 'buat_massal') {
        foreach ($ambil($idKelas) as $s) {
            if (!$s['id_user']) {
                $a = siswa_akun_buat($s);
                $hasil[] = [$s['nama_siswa'], $s['nama_kelas'], $a['username'], $a['password']];
            }
        }
        audit_log('buat_akun_siswa', 'user', '', count($hasil) . ' akun' . ($idKelas ? ' kelas ' . $opsi[$idKelas] : ''));
        if (!$hasil) {
            set_flash_message('info', 'Semua siswa pada pilihan ini sudah punya akun.');
        }
    } elseif (in_array($op, ['buat', 'reset', 'toggle'], true)) {
        $rows = $ambil(0, '', (string)(int)($_POST['id_siswa'] ?? 0));
        $s = $rows[0] ?? null;
        if (!$s) {
            set_flash_message('error', 'Siswa tidak ditemukan / tidak aktif.');
        } elseif ($op === 'buat' && !$s['id_user']) {
            $a = siswa_akun_buat($s);
            $hasil[] = [$s['nama_siswa'], $s['nama_kelas'], $a['username'], $a['password']];
            audit_log('buat_akun_siswa', 'user', $a['username']);
        } elseif ($op === 'reset' && $s['id_user']) {
            $pw = siswa_acak(8);
            db_exec("UPDATE user SET password = ?, must_change_password = 1 WHERE id_user = ? AND akses = 'Siswa'", [password_hash($pw, PASSWORD_DEFAULT), $s['id_user']]);
            $hasil[] = [$s['nama_siswa'], $s['nama_kelas'], $s['username'], $pw];
            audit_log('reset_password_siswa', 'user', $s['id_user']);
        } elseif ($op === 'toggle' && $s['id_user']) {
            db_exec("UPDATE user SET aktif = 1 - aktif WHERE id_user = ? AND akses = 'Siswa'", [$s['id_user']]);
            audit_log('toggle_akun_siswa', 'user', $s['id_user']);
            set_flash_message('success', 'Status akun diperbarui.');
        }
    }
    if (!$hasil) {
        redirect_self(['kelas' => $idKelas]);
    }
}

// ---- tampilan ----
$semua = $ambil($idKelas, $q);
$punya = count(array_filter($semua, fn($r) => $r['id_user']));
$perHal = 50;
$hal = clamp_int($_GET['hal'] ?? 1, 1, 1000, 1);
$pages = max(1, (int)ceil(count($semua) / $perHal));
$hal = min($hal, $pages);
$tampil = array_slice($semua, ($hal - 1) * $perHal, $perHal);

ui_begin('Akun Siswa', 'Buat akun login siswa untuk melihat nilai, tugas, dan kartu barcode. Username = NIS; password sementara acak dan wajib diganti saat login pertama.');
if ($hasil) {
    ui_card_open('Kredensial Baru — catat/cetak SEKARANG (password tidak dapat ditampilkan lagi)');
    echo '<div class="mb-3 no-print"><button onclick="window.print()" class="rounded-md bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700"><i class="fa-solid fa-print mr-2"></i>Cetak daftar</button></div>';
    ui_table_open(['Nama', 'Kelas', 'Username', 'Password sementara']);
    foreach ($hasil as $h) {
        echo '<tr><td class="px-3 py-2">' . e($h[0]) . '</td><td class="px-3 py-2">' . e($h[1]) . '</td><td class="px-3 py-2 font-mono">' . e($h[2]) . '</td><td class="px-3 py-2 font-mono font-semibold">' . e($h[3]) . '</td></tr>';
    }
    ui_table_close(4);
    ui_card_close();
}
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('kelas', 'Kelas', $idKelas, ['type' => 'select', 'options' => [0 => '— Semua kelas —'] + $opsi]);
ui_field('q', 'Cari nama/NIS', $q, []);
echo ui_submit('Tampilkan', 'secondary') . '</form>';
echo '<div class="mb-4 grid grid-cols-3 gap-3">' . ui_stat('Siswa', count($semua), 'fa-children', 'blue') . ui_stat('Sudah punya akun', $punya, 'fa-user-check', 'green') . ui_stat('Belum punya akun', count($semua) - $punya, 'fa-user-plus', 'orange') . '</div>';
ui_card_open('Daftar Siswa');
if (count($semua) - $punya > 0) {
    ui_form_open($self . '?kelas=' . $idKelas, 'class="mb-4 no-print" onsubmit="return confirm(\'Buat akun untuk semua siswa yang belum punya akun pada pilihan ini?\')"');
    echo '<input type="hidden" name="op" value="buat_massal"><input type="hidden" name="kelas" value="' . $idKelas . '">' . ui_submit('Buat akun untuk ' . (count($semua) - $punya) . ' siswa yang belum punya', 'primary', 'fa-user-plus');
    ui_form_close();
}
ui_table_open(['Nama', 'NIS', 'Kelas', 'Username', 'Status', 'Login terakhir', ['t' => 'Aksi', 'right' => true]]);
foreach ($tampil as $s) {
    $aksi = $s['id_user']
        ? ui_post_button($self . '?kelas=' . $idKelas, ['op' => 'reset', 'id_siswa' => $s['id_siswa'], 'kelas' => $idKelas], 'Reset password', 'warn', 'Reset password siswa ini?') . ' · '
          . ui_post_button($self . '?kelas=' . $idKelas, ['op' => 'toggle', 'id_siswa' => $s['id_siswa'], 'kelas' => $idKelas], $s['aktif'] ? 'Nonaktifkan' : 'Aktifkan', $s['aktif'] ? 'secondary' : 'primary')
        : ui_post_button($self . '?kelas=' . $idKelas, ['op' => 'buat', 'id_siswa' => $s['id_siswa'], 'kelas' => $idKelas], 'Buat akun', 'primary');
    echo '<tr><td class="px-3 py-2">' . e($s['nama_siswa']) . '</td><td class="px-3 py-2">' . e($s['nis']) . '</td><td class="px-3 py-2">' . e($s['nama_kelas']) . '</td><td class="px-3 py-2 font-mono">' . e($s['username'] ?? '—') . '</td>'
        . '<td class="px-3 py-2">' . ($s['id_user'] ? ($s['aktif'] ? ui_badge('Aktif', 'green') : ui_badge('Nonaktif', 'red')) : ui_badge('Belum ada', 'gray')) . '</td><td class="px-3 py-2 text-xs">' . e($s['last_login'] ?? '') . '</td>'
        . '<td class="px-3 py-2 text-right whitespace-nowrap">' . $aksi . '</td></tr>';
}
ui_table_close(7, !$tampil, 'Tidak ada siswa.');
ui_pager($hal, $pages, ['kelas' => $idKelas, 'q' => $q]);
ui_card_close();
ui_end();
