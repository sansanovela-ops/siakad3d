<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/web.php';
requireRole(['admin']);

$jenis = (string)($_GET['jenis'] ?? $_POST['jenis'] ?? 'berita');
$jenis = isset(WEB_JENIS[$jenis]) ? $jenis : 'berita';
$cfg = WEB_JENIS[$jenis];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$r = $id ? db_one('SELECT * FROM web_item WHERE id = ? AND jenis = ?', [$id, $jenis]) : null;
if ($id && !$r) {
    set_flash_message('error', 'Data tidak ditemukan.');
    header('Location: konten.php?jenis=' . $jenis);
    exit;
}
$self = 'konten_edit.php?jenis=' . $jenis . ($r ? '&id=' . $id : '');
$perluTgl = ['berita', 'pengumuman', 'agenda', 'galeri'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $baruGambar = $baruBerkas = null;
    try {
        $judul = post_str('judul', 200);
        if ($judul === '') {
            throw new RuntimeException('Judul wajib diisi.');
        }
        $d = ['kategori' => null, 'ringkas' => null, 'isi' => null, 'tgl' => null, 'tgl2' => null, 'extra' => null, 'extra2' => null, 'jumlah' => 0, 'urutan' => 0];
        foreach ($cfg['f'] as $k => [$label, $tipe, $o]) {
            switch ($tipe) {
                case 'text':
                    $d[$k] = post_str($k, 160) ?: null;
                    break;
                case 'area':
                    $d[$k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, (int)($o['max'] ?? 400)) ?: null;
                    break;
                case 'isi':
                    $d[$k] = mb_substr(trim(str_replace("\r", '', (string)($_POST[$k] ?? ''))), 0, 30000) ?: null;
                    if ($d[$k] === null) {
                        throw new RuntimeException('Isi wajib diisi.');
                    }
                    break;
                case 'angka':
                    $d[$k] = max(0, min(999999, (int)($_POST[$k] ?? 0)));
                    break;
                case 'pilih':
                    $v = (string)($_POST[$k] ?? '');
                    $d[$k] = in_array($v, $o['opsi'], true) ? $v : null;
                    break;
                case 'tanggalwaktu':
                    $v = trim((string)($_POST[$k] ?? ''));
                    $t = $v !== '' ? strtotime(str_replace('T', ' ', $v)) : false;
                    $d[$k] = $t ? date('Y-m-d H:i:s', $t) : (in_array($jenis, $perluTgl, true) ? date('Y-m-d H:i:s') : null);
                    break;
                case 'tanggal':
                    $v = (string)($_POST[$k] ?? '');
                    $d[$k] = valid_date($v) ? $v : null;
                    break;
            }
        }
        if ($d['tgl'] === null && $jenis === 'unduhan') {
            $d['tgl'] = $r['tgl'] ?? date('Y-m-d H:i:s');
        }
        if ($jenis === 'agenda' && $d['tgl2'] && $d['tgl'] && $d['tgl2'] < substr($d['tgl'], 0, 10)) {
            throw new RuntimeException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }
        $gambar = $r['gambar'] ?? null;
        $berkas = $r['berkas'] ?? null;
        $asli = $r['berkas_asli'] ?? null;
        if (isset($cfg['f']['gambar'])) {
            $g = web_gambar_simpan('gambar');
            if (is_string($g) && $g[0] === '!') {
                throw new RuntimeException(substr($g, 1));
            }
            if ($g !== null) {
                $baruGambar = $g;
                $gambar = $g;
            } elseif (!empty($_POST['hapus_gambar'])) {
                $gambar = null;
            }
            if ($gambar === null && !empty($cfg['f']['gambar'][2]['wajib'])) {
                throw new RuntimeException('Foto wajib diunggah.');
            }
        }
        if (isset($cfg['f']['berkas'])) {
            $b = web_berkas_simpan('berkas');
            if (is_string($b)) {
                throw new RuntimeException($b);
            }
            if (is_array($b)) {
                $baruBerkas = $b['nama'];
                $berkas = $b['nama'];
                $asli = $b['asli'];
            } elseif (!empty($_POST['hapus_berkas'])) {
                $berkas = null;
                $asli = null;
            }
            if ($berkas === null && !empty($cfg['f']['berkas'][2]['wajib'])) {
                throw new RuntimeException('Berkas wajib diunggah.');
            }
        }
        $status = ($_POST['status'] ?? 'terbit') === 'draf' ? 'draf' : 'terbit';
        $slug = null;
        if (in_array($jenis, ['berita', 'pengumuman'], true)) {
            $slug = $r && $r['judul'] === $judul && $r['slug'] ? $r['slug'] : web_slug_unik($jenis, $judul, $id);
        }
        $par = [$judul, $slug, $d['kategori'], $d['ringkas'], $d['isi'], $gambar, $berkas, $asli, $d['tgl'], $d['tgl2'], $d['extra'], $d['extra2'], $d['jumlah'], $d['urutan'], $status];
        if ($r) {
            db_exec('UPDATE web_item SET judul=?, slug=?, kategori=?, ringkas=?, isi=?, gambar=?, berkas=?, berkas_asli=?, tgl=?, tgl2=?, extra=?, extra2=?, jumlah=?, urutan=?, status=? WHERE id=?', [...$par, $id]);
            if ($baruGambar) {
                web_hapus_file($r['gambar']);
            } elseif ($gambar === null) {
                web_hapus_file($r['gambar']);
            }
            if ($baruBerkas || $berkas === null) {
                web_hapus_file($r['berkas']);
            }
            $aksi = 'ubah';
        } else {
            db_exec('INSERT INTO web_item (judul, slug, kategori, ringkas, isi, gambar, berkas, berkas_asli, tgl, tgl2, extra, extra2, jumlah, urutan, status, jenis) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$par, $jenis]);
            $id = db_insert_id();
            $aksi = 'tambah';
        }
        audit_log('web_konten', 'web_item', $id, $aksi . ' ' . $jenis . ': ' . $judul);
        set_flash_message('success', $cfg['label'] . ' disimpan' . ($status === 'draf' ? ' sebagai draf (belum tampil di website).' : ' dan tayang di website.'));
        header('Location: konten.php?jenis=' . $jenis);
        exit;
    } catch (Throwable $e) {
        web_hapus_file($baruGambar);
        web_hapus_file($baruBerkas);
        set_flash_message('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menyimpan: ' . $e->getMessage());
        $r = array_merge($r ?: [], ['judul' => $_POST['judul'] ?? '', 'status' => $_POST['status'] ?? 'terbit'], array_intersect_key($_POST, $cfg['f']));
    }
}

$nilai = fn(string $k, $d = '') => $r[$k] ?? $d;
ui_begin(($r && $id ? 'Ubah ' : 'Tambah ') . $cfg['label'], 'Isi formulir lalu simpan', ui_btn('Kembali', 'konten.php?jenis=' . $jenis, 'secondary', 'fa-arrow-left'));
ui_card_open();
ui_form_open($self, '', 'multipart/form-data');
echo '<input type="hidden" name="jenis" value="' . e($jenis) . '"><input type="hidden" name="id" value="' . (int)$id . '"><div class="grid gap-4 md:grid-cols-2">';
ui_field('judul', $cfg['judul'], $nilai('judul'), ['required' => true, 'maxlength' => 200, 'col' => 'md:col-span-2']);
foreach ($cfg['f'] as $k => [$label, $tipe, $o]) {
    $v = $nilai($k, '');
    $wajib = !empty($o['wajib']);
    if ($tipe === 'text') {
        ui_field($k, $label, $v, ['maxlength' => 160, 'placeholder' => $o['ph'] ?? '']);
    } elseif ($tipe === 'pilih') {
        ui_field($k, $label, $v, ['type' => 'select', 'options' => array_combine($o['opsi'], $o['opsi'])]);
    } elseif ($tipe === 'area') {
        ui_field($k, $label, $v, ['type' => 'textarea', 'rows' => 3, 'maxlength' => $o['max'] ?? 400, 'col' => 'md:col-span-2', 'help' => $o['bantu'] ?? '']);
    } elseif ($tipe === 'isi') {
        ui_field($k, $label, $v, ['type' => 'textarea', 'rows' => 14, 'required' => true, 'col' => 'md:col-span-2', 'help' => 'Pisahkan paragraf dengan satu baris kosong. Awali baris dengan "## " untuk subjudul dan "- " untuk daftar poin.']);
    } elseif ($tipe === 'angka') {
        ui_field($k, $label, (int)$v, ['type' => 'number', 'min' => 0]);
    } elseif ($tipe === 'tanggalwaktu') {
        ui_field($k, $label, $v ? date('Y-m-d\TH:i', strtotime((string)$v)) : date('Y-m-d\TH:i'), ['type' => 'datetime-local', 'help' => $k === 'tgl' && in_array($jenis, ['berita', 'pengumuman'], true) ? 'Isi tanggal mendatang untuk menjadwalkan tayang.' : '']);
    } elseif ($tipe === 'tanggal') {
        ui_field($k, $label, $v, ['type' => 'date']);
    } elseif ($tipe === 'gambar') {
        $u = web_media($r['gambar'] ?? null);
        echo '<div class="md:col-span-2"><label class="block text-sm font-medium text-gray-900">' . e($label) . ($wajib && !$u ? ' <span class="text-red-500">*</span>' : '') . '</label>';
        if ($u) {
            echo '<div class="mt-2 flex items-center gap-4"><img src="' . e($u) . '" alt="" class="h-20 w-32 rounded-xl object-cover"><label class="inline-flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="hapus_gambar" value="1" class="rounded border-gray-300 text-green-600"> hapus gambar</label></div>';
        }
        echo '<input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm text-gray-700 file:mr-3 file:rounded-full file:border-0 file:bg-green-600 file:px-4 file:py-2 file:text-sm file:font-bold file:text-white"><p class="mt-1 text-xs text-gray-500">JPG/PNG/WebP, maksimal 4 MB' . ($u ? '. Pilih berkas baru untuk mengganti.' : '.') . '</p></div>';
    } elseif ($tipe === 'berkas') {
        $ada = !empty($r['berkas']);
        echo '<div class="md:col-span-2"><label class="block text-sm font-medium text-gray-900">' . e($label) . ($wajib && !$ada ? ' <span class="text-red-500">*</span>' : '') . '</label>';
        if ($ada) {
            echo '<div class="mt-2 text-sm text-gray-700"><i class="fa-solid fa-paperclip mr-1"></i>' . e($r['berkas_asli'] ?? $r['berkas']) . ' <label class="ml-3 inline-flex items-center gap-2"><input type="checkbox" name="hapus_berkas" value="1" class="rounded border-gray-300 text-green-600"> hapus berkas</label></div>';
        }
        echo '<input type="file" name="berkas" accept=".pdf,.docx,.xlsx,.pptx" class="mt-2 block w-full text-sm text-gray-700 file:mr-3 file:rounded-full file:border-0 file:bg-green-600 file:px-4 file:py-2 file:text-sm file:font-bold file:text-white"></div>';
    }
}
ui_field('status', 'Status', $nilai('status', 'terbit'), ['type' => 'select', 'required' => true, 'options' => ['terbit' => 'Tayang di website', 'draf' => 'Draf (disembunyikan)']]);
echo '</div><div class="mt-6 flex gap-2">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . ui_btn('Batal', 'konten.php?jenis=' . $jenis, 'secondary') . '</div>';
ui_form_close();
ui_card_close();
ui_end();
