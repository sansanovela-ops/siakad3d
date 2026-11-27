<?php
// Halaman lama digabung ke Laporan Gaji (snapshot slip, cetak lewat browser).
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
redirect('pages/laporan_admin.php');
