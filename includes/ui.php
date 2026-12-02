<?php
/**
 * Helper tampilan (Tailwind + Alpine) yang dipakai semua halaman baru.
 * Semua keluaran di-escape dengan e().
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/attendance.php';
require_once __DIR__ . '/face.php';
require_once __DIR__ . '/lacak.php';

function ui_begin(string $title, string $subtitle = '', string $actionsHtml = ''): void
{
    global $page_title;
    $page_title = $title;
    require __DIR__ . '/header.php';
    echo '<div class="mb-6 flex flex-wrap items-start justify-between gap-3 no-print-keep">';
    echo '<div><h1 class="text-2xl font-extrabold tracking-tight text-gray-900 sm:text-3xl">' . e($title) . '</h1>';
    if ($subtitle !== '') {
        echo '<p class="mt-1 text-sm text-gray-600">' . e($subtitle) . '</p>';
    }
    echo '</div>';
    if ($actionsHtml !== '') {
        echo '<div class="flex flex-wrap gap-2 no-print">' . $actionsHtml . '</div>'; // HTML tepercaya dari pemanggil
    }
    echo '</div>';
    display_flash_message();
}

function ui_end(): void
{
    require __DIR__ . '/footer.php';
}

function ui_card_open(string $title = '', string $extra = ''): void
{
    echo '<div class="bg-white shadow-[0_1px_0_#E9E5DB] rounded-3xl mb-6 ' . e($extra) . '">';
    if ($title !== '') {
        echo '<div class="px-6 pt-5 pb-1"><h2 class="font-bold text-gray-900">' . e($title) . '</h2></div>';
    }
    echo '<div class="p-6">';
}

function ui_card_close(): void
{
    echo '</div></div>';
}

function ui_btn(string $label, string $href, string $style = 'primary', string $icon = ''): string
{
    $cls = [
        'primary' => 'bg-green-600 hover:bg-green-700 text-white',
        'secondary' => 'bg-white hover:bg-gray-50 text-green-700 border-2 border-green-600',
        'danger' => 'bg-red-600 hover:bg-red-700 text-white',
        'warn' => 'bg-amber-500 hover:bg-amber-600 text-white',
    ][$style] ?? '';
    $i = $icon ? '<i class="fa-solid ' . e($icon) . ' mr-2"></i>' : '';
    return '<a href="' . e($href) . '" class="inline-flex min-h-[40px] items-center rounded-full px-4 py-2 text-sm font-bold ' . $cls . '">' . $i . e($label) . '</a>';
}

function ui_submit(string $label, string $style = 'primary', string $icon = '', string $extraAttr = ''): string
{
    $cls = [
        'primary' => 'bg-green-600 hover:bg-green-700 text-white',
        'secondary' => 'bg-white hover:bg-gray-50 text-green-700 border-2 border-green-600',
        'danger' => 'bg-red-600 hover:bg-red-700 text-white',
        'warn' => 'bg-amber-500 hover:bg-amber-600 text-white',
    ][$style] ?? '';
    $i = $icon ? '<i class="fa-solid ' . e($icon) . ' mr-2"></i>' : '';
    return '<button type="submit" ' . $extraAttr . ' class="inline-flex min-h-[40px] items-center rounded-full px-4 py-2 text-sm font-bold ' . $cls . '">' . $i . e($label) . '</button>';
}

function ui_badge(string $text, string $color = 'gray'): string
{
    $map = [
        'green' => 'bg-green-100 text-green-800', 'red' => 'bg-red-100 text-red-800', 'yellow' => 'bg-yellow-100 text-yellow-800',
        'blue' => 'bg-blue-100 text-blue-800', 'gray' => 'bg-gray-100 text-gray-700', 'purple' => 'bg-purple-100 text-purple-800',
        'orange' => 'bg-orange-100 text-orange-800',
    ];
    return '<span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ' . ($map[$color] ?? $map['gray']) . '">' . e($text) . '</span>';
}

function ui_status_color(string $s): string
{
    return [
        'Aktif' => 'green', 'Disetujui' => 'green', 'Dibayar' => 'blue', 'Hadir' => 'green', 'Naik' => 'green', 'Lulus' => 'blue',
        'Menunggu' => 'yellow', 'Draft' => 'yellow', 'Izin' => 'yellow', 'Sakit' => 'orange', 'Cuti' => 'purple', 'Dinas' => 'blue',
        'Alfa' => 'red', 'Ditolak' => 'red', 'Non-Aktif' => 'red', 'Tinggal' => 'red', 'Keluar' => 'red', 'Pindah' => 'orange', 'Dibatalkan' => 'gray',
    ][$s] ?? 'gray';
}

function ui_status_badge(string $s): string
{
    return ui_badge($s, ui_status_color($s));
}

const UI_INPUT_CLS = 'block w-full rounded-xl border-0 py-2 px-3.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-green-600 sm:text-sm';

/** Satu field formulir. $o: type,required,options,attr,help,rows,min,max,step,placeholder,col */
function ui_field(string $name, string $label, $value = '', array $o = []): void
{
    $type = $o['type'] ?? 'text';
    $id = 'f_' . preg_replace('/\W+/', '_', $name);
    $req = !empty($o['required']);
    $attr = ($req ? ' required' : '') . ($o['attr'] ?? '');
    foreach (['min', 'max', 'step', 'placeholder', 'maxlength', 'pattern'] as $a) {
        if (isset($o[$a])) {
            $attr .= ' ' . $a . '="' . e($o[$a]) . '"';
        }
    }
    echo '<div class="' . e($o['col'] ?? '') . '">';
    if ($type === 'checkbox') {
        echo '<label class="inline-flex items-center gap-2 text-sm text-gray-700 mt-6"><input type="hidden" name="' . e($name) . '" value="0">'
            . '<input type="checkbox" id="' . e($id) . '" name="' . e($name) . '" value="1" class="rounded border-gray-300 text-green-600 focus:ring-green-600"' . ((string)$value === '1' ? ' checked' : '') . $attr . '> ' . e($label) . '</label>';
    } else {
        echo '<label for="' . e($id) . '" class="block text-sm font-medium leading-6 text-gray-900">' . e($label) . ($req ? ' <span class="text-red-500">*</span>' : '') . '</label>';
        echo '<div class="mt-1">';
        if ($type === 'select') {
            echo '<select id="' . e($id) . '" name="' . e($name) . '" class="' . UI_INPUT_CLS . '"' . $attr . '>';
            if (!$req || !empty($o['blank'])) {
                echo '<option value="">' . e($o['blank'] ?? '— pilih —') . '</option>';
            }
            foreach ((array)($o['options'] ?? []) as $k => $v) {
                $sel = ((string)$k === (string)$value) ? ' selected' : '';
                echo '<option value="' . e($k) . '"' . $sel . '>' . e($v) . '</option>';
            }
            echo '</select>';
        } elseif ($type === 'textarea') {
            echo '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="' . (int)($o['rows'] ?? 3) . '" class="' . UI_INPUT_CLS . '"' . $attr . '>' . e($value) . '</textarea>';
        } else {
            $t = in_array($type, ['text', 'number', 'date', 'time', 'email', 'tel', 'password', 'month', 'file', 'datetime-local'], true) ? $type : 'text';
            $v = $t === 'file' || $t === 'password' ? '' : ' value="' . e($value) . '"';
            echo '<input type="' . $t . '" id="' . e($id) . '" name="' . e($name) . '"' . $v . ' class="' . UI_INPUT_CLS . '"' . $attr . '>';
        }
        echo '</div>';
    }
    if (!empty($o['help'])) {
        echo '<p class="mt-1 text-xs text-gray-500">' . e($o['help']) . '</p>';
    }
    echo '</div>';
}

/** Formulir POST berpengaman CSRF. Tutup dengan ui_form_close(). */
function ui_form_open(string $action = '', string $extraAttr = '', string $enctype = ''): void
{
    echo '<form method="post" action="' . e($action) . '"' . ($enctype ? ' enctype="' . e($enctype) . '"' : '') . ' ' . $extraAttr . '>';
    csrf_input();
}

function ui_form_close(): void
{
    echo '</form>';
}

/** Tombol aksi kecil POST (hapus, setujui, dll). $fields: name => value tambahan. */
function ui_post_button(string $action, array $fields, string $label, string $style = 'secondary', string $confirm = '', string $icon = ''): string
{
    ob_start();
    echo '<form method="post" action="' . e($action) . '" class="inline"' . ($confirm ? ' onsubmit="return confirm(' . e(json_encode($confirm, JSON_HEX_APOS | JSON_HEX_QUOT)) . ')"' : '') . '>';
    csrf_input();
    foreach ($fields as $k => $v) {
        echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    $cls = [
        'primary' => 'text-green-700 hover:text-green-900', 'secondary' => 'text-gray-600 hover:text-gray-900',
        'danger' => 'text-red-600 hover:text-red-800', 'warn' => 'text-amber-600 hover:text-amber-800',
    ][$style] ?? '';
    echo '<button type="submit" class="text-sm font-medium ' . $cls . '">' . ($icon ? '<i class="fa-solid ' . e($icon) . ' mr-1"></i>' : '') . e($label) . '</button></form>';
    return (string)ob_get_clean();
}

function ui_table_open(array $headers, string $extraCls = ''): void
{
    echo '<div class="overflow-x-auto ' . e($extraCls) . '"><table class="min-w-full divide-y divide-gray-200 text-sm"><thead class="bg-gray-50"><tr>';
    foreach ($headers as $h) {
        $right = is_array($h) && !empty($h['right']);
        $txt = is_array($h) ? $h['t'] : $h;
        echo '<th class="px-3 py-2 ' . ($right ? 'text-right' : 'text-left') . ' text-xs font-semibold uppercase tracking-wide text-gray-600">' . e($txt) . '</th>';
    }
    echo '</tr></thead><tbody class="divide-y divide-gray-100 bg-white">';
}

function ui_table_close(int $cols = 0, bool $empty = false, string $emptyMsg = 'Belum ada data.'): void
{
    if ($empty) {
        echo '<tr><td colspan="' . max(1, $cols) . '" class="px-3 py-8 text-center text-gray-500">' . e($emptyMsg) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

function ui_stat(string $label, $value, string $icon = 'fa-chart-simple', string $color = 'green', string $href = ''): string
{
    $tag = $href ? 'a href="' . e($href) . '"' : 'div';
    $end = $href ? 'a' : 'div';
    return '<' . $tag . ' class="block bg-white rounded-3xl shadow-[0_1px_0_#E9E5DB] p-4 hover:shadow-md transition"><div class="flex items-center">'
        . '<div class="shrink-0 rounded-2xl p-2.5 sm:p-3 bg-' . e($color) . '-100 text-' . e($color) . '-600"><i class="fa-solid ' . e($icon) . ' w-5 text-center"></i></div>'
        . '<div class="ml-3 min-w-0 sm:ml-4"><div class="text-xs font-semibold uppercase tracking-wide text-gray-600">' . e($label) . '</div>'
        . '<div class="text-xl font-bold text-gray-900">' . e($value) . '</div></div></div></' . $end . '>';
}

/** Pilihan bulan (01..12 => nama). */
function opsi_bulan(): array
{
    $o = [];
    for ($i = 1; $i <= 12; $i++) {
        $o[str_pad((string)$i, 2, '0', STR_PAD_LEFT)] = bulan_nama($i);
    }
    return $o;
}

function opsi_tahun(int $back = 3, int $fwd = 1): array
{
    $o = [];
    for ($y = (int)date('Y') + $fwd; $y >= (int)date('Y') - $back; $y--) {
        $o[$y] = $y;
    }
    return $o;
}

function opsi_guru_aktif(): array
{
    $o = [];
    foreach (db_all("SELECT id_guru, nama_guru FROM guru WHERE status_aktif = 'Aktif' ORDER BY nama_guru") as $r) {
        $o[$r['id_guru']] = $r['nama_guru'];
    }
    return $o;
}

/** Bilangan dari input form (menerima koma desimal). */
function parse_num($v, float $default = 0.0): float
{
    $v = trim((string)$v);
    if ($v === '') {
        return $default;
    }
    $v = str_replace([' ', 'Rp', 'rp'], '', $v);
    if (substr_count($v, ',') === 1 && substr_count($v, '.') >= 1) {
        $v = str_replace('.', '', $v);
    }
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float)$v : $default;
}

/** Ambil string POST yang dibersihkan. */
function post_str(string $k, int $max = 255): string
{
    return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
}

function guard_post(string $backUrl): void
{
    // $backUrl biasanya relatif terhadap halaman ini (mis. 'pengaturan.php'); redirect() memakai BASE_URL,
    // jadi lengkapi dengan folder halaman saat ini agar kembali ke halaman yang benar.
    if ($backUrl !== '' && !preg_match('#^(https?:)?//#', $backUrl) && $backUrl[0] !== '/') {
        $dir = '/' . trim(dirname((string)($_SERVER['PHP_SELF'] ?? '')), '/\\');
        if (BASE_PATH !== '' && str_starts_with($dir, BASE_PATH)) {
            $dir = substr($dir, strlen(BASE_PATH));
        }
        $dir = trim($dir, '/');
        $backUrl = ($dir !== '' ? $dir . '/' : '') . $backUrl;
    }
    require_post_csrf($backUrl);
}

/** Link pagination sederhana. */
function ui_pager(int $page, int $pages, array $params = []): void
{
    if ($pages <= 1) {
        return;
    }
    echo '<div class="mt-4 flex flex-wrap items-center gap-1 text-sm no-print">';
    $start = max(1, $page - 3);
    $end = min($pages, $page + 3);
    for ($i = $start; $i <= $end; $i++) {
        $q = http_build_query($params + ['hal' => $i]);
        $cls = $i === $page ? 'bg-green-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50 ring-1 ring-gray-300';
        echo '<a href="?' . e($q) . '" class="rounded px-3 py-1 ' . $cls . '">' . $i . '</a>';
    }
    echo '</div>';
}

/** Redirect ke halaman yang sama (opsional dengan query baru). */
function redirect_self(array $q = []): void
{
    $self = basename($_SERVER['PHP_SELF']);
    header('Location: ' . $self . ($q ? '?' . http_build_query($q) : ''));
    exit;
}
