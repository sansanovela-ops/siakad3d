<?php
require_once __DIR__ . '/../../includes/ppdb.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/xlsx.php';
requireRole(['admin', 'kepala_sekolah']);
$admin = has_role('admin');

$fs = in_array($_GET['status'] ?? '', PPDB_STATUS, true) ? $_GET['status'] : '';
$fp = (int)($_GET['program'] ?? 0);
$fg = (int)($_GET['gelombang'] ?? 0);
$fj = (string)($_GET['jalur'] ?? '');
$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);

$where = ['1=1'];
$par = [];
if ($fs) { $where[] = 'p.status = ?'; $par[] = $fs; }
if ($fp) { $where[] = 'p.id_program = ?'; $par[] = $fp; }
if ($fg) { $where[] = 'p.id_gelombang = ?'; $par[] = $fg; }
if ($fj !== '') { $where[] = 'p.jalur = ?'; $par[] = $fj; }
if ($q !== '') {
    $where[] = '(p.nama LIKE ? OR p.no_daftar LIKE ? OR p.nisn LIKE ? OR p.asal_sekolah LIKE ?)';
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    array_push($par, $like, $like, $like, $like);
}
$W = implode(' AND ', $where);
$sql = "SELECT p.*, g.nama AS gelombang, pr.nama AS program FROM ppdb_pendaftar p LEFT JOIN ppdb_gelombang g ON g.id = p.id_gelombang LEFT JOIN ppdb_program pr ON pr.id = p.id_program WHERE $W ORDER BY p.id DESC";

if (($_GET['export'] ?? '') === 'xlsx') {
    $rows = [];
    $no = 0;
    foreach (db_all($sql, $par) as $r) {
        $ay = ppdb_ortu((int)$r['id'], 'Ayah');
        $ib = ppdb_ortu((int)$r['id'], 'Ibu');
        $rows[] = [++$no, $r['no_daftar'], $r['nama'], $r['jk'], $r['nisn'], $r['nik'], $r['tempat_lahir'], $r['tgl_lahir'], $r['asal_sekolah'], $r['program'], $r['jalur'], $r['gelombang'],
            $r['no_hp'], $ay['nama'] ?? '', $ib['nama'] ?? '', $r['rata_rapor'], $r['status'], substr($r['dibuat'], 0, 10)];
    }
    audit_log('ekspor_ppdb', 'ppdb_pendaftar', '', count($rows) . ' baris');
    xlsx_kirim('pendaftar-ppdb-' . date('Ymd'), [['name' => 'Pendaftar PPDB', 'header' => ['No', 'No. Daftar', 'Nama', 'JK', 'NISN', 'NIK', 'Tempat Lahir', 'Tgl Lahir', 'Asal Sekolah', 'Program', 'Jalur', 'Gelombang', 'No. HP', 'Ayah', 'Ibu', 'Rata Rapor', 'Status', 'Tgl Daftar'], 'rows' => $rows, 'widths' => [5, 18, 28, 5, 14, 18, 16, 12, 26, 18, 16, 14, 16, 22, 22, 10, 14, 12]]]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin) {
    guard_post('pendaftar.php');
    $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
    $op = (string)($_POST['op'] ?? '');
    $ubah = ['verif' => 'Terverifikasi', 'cadangan' => 'Cadangan', 'tolak' => 'Ditolak'][$op] ?? null;
    if ($ids && $ubah) {
        $n = 0;
        foreach ($ids as $i) {
            $cur = db_val('SELECT status FROM ppdb_pendaftar WHERE id = ?', [$i]);
            if ($cur && $cur !== 'Diterima' && $cur !== 'Mundur') {
                ppdb_ganti_status($i, $ubah, null, current_user_id());
                $n++;
            }
        }
        audit_log('ppdb_status_massal', 'ppdb_pendaftar', '', "$n -> $ubah");
        set_flash_message('success', "$n pendaftar diubah menjadi $ubah.");
    } else {
        set_flash_message('error', 'Pilih pendaftar dan aksi yang valid.');
    }
    header('Location: pendaftar.php?' . http_build_query(array_filter(['status' => $fs, 'program' => $fp ?: '', 'gelombang' => $fg ?: '', 'jalur' => $fj, 'q' => $q])));
    exit;
}

$per = 25;
$total = (int)db_val("SELECT COUNT(*) FROM ppdb_pendaftar p WHERE $W", $par);
$pages = max(1, (int)ceil($total / $per));
$hal = min($pages, max(1, (int)($_GET['hal'] ?? 1)));
$rows = db_all($sql . ' LIMIT ' . $per . ' OFFSET ' . (($hal - 1) * $per), $par);
$progOpt = array_column(db_all('SELECT id, nama FROM ppdb_program ORDER BY urutan, nama'), 'nama', 'id');
$gelOpt = array_column(db_all('SELECT id, nama FROM ppdb_gelombang ORDER BY tgl_buka'), 'nama', 'id');
$jalurOpt = array_combine(ppdb_lines('ppdb_jalur', 'Reguler'), ppdb_lines('ppdb_jalur', 'Reguler'));
$qs = array_filter(['status' => $fs, 'program' => $fp ?: '', 'gelombang' => $fg ?: '', 'jalur' => $fj, 'q' => $q]);

ui_begin('Data Pendaftar PPDB', $total . ' pendaftar', ui_btn('Ekspor Excel', 'pendaftar.php?' . http_build_query($qs + ['export' => 'xlsx']), 'secondary', 'fa-file-excel'));
ui_card_open();
?>
<form method="get" class="mb-4 grid gap-3 md:grid-cols-6">
  <div class="md:col-span-2"><input name="q" value="<?= e($q) ?>" placeholder="Cari nama / no. daftar / NISN / sekolah" class="<?= UI_INPUT_CLS ?>"></div>
  <select name="status" class="<?= UI_INPUT_CLS ?>"><option value="">Semua status</option><?php foreach (PPDB_STATUS as $s): ?><option <?= $fs === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
  <select name="program" class="<?= UI_INPUT_CLS ?>"><option value="">Semua program</option><?php foreach ($progOpt as $k => $v): ?><option value="<?= $k ?>" <?= $fp === (int)$k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  <select name="gelombang" class="<?= UI_INPUT_CLS ?>"><option value="">Semua gelombang</option><?php foreach ($gelOpt as $k => $v): ?><option value="<?= $k ?>" <?= $fg === (int)$k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  <div class="flex gap-2"><select name="jalur" class="<?= UI_INPUT_CLS ?>"><option value="">Semua jalur</option><?php foreach ($jalurOpt as $v): ?><option <?= $fj === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select><?= ui_submit('Cari', 'primary', 'fa-search') ?></div>
</form>
<?php if ($admin): ?><form method="post" id="massal"><?php csrf_input(); ?></form><?php endif; ?>
<?php ui_table_open($admin ? ['', 'No. Daftar', 'Nama', 'Asal Sekolah', 'Program', 'Jalur', 'Rapor', 'Status', ''] : ['No. Daftar', 'Nama', 'Asal Sekolah', 'Program', 'Jalur', 'Rapor', 'Status', '']); ?>
<?php foreach ($rows as $r): ?>
  <tr>
    <?php if ($admin): ?><td class="px-3 py-2"><input type="checkbox" form="massal" name="ids[]" value="<?= (int)$r['id'] ?>" class="rounded border-gray-300 text-green-600"></td><?php endif; ?>
    <td class="px-3 py-2 font-mono text-xs"><?= e($r['no_daftar']) ?></td>
    <td class="px-3 py-2"><div class="font-semibold"><?= e($r['nama']) ?></div><div class="text-xs text-gray-500"><?= e($r['jk'] === 'L' ? 'Laki-laki' : 'Perempuan') ?> · <?= e($r['no_hp']) ?></div></td>
    <td class="px-3 py-2"><?= e($r['asal_sekolah']) ?></td><td class="px-3 py-2"><?= e($r['program']) ?></td><td class="px-3 py-2"><?= e($r['jalur']) ?></td>
    <td class="px-3 py-2"><?= $r['rata_rapor'] !== null ? e(number_format((float)$r['rata_rapor'], 1, ',', '.')) : '-' ?></td>
    <td class="px-3 py-2"><?= ppdb_status_badge($r['status']) ?></td>
    <td class="px-3 py-2 text-right"><a class="font-semibold text-green-700 hover:underline" href="detail.php?id=<?= (int)$r['id'] ?>">Detail</a></td>
  </tr>
<?php endforeach; ui_table_close($admin ? 9 : 8, !$rows, 'Tidak ada pendaftar yang cocok.'); ?>
<?php if ($admin && $rows): ?>
<div class="mt-4 flex flex-wrap items-center gap-2 text-sm"><span class="font-semibold text-gray-700">Untuk yang dicentang:</span>
  <?php foreach (['verif' => ['Verifikasi', 'primary'], 'cadangan' => ['Jadikan Cadangan', 'secondary'], 'tolak' => ['Tolak', 'danger']] as $op => [$lb, $sty]): ?>
    <button form="massal" name="op" value="<?= $op ?>" onclick="return confirm('<?= e($lb) ?> pendaftar yang dicentang?')" class="rounded-full px-4 py-2 text-sm font-bold <?= $sty === 'primary' ? 'bg-green-600 text-white hover:bg-green-700' : ($sty === 'danger' ? 'bg-red-600 text-white hover:bg-red-700' : 'border-2 border-green-600 text-green-700 hover:bg-green-50') ?>"><?= e($lb) ?></button>
  <?php endforeach; ?>
  <span class="text-xs text-gray-500">Penerimaan menjadi siswa dilakukan dari halaman Detail.</span></div>
<?php endif; ?>
<?php ui_pager($hal, $pages, $qs); ui_card_close(); ui_end();
