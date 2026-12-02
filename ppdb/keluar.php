<?php
require_once __DIR__ . '/../includes/functions.php';
unset($_SESSION['ppdb_id']);
session_regenerate_id(true);
set_flash_message('success', 'Anda telah keluar.');
header('Location: masuk.php');
exit;
