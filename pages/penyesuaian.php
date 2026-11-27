<?php
require_once __DIR__ . '/../includes/ui.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$self = 'penyesuaian.php';
$bln = str_pad((string)clamp_int($_REQUEST['bulan'] ?? date('n'), 1, 12, (int)date('n')), 2, '0', STR_PAD_LEFT);
$thn = clamp_int($_REQUEST['tahun'] ?? date('Y'), 2000, 2100, (int)date('Y'));
$qs = '?bulan=' . $bln . '&tahun=' . $thn;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        set_flash_message('error', 'Anda hanya memiliki akses lihat.');
        header('Location: ' . $self . $qs);
        exit;
    }
    guard_post($self . $qs);
    $op = $_POST['op'] ?? '';
    $idg = post_str('id_guru', 15);
    if ($op === 'tambah') {
        $nom = parse_num($_POST['nominal'] ?? 0);
        $jenis = ($_POST['jenis'] ?? '') === 'Potongan' ? 'Potongan' : 'Pendapatan';
        if (!db_val('SELECT 1 FROM guru WHERE id_guru = ?', [$idg]) || post_str('nama', 100) === '' || $nom <= 0) {
            set_flash_message('error', 'Guru, nama penyesuaian, dan nominal (> 0) wajib diisi.');
        } elseif (rekap_terkunci($idg, $bln, $thn)) {
            set_flash_message('error', 'Gaji guru ini pada periode tersebut sudah disetujui. Buka kembali (reopen) bila perlu menambah penyesuaian.');
        } else {
            db_exec('INSERT INTO penyesuaian_gaji (id_guru, bulan, tahun, jenis, nama, nominal, catatan, dibuat_oleh) VALUES (?,?,?,?,?,?,?,?)', [$idg, $bln, $thn, $jenis, post_str('nama', 100), $nom, post_str('catatan', 200) ?: null, current_user_id()]);
            audit_log('tambah_penyesuaian', 'penyesuaian_gaji', $idg, "$jenis " . post_str('nama', 100) . " $nom");
            set_flash_message('success', 'Penyesuaian ditambahkan. Simpan ulang draft gaji agar terhitung.');
        }
    } elseif ($op === 'hapus') {
        $r = db_one('SELECT id_guru FROM penyesuaian_gaji WHERE id = ?', [(int)($_POST['rid'] ?? 0)]);
        if ($r && rekap_terkunci($r['id_guru'], $bln, $thn)) {
            set_flash_message('error', 'Gaji periode ini sudah disetujui; buka kembali dulu.');
        } else {
            db_exec('DELETE FROM penyesuaian_gaji WHERE id = ? AND bulan = ? AND tahun = ?', [(int)($_POST['rid'] ?? 0), $bln, $thn]);
            audit_log('hapus_penyesuaian', 'penyesuaian_gaji', (string)($_POST['rid'] ?? ''));
            set_flash_message('success', 'Penyesuaian dihapus.');
        }
    }
    header('Location: ' . $self . $qs);
    exit;
}

$rows = db_all('SELECT a.*, g.nama_guru FROM penyesuaian_gaji a JOIN guru g ON g.id_guru = a.id_guru WHERE a.bulan = ? AND a.tahun = ? ORDER BY g.nama_guru, a.id', [$bln, $thn]);
ui_begin('Penyesuaian Gaji', 'Bonus, lembur, koreksi, kasbon, atau potongan sekali-pakai untuk satu periode.');
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('bulan', 'Bulan', $bln, ['type' => 'select', 'required' => true, 'options' => opsi_bulan()]);
ui_field('tahun', 'Tahun', $thn, ['type' => 'select', 'required' => true, 'options' => opsi_tahun()]);
echo ui_submit('Tampilkan', 'secondary') . '</form>';
ui_card_open();
ui_table_open(['Guru', 'Jenis', 'Nama', ['t' => 'Nominal', 'right' => true], 'Catatan', '']);
foreach ($rows as $r) {
    echo '<tr><td class="px-3 py-2">' . e($r['nama_guru']) . '</td><td class="px-3 py-2">' . ui_badge($r['jenis'], $r['jenis'] === 'Potongan' ? 'red' : 'green') . '</td><td class="px-3 py-2">' . e($r['nama']) . '</td><td class="px-3 py-2 text-right">' . e(rupiah($r['nominal'])) . '</td><td class="px-3 py-2">' . e($r['catatan']) . '</td>'
        . '<td class="px-3 py-2 text-right">' . ($admin ? ui_post_button($self . $qs, ['op' => 'hapus', 'rid' => $r['id']], 'Hapus', 'danger', 'Hapus penyesuaian ini?', 'fa-trash') : '') . '</td></tr>';
}
ui_table_close(6, !$rows, 'Belum ada penyesuaian pada periode ini.');
ui_card_close();
if ($admin) {
    ui_card_open('Tambah Penyesuaian');
    ui_form_open($self . $qs);
    echo '<input type="hidden" name="op" value="tambah"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">';
    ui_field('id_guru', 'Guru', '', ['type' => 'select', 'required' => true, 'options' => opsi_guru_aktif()]);
    ui_field('jenis', 'Jenis', 'Pendapatan', ['type' => 'select', 'required' => true, 'options' => ['Pendapatan' => 'Pendapatan (menambah)', 'Potongan' => 'Potongan (mengurangi)']]);
    ui_field('nama', 'Nama', '', ['required' => true, 'placeholder' => 'mis. Bonus Panitia PPDB, Kasbon']);
    ui_field('nominal', 'Nominal (Rp)', '', ['type' => 'number', 'min' => 1, 'step' => 'any', 'required' => true]);
    ui_field('catatan', 'Catatan', '');
    echo '</div><div class="mt-4">' . ui_submit('Tambah', 'primary', 'fa-plus') . '</div>';
    ui_form_close();
    ui_card_close();
}
ui_end();
