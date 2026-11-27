<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin', 'kepala_sekolah', 'guru']);
$admin = has_role('admin');
$self = 'kelas.php';
$ta = ta_aktif();
$idTa = clamp_int($_REQUEST['ta'] ?? ($ta['id_ta'] ?? 0), 0, PHP_INT_MAX, 0);
$idKelas = clamp_int($_REQUEST['id'] ?? 0, 0, PHP_INT_MAX, 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        redirect_self();
    }
    guard_post($self);
    $op = $_POST['op'] ?? '';
    $back = $idKelas ? ['id' => $idKelas] : ['ta' => $idTa];

    if ($op === 'simpan_kelas') {
        $id = (int)($_POST['id_kelas'] ?? 0);
        $tingkat = clamp_int($_POST['tingkat'] ?? 0, 1, 6, 0);
        $nama = post_str('nama_kelas', 20);
        $wali = post_str('id_wali', 15) ?: null;
        $kap = clamp_int($_POST['kapasitas'] ?? 32, 1, 100, 32);
        $taKelas = (int)($_POST['ta'] ?? $idTa);
        if (!$tingkat || $nama === '' || !db_val('SELECT 1 FROM tahun_ajaran WHERE id_ta = ?', [$taKelas])) {
            set_flash_message('error', 'Tingkat (1–6), nama kelas, dan tahun ajaran wajib valid.');
        } elseif ($wali && !db_val("SELECT 1 FROM guru WHERE id_guru = ? AND status_aktif = 'Aktif'", [$wali])) {
            set_flash_message('error', 'Wali kelas tidak valid.');
        } elseif ($wali && (int)db_val('SELECT COUNT(*) FROM kelas WHERE id_ta = ? AND id_wali = ? AND id_kelas <> ?', [$taKelas, $wali, $id]) > 0) {
            set_flash_message('error', 'Guru tersebut sudah menjadi wali kelas lain pada tahun ajaran ini.');
        } else {
            try {
                if ($id) {
                    db_exec('UPDATE kelas SET tingkat=?, nama_kelas=?, id_wali=?, ruang=?, kapasitas=? WHERE id_kelas=?', [$tingkat, $nama, $wali, post_str('ruang', 30) ?: null, $kap, $id]);
                } else {
                    db_exec('INSERT INTO kelas (id_ta, tingkat, nama_kelas, id_wali, ruang, kapasitas) VALUES (?,?,?,?,?,?)', [$taKelas, $tingkat, $nama, $wali, post_str('ruang', 30) ?: null, $kap]);
                }
                audit_log('simpan_kelas', 'kelas', $nama);
                set_flash_message('success', 'Kelas disimpan.');
            } catch (mysqli_sql_exception $ex) {
                set_flash_message('error', $ex->getCode() === 1062 ? 'Nama kelas sudah ada pada tahun ajaran ini.' : 'Gagal menyimpan kelas.');
            }
        }
        $back = ['ta' => $taKelas];
    } elseif ($op === 'hapus_kelas') {
        $id = (int)($_POST['id_kelas'] ?? 0);
        if ((int)db_val('SELECT COUNT(*) FROM siswa_kelas WHERE id_kelas = ?', [$id]) > 0 || (int)db_val('SELECT COUNT(*) FROM penugasan_mengajar WHERE id_kelas = ?', [$id]) > 0) {
            set_flash_message('error', 'Kelas masih berisi siswa atau penugasan mengajar; kosongkan dulu.');
        } else {
            db_exec('DELETE FROM kelas WHERE id_kelas = ?', [$id]);
            set_flash_message('success', 'Kelas dihapus.');
        }
        $back = ['ta' => $idTa];
    } elseif ($op === 'tambah_siswa' && $idKelas) {
        $k = db_one('SELECT * FROM kelas WHERE id_kelas = ?', [$idKelas]);
        $ids = array_map('intval', (array)($_POST['siswa'] ?? []));
        $terisi = (int)db_val('SELECT COUNT(*) FROM siswa_kelas WHERE id_kelas = ?', [$idKelas]);
        $n = 0;
        $lewat = 0;
        foreach ($ids as $sid) {
            if ($terisi + $n >= (int)$k['kapasitas'] && ($_POST['abaikan_kapasitas'] ?? '') !== '1') {
                $lewat++;
                continue;
            }
            if (db_val("SELECT 1 FROM siswa WHERE id_siswa = ? AND status = 'Aktif'", [$sid]) && !db_val('SELECT 1 FROM siswa_kelas WHERE id_siswa = ? AND id_ta = ?', [$sid, $k['id_ta']])) {
                $no = (int)db_val('SELECT COALESCE(MAX(no_absen),0)+1 FROM siswa_kelas WHERE id_kelas = ?', [$idKelas]);
                db_exec('INSERT INTO siswa_kelas (id_siswa, id_kelas, id_ta, no_absen) VALUES (?,?,?,?)', [$sid, $idKelas, $k['id_ta'], $no]);
                $n++;
            }
        }
        audit_log('tambah_siswa_kelas', 'siswa_kelas', $idKelas, "$n siswa");
        set_flash_message($lewat ? 'warning' : 'success', "$n siswa ditempatkan." . ($lewat ? " $lewat tidak ditambahkan karena kapasitas kelas penuh (centang 'abaikan kapasitas' bila perlu)." : ''));
    } elseif ($op === 'keluarkan' && $idKelas) {
        db_exec('DELETE FROM siswa_kelas WHERE id_siswa = ? AND id_kelas = ?', [(int)($_POST['sid'] ?? 0), $idKelas]);
        set_flash_message('success', 'Siswa dikeluarkan dari kelas ini.');
    } elseif ($op === 'urut_absen' && $idKelas) {
        $no = 0;
        foreach (db_all("SELECT sk.id FROM siswa_kelas sk JOIN siswa s ON s.id_siswa = sk.id_siswa WHERE sk.id_kelas = ? ORDER BY s.nama_siswa", [$idKelas]) as $r) {
            db_exec('UPDATE siswa_kelas SET no_absen = ? WHERE id = ?', [++$no, $r['id']]);
        }
        set_flash_message('success', 'Nomor absen diurutkan menurut abjad.');
    }
    redirect_self($back);
}

// ---------------------- detail kelas ----------------------
if ($idKelas) {
    $k = db_one('SELECT k.*, t.nama AS ta_nama, g.nama_guru AS wali FROM kelas k JOIN tahun_ajaran t ON t.id_ta = k.id_ta LEFT JOIN guru g ON g.id_guru = k.id_wali WHERE k.id_kelas = ?', [$idKelas]);
    if (!$k || !kelas_boleh_lihat($idKelas)) {
        set_flash_message('error', 'Kelas tidak ditemukan atau Anda tidak berwenang.');
        redirect_self();
    }
    $anggota = db_all("SELECT s.id_siswa, s.nis, s.nama_siswa, s.jenis_kelamin, s.status, sk.no_absen FROM siswa_kelas sk JOIN siswa s ON s.id_siswa = sk.id_siswa WHERE sk.id_kelas = ? ORDER BY sk.no_absen IS NULL, sk.no_absen, s.nama_siswa", [$idKelas]);
    $belum = $admin ? db_all("SELECT id_siswa, nis, nama_siswa FROM siswa WHERE status = 'Aktif' AND id_siswa NOT IN (SELECT id_siswa FROM siswa_kelas WHERE id_ta = ?) ORDER BY nama_siswa", [$k['id_ta']]) : [];
    ui_begin('Kelas ' . $k['nama_kelas'], 'TA ' . $k['ta_nama'] . ' · Wali: ' . ($k['wali'] ?? '—') . ' · ' . count($anggota) . ' / ' . $k['kapasitas'] . ' siswa', ui_btn('Kembali', $self . '?ta=' . $k['id_ta'], 'secondary', 'fa-arrow-left'));
    ui_card_open('Daftar Siswa');
    if ($admin && $anggota) {
        echo '<div class="mb-3">' . ui_post_button($self . '?id=' . $idKelas, ['op' => 'urut_absen'], 'Urutkan nomor absen menurut abjad', 'secondary', '', 'fa-arrow-down-a-z') . '</div>';
    }
    ui_table_open(['No', 'NIS', 'Nama', 'L/P', 'Status', '']);
    foreach ($anggota as $s) {
        echo '<tr><td class="px-3 py-2">' . e($s['no_absen']) . '</td><td class="px-3 py-2">' . e($s['nis']) . '</td><td class="px-3 py-2"><a class="text-green-700 hover:underline" href="siswa_detail.php?id=' . (int)$s['id_siswa'] . '">' . e($s['nama_siswa']) . '</a></td><td class="px-3 py-2">' . e($s['jenis_kelamin']) . '</td><td class="px-3 py-2">' . ui_status_badge($s['status']) . '</td>'
            . '<td class="px-3 py-2 text-right">' . ($admin ? ui_post_button($self . '?id=' . $idKelas, ['op' => 'keluarkan', 'sid' => $s['id_siswa']], 'Keluarkan', 'danger', 'Keluarkan siswa dari kelas ini?') : '') . '</td></tr>';
    }
    ui_table_close(6, !$anggota, 'Belum ada siswa.');
    ui_card_close();
    if ($admin) {
        ui_card_open('Tempatkan Siswa (belum punya kelas pada TA ini: ' . count($belum) . ')');
        if ($belum) {
            ui_form_open($self . '?id=' . $idKelas);
            echo '<input type="hidden" name="op" value="tambah_siswa"><div class="max-h-64 overflow-y-auto rounded border border-gray-200 p-2 grid grid-cols-1 gap-1 sm:grid-cols-2">';
            foreach ($belum as $b) {
                echo '<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="siswa[]" value="' . (int)$b['id_siswa'] . '" class="rounded border-gray-300"> ' . e($b['nama_siswa']) . ' <span class="text-xs text-gray-400">' . e($b['nis']) . '</span></label>';
            }
            echo '</div><label class="mt-2 flex items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="abaikan_kapasitas" value="1" class="rounded border-gray-300"> Abaikan batas kapasitas kelas</label><div class="mt-3">' . ui_submit('Tempatkan ke kelas ini', 'primary', 'fa-user-plus') . '</div>';
            ui_form_close();
        } else {
            echo '<p class="text-sm text-gray-500">Semua siswa aktif sudah memiliki kelas pada tahun ajaran ini.</p>';
        }
        ui_card_close();
    }
    ui_end();
    exit;
}

// ---------------------- daftar kelas ----------------------
$edit = $admin && isset($_GET['edit']) ? db_one('SELECT * FROM kelas WHERE id_kelas = ?', [(int)$_GET['edit']]) : null;
$rows = db_all('SELECT k.*, g.nama_guru AS wali, (SELECT COUNT(*) FROM siswa_kelas sk WHERE sk.id_kelas = k.id_kelas) AS jml FROM kelas k LEFT JOIN guru g ON g.id_guru = k.id_wali WHERE k.id_ta = ? ORDER BY k.tingkat, k.nama_kelas', [$idTa]);
ui_begin('Kelas / Rombongan Belajar', 'Rombel per tahun ajaran, wali kelas, dan penempatan siswa.');
echo '<form method="get" class="mb-4 flex items-end gap-2 no-print">';
ui_field('ta', 'Tahun ajaran', $idTa, ['type' => 'select', 'required' => true, 'options' => opsi_ta()]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';
ui_card_open();
ui_table_open(['Kelas', 'Tingkat', 'Wali kelas', 'Ruang', ['t' => 'Siswa', 'right' => true], '']);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2 font-medium"><a class="text-green-700 hover:underline" href="' . $self . '?id=' . (int)$r['id_kelas'] . '">' . e($r['nama_kelas']) . '</a></td><td class="px-3 py-2">' . (int)$r['tingkat'] . '</td><td class="px-3 py-2">' . e($r['wali'] ?? '—') . '</td><td class="px-3 py-2">' . e($r['ruang']) . '</td>'
        . '<td class="px-3 py-2 text-right ' . ($r['jml'] > $r['kapasitas'] ? 'text-red-600 font-semibold' : '') . '">' . (int)$r['jml'] . ' / ' . (int)$r['kapasitas'] . '</td><td class="px-3 py-2 text-right whitespace-nowrap">'
        . ($admin ? '<a class="text-sm text-green-700 hover:underline mr-3" href="' . $self . '?ta=' . $idTa . '&edit=' . (int)$r['id_kelas'] . '">Ubah</a>' . ui_post_button($self . '?ta=' . $idTa, ['op' => 'hapus_kelas', 'id_kelas' => $r['id_kelas']], 'Hapus', 'danger', 'Hapus kelas ini?') : '') . '</td></tr>';
}
ui_table_close(6, !$rows, 'Belum ada kelas pada tahun ajaran ini.');
ui_card_close();
if ($admin) {
    $guruOpts = opsi_guru_aktif();
    ui_card_open($edit ? 'Ubah Kelas' : 'Tambah Kelas');
    ui_form_open($self . '?ta=' . $idTa);
    echo '<input type="hidden" name="op" value="simpan_kelas"><input type="hidden" name="id_kelas" value="' . (int)($edit['id_kelas'] ?? 0) . '"><input type="hidden" name="ta" value="' . (int)($edit['id_ta'] ?? $idTa) . '"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
    ui_field('tingkat', 'Tingkat (1–6)', $edit['tingkat'] ?? '', ['type' => 'number', 'min' => 1, 'max' => 6, 'required' => true]);
    ui_field('nama_kelas', 'Nama kelas', $edit['nama_kelas'] ?? '', ['required' => true, 'placeholder' => 'mis. 3A', 'maxlength' => 20]);
    ui_field('id_wali', 'Wali kelas', $edit['id_wali'] ?? '', ['type' => 'select', 'options' => $guruOpts]);
    ui_field('ruang', 'Ruang', $edit['ruang'] ?? '');
    ui_field('kapasitas', 'Kapasitas', $edit['kapasitas'] ?? setting('kapasitas_kelas', 32), ['type' => 'number', 'min' => 1, 'max' => 100, 'required' => true]);
    echo '</div><div class="mt-4 flex gap-3">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . ($edit ? ui_btn('Batal', $self . '?ta=' . $idTa, 'secondary') : '') . '</div>';
    ui_form_close();
    ui_card_close();
}
ui_end();
