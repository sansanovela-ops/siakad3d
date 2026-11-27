<?php
require_once __DIR__ . '/includes/dashboard.php';
requireRole(['admin']);
dashboard_render(false);
