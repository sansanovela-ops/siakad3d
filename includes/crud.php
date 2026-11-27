<?php
/**
 * Mesin CRUD berbasis konfigurasi untuk tabel master sederhana.
 * Hapus memakai POST+CSRF; validasi sisi server; pengecekan keterkaitan sebelum hapus.
 */
require_once __DIR__ . '/ui.php';

function crud_run(array $c): void
{
    $table = $c['table'];
    $pk = $c['pk'];
    $readRoles = $c['roles_read'] ?? ['admin', 'kepala_sekolah'];
    $writeRoles = $c['roles_write'] ?? ['admin'];
    requireRole($readRoles);
    $canWrite = has_role($writeRoles);
    $self = basename($_SERVER['PHP_SELF']);
    $fields = $c['fields'];

    // ---------- POST: simpan / hapus ----------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$canWrite) {
            set_flash_message('error', 'Anda hanya memiliki akses lihat.');
            redirect_self();
        }
        guard_post($self);
        $op = $_POST['op'] ?? 'simpan';
        $id = trim((string)($_POST['id'] ?? ''));

        if ($op === 'hapus') {
            foreach ($c['delete_guard'] ?? [] as $g) {
                if ((int)db_val($g['sql'], [$id]) > 0) {
                    set_flash_message('error', $g['msg']);
                    redirect_self();
                }
            }
            try {
                db_exec("DELETE FROM `$table` WHERE `$pk` = ?", [$id]);
                audit_log('hapus', $table, $id);
                set_flash_message('success', 'Data berhasil dihapus.');
            } catch (Throwable $ex) {
                set_flash_message('error', 'Data tidak dapat dihapus karena masih terkait data lain.');
            }
            redirect_self();
        }

        $data = [];
        $err = null;
        foreach ($fields as $f) {
            $n = $f['name'];
            $type = $f['type'] ?? 'text';
            $raw = $_POST[$n] ?? '';
            if ($type === 'checkbox') {
                $val = $raw === '1' ? 1 : 0;
            } elseif (in_array($type, ['number', 'money'], true)) {
                $val = trim((string)$raw) === '' ? null : parse_num($raw);
            } else {
                $val = mb_substr(trim((string)$raw), 0, (int)($f['max'] ?? 255));
                if ($val === '') {
                    $val = null;
                }
                if ($val !== null && $type === 'date' && !valid_date($val)) {
                    $err = "Tanggal pada \"{$f['label']}\" tidak valid.";
                }
                if ($val !== null && $type === 'select' && isset($f['options']) && is_array($f['options']) && !array_key_exists($val, $f['options'])) {
                    $err = "Pilihan \"{$f['label']}\" tidak valid.";
                }
            }
            if (!empty($f['required']) && ($val === null || $val === '')) {
                $err = "\"{$f['label']}\" wajib diisi.";
            }
            if (($f['min'] ?? null) !== null && $val !== null && is_numeric($val) && $val < $f['min']) {
                $err = "\"{$f['label']}\" minimal {$f['min']}.";
            }
            $data[$n] = $val;
        }
        if (!$err && isset($c['validate'])) {
            $err = ($c['validate'])($data, $id);
        }
        if ($err) {
            set_flash_message('error', $err);
            $_SESSION['crud_old'] = $data;
            redirect_self($id !== '' ? ['aksi' => 'ubah', 'id' => $id] : ['aksi' => 'baru']);
        }

        try {
            if ($id !== '') {
                $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($data)));
                db_exec("UPDATE `$table` SET $set WHERE `$pk` = ?", [...array_values($data), $id]);
                audit_log('ubah', $table, $id);
                $newId = $id;
            } else {
                $cols = array_keys($data);
                $vals = array_values($data);
                if (!empty($c['pk_gen'])) {
                    $newId = ($c['pk_gen'])();
                    array_unshift($cols, $pk);
                    array_unshift($vals, $newId);
                }
                $ph = implode(',', array_fill(0, count($cols), '?'));
                db_exec("INSERT INTO `$table` (" . implode(',', array_map(fn($k) => "`$k`", $cols)) . ") VALUES ($ph)", $vals);
                $newId = $newId ?? (string)db_insert_id();
                audit_log('tambah', $table, $newId);
            }
            if (isset($c['after_save'])) {
                ($c['after_save'])($newId, $data);
            }
            set_flash_message('success', 'Data berhasil disimpan.');
        } catch (mysqli_sql_exception $ex) {
            $msg = $ex->getCode() === 1062 ? 'Data dengan nilai yang sama sudah ada (duplikat).' : 'Gagal menyimpan data.';
            error_log('[crud ' . $table . '] ' . $ex->getMessage());
            set_flash_message('error', $msg);
        }
        redirect_self();
    }

    // ---------- GET: form ----------
    $aksi = $_GET['aksi'] ?? '';
    if ($canWrite && in_array($aksi, ['baru', 'ubah'], true)) {
        $row = [];
        $id = '';
        if ($aksi === 'ubah') {
            $id = (string)($_GET['id'] ?? '');
            $row = db_one("SELECT * FROM `$table` WHERE `$pk` = ?", [$id]);
            if (!$row) {
                set_flash_message('error', 'Data tidak ditemukan.');
                redirect_self();
            }
        } else {
            foreach ($fields as $f) {
                if (isset($f['default'])) {
                    $row[$f['name']] = $f['default'];
                }
            }
        }
        if (!empty($_SESSION['crud_old'])) {
            $row = array_merge($row, $_SESSION['crud_old']);
            unset($_SESSION['crud_old']);
        }
        ui_begin(($aksi === 'ubah' ? 'Ubah ' : 'Tambah ') . $c['title']);
        ui_card_open();
        ui_form_open($self);
        echo '<input type="hidden" name="id" value="' . e($id) . '"><div class="grid grid-cols-1 gap-4 sm:grid-cols-2">';
        foreach ($fields as $f) {
            $o = $f;
            if (isset($f['options_fn'])) {
                $o['options'] = ($f['options_fn'])();
            }
            if (!empty($f['readonly_on_edit']) && $aksi === 'ubah') {
                $o['attr'] = ' readonly';
            }
            $o['col'] = $f['col'] ?? (($f['type'] ?? '') === 'textarea' ? 'sm:col-span-2' : '');
            ui_field($f['name'], $f['label'], $row[$f['name']] ?? '', $o);
        }
        echo '</div><div class="mt-6 flex gap-3">' . ui_submit('Simpan', 'primary', 'fa-floppy-disk') . ui_btn('Batal', $self, 'secondary') . '</div>';
        ui_form_close();
        ui_card_close();
        ui_end();
        return;
    }

    // ---------- GET: daftar ----------
    $q = trim((string)($_GET['q'] ?? ''));
    $page = clamp_int($_GET['hal'] ?? 1, 1, 100000, 1);
    $per = 25;
    $where = '1=1';
    $params = [];
    if ($q !== '' && !empty($c['search'])) {
        $parts = [];
        foreach ($c['search'] as $s) {
            $parts[] = "$s LIKE ?";
            $params[] = '%' . $q . '%';
        }
        $where = '(' . implode(' OR ', $parts) . ')';
    }
    if (!empty($c['where'])) {
        $where .= ' AND ' . $c['where'];
    }
    $from = $c['from'] ?? "`$table`";
    $total = (int)db_val("SELECT COUNT(*) FROM $from WHERE $where", $params);
    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    $sel = $c['select'] ?? '*';
    $rows = db_all("SELECT $sel FROM $from WHERE $where ORDER BY " . ($c['order'] ?? $pk) . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $params);

    $actions = ($canWrite ? ui_btn('Tambah', $self . '?aksi=baru', 'primary', 'fa-plus') : '');
    ui_begin($c['title'], $c['subtitle'] ?? '', $actions);
    ui_card_open();
    if (!empty($c['search'])) {
        echo '<form method="get" class="mb-4 flex gap-2 no-print"><input type="search" name="q" value="' . e($q) . '" placeholder="Cari…" class="' . UI_INPUT_CLS . ' max-w-xs">' . ui_submit('Cari', 'secondary', 'fa-magnifying-glass') . '</form>';
    }
    $heads = array_map(fn($l) => ['t' => $l['label'], 'right' => !empty($l['right'])], $c['list']);
    if ($canWrite) {
        $heads[] = ['t' => 'Aksi', 'right' => true];
    }
    ui_table_open($heads);
    foreach ($rows as $r) {
        echo '<tr class="hover:bg-gray-50">';
        foreach ($c['list'] as $l) {
            $v = $r[$l['col']] ?? '';
            $fmt = $l['fmt'] ?? null;
            if ($fmt instanceof Closure) {
                $html = $fmt($v, $r);
            } elseif ($fmt === 'rupiah') {
                $html = e(rupiah($v));
            } elseif ($fmt === 'date') {
                $html = e($v ? tgl_indo($v) : '-');
            } elseif ($fmt === 'bool') {
                $html = $v ? ui_badge('Ya', 'green') : ui_badge('Tidak', 'gray');
            } elseif ($fmt === 'status') {
                $html = ui_status_badge((string)$v);
            } else {
                $html = e($v);
            }
            echo '<td class="px-3 py-2 ' . (!empty($l['right']) ? 'text-right' : '') . '">' . $html . '</td>';
        }
        if ($canWrite) {
            $rid = (string)$r[$pk];
            echo '<td class="px-3 py-2 text-right whitespace-nowrap"><a class="text-sm font-medium text-green-700 hover:text-green-900 mr-3" href="' . e($self . '?aksi=ubah&id=' . urlencode($rid)) . '"><i class="fa-solid fa-pen mr-1"></i>Ubah</a>'
                . ui_post_button($self, ['op' => 'hapus', 'id' => $rid], 'Hapus', 'danger', 'Hapus data ini?', 'fa-trash') . '</td>';
        }
        echo '</tr>';
    }
    ui_table_close(count($heads), !$rows);
    ui_pager($page, $pages, ['q' => $q]);
    ui_card_close();
    ui_end();
}
