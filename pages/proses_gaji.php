<?php
require_once __DIR__ . '/../includes/ui.php';
require_once __DIR__ . '/../includes/payroll.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');
$boleh = payroll_boleh_setujui();
$self = 'proses_gaji.php';
$bln = str_pad((string)clamp_int($_REQUEST['bulan'] ?? date('n'), 1, 12, (int)date('n')), 2, '0', STR_PAD_LEFT);
$thn = clamp_int($_REQUEST['tahun'] ?? date('Y'), 2000, 2100, (int)date('Y'));
$qs = '?bulan=' . $bln . '&tahun=' . $thn;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self . $qs);
    $op = $_POST['op'] ?? '';
    $pilih = array_values(array_filter(array_map('strval', (array)($_POST['pilih'] ?? []))));
    $semua = substr($op, -6) === '_semua'; // tombol "semua" memakai nilai op berakhiran _semua (tidak ada flag tersembunyi yang bisa tertinggal)
    $op = preg_replace('/_semua$/', '', $op);
    // checkbox membawa id_guru; ubah menjadi id_penggajian periode ini untuk aksi selain simpan_draft
    $idGaji = [];
    if ($pilih) {
        $ph = implode(',', array_fill(0, count($pilih), '?'));
        $idGaji = array_column(db_all("SELECT id_penggajian FROM penggajian WHERE bulan_penggajian = ? AND tahun_penggajian = ? AND id_guru IN ($ph)", [$bln, $thn, ...$pilih]), 'id_penggajian');
    }

    if ($op === 'simpan_draft' && $admin) {
        $gurus = payroll_daftar_guru($bln, $thn);
        $ok = ['baru' => 0, 'diperbarui' => 0, 'terkunci' => 0];
        $warnCnt = 0;
        foreach ($gurus as $g) {
            if (!$semua && !in_array($g['id_guru'], $pilih, true)) {
                continue;
            }
            $h = payroll_hitung_guru($g, $bln, $thn);
            $warnCnt += $h['peringatan'] ? 1 : 0;
            $ok[payroll_simpan_draft($h, $bln, $thn)]++;
        }
        audit_log('simpan_draft_gaji', 'penggajian', "$thn-$bln", json_encode($ok));
        set_flash_message($ok['baru'] + $ok['diperbarui'] ? 'success' : 'warning',
            "Draft gaji: {$ok['baru']} baru, {$ok['diperbarui']} diperbarui" . ($ok['terkunci'] ? ", {$ok['terkunci']} dilewati (sudah disetujui)" : '') . ($warnCnt ? ". $warnCnt guru memiliki peringatan; periksa sebelum menyetujui." : '.'));
    } elseif ($op === 'hapus_draft' && $admin) {
        $n = 0;
        foreach ($idGaji as $id) {
            $n += db_exec("DELETE FROM penggajian WHERE id_penggajian = ? AND status = 'Draft' AND bulan_penggajian = ? AND tahun_penggajian = ?", [$id, $bln, $thn]);
        }
        audit_log('hapus_draft_gaji', 'penggajian', "$thn-$bln", "$n draft");
        set_flash_message('success', "$n draft dihapus.");
    } elseif ($op === 'setujui' && $boleh) {
        if ($semua) {
            $idGaji = array_column(db_all("SELECT id_penggajian FROM penggajian WHERE status='Draft' AND bulan_penggajian=? AND tahun_penggajian=?", [$bln, $thn]), 'id_penggajian');
        }
        $neg = (int)db_val('SELECT COUNT(*) FROM penggajian WHERE gaji_bersih < 0 AND id_penggajian IN (' . implode(',', array_fill(0, max(1, count($idGaji)), '?')) . ')', $idGaji ?: ['-']);
        if ($neg > 0) {
            set_flash_message('error', "$neg slip bergaji bersih NEGATIF. Perbaiki dulu (penyesuaian/komponen) sebelum menyetujui.");
        } else {
            $n = payroll_setujui($idGaji);
            audit_log('setujui_gaji', 'penggajian', "$thn-$bln", "$n slip");
            set_flash_message($n ? 'success' : 'warning', $n ? "$n slip gaji disetujui dan nomor slip diterbitkan." : 'Tidak ada draft yang dipilih.');
        }
    } elseif ($op === 'bayar' && ($admin || has_role('kepala_sekolah'))) {
        $tgl = valid_date($_POST['tgl_bayar'] ?? '') ? $_POST['tgl_bayar'] : date('Y-m-d');
        if ($semua) {
            $idGaji = array_column(db_all("SELECT id_penggajian FROM penggajian WHERE status='Disetujui' AND bulan_penggajian=? AND tahun_penggajian=?", [$bln, $thn]), 'id_penggajian');
        }
        $n = payroll_bayar($idGaji, $tgl);
        audit_log('bayar_gaji', 'penggajian', "$thn-$bln", "$n slip, tgl $tgl");
        set_flash_message($n ? 'success' : 'warning', $n ? "$n slip ditandai sudah dibayar." : 'Tidak ada slip berstatus Disetujui yang dipilih.');
    } elseif ($op === 'reopen' && $boleh) {
        $n = payroll_reopen($idGaji);
        audit_log('reopen_gaji', 'penggajian', "$thn-$bln", "$n slip");
        set_flash_message($n ? 'success' : 'warning', $n ? "$n slip dikembalikan ke Draft. Slip yang sudah Dibayar tidak dapat dibuka kembali." : 'Tidak ada slip berstatus Disetujui yang dipilih.');
    } else {
        set_flash_message('error', 'Anda tidak berwenang melakukan aksi ini.');
    }
    header('Location: ' . $self . $qs);
    exit;
}

// ---- data tampilan ----
$saved = [];
foreach (db_all('SELECT p.*, g.nama_guru, g.nipm FROM penggajian p JOIN guru g ON g.id_guru = p.id_guru WHERE p.bulan_penggajian = ? AND p.tahun_penggajian = ?', [$bln, $thn]) as $r) {
    $saved[$r['id_guru']] = $r;
}
$rows = [];
$total = ['kotor' => 0, 'pot' => 0, 'bersih' => 0];
$cnt = ['Belum' => 0, 'Draft' => 0, 'Disetujui' => 0, 'Dibayar' => 0];
$pakai = [];
foreach (payroll_daftar_guru($bln, $thn) as $g) {
    $pakai[$g['id_guru']] = true;
    $s = $saved[$g['id_guru']] ?? null;
    if ($s && $s['status'] !== 'Draft') {
        $rows[] = ['g' => $g, 's' => $s, 'status' => $s['status'], 'warn' => [], 'v' => $s];
        $cnt[$s['status']]++;
    } else {
        $h = payroll_hitung_guru($g, $bln, $thn);
        $hasil = $h['hasil'];
        $beda = $s && (abs((float)$s['gaji_bersih'] - $hasil['gaji_bersih']) > 0.5 || abs((float)$s['gaji_kotor'] - $hasil['gaji_kotor']) > 0.5);
        $rows[] = ['g' => $g, 's' => $s, 'status' => $s ? 'Draft' : 'Belum', 'warn' => $h['peringatan'], 'beda' => $beda,
            'v' => ['gaji_pokok' => $hasil['gaji_pokok'], 'gaji_kotor' => $hasil['gaji_kotor'], 'total_potongan' => $hasil['total_potongan'], 'gaji_bersih' => $hasil['gaji_bersih']]];
        $cnt[$s ? 'Draft' : 'Belum']++;
    }
}
foreach ($saved as $idg => $s) { // guru yang sudah nonaktif tetapi punya gaji periode ini
    if (!isset($pakai[$idg])) {
        $rows[] = ['g' => ['id_guru' => $idg, 'nama_guru' => $s['nama_guru'], 'nipm' => $s['nipm'], 'nama_jabatan' => '(non-aktif)'], 's' => $s, 'status' => $s['status'], 'warn' => [], 'v' => $s];
        $cnt[$s['status']]++;
    }
}
foreach ($rows as $r) {
    $total['kotor'] += (float)$r['v']['gaji_kotor'];
    $total['pot'] += (float)$r['v']['total_potongan'];
    $total['bersih'] += (float)$r['v']['gaji_bersih'];
}
$rekapAda = (int)db_val('SELECT COUNT(*) FROM rekap_kehadiran WHERE bulan = ? AND tahun = ?', [$bln, $thn]);

ui_begin('Proses Gaji', 'Alur: Hasilkan rekap kehadiran → Simpan Draft → Persetujuan Kepala Sekolah → Tandai Dibayar.');
echo '<form method="get" class="mb-4 flex flex-wrap items-end gap-2 no-print">';
ui_field('bulan', 'Bulan', $bln, ['type' => 'select', 'required' => true, 'options' => opsi_bulan()]);
ui_field('tahun', 'Tahun', $thn, ['type' => 'select', 'required' => true, 'options' => opsi_tahun()]);
echo ui_submit('Tampilkan', 'secondary', 'fa-calendar') . '</form>';

if ($rekapAda === 0) {
    echo '<div class="mb-4 rounded-lg bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800">Rekap kehadiran ' . e(bulan_nama($bln) . ' ' . $thn) . ' belum ada. Hasilkan dulu di <a class="underline font-medium" href="sdm/rekap.php' . e($qs) . '">Rekap Bulanan</a> agar potongan keterlambatan/alfa akurat.</div>';
}
echo '<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-6">'
    . ui_stat('Belum diproses', $cnt['Belum'], 'fa-hourglass-start', 'gray') . ui_stat('Draft', $cnt['Draft'], 'fa-pen', 'yellow') . ui_stat('Disetujui', $cnt['Disetujui'], 'fa-circle-check', 'green')
    . ui_stat('Dibayar', $cnt['Dibayar'], 'fa-money-bill-wave', 'blue') . ui_stat('Total kotor', rupiah($total['kotor']), 'fa-coins', 'gray') . ui_stat('Total bersih', rupiah($total['bersih']), 'fa-wallet', 'green') . '</div>';

ui_card_open();
ui_form_open($self . $qs, 'id="fgaji"');
echo '<input type="hidden" name="bulan" value="' . e($bln) . '"><input type="hidden" name="tahun" value="' . e($thn) . '">';
echo '<div class="mb-4 flex flex-wrap items-center gap-2 no-print">';
if ($admin) {
    echo '<button name="op" value="simpan_draft" class="rounded-md bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700"><i class="fa-solid fa-floppy-disk mr-1"></i>Simpan draft (terpilih)</button>'
        . '<button name="op" value="simpan_draft_semua" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-gray-700 border border-gray-300 hover:bg-gray-50"><i class="fa-solid fa-layer-group mr-1"></i>Simpan draft semua</button>'
        . '<button name="op" value="hapus_draft" onclick="return confirm(\'Hapus draft yang dipilih?\')" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-red-600 border border-red-300 hover:bg-red-50"><i class="fa-solid fa-trash mr-1"></i>Hapus draft</button>';
}
if ($boleh) {
    echo '<button name="op" value="setujui" onclick="return confirm(\'Setujui draft yang dipilih? Setelah disetujui, slip terkunci dan terlihat oleh guru.\')" class="rounded-full bg-green-600 px-4 py-2 text-sm font-bold text-white hover:bg-green-700"><i class="fa-solid fa-stamp mr-1"></i>Setujui terpilih</button>'
        . '<button name="op" value="setujui_semua" onclick="return confirm(\'Setujui SEMUA draft periode ini?\')" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-blue-700 border border-blue-300 hover:bg-blue-50">Setujui semua draft</button>'
        . '<button name="op" value="reopen" onclick="return confirm(\'Kembalikan slip terpilih ke Draft?\')" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-amber-700 border border-amber-300 hover:bg-amber-50">Buka kembali</button>';
}
echo '<span class="ml-auto flex items-center gap-2"><input type="date" name="tgl_bayar" value="' . e(date('Y-m-d')) . '" class="' . UI_INPUT_CLS . ' !py-1.5 w-40">'
    . '<button name="op" value="bayar" onclick="return confirm(\'Tandai slip Disetujui yang dipilih sebagai sudah dibayar?\')" class="rounded-md bg-purple-600 px-3 py-2 text-sm font-medium text-white hover:bg-purple-700"><i class="fa-solid fa-money-bill-wave mr-1"></i>Tandai dibayar</button></span></div>';
if (!$admin && !$boleh) {
    echo '<p class="mb-2 text-xs text-gray-500">Anda memiliki akses lihat saja.</p>';
}

echo '<label class="mb-2 inline-flex items-center gap-2 text-sm text-gray-600 no-print"><input type="checkbox" class="rounded border-gray-300" onclick="document.querySelectorAll(\'.pilih\').forEach(c=>c.checked=this.checked)"> Pilih semua baris</label>';
ui_table_open(['', 'Guru', ['t' => 'Gaji pokok', 'right' => true], ['t' => 'Kotor', 'right' => true], ['t' => 'Potongan', 'right' => true], ['t' => 'Bersih', 'right' => true], 'Status', 'Catatan', '']);
foreach ($rows as $r) {
    $g = $r['g'];
    $st = $r['status'];
    $v = $r['v'];
    $id = $r['s']['id_penggajian'] ?? null;
    echo '<tr class="hover:bg-gray-50"><td class="px-3 py-2"><input type="checkbox" class="pilih rounded border-gray-300" name="pilih[]" value="' . e($g['id_guru']) . '"></td>'
        . '<td class="px-3 py-2"><div class="font-medium">' . e($g['nama_guru']) . '</div><div class="text-xs text-gray-500">' . e($g['nipm']) . ' · ' . e($g['nama_jabatan'] ?? '-') . '</div></td>'
        . '<td class="px-3 py-2 text-right">' . e(rupiah($v['gaji_pokok'])) . '</td><td class="px-3 py-2 text-right">' . e(rupiah($v['gaji_kotor'])) . '</td><td class="px-3 py-2 text-right">' . e(rupiah($v['total_potongan'])) . '</td>'
        . '<td class="px-3 py-2 text-right font-semibold ' . ((float)$v['gaji_bersih'] < 0 ? 'text-red-600' : '') . '">' . e(rupiah($v['gaji_bersih'])) . '</td>'
        . '<td class="px-3 py-2">' . ($st === 'Belum' ? ui_badge('Belum diproses', 'gray') : ui_status_badge($st)) . (!empty($r['s']['no_slip']) ? '<div class="text-xs text-gray-400">' . e($r['s']['no_slip']) . '</div>' : '') . '</td>'
        . '<td class="px-3 py-2 text-xs text-orange-700 max-w-xs">' . (!empty($r['beda']) ? '<div class="font-medium">Data berubah sejak draft disimpan — simpan ulang.</div>' : '') . e(implode(' ', $r['warn'] ?? [])) . '</td>'
        . '<td class="px-3 py-2 text-right whitespace-nowrap"><a class="text-sm text-green-700 hover:underline" target="_blank" href="../reports/slip_gaji.php?' . ($id ? 'id=' . urlencode($id) : 'guru=' . urlencode($g['id_guru']) . '&bulan=' . $bln . '&tahun=' . $thn) . '">' . ($id && $st !== 'Draft' ? 'Slip' : 'Pratinjau') . '</a></td></tr>';
}
ui_table_close(9, !$rows, 'Tidak ada guru aktif pada periode ini.');
ui_form_close();
ui_card_close();
echo '<p class="text-xs text-gray-500">Nilai Draft dihitung ulang setiap halaman dibuka dari data terbaru (jabatan, tunjangan, rekap, komponen, penyesuaian). Slip yang Disetujui/Dibayar bersifat snapshot dan tidak berubah meski master berubah.</p>';
ui_end();
