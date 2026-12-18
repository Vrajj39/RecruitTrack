
<?php

if (session_status() === PHP_SESSION_NONE) {
    $secure = !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

require_once __DIR__ . '/functions.php';

function requireLogin()
{
    if (empty($_SESSION['admin_id'])) {
        redirect('login.php');
    }
}

function requireGuest()
{
    if (!empty($_SESSION['admin_id'])) {
        redirect('dashboard.php');
    }
}
