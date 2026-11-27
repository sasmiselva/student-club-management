<?php
/**
 * Authentication & Session Management Helpers
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';

/**
 * Check if any user (student or admin) is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if the currently logged-in user is a student
 */
function isStudent() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student';
}

/**
 * Check if the currently logged-in user is an administrator
 */
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Get current logged in student info from session
 */
function currentStudent() {
    if (isStudent()) {
        return [
            'id'              => $_SESSION['user_id'] ?? null,
            'name'            => $_SESSION['user_name'] ?? '',
            'email'           => $_SESSION['user_email'] ?? '',
            'register_number' => $_SESSION['register_number'] ?? '',
            'department'      => $_SESSION['department'] ?? '',
            'year_of_study'   => $_SESSION['year_of_study'] ?? ''
        ];
    }
    return null;
}

/**
 * Get current logged in admin info from session
 */
function currentAdmin() {
    if (isAdmin()) {
        return [
            'id'    => $_SESSION['user_id'] ?? null,
            'name'  => $_SESSION['user_name'] ?? '',
            'email' => $_SESSION['user_email'] ?? ''
        ];
    }
    return null;
}

/**
 * Guard student routes: redirect to login if not logged in as student
 */
function requireStudentLogin($redirectBack = true) {
    if (!isStudent()) {
        if ($redirectBack && isset($_SERVER['REQUEST_URI'])) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        }
        setFlash('error', 'Please log in as a student to access this page.');
        header('Location: ' . url('login.php'));
        exit;
    }
}

/**
 * Guard administrator routes: redirect to admin login if not logged in as admin
 */
function requireAdminLogin() {
    if (!isAdmin()) {
        $_SESSION['admin_redirect'] = $_SERVER['REQUEST_URI'] ?? '';
        setFlash('error', 'Administrator authentication required to access this dashboard.');
        header('Location: ' . url('admin/login.php'));
        exit;
    }
}

/**
 * Flash message helper: set a one-time message in session
 */
function setFlash($type, $message) {
    $_SESSION['flash_message'] = [
        'type'    => in_array($type, ['success', 'error', 'warning', 'info']) ? $type : 'info',
        'message' => $message
    ];
}

/**
 * Flash message helper: retrieve and clear the message
 */
function getFlash() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Flash message helper: render flash message markup
 */
function renderFlash() {
    $flash = getFlash();
    if ($flash) {
        $alertClass = 'alert-' . $flash['type'];
        $icon = 'ℹ';
        if ($flash['type'] === 'success') $icon = '✓';
        if ($flash['type'] === 'error') $icon = '✕';
        if ($flash['type'] === 'warning') $icon = '⚠';

        return '<div class="alert ' . $alertClass . '">
                    <span class="alert-icon">' . $icon . '</span>
                    <span class="alert-text">' . sanitize($flash['message']) . '</span>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button>
                </div>';
    }
    return '';
}

/**
 * CSRF Protection Token Generator
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render CSRF hidden input
 */
function csrfField() {
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify CSRF Token
 */
function verifyCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

/**
 * Safe redirect
 */
function redirect($path) {
    header('Location: ' . url($path));
    exit;
}
