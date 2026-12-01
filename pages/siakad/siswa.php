<?php
require_once __DIR__ . '/../../includes/siakad.php';
require_once __DIR__ . '/../../includes/siswa.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'siswa.php';

// ---------- impor CSV ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        redirect_self();
    }
    guard_post($self);
    if (($_POST['op'] ?? '') === 'impor') {
        $f = $_FILES['csv'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024 || !is_uploaded_file($f['tmp_name'])) {
            set_flash_message('error', 'Pilih berkas CSV (maks. 2 MB).');
            redirect_self();
        }
        $h = fopen($f['tmp_name'], 'r');
        $first = fgets($h);
        rewind($h);
        $delim = substr_count((string)$first, ';') > substr_count((string)$first, ',') ? ';' : ',';
        $head = array_map(fn($x) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$x))), fgetcsv($h, 0, $delim) ?: []);
        $need = ['nis', 'nama', 'jk'];
        if (array_diff($need, $head)) {
            fclose($h);
            set_flash_message('error', 'Kolom wajib: nis, nama, jk (L/P). Opsional: nisn, nik, tempat_lahir, tgl_lahir (YYYY-MM-DD), agama, alamat, nama_ayah, nama_ibu, no_hp_ortu, tgl_masuk.');
            redirect_self();
        }
        $ok = 0;
        $err = [];
        $baris = 1;
        while (($r = fgetcsv($h, 0, $delim)) !== false) {
            $baris++;
            if (count(array_filter($r, fn($x) => trim((string)$x) !== '')) === 0) {
                continue;
            }
            $d = [];
            foreach ($head as $i => $k) {
                $d[$k] = trim((string)($r[$i] ?? ''));
            }
            $jk = strtoupper(substr($d['jk'], 0, 1));
            if ($d['nis'] === '' || $d['nama'] === '' || !in_array($jk, ['L', 'P'], true)) {
                $err[] = "baris $baris: nis/nama/jk tidak lengkap";
                continue;
            }
            $tgl = fn($k) => (isset($d[$k]) && valid_date($d[$k])) ? $d[$k] : null;
            if (db_val('SELECT 1 FROM siswa WHERE nis = ?', [$d['nis']])) {
                $err[] = "baris $baris: NIS {$d['nis']} sudah ada";
                continue;
            }
            db_exec('INSERT INTO siswa (nis, nisn, nik, nama_siswa, jenis_kelamin, tempat_lahir, tgl_lahir, agama, alamat, nama_ayah, nama_ibu, no_hp_ortu, tgl_masuk) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$d['nis'], $d['nisn'] ?? null ?: null, $d['nik'] ?? null ?: null, mb_substr($d['nama'], 0, 100), $jk, $d['tempat_lahir'] ?? null ?: null, $tgl('tgl_lahir'), ($d['agama'] ?? '') ?: 'Islam', $d['alamat'] ?? null ?: null,
                    $d['nama_ayah'] ?? null ?: null, $d['nama_ibu'] ?? null ?: null, $d['no_hp_ortu'] ?? null ?: null, $tgl('tgl_masuk') ?: date('Y-m-d')]);
            $ok++;
        }
        fclose($h);
        audit_log('impor_siswa', 'siswa', '', "$ok berhasil, " . count($err) . ' gagal');
        set_flash_message($err ? 'warning' : 'success', "$ok siswa diimpor." . ($err ? ' Dilewati: ' . implode('; ', array_slice($err, 0, 8)) . (count($err) > 8 ? '; …' : '') : ''));
    }
    if (($_POST['op'] ?? '') === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = (string)db_val('SELECT nama_siswa FROM siswa WHERE id_siswa = ?', [$id]);
        if ($nama === '') {
            set_flash_message('error', 'Siswa tidak ditemukan.');
        } else {
            siswa_hapus([$id]);
            audit_log('hapus_siswa', 'siswa', $id, $nama);
            set_flash_message('success', 'Siswa "' . $nama . '" beserta nilai, presensi, riwayat kelas, dan akun loginnya dihapus.');
        }
    }
    if (($_POST['op'] ?? '') === 'hapus_semua') {
        $scope = (string)($_POST['scope'] ?? 'semua');
        $st = in_array($scope, ['Aktif', 'Lulus', 'Pindah', 'Keluar'], true) ? $scope : null;
        if (trim((string)($_POST['konfirmasi'] ?? '')) !== 'HAPUS SEMUA') {
            set_flash_message('error', 'Konfirmasi salah. Ketik persis: HAPUS SEMUA');
        } else {
            $n = siswa_hapus(null, $st);
            audit_log('hapus_semua_siswa', 'siswa', '', $n . ' siswa' . ($st ? " (status $st)" : ' (semua status)'));
            set_flash_message('success', "$n siswa" . ($st ? " berstatus $st" : '') . ' beserta data turunannya dihapus permanen.');
        }
    }
    redirect_self();
}

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data-siswa.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['nis', 'nisn', 'nama', 'jk', 'tempat_lahir', 'tgl_lahir', 'kelas', 'status', 'nama_ayah', 'nama_ibu', 'no_hp_ortu']);
    $ta = ta_aktif();
    foreach (db_all('SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN siswa_kelas sk ON sk.id_siswa = s.id_siswa AND sk.id_ta = ? LEFT JOIN kelas k ON k.id_kelas = sk.id_kelas ORDER BY k.tingkat, k.nama_kelas, s.nama_siswa', [$ta['id_ta'] ?? 0]) as $s) {
        fputcsv($o, [$s['nis'], $s['nisn'], $s['nama_siswa'], $s['jenis_kelamin'], $s['tempat_lahir'], $s['tgl_lahir'], $s['nama_kelas'], $s['status'], $s['nama_ayah'], $s['nama_ibu'], $s['no_hp_ortu']]);
    }
    exit;
}

$ta = ta_aktif();
$q = trim((string)($_GET['q'] ?? ''));
$status = $_GET['status'] ?? 'Aktif';
$kelasF = clamp_int($_GET['kelas'] ?? 0, 0, PHP_INT_MAX, 0);
$page = clamp_int($_GET['hal'] ?? 1, 1, 100000, 1);
$per = 20;
$where = '1=1';
$p = [$ta['id_ta'] ?? 0];
if ($q !== '') {
    $where .= ' AND (s.nama_siswa LIKE ? OR s.nis LIKE ? OR s.nisn LIKE ?)';
    array_push($p, "%$q%", "%$q%", "%$q%");
}
if (in_array($status, ['Aktif', 'Lulus', 'Pindah', 'Keluar'], true)) {
    $where .= ' AND s.status = ?';
    $p[] = $status;
}
if ($kelasF) {
    $where .= ' AND sk.id_kelas = ?';
    $p[] = $kelasF;
}
$from = 'siswa s LEFT JOIN siswa_kelas sk ON sk.id_siswa = s.id_siswa AND sk.id_ta = ? LEFT JOIN kelas k ON k.id_kelas = sk.id_kelas';
$total = (int)db_val("SELECT COUNT(*) FROM $from WHERE $where", $p);
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$rows = db_all("SELECT s.*, k.nama_kelas, k.id_kelas FROM $from WHERE $where ORDER BY k.tingkat IS NULL, k.tingkat, k.nama_kelas, s.nama_siswa LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$tanpaKelas = $ta ? (int)db_val("SELECT COUNT(*) FROM siswa WHERE status='Aktif' AND id_siswa NOT IN (SELECT id_siswa FROM siswa_kelas WHERE id_ta = ?)", [$ta['id_ta']]) : 0;

ui_begin('Data Siswa', 'Buku induk siswa. Penempatan kelas mengikuti tahun ajaran aktif' . ($ta ? ' (' . $ta['nama'] . ')' : '') . '.',
    ($admin ? ui_btn('Tambah Siswa', 'siswa_detail.php?baru=1', 'primary', 'fa-plus') : '') . ui_btn('Ekspor CSV', 'siswa.php?export=csv', 'secondary', 'fa-file-csv'));
if ($tanpaKelas > 0) {
    echo '<div class="mb-4 rounded-lg bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800">' . $tanpaKelas . ' siswa aktif belum ditempatkan di kelas pada tahun ajaran ini.</div>';
}
ui_card_open();
echo '<form method="get" class="mb-4 flex flex-wrap gap-2 no-print"><input type="search" name="q" value="' . e($q) . '" placeholder="Cari nama / NIS / NISN" class="' . UI_INPUT_CLS . ' max-w-xs"><select name="status" class="' . UI_INPUT_CLS . ' max-w-[9rem]">';
foreach (['Aktif', 'Lulus', 'Pindah', 'Keluar', 'semua' => 'Semua'] as $k => $v) {
    $key = is_int($k) ? $v : $k;
    echo '<option value="' . e($key) . '"' . ($status === $key ? ' selected' : '') . '>' . e($v) . '</option>';
}
echo '</select><select name="kelas" class="' . UI_INPUT_CLS . ' max-w-[9rem]"><option value="">Semua kelas</option>';
foreach (opsi_kelas($ta['id_ta'] ?? 0) as $id => $n) {
    echo '<option value="' . (int)$id . '"' . ($kelasF === (int)$id ? ' selected' : '') . '>' . e($n) . '</option>';
}
echo '</select>' . ui_submit('Filter', 'secondary', 'fa-filter') . '</form>';
ui_table_open(array_merge(['NIS', 'Nama', 'L/P', 'Kelas', 'Orang tua / wali', 'Status'], $admin ? ['Aksi'] : []));
foreach ($rows as $s) {
    echo '<tr class="hover:bg-gray-50"><td class="px-3 py-2">' . e($s['nis']) . '</td><td class="px-3 py-2"><a class="font-medium text-green-700 hover:underline" href="siswa_detail.php?id=' . (int)$s['id_siswa'] . '">' . e($s['nama_siswa']) . '</a></td><td class="px-3 py-2">' . e($s['jenis_kelamin']) . '</td><td class="px-3 py-2">' . e($s['nama_kelas'] ?? '—')
        . '</td><td class="px-3 py-2">' . e($s['nama_ayah'] ?: ($s['nama_ibu'] ?: '-')) . '<div class="text-xs text-gray-500">' . e($s['no_hp_ortu']) . '</div></td><td class="px-3 py-2">' . ui_status_badge($s['status']) . '</td>'
        . ($admin ? '<td class="whitespace-nowrap px-3 py-2"><a class="mr-3 text-sm font-medium text-green-700 hover:text-green-900" href="siswa_detail.php?id=' . (int)$s['id_siswa'] . '"><i class="fa-solid fa-pen mr-1"></i>Edit</a>'
            . ui_post_button($self, ['op' => 'hapus', 'id' => $s['id_siswa']], 'Hapus', 'danger', 'Hapus siswa "' . $s['nama_siswa'] . '"? Nilai, presensi, riwayat kelas, mutasi, dan akun login siswa ikut terhapus permanen.', 'fa-trash') . '</td>' : '')
        . '</tr>';
}
ui_table_close($admin ? 7 : 6, !$rows, 'Tidak ada siswa.');
ui_pager($page, $pages, ['q' => $q, 'status' => $status, 'kelas' => $kelasF]);
echo '<p class="mt-3 text-xs text-gray-500">Total ' . $total . ' siswa.</p>';
ui_card_close();

if ($admin) {
    ui_card_open('Impor Siswa dari CSV');
    ui_form_open($self, '', 'multipart/form-data');
    echo '<input type="hidden" name="op" value="impor"><div class="flex flex-wrap items-end gap-3">';
    ui_field('csv', 'Berkas CSV', '', ['type' => 'file', 'required' => true, 'attr' => ' accept=".csv,text/csv"']);
    echo ui_submit('Impor', 'primary', 'fa-file-import') . '</div>';
    ui_form_close();
    echo '<p class="mt-2 text-xs text-gray-500">Baris pertama = judul kolom. Wajib: <code>nis, nama, jk</code> (L/P). Opsional: nisn, nik, tempat_lahir, tgl_lahir (YYYY-MM-DD), agama, alamat, nama_ayah, nama_ibu, no_hp_ortu, tgl_masuk. Pemisah koma atau titik koma. NIS yang sudah ada dilewati.</p>';
    ui_card_close();

    $jml = [];
    foreach (db_all('SELECT status, COUNT(*) n FROM siswa GROUP BY status') as $r) {
        $jml[$r['status']] = (int)$r['n'];
    }
    echo '<div class="mt-6 rounded-3xl border-2 border-red-200 bg-red-50 p-6">';
    echo '<h2 class="text-lg font-extrabold text-red-800"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Zona Berbahaya: Hapus Semua Siswa</h2>';
    echo '<p class="mt-1 text-sm text-red-700">Menghapus <b>permanen</b> data siswa beserta penempatan kelas, presensi, nilai, catatan rapor, mutasi, dan akun login siswa. Tidak bisa dibatalkan — ekspor CSV dulu untuk cadangan. Cocok untuk membersihkan data uji coba sebelum impor data asli.</p>';
    ui_form_open($self, 'onsubmit="return confirm(\'YAKIN hapus siswa sesuai pilihan? Tindakan ini permanen dan tidak bisa dibatalkan.\')"');
    echo '<input type="hidden" name="op" value="hapus_semua"><div class="mt-3 flex flex-wrap items-end gap-3">';
    echo '<label class="text-sm font-semibold text-red-800">Yang dihapus<select name="scope" class="' . UI_INPUT_CLS . ' mt-1 block">';
    echo '<option value="semua">Semua siswa (' . array_sum($jml) . ')</option>';
    foreach (['Aktif', 'Lulus', 'Pindah', 'Keluar'] as $st) {
        echo '<option value="' . $st . '">Hanya status ' . $st . ' (' . ($jml[$st] ?? 0) . ')</option>';
    }
    echo '</select></label><label class="text-sm font-semibold text-red-800">Ketik <code>HAPUS SEMUA</code> untuk konfirmasi<input type="text" name="konfirmasi" autocomplete="off" required class="' . UI_INPUT_CLS . ' mt-1 block" placeholder="HAPUS SEMUA"></label>';
    echo ui_submit('Hapus Permanen', 'danger', 'fa-trash') . '</div>';
    ui_form_close();
    echo '</div>';
}
ui_end();
