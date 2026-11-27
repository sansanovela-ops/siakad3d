<?php
// Skrip diagnostik lama dihapus karena membuka informasi internal. Gunakan menu Pemeliharaan.
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
redirect('pages/pemeliharaan.php');
