<?php
/**
 * Student Logout
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Unset all student session variables
$_SESSION = [];

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Start fresh session for flash message
session_start();
setFlash('info', 'You have been securely logged out. See you next time!');
header('Location: ' . url('login.php'));
exit;
