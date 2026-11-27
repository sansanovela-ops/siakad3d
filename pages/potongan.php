<?php
// Persentase potongan kini diatur di Pengaturan → Penggajian.
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
redirect(has_role('admin') ? 'pages/pengaturan.php?tab=payroll' : 'index_kepsek.php');
