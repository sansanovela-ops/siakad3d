<?php
require_once __DIR__ . '/../../includes/ppdb.php';
require_once __DIR__ . '/../../includes/ui.php';
requireRole(['admin']);
$self = 'pengaturan.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $op = (string)($_POST['op'] ?? '');
    try {
        if ($op === 'umum') {
            $teks = ['ppdb_tahun_ajaran' => 20, 'ppdb_prefix' => 10, 'ppdb_judul' => 120, 'ppdb_tagline' => 250, 'ppdb_deskripsi' => 600, 'ppdb_wa' => 20, 'ppdb_email' => 100, 'ppdb_biaya_info' => 500];
            foreach ($teks as $k => $max) {
                $v = post_str($k, $max);
                if ($k === 'ppdb_prefix') {
                    $v = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $v)) ?: 'PPDB';
                }
                if ($k === 'ppdb_email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException('Format email tidak valid.');
                }
                setting_set($k, $v, 'ppdb');
            }
            setting_set('ppdb_buka', !empty($_POST['ppdb_buka']) ? '1' : '0', 'ppdb');
            setting_set('ppdb_pengumuman', !empty($_POST['ppdb_pengumuman']) ? '1' : '0', 'ppdb');
            set_flash_message('success', 'Pengaturan umum PPDB disimpan.');
        } elseif ($op === 'teks') {
            foreach (['ppdb_syarat' => 3000, 'ppdb_alur' => 1500, 'ppdb_jalur' => 500, 'ppdb_faq' => 4000] as $k => $max) {
                $v = trim(preg_replace('/\R+/', "\n", mb_substr((string)($_POST[$k] ?? ''), 0, $max)));
                if ($k === 'ppdb_jalur' && $v === '') {
                    throw new RuntimeException('Minimal satu jalur pendaftaran harus ada.');
                }
                setting_set($k, $v, 'ppdb');
            }
            set_flash_message('success', 'Konten landing page disimpan.');
        } elseif ($op === 'gelombang') {
            $gid = (int)($_POST['gid'] ?? 0);
            $nama = post_str('nama', 60);
            $buka = (string)($_POST['tgl_buka'] ?? '');
            $tutup = (string)($_POST['tgl_tutup'] ?? '');
            $tes = valid_date($_POST['tgl_tes'] ?? '') ? $_POST['tgl_tes'] : null;
            $umum = valid_date($_POST['tgl_pengumuman'] ?? '') ? $_POST['tgl_pengumuman'] : null;
            if ($nama === '' || !valid_date($buka) || !valid_date($tutup) || $tutup < $buka) {
                throw new RuntimeException('Nama, tanggal buka, dan tanggal tutup wajib diisi (tutup tidak boleh sebelum buka).');
            }
            $par = [$nama, $buka, $tutup, $tes, $umum, max(0, (int)($_POST['kuota'] ?? 0)), max(0, parse_num($_POST['biaya'] ?? 0)), !empty($_POST['aktif']) ? 1 : 0];
            if ($gid) {
                db_exec('UPDATE ppdb_gelombang SET nama=?, tgl_buka=?, tgl_tutup=?, tgl_tes=?, tgl_pengumuman=?, kuota=?, biaya=?, aktif=? WHERE id=?', [...$par, $gid]);
            } else {
                db_exec('INSERT INTO ppdb_gelombang (nama, tgl_buka, tgl_tutup, tgl_tes, tgl_pengumuman, kuota, biaya, aktif) VALUES (?,?,?,?,?,?,?,?)', $par);
            }
            set_flash_message('success', 'Gelombang disimpan.');
        } elseif ($op === 'gelombang_hapus') {
            $gid = (int)($_POST['gid'] ?? 0);
            if ((int)db_val('SELECT COUNT(*) FROM ppdb_pendaftar WHERE id_gelombang = ?', [$gid]) > 0) {
                throw new RuntimeException('Gelombang sudah dipakai pendaftar. Nonaktifkan saja, jangan dihapus.');
            }
            db_exec('DELETE FROM ppdb_gelombang WHERE id = ?', [$gid]);
            set_flash_message('success', 'Gelombang dihapus.');
        } elseif ($op === 'program') {
            $pid = (int)($_POST['pid'] ?? 0);
            $nama = post_str('nama', 80);
            if ($nama === '') {
                throw new RuntimeException('Nama program wajib diisi.');
            }
            $par = [$nama, post_str('keterangan', 300) ?: null, max(0, (int)($_POST['kuota'] ?? 0)), (int)($_POST['urutan'] ?? 0), !empty($_POST['aktif']) ? 1 : 0];
            if ($pid) {
                db_exec('UPDATE ppdb_program SET nama=?, keterangan=?, kuota=?, urutan=?, aktif=? WHERE id=?', [...$par, $pid]);
            } else {
                db_exec('INSERT INTO ppdb_program (nama, keterangan, kuota, urutan, aktif) VALUES (?,?,?,?,?)', $par);
            }
            set_flash_message('success', 'Program disimpan.');
        } elseif ($op === 'program_hapus') {
            $pid = (int)($_POST['pid'] ?? 0);
            if ((int)db_val('SELECT COUNT(*) FROM ppdb_pendaftar WHERE id_program = ?', [$pid]) > 0) {
                throw new RuntimeException('Program sudah dipakai pendaftar. Nonaktifkan saja, jangan dihapus.');
            }
            db_exec('DELETE FROM ppdb_program WHERE id = ?', [$pid]);
            set_flash_message('success', 'Program dihapus.');
        }
        audit_log('ppdb_pengaturan', 'ppdb', '', $op);
    } catch (Throwable $e) {
        set_flash_message('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menyimpan: ' . $e->getMessage());
    }
    header('Location: ' . $self);
    exit;
}

$gel = db_all('SELECT * FROM ppdb_gelombang ORDER BY tgl_buka');
$prog = db_all('SELECT * FROM ppdb_program ORDER BY urutan, nama');
$S = fn($k, $d = '') => setting($k, $d);
ui_begin('Pengaturan PPDB', 'Gelombang, program, dan isi landing page', ui_btn('Lihat Landing Page', BASE_PATH . '/ppdb/', 'secondary', 'fa-arrow-up-right-from-square'));

ui_card_open('Pengaturan umum');
ui_form_open($self); echo '<input type="hidden" name="op" value="umum"><div class="grid gap-4 md:grid-cols-2">';
ui_field('ppdb_buka', 'Pendaftaran dibuka (saklar utama)', $S('ppdb_buka', '1'), ['type' => 'checkbox']);
ui_field('ppdb_pengumuman', 'Umumkan hasil seleksi ke pendaftar', $S('ppdb_pengumuman', '0'), ['type' => 'checkbox']);
ui_field('ppdb_tahun_ajaran', 'Tahun ajaran PPDB', $S('ppdb_tahun_ajaran'), ['maxlength' => 20, 'help' => 'Mis. 2027/2028. Dipakai pada nomor pendaftaran dan saran NIS.']);
ui_field('ppdb_prefix', 'Awalan nomor pendaftaran', $S('ppdb_prefix', 'PPDB'), ['maxlength' => 10]);
ui_field('ppdb_judul', 'Judul halaman utama', $S('ppdb_judul'), ['col' => 'md:col-span-2']);
ui_field('ppdb_tagline', 'Tagline', $S('ppdb_tagline'), ['col' => 'md:col-span-2']);
ui_field('ppdb_deskripsi', 'Deskripsi singkat', $S('ppdb_deskripsi'), ['type' => 'textarea', 'col' => 'md:col-span-2']);
ui_field('ppdb_biaya_info', 'Info biaya', $S('ppdb_biaya_info'), ['type' => 'textarea', 'col' => 'md:col-span-2']);
ui_field('ppdb_wa', 'WhatsApp panitia', $S('ppdb_wa'), ['placeholder' => '08xxxxxxxxxx']);
ui_field('ppdb_email', 'Email panitia', $S('ppdb_email'), ['type' => 'email']);
echo '</div><div class="mt-4">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>'; ui_form_close(); ui_card_close();

ui_card_open('Gelombang pendaftaran');
ui_table_open(['Nama', 'Buka', 'Tutup', 'Tes', 'Pengumuman', 'Biaya', 'Aktif', '']);
foreach ($gel as $r) {
    echo '<tr><td class="px-3 py-2 font-semibold">' . e($r['nama']) . '</td><td class="px-3 py-2">' . e(tgl_indo($r['tgl_buka'])) . '</td><td class="px-3 py-2">' . e(tgl_indo($r['tgl_tutup'])) . '</td><td class="px-3 py-2">' . ($r['tgl_tes'] ? e(tgl_indo($r['tgl_tes'])) : '-') . '</td><td class="px-3 py-2">' . ($r['tgl_pengumuman'] ? e(tgl_indo($r['tgl_pengumuman'])) : '-') . '</td><td class="px-3 py-2">' . e(ppdb_rp($r['biaya'])) . '</td><td class="px-3 py-2">' . ($r['aktif'] ? ui_badge('Aktif', 'green') : ui_badge('Nonaktif', 'gray')) . '</td><td class="px-3 py-2 text-right"><a class="font-semibold text-green-700 hover:underline" href="?edit_g=' . (int)$r['id'] . '#form-g">Ubah</a> ' . ui_post_button($self, ['op' => 'gelombang_hapus', 'gid' => $r['id']], 'Hapus', 'danger', 'Hapus gelombang ini?') . '</td></tr>';
}
ui_table_close(8, !$gel);
$eg = null;
foreach ($gel as $r) {
    if ((int)($_GET['edit_g'] ?? 0) === (int)$r['id']) { $eg = $r; }
}
echo '<div id="form-g" class="mt-6 border-t border-gray-100 pt-5"><h3 class="mb-3 font-bold">' . ($eg ? 'Ubah gelombang' : 'Tambah gelombang') . '</h3>';
ui_form_open($self); echo '<input type="hidden" name="op" value="gelombang"><input type="hidden" name="gid" value="' . (int)($eg['id'] ?? 0) . '"><div class="grid gap-4 md:grid-cols-4">';
ui_field('nama', 'Nama', $eg['nama'] ?? '', ['required' => true, 'maxlength' => 60]);
ui_field('tgl_buka', 'Tanggal buka', $eg['tgl_buka'] ?? '', ['type' => 'date', 'required' => true]);
ui_field('tgl_tutup', 'Tanggal tutup', $eg['tgl_tutup'] ?? '', ['type' => 'date', 'required' => true]);
ui_field('tgl_tes', 'Tanggal tes (opsional)', $eg['tgl_tes'] ?? '', ['type' => 'date']);
ui_field('tgl_pengumuman', 'Tanggal pengumuman', $eg['tgl_pengumuman'] ?? '', ['type' => 'date']);
ui_field('kuota', 'Kuota', $eg['kuota'] ?? 0, ['type' => 'number', 'min' => 0]);
ui_field('biaya', 'Biaya pendaftaran (Rp)', isset($eg['biaya']) ? (int)$eg['biaya'] : 0, ['type' => 'number', 'min' => 0]);
ui_field('aktif', 'Aktif', $eg ? (string)$eg['aktif'] : '1', ['type' => 'checkbox']);
echo '</div><div class="mt-4 flex gap-2">' . ui_submit($eg ? 'Simpan Perubahan' : 'Tambah', 'primary', 'fa-floppy-disk') . ($eg ? ui_btn('Batal', $self, 'secondary') : '') . '</div>'; ui_form_close(); echo '</div>';
ui_card_close();

ui_card_open('Program / kelas');
ui_table_open(['Urutan', 'Nama', 'Keterangan', 'Kuota', 'Aktif', '']);
foreach ($prog as $r) {
    echo '<tr><td class="px-3 py-2">' . (int)$r['urutan'] . '</td><td class="px-3 py-2 font-semibold">' . e($r['nama']) . '</td><td class="px-3 py-2 text-gray-600">' . e($r['keterangan']) . '</td><td class="px-3 py-2">' . (int)$r['kuota'] . '</td><td class="px-3 py-2">' . ($r['aktif'] ? ui_badge('Aktif', 'green') : ui_badge('Nonaktif', 'gray')) . '</td><td class="px-3 py-2 text-right"><a class="font-semibold text-green-700 hover:underline" href="?edit_p=' . (int)$r['id'] . '#form-p">Ubah</a> ' . ui_post_button($self, ['op' => 'program_hapus', 'pid' => $r['id']], 'Hapus', 'danger', 'Hapus program ini?') . '</td></tr>';
}
ui_table_close(6, !$prog);
$ep = null;
foreach ($prog as $r) {
    if ((int)($_GET['edit_p'] ?? 0) === (int)$r['id']) { $ep = $r; }
}
echo '<div id="form-p" class="mt-6 border-t border-gray-100 pt-5"><h3 class="mb-3 font-bold">' . ($ep ? 'Ubah program' : 'Tambah program') . '</h3>';
ui_form_open($self); echo '<input type="hidden" name="op" value="program"><input type="hidden" name="pid" value="' . (int)($ep['id'] ?? 0) . '"><div class="grid gap-4 md:grid-cols-4">';
ui_field('nama', 'Nama program', $ep['nama'] ?? '', ['required' => true, 'maxlength' => 80]);
ui_field('keterangan', 'Keterangan', $ep['keterangan'] ?? '', ['col' => 'md:col-span-2', 'maxlength' => 300]);
ui_field('kuota', 'Kuota', $ep['kuota'] ?? 0, ['type' => 'number', 'min' => 0]);
ui_field('urutan', 'Urutan', $ep['urutan'] ?? 0, ['type' => 'number']);
ui_field('aktif', 'Aktif', $ep ? (string)$ep['aktif'] : '1', ['type' => 'checkbox']);
echo '</div><div class="mt-4 flex gap-2">' . ui_submit($ep ? 'Simpan Perubahan' : 'Tambah', 'primary', 'fa-floppy-disk') . ($ep ? ui_btn('Batal', $self, 'secondary') : '') . '</div>'; ui_form_close(); echo '</div>';
ui_card_close();

ui_card_open('Konten landing page');
ui_form_open($self); echo '<input type="hidden" name="op" value="teks"><div class="grid gap-4 md:grid-cols-2">';
ui_field('ppdb_syarat', 'Persyaratan (satu per baris)', $S('ppdb_syarat'), ['type' => 'textarea', 'rows' => 7]);
ui_field('ppdb_alur', 'Alur pendaftaran (satu langkah per baris)', $S('ppdb_alur'), ['type' => 'textarea', 'rows' => 7]);
ui_field('ppdb_jalur', 'Jalur pendaftaran (satu per baris)', $S('ppdb_jalur'), ['type' => 'textarea', 'rows' => 5]);
ui_field('ppdb_faq', 'FAQ (satu per baris, format: Pertanyaan|Jawaban)', $S('ppdb_faq'), ['type' => 'textarea', 'rows' => 5]);
echo '</div><div class="mt-4">' . ui_submit('Simpan Konten', 'primary', 'fa-floppy-disk') . '</div>'; ui_form_close(); ui_card_close();
ui_end();
