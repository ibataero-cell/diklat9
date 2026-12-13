<?php
require_once __DIR__ . '/includes/init.php';

if (!empty($_SESSION['admin'])) {
    audit_admin('logout', 'admin', (int) ($_SESSION['admin_id'] ?? 0));
}

destroy_session();
redirect('index.php');
