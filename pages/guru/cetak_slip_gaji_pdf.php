<?php
// Cetak PDF kini memakai halaman cetak bawaan (Ctrl+P → Simpan sebagai PDF); tidak memerlukan Dompdf.
require_once __DIR__ . '/' . (strpos(__DIR__, 'guru') !== false ? '../../' : '../') . 'includes/functions.php';
requireLogin();
redirect('reports/slip_gaji.php' . (isset($_GET['id']) ? '?id=' . urlencode((string)$_GET['id']) : ''));
