
<?php

require_once __DIR__ . '/includes/auth.php';

// Check whether admin is logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit;
}

// Otherwise redirect to login
header("Location: admin/login.php");
exit;

