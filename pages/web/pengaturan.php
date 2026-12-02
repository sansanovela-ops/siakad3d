<?php
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/web.php';
requireRole(['admin']);
$self = 'pengaturan.php';

/** Simpan gambar tunggal pengaturan (hero / foto kepala sekolah); hapus yang lama. */
function web_set_gambar(string $kunci, string $field, string $hapusField): void
{
    $g = web_gambar_simpan($field);
    if (is_string($g) && $g[0] === '!') {
        throw new RuntimeException(substr($g, 1));
    }
    $lama = (string)setting($kunci, '');
    if ($g !== null) {
        setting_set($kunci, $g, 'web');
        web_hapus_file($lama);
    } elseif (!empty($_POST[$hapusField])) {
        setting_set($kunci, '', 'web');
        web_hapus_file($lama);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $op = (string)($_POST['op'] ?? '');
    try {
        if ($op === 'identitas') {
            // Validasi dulu seluruhnya, baru simpan (agar tidak tersimpan separuh bila ada galat).
            $v = [];
            foreach (['npsn' => 20, 'alamat_sekolah' => 250, 'telepon_sekolah' => 40, 'email_sekolah' => 100, 'nama_kepsek' => 100] as $k => $max) {
                $v[$k] = [post_str($k, $max), 'sekolah'];
            }
            foreach (['web_status' => 40, 'web_akreditasi' => 40, 'web_tahun_berdiri' => 10, 'web_kurikulum' => 60, 'web_jam' => 120, 'web_tagline' => 200, 'web_nama_yayasan' => 100, 'web_url_yayasan' => 200] as $k => $max) {
                $v[$k] = [post_str($k, $max), 'web'];
            }
            $v['web_wa'] = [preg_replace('/[^0-9+]/', '', post_str('web_wa', 20)), 'web'];
            if ($v['email_sekolah'][0] !== '' && !filter_var($v['email_sekolah'][0], FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Format email tidak valid.');
            }
            if ($v['web_url_yayasan'][0] !== '' && web_url_aman($v['web_url_yayasan'][0]) === '') {
                throw new RuntimeException('Link website yayasan harus diawali http:// atau https://.');
            }
            foreach ($v as $k => [$nilai, $grup]) {
                setting_set($k, $nilai, $grup);
            }
            set_flash_message('success', 'Identitas & kontak disimpan.');
        } elseif ($op === 'profil') {
            foreach (['web_sambutan' => 4000, 'web_sejarah' => 8000, 'web_visi' => 600, 'web_misi' => 2500, 'web_tujuan' => 2000, 'web_nilai' => 2000, 'web_keunggulan' => 2000, 'web_struktur' => 1500] as $k => $max) {
                setting_set($k, trim(mb_substr(str_replace("\r", '', (string)($_POST[$k] ?? '')), 0, $max)), 'web');
            }
            set_flash_message('success', 'Konten profil disimpan.');
        } elseif ($op === 'tampilan') {
            setting_set('web_halaman_depan', !empty($_POST['web_halaman_depan']) ? '1' : '0', 'web');
            setting_set('web_guru_direktori', !empty($_POST['web_guru_direktori']) ? '1' : '0', 'web');
            web_set_gambar('web_hero_gambar', 'hero', 'hapus_hero');
            web_set_gambar('web_kepsek_foto', 'kepsek_foto', 'hapus_kepsek');
            set_flash_message('success', 'Pengaturan tampilan disimpan.');
        } elseif ($op === 'sosial') {
            $v = [];
            foreach (['web_fb', 'web_ig', 'web_yt', 'web_tiktok'] as $k) {
                $v[$k] = post_str($k, 200);
                if ($v[$k] !== '' && web_url_aman($v[$k]) === '') {
                    throw new RuntimeException('Link media sosial harus diawali http:// atau https://.');
                }
            }
            $m = trim((string)($_POST['web_maps'] ?? ''));
            if (preg_match('/src="([^"]+)"/i', $m, $mm)) {
                $m = html_entity_decode($mm[1]);
            }
            if ($m !== '' && !str_starts_with($m, 'https://www.google.com/maps/embed?')) {
                throw new RuntimeException('Kode peta harus dari Google Maps › Bagikan › Sematkan peta (alamat diawali https://www.google.com/maps/embed?).');
            }
            $v['web_maps'] = mb_substr($m, 0, 1000);
            foreach ($v as $k => $nilai) {
                setting_set($k, $nilai, 'web');
            }
            set_flash_message('success', 'Media sosial & peta disimpan.');
        }
        audit_log('web_pengaturan', 'pengaturan', '', $op);
    } catch (Throwable $e) {
        set_flash_message('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menyimpan: ' . $e->getMessage());
    }
    header('Location: ' . $self);
    exit;
}

$S = fn($k) => web_s($k);
ui_begin('Pengaturan Website', 'Identitas, profil, tampilan, dan kontak website sekolah', ui_btn('Lihat Website', web_url(), 'secondary', 'fa-arrow-up-right-from-square'));
echo '<p class="mb-5 text-sm text-gray-600">Nama sekolah dan logo diatur di <a class="font-bold text-green-700 underline" href="' . e(BASE_PATH . '/pages/pengaturan.php') . '">Sistem › Pengaturan</a>. Jumlah murid dan guru terbaca otomatis dari SIAKAD.</p>';

ui_card_open('Identitas & kontak');
ui_form_open($self);
echo '<input type="hidden" name="op" value="identitas"><div class="grid gap-4 md:grid-cols-2">';
ui_field('web_tagline', 'Tagline (di beranda)', $S('web_tagline'), ['maxlength' => 200, 'col' => 'md:col-span-2']);
ui_field('nama_kepsek', 'Nama kepala sekolah', setting('nama_kepsek', ''));
ui_field('npsn', 'NPSN', setting('npsn', ''), ['maxlength' => 20]);
ui_field('web_status', 'Status sekolah', $S('web_status'), ['placeholder' => 'Swasta / Negeri']);
ui_field('web_akreditasi', 'Akreditasi', $S('web_akreditasi'), ['placeholder' => 'Mis. A']);
ui_field('web_tahun_berdiri', 'Tahun berdiri', $S('web_tahun_berdiri'), ['maxlength' => 10]);
ui_field('web_kurikulum', 'Kurikulum', $S('web_kurikulum'));
ui_field('alamat_sekolah', 'Alamat lengkap', setting('alamat_sekolah', ''), ['col' => 'md:col-span-2']);
ui_field('telepon_sekolah', 'Telepon', setting('telepon_sekolah', ''));
ui_field('email_sekolah', 'Email', setting('email_sekolah', ''), ['type' => 'email']);
ui_field('web_wa', 'WhatsApp sekolah', $S('web_wa'), ['placeholder' => '08xxxxxxxxxx', 'help' => 'Dipakai untuk tombol chat WhatsApp di website.']);
ui_field('web_jam', 'Jam layanan', $S('web_jam'));
ui_field('web_nama_yayasan', 'Nama yayasan', $S('web_nama_yayasan'));
ui_field('web_url_yayasan', 'Link website yayasan', $S('web_url_yayasan'), ['placeholder' => 'https://yayasandarussalam.com/']);
echo '</div><div class="mt-4">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>';
ui_form_close();
ui_card_close();

ui_card_open('Profil sekolah');
ui_form_open($self);
echo '<input type="hidden" name="op" value="profil"><div class="grid gap-4">';
ui_field('web_sambutan', 'Sambutan kepala sekolah', $S('web_sambutan'), ['type' => 'textarea', 'rows' => 8, 'help' => 'Pisahkan paragraf dengan satu baris kosong.']);
ui_field('web_sejarah', 'Sejarah singkat', $S('web_sejarah'), ['type' => 'textarea', 'rows' => 8, 'help' => 'Paragraf dipisah baris kosong. "## " untuk subjudul, "- " untuk daftar poin.']);
ui_field('web_visi', 'Visi', $S('web_visi'), ['type' => 'textarea', 'rows' => 3]);
ui_field('web_misi', 'Misi', $S('web_misi'), ['type' => 'textarea', 'rows' => 6, 'help' => 'Satu baris satu poin misi.']);
ui_field('web_tujuan', 'Tujuan', $S('web_tujuan'), ['type' => 'textarea', 'rows' => 4, 'help' => 'Satu baris satu poin.']);
ui_field('web_nilai', 'Nilai-nilai sekolah', $S('web_nilai'), ['type' => 'textarea', 'rows' => 5, 'help' => 'Satu baris satu nilai, format: Judul|Penjelasan']);
ui_field('web_keunggulan', 'Keunggulan sekolah (beranda)', $S('web_keunggulan'), ['type' => 'textarea', 'rows' => 5, 'help' => 'Satu baris satu keunggulan, format: Judul|Penjelasan (disarankan 4 baris).']);
ui_field('web_struktur', 'Struktur organisasi', $S('web_struktur'), ['type' => 'textarea', 'rows' => 6, 'help' => 'Satu baris satu orang, format: Jabatan|Nama. Contoh: Kepala Sekolah|Ahmad Fauzi, S.Pd.']);
echo '</div><div class="mt-4">' . ui_submit('Simpan profil', 'primary', 'fa-floppy-disk') . '</div>';
ui_form_close();
ui_card_close();

ui_card_open('Tampilan');
ui_form_open($self, '', 'multipart/form-data');
echo '<input type="hidden" name="op" value="tampilan"><div class="grid gap-4 md:grid-cols-2">';
ui_field('web_halaman_depan', 'Jadikan website sebagai halaman depan (pengunjung yang belum login melihat website, bukan halaman login)', $S('web_halaman_depan'), ['type' => 'checkbox', 'col' => 'md:col-span-2']);
ui_field('web_guru_direktori', 'Tampilkan direktori guru (nama, jabatan, mata pelajaran) di halaman Guru & Staf', $S('web_guru_direktori'), ['type' => 'checkbox', 'col' => 'md:col-span-2']);
foreach ([['hero', 'web_hero_gambar', 'Gambar latar beranda (opsional, lanskap)', 'hapus_hero'], ['kepsek_foto', 'web_kepsek_foto', 'Foto kepala sekolah (potret)', 'hapus_kepsek']] as [$f, $k, $lb, $hp]) {
    $u = web_media((string)setting($k, ''));
    echo '<div><label class="block text-sm font-medium text-gray-900">' . e($lb) . '</label>';
    if ($u) {
        echo '<div class="mt-2 flex items-center gap-3"><img src="' . e($u) . '" alt="" class="h-16 w-24 rounded-xl object-cover"><label class="inline-flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="' . e($hp) . '" value="1" class="rounded border-gray-300 text-green-600"> hapus</label></div>';
    }
    echo '<input type="file" name="' . e($f) . '" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm text-gray-700 file:mr-3 file:rounded-full file:border-0 file:bg-green-600 file:px-4 file:py-2 file:text-sm file:font-bold file:text-white"><p class="mt-1 text-xs text-gray-500">JPG/PNG/WebP, maks 4 MB.</p></div>';
}
echo '</div><div class="mt-4">' . ui_submit('Simpan tampilan', 'primary', 'fa-floppy-disk') . '</div>';
ui_form_close();
ui_card_close();

ui_card_open('Media sosial & peta');
ui_form_open($self);
echo '<input type="hidden" name="op" value="sosial"><div class="grid gap-4 md:grid-cols-2">';
ui_field('web_fb', 'Facebook', $S('web_fb'), ['placeholder' => 'https://facebook.com/…']);
ui_field('web_ig', 'Instagram', $S('web_ig'), ['placeholder' => 'https://instagram.com/…']);
ui_field('web_yt', 'YouTube', $S('web_yt'), ['placeholder' => 'https://youtube.com/…']);
ui_field('web_tiktok', 'TikTok', $S('web_tiktok'), ['placeholder' => 'https://tiktok.com/@…']);
ui_field('web_maps', 'Peta Google Maps (kode sematkan)', $S('web_maps'), ['type' => 'textarea', 'rows' => 3, 'col' => 'md:col-span-2', 'help' => 'Di Google Maps: Bagikan › Sematkan peta › salin HTML (atau alamat src-nya) lalu tempel di sini.']);
echo '</div><div class="mt-4">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . '</div>';
ui_form_close();
ui_card_close();
ui_end();
