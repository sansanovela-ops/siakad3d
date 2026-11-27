<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin']);
$self = 'tahun_ajaran.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self);
    $op = $_POST['op'] ?? '';
    if ($op === 'buat') {
        $nama = post_str('nama', 20);
        $y = (int)substr($nama, 0, 4);
        if (!preg_match('#^\d{4}/\d{4}$#', $nama) || (int)substr($nama, 5, 4) !== $y + 1) {
            set_flash_message('error', 'Nama tahun ajaran harus berformat 2025/2026 (tahun berurutan).');
        } elseif (db_val('SELECT 1 FROM tahun_ajaran WHERE nama = ?', [$nama])) {
            set_flash_message('error', 'Tahun ajaran tersebut sudah ada.');
        } else {
            db_tx(function () use ($nama, $y) {
                db_exec('INSERT INTO tahun_ajaran (nama, tgl_mulai, tgl_selesai, aktif) VALUES (?,?,?,0)', [$nama, "$y-07-01", ($y + 1) . '-06-30']);
                $id = db_insert_id();
                db_exec("INSERT INTO semester (id_ta, nama, tgl_mulai, tgl_selesai) VALUES (?,'Ganjil',?,?),(?,'Genap',?,?)", [$id, "$y-07-01", "$y-12-31", $id, ($y + 1) . '-01-01', ($y + 1) . '-06-30']);
            });
            audit_log('buat_tahun_ajaran', 'tahun_ajaran', $nama);
            set_flash_message('success', "Tahun ajaran $nama dibuat beserta semester Ganjil & Genap. Aktifkan bila sudah dipakai.");
        }
    } elseif ($op === 'aktifkan_ta') {
        $id = (int)($_POST['id'] ?? 0);
        if (db_val('SELECT 1 FROM tahun_ajaran WHERE id_ta = ?', [$id])) {
            db_tx(function () use ($id) {
                db_exec('UPDATE tahun_ajaran SET aktif = (id_ta = ?)', [$id]);
                db_exec('UPDATE semester SET aktif = 0');
            });
            audit_log('aktifkan_ta', 'tahun_ajaran', $id);
            set_flash_message('success', 'Tahun ajaran diaktifkan. Pilih semester aktif di bawahnya.');
        }
    } elseif ($op === 'aktifkan_semester') {
        $id = (int)($_POST['id'] ?? 0);
        $s = db_one('SELECT id_ta FROM semester WHERE id_semester = ?', [$id]);
        if ($s) {
            db_tx(function () use ($id, $s) {
                db_exec('UPDATE tahun_ajaran SET aktif = (id_ta = ?)', [$s['id_ta']]);
                db_exec('UPDATE semester SET aktif = (id_semester = ?)', [$id]);
            });
            audit_log('aktifkan_semester', 'semester', $id);
            set_flash_message('success', 'Semester diaktifkan.');
        }
    } elseif ($op === 'tanggal') {
        $id = (int)($_POST['id'] ?? 0);
        $m = $_POST['tgl_mulai'] ?? '';
        $s = $_POST['tgl_selesai'] ?? '';
        if (valid_date($m) && valid_date($s) && $s > $m) {
            db_exec('UPDATE semester SET tgl_mulai = ?, tgl_selesai = ? WHERE id_semester = ?', [$m, $s, $id]);
            set_flash_message('success', 'Tanggal semester disimpan.');
        } else {
            set_flash_message('error', 'Tanggal tidak valid (selesai harus setelah mulai).');
        }
    } elseif ($op === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        if (db_val('SELECT COUNT(*) FROM kelas WHERE id_ta = ?', [$id]) > 0) {
            set_flash_message('error', 'Tahun ajaran sudah memiliki kelas; tidak dapat dihapus.');
        } else {
            db_exec('DELETE FROM tahun_ajaran WHERE id_ta = ? AND aktif = 0', [$id]);
            set_flash_message('success', 'Tahun ajaran dihapus.');
        }
    }
    header('Location: ' . $self);
    exit;
}

$tas = db_all('SELECT t.*, (SELECT COUNT(*) FROM kelas k WHERE k.id_ta = t.id_ta) AS jml_kelas FROM tahun_ajaran t ORDER BY t.nama DESC');
ui_begin('Tahun Ajaran & Semester', 'Satu tahun ajaran dan satu semester aktif menjadi acuan seluruh modul akademik dan JTM payroll.');
foreach ($tas as $t) {
    ui_card_open(($t['aktif'] ? '● ' : '') . 'Tahun Ajaran ' . $t['nama'] . ($t['aktif'] ? ' (AKTIF)' : ''));
    echo '<div class="mb-3 flex flex-wrap items-center gap-3 text-sm text-gray-600"><span>' . (int)$t['jml_kelas'] . ' rombel</span>';
    if (!$t['aktif']) {
        echo ui_post_button($self, ['op' => 'aktifkan_ta', 'id' => $t['id_ta']], 'Jadikan aktif', 'primary', 'Aktifkan tahun ajaran ini? Semester aktif akan direset.', 'fa-check');
        echo ui_post_button($self, ['op' => 'hapus', 'id' => $t['id_ta']], 'Hapus', 'danger', 'Hapus tahun ajaran ini?', 'fa-trash');
    }
    echo '</div>';
    ui_table_open(['Semester', 'Mulai', 'Selesai', 'Status', '']);
    foreach (db_all('SELECT * FROM semester WHERE id_ta = ? ORDER BY nama', [$t['id_ta']]) as $s) {
        echo '<tr><td class="px-3 py-2">' . e($s['nama']) . '</td><td colspan="2" class="px-3 py-2"><form method="post" action="' . $self . '" class="flex flex-wrap items-center gap-2">';
        csrf_input();
        echo '<input type="hidden" name="op" value="tanggal"><input type="hidden" name="id" value="' . (int)$s['id_semester'] . '"><input type="date" name="tgl_mulai" value="' . e($s['tgl_mulai']) . '" class="' . UI_INPUT_CLS . ' !py-1 !w-auto"> s/d <input type="date" name="tgl_selesai" value="' . e($s['tgl_selesai']) . '" class="' . UI_INPUT_CLS . ' !py-1 !w-auto"><button class="text-sm text-green-700 hover:underline">Simpan</button></form></td>'
            . '<td class="px-3 py-2">' . ($s['aktif'] ? ui_badge('Aktif', 'green') : '') . '</td><td class="px-3 py-2 text-right">' . ($s['aktif'] ? '' : ui_post_button($self, ['op' => 'aktifkan_semester', 'id' => $s['id_semester']], 'Jadikan aktif', 'primary')) . '</td></tr>';
    }
    ui_table_close(5);
    ui_card_close();
}
if (!$tas) {
    echo '<div class="mb-4 rounded-lg bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800">Belum ada tahun ajaran. Buat yang pertama di bawah, lalu aktifkan.</div>';
}
ui_card_open('Tambah Tahun Ajaran');
ui_form_open($self, 'class="flex flex-wrap items-end gap-3"');
echo '<input type="hidden" name="op" value="buat">';
ui_field('nama', 'Tahun ajaran', (date('n') >= 7 ? date('Y') . '/' . (date('Y') + 1) : (date('Y') - 1) . '/' . date('Y')), ['required' => true, 'pattern' => '\d{4}/\d{4}', 'placeholder' => '2025/2026']);
echo ui_submit('Buat', 'primary', 'fa-plus');
ui_form_close();
echo '<p class="mt-2 text-xs text-gray-500">Semester Ganjil (Jul–Des) dan Genap (Jan–Jun) dibuat otomatis; sesuaikan tanggal sesuai kalender sekolah.</p>';
ui_card_close();
ui_end();
