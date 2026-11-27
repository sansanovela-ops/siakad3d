<?php
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
redirect(has_role('admin') ? 'pages/users.php' : '');
