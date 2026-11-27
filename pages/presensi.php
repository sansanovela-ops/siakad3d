<?php
// Halaman lama dialihkan ke modul kehadiran baru.
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
redirect('pages/sdm/rekap.php');
