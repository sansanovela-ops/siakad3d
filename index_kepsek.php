<?php
require_once __DIR__ . '/includes/dashboard.php';
requireRole(['kepala_sekolah']);
dashboard_render(true);
