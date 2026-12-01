<?php
/**
 * Pembuat & pembaca berkas Excel (.xlsx) minimal, tanpa pustaka luar (memakai ext-zip + SimpleXML).
 * Sel teks disimpan sebagai teks sehingga angka nol di depan (NISN, no. HP) tidak hilang di Excel.
 */

/** Siapkan respons unduhan: matikan tampilan error ke browser dan buang keluaran yang sudah tertampung. */
function export_bersih(): void
{
    ini_set('display_errors', '0');
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
}

function xlsx_tersedia(): bool
{
    return class_exists('ZipArchive');
}

function xlsx_esc(string $s): string
{
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
    return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/** Huruf kolom Excel dari indeks 0: 0=A, 26=AA. */
function xlsx_kol(int $i): string
{
    $s = '';
    for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
        $s = chr(65 + ($i - 1) % 26) . $s;
    }
    return $s;
}

function xlsx_nama_sheet(string $n, array &$dipakai): string
{
    $n = trim(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $n));
    $n = mb_substr($n === '' ? 'Sheet' : $n, 0, 31);
    $base = $n;
    for ($i = 2; in_array(mb_strtolower($n), $dipakai, true); $i++) {
        $n = mb_substr($base, 0, 28) . ' ' . $i;
    }
    $dipakai[] = mb_strtolower($n);
    return $n;
}

/**
 * Tulis berkas .xlsx. $sheets = [['name' => 'Data', 'header' => [...], 'rows' => [[...]], 'widths' => [opsional]]].
 * Angka (int/float) disimpan sebagai angka, selain itu sebagai teks.
 */
function xlsx_tulis(string $path, array $sheets): bool
{
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return false;
    }
    $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
    $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
    $rel = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
    $dipakai = [];
    $n = 0;
    foreach ($sheets as $sh) {
        $n++;
        $nama = xlsx_nama_sheet((string)($sh['name'] ?? 'Sheet'), $dipakai);
        $header = array_values($sh['header'] ?? []);
        $rows = $sh['rows'] ?? [];
        $nk = count($header);
        foreach ($rows as $r) {
            $nk = max($nk, count($r));
        }
        $lebar = [];
        for ($c = 0; $c < $nk; $c++) {
            $w = isset($sh['widths'][$c]) ? (float)$sh['widths'][$c] : mb_strlen((string)($header[$c] ?? '')) + 3;
            if (!isset($sh['widths'][$c])) {
                foreach (array_slice($rows, 0, 200) as $r) {
                    $w = max($w, min(48, mb_strlen((string)($r[$c] ?? '')) + 2));
                }
            }
            $lebar[$c] = max(6, min(60, $w));
        }
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $x .= '<sheetViews><sheetView workbookViewId="0"' . ($n === 1 ? ' tabSelected="1"' : '') . '>' . ($header ? '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>' : '') . '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';
        if ($nk) {
            $x .= '<cols>';
            foreach ($lebar as $c => $w) {
                $x .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
            }
            $x .= '</cols>';
        }
        $x .= '<sheetData>';
        $rn = 0;
        if ($header) {
            $rn++;
            $x .= '<row r="1" ht="22" customHeight="1">';
            foreach ($header as $c => $h) {
                $x .= '<c r="' . xlsx_kol($c) . '1" s="1" t="inlineStr"><is><t xml:space="preserve">' . xlsx_esc((string)$h) . '</t></is></c>';
            }
            $x .= '</row>';
        }
        foreach ($rows as $i => $r) {
            $rn++;
            $s = $i % 2 === 0 ? 2 : 3;
            $x .= '<row r="' . $rn . '">';
            foreach (array_values($r) as $c => $v) {
                $ref = xlsx_kol($c) . $rn;
                if ($v === null || $v === '') {
                    $x .= '<c r="' . $ref . '" s="' . $s . '"/>';
                } elseif (is_int($v) || is_float($v)) {
                    $x .= '<c r="' . $ref . '" s="' . ($s + 2) . '"><v>' . (is_float($v) ? rtrim(rtrim(sprintf('%.10F', $v), '0'), '.') : $v) . '</v></c>';
                } else {
                    $x .= '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">' . xlsx_esc((string)$v) . '</t></is></c>';
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';
        if ($header && $nk) {
            $x .= '<autoFilter ref="A1:' . xlsx_kol($nk - 1) . max(1, $rn) . '"/>';
        }
        $x .= '</worksheet>';
        $zip->addFromString("xl/worksheets/sheet$n.xml", $x);
        $ct .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $wb .= '<sheet name="' . xlsx_esc($nama) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        $rel .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
    }
    $rel .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    $wb .= '</sheets></workbook>';
    $border = '<border><left style="thin"><color rgb="FFB4C0D4"/></left><right style="thin"><color rgb="FFB4C0D4"/></right><top style="thin"><color rgb="FFB4C0D4"/></top><bottom style="thin"><color rgb="FFB4C0D4"/></bottom><diagonal/></border>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
        . '<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF1F3864"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEAF0F9"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFD3DEEE"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $border . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="49" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="49" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf></cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $zip->addFromString('[Content_Types].xml', $ct . '</Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', $wb);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $rel);
    $zip->addFromString('xl/styles.xml', $styles);
    return $zip->close();
}

/**
 * Kirim unduhan Excel. Bila ext-zip tidak ada, kirim CSV dari sheet pertama (UTF-8 BOM) sebagai cadangan.
 */
function xlsx_kirim(string $namaBerkas, array $sheets): void
{
    export_bersih();
    $namaBerkas = preg_replace('/[^A-Za-z0-9_\-]+/', '-', $namaBerkas);
    if (xlsx_tersedia()) {
        $tmp = tempnam(sys_get_temp_dir(), 'xls');
        if ($tmp !== false && xlsx_tulis($tmp, $sheets)) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $namaBerkas . '.xlsx"');
            header('Content-Length: ' . filesize($tmp));
            header('Cache-Control: no-store');
            readfile($tmp);
            @unlink($tmp);
            exit;
        }
        if ($tmp !== false) {
            @unlink($tmp);
        }
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $namaBerkas . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    $s = $sheets[0] ?? ['header' => [], 'rows' => []];
    if (!empty($s['header'])) {
        fputcsv($o, $s['header'], ',', '"', '');
    }
    foreach ($s['rows'] as $r) {
        fputcsv($o, $r, ',', '"', '');
    }
    exit;
}

/** Baca sheet pertama berkas .xlsx menjadi array baris (semua sel berupa string). Mengembalikan null bila tidak valid. */
function xlsx_baca(string $path): ?array
{
    if (!xlsx_tersedia()) {
        return null;
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return null;
    }
    $ambil = function (string $nama) use ($zip): ?string {
        $st = $zip->statName($nama);
        if (!$st || $st['size'] > 30 * 1024 * 1024) {
            return null;
        }
        $d = $zip->getFromName($nama);
        return $d === false ? null : $d;
    };
    $xml = fn(?string $s) => $s === null ? null : @simplexml_load_string($s, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    $wb = $xml($ambil('xl/workbook.xml'));
    if (!$wb) {
        return null;
    }
    $file = 'xl/worksheets/sheet1.xml';
    $wb->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $sheet = $wb->xpath('//m:sheets/m:sheet[1]');
    $rid = $sheet ? (string)$sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'] : '';
    $rels = $xml($ambil('xl/_rels/workbook.xml.rels'));
    if ($rels && $rid !== '') {
        foreach ($rels->Relationship as $r) {
            if ((string)$r['Id'] === $rid) {
                $t = ltrim((string)$r['Target'], '/');
                $file = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t;
            }
        }
    }
    $shared = [];
    $ss = $xml($ambil('xl/sharedStrings.xml'));
    if ($ss) {
        foreach ($ss->si as $si) {
            $t = '';
            if (isset($si->t)) {
                $t = (string)$si->t;
            } else {
                foreach ($si->r as $r) {
                    $t .= (string)$r->t;
                }
            }
            $shared[] = $t;
        }
    }
    $ws = $xml($ambil($file));
    if (!$ws) {
        return null;
    }
    $out = [];
    foreach ($ws->sheetData->row as $row) {
        $baris = [];
        foreach ($row->c as $c) {
            $ref = (string)$c['r'];
            preg_match('/^([A-Z]+)/', $ref, $m);
            $idx = 0;
            foreach (str_split($m[1] ?? 'A') as $ch) {
                $idx = $idx * 26 + (ord($ch) - 64);
            }
            $idx--;
            $tipe = (string)$c['t'];
            if ($tipe === 's') {
                $v = $shared[(int)$c->v] ?? '';
            } elseif ($tipe === 'inlineStr') {
                $v = isset($c->is->t) ? (string)$c->is->t : '';
                if ($v === '' && isset($c->is->r)) {
                    foreach ($c->is->r as $r) {
                        $v .= (string)$r->t;
                    }
                }
            } else {
                $v = (string)$c->v;
                if ($tipe === '' && $v !== '' && stripos($v, 'E') !== false && is_numeric($v)) {
                    $v = rtrim(rtrim(sprintf('%.10F', (float)$v), '0'), '.');
                }
            }
            $baris[$idx] = trim($v);
        }
        if ($baris) {
            $max = max(array_keys($baris));
            $isi = [];
            for ($i = 0; $i <= $max; $i++) {
                $isi[] = $baris[$i] ?? '';
            }
            $out[(int)$row['r'] ?: count($out) + 1] = $isi;
        }
    }
    return array_values($out);
}
