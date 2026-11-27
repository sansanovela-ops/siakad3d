<?php
require_once __DIR__ . '/../../includes/siakad.php';
requireRole(['admin']);
$self = 'naik_kelas.php';
$srcTa = clamp_int($_REQUEST['dari'] ?? 0, 0, PHP_INT_MAX, 0);
$dstTa = clamp_int($_REQUEST['ke'] ?? 0, 0, PHP_INT_MAX, 0);
$opsiTa = opsi_ta();
$qs = ['dari' => $srcTa, 'ke' => $dstTa];

/** Kelas pada tahun ajaran beserta siswa aktif yang belum diproses. */
function nk_kelas(int $idTa): array
{
    return db_all('SELECT * FROM kelas WHERE id_ta = ? ORDER BY tingkat, nama_kelas', [$idTa]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    guard_post($self . '?' . http_build_query($qs));
    if (!$srcTa || !$dstTa || $srcTa === $dstTa || !isset($opsiTa[$srcTa], $opsiTa[$dstTa])) {
        set_flash_message('error', 'Pilih dua tahun ajaran yang berbeda.');
        redirect_self($qs);
    }
    $naik = $tinggal = $lulus = $lewat = 0;
    $kelasDst = array_column(nk_kelas($dstTa), null, 'id_kelas');
    db_tx(function () use ($srcTa, $dstTa, $kelasDst, &$naik, &$tinggal, &$lulus, &$lewat) {
        foreach (nk_kelas($srcTa) as $k) {
            $tN = (int)($_POST['target_naik'][$k['id_kelas']] ?? 0);
            $tT = (int)($_POST['target_tinggal'][$k['id_kelas']] ?? 0);
            foreach (db_all("SELECT sk.id, sk.id_siswa FROM siswa_kelas sk JOIN siswa s ON s.id_siswa = sk.id_siswa WHERE sk.id_kelas = ? AND sk.hasil = 'Berjalan' AND s.status = 'Aktif'", [$k['id_kelas']]) as $r) {
                $kep = $_POST['keputusan'][$r['id_siswa']] ?? '';
                if (!in_array($kep, ['Naik', 'Tinggal', 'Lulus'], true)) {
                    $lewat++;
                    continue;
                }
                if ($kep === 'Lulus') {
                    if ((int)$k['tingkat'] < 6) {
                        $lewat++;
                        continue;
                    }
                    db_exec("UPDATE siswa SET status='Lulus', tgl_status=? WHERE id_siswa=?", [date('Y-m-d'), $r['id_siswa']]);
                    db_exec('UPDATE siswa_kelas SET hasil = ? WHERE id = ?', ['Lulus', $r['id']]);
                    db_exec("INSERT INTO mutasi_siswa (id_siswa, jenis, tanggal, alasan, dicatat_oleh) VALUES (?, 'Lulus', ?, 'Lulus kelas 6', ?)", [$r['id_siswa'], date('Y-m-d'), current_user_id()]);
                    $lulus++;
                    continue;
                }
                $tujuan = $kep === 'Naik' ? $tN : $tT;
                $wajibTingkat = (int)$k['tingkat'] + ($kep === 'Naik' ? 1 : 0);
                if (!isset($kelasDst[$tujuan]) || (int)$kelasDst[$tujuan]['tingkat'] !== $wajibTingkat || db_val('SELECT 1 FROM siswa_kelas WHERE id_siswa = ? AND id_ta = ?', [$r['id_siswa'], $dstTa])) {
                    $lewat++;
                    continue;
                }
                db_exec('INSERT INTO siswa_kelas (id_siswa, id_kelas, id_ta, hasil) VALUES (?,?,?,?)', [$r['id_siswa'], $tujuan, $dstTa, 'Berjalan']);
                db_exec('UPDATE siswa_kelas SET hasil = ? WHERE id = ?', [$kep, $r['id']]);
                $kep === 'Naik' ? $naik++ : $tinggal++;
            }
        }
    });
    audit_log('naik_kelas', 'siswa_kelas', "$srcTa>$dstTa", "naik $naik, tinggal $tinggal, lulus $lulus, dilewati $lewat");
    set_flash_message($lewat ? 'warning' : 'success', "Naik kelas: $naik naik, $tinggal tinggal kelas, $lulus lulus." . ($lewat ? " $lewat siswa dilewati (target kelas belum dipilih / tidak sesuai tingkat / sudah ditempatkan)." : ''));
    redirect_self($qs);
}

ui_begin('Naik Kelas & Kelulusan', 'Pindahkan siswa dari tahun ajaran lama ke tahun ajaran baru. Kelas tahun ajaran baru harus sudah dibuat di menu Kelas.');
ui_card_open();
echo '<form method="get" class="flex flex-wrap items-end gap-2">';
ui_field('dari', 'Dari tahun ajaran', $srcTa, ['type' => 'select', 'required' => true, 'options' => $opsiTa]);
ui_field('ke', 'Ke tahun ajaran', $dstTa, ['type' => 'select', 'required' => true, 'options' => $opsiTa]);
echo ui_submit('Siapkan', 'secondary', 'fa-forward') . '</form>';
ui_card_close();
if (!$srcTa || !$dstTa || $srcTa === $dstTa || !isset($opsiTa[$srcTa], $opsiTa[$dstTa])) {
    ui_end();
    exit;
}
$kelasDst = nk_kelas($dstTa);
if (!$kelasDst) {
    echo '<div class="rounded-lg bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800">Tahun ajaran tujuan belum memiliki kelas. <a class="underline" href="kelas.php?ta=' . $dstTa . '">Buat kelas dulu</a>.</div>';
    ui_end();
    exit;
}
$genap = (int)db_val("SELECT id_semester FROM semester WHERE id_ta = ? AND nama = 'Genap'", [$srcTa]);
$kep = [];
if ($genap) {
    foreach (db_all("SELECT id_siswa, keputusan FROM rapor_catatan WHERE id_semester = ? AND keputusan <> ''", [$genap]) as $r) {
        $kep[$r['id_siswa']] = $r['keputusan'];
    }
}
$dstOpsi = fn(int $tingkat) => array_column(array_filter($kelasDst, fn($k) => (int)$k['tingkat'] === $tingkat), 'nama_kelas', 'id_kelas');

ui_form_open($self . '?' . http_build_query($qs));
$ada = false;
foreach (nk_kelas($srcTa) as $k) {
    $siswa = db_all("SELECT s.id_siswa, s.nama_siswa FROM siswa_kelas sk JOIN siswa s ON s.id_siswa = sk.id_siswa WHERE sk.id_kelas = ? AND sk.hasil = 'Berjalan' AND s.status = 'Aktif' ORDER BY s.nama_siswa", [$k['id_kelas']]);
    if (!$siswa) {
        continue;
    }
    $ada = true;
    $akhir = (int)$k['tingkat'] >= 6;
    ui_card_open('Kelas ' . $k['nama_kelas'] . ' (' . count($siswa) . ' siswa)');
    echo '<div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-2">';
    if (!$akhir) {
        $o = $dstOpsi((int)$k['tingkat'] + 1);
        ui_field('target_naik[' . $k['id_kelas'] . ']', 'Yang naik → kelas', array_key_first($o) ?? '', ['type' => 'select', 'options' => $o, 'blank' => $o ? '— pilih —' : 'Belum ada kelas tingkat ' . ((int)$k['tingkat'] + 1)]);
    }
    $ot = $dstOpsi((int)$k['tingkat']);
    ui_field('target_tinggal[' . $k['id_kelas'] . ']', 'Yang tinggal kelas → kelas', array_key_first($ot) ?? '', ['type' => 'select', 'options' => $ot, 'blank' => $ot ? '— pilih —' : 'Belum ada kelas tingkat ' . (int)$k['tingkat']]);
    echo '</div>';
    ui_table_open(['Nama', 'Keputusan']);
    foreach ($siswa as $s) {
        $def = $kep[$s['id_siswa']] ?? ($akhir ? 'Lulus' : 'Naik');
        if ($akhir && $def === 'Naik') {
            $def = 'Lulus';
        }
        $opts = $akhir ? ['Lulus' => 'Lulus', 'Tinggal' => 'Tinggal kelas'] : ['Naik' => 'Naik kelas', 'Tinggal' => 'Tinggal kelas'];
        echo '<tr><td class="px-3 py-2">' . e($s['nama_siswa']) . '</td><td class="px-3 py-2"><select name="keputusan[' . (int)$s['id_siswa'] . ']" class="rounded border-gray-300 text-sm py-1">';
        foreach ($opts as $v => $l) {
            echo '<option value="' . $v . '"' . ($def === $v ? ' selected' : '') . '>' . $l . '</option>';
        }
        echo '</select></td></tr>';
    }
    ui_table_close(2);
    ui_card_close();
}
if ($ada) {
    echo ui_submit('Proses Naik Kelas', 'primary', 'fa-arrow-up-right-dots', 'onclick="return confirm(\'Proses kenaikan kelas untuk semua kelas di atas? Siswa yang sudah diproses tidak akan diproses ulang.\')"');
    echo '<p class="mt-2 text-xs text-gray-500">Keputusan awal diambil dari catatan rapor semester Genap (bila ada). Siswa kelas 6 yang diluluskan berstatus Lulus dan dicatat di Mutasi.</p>';
} else {
    echo '<p class="text-gray-500">Tidak ada siswa berstatus berjalan pada tahun ajaran asal.</p>';
}
ui_form_close();
ui_end();
