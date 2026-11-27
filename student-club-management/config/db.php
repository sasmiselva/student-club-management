<?php
/**
 * Database Connection & Configuration File
 * Student Club Management System
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_club_management');

// Attempt Database Connection using PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Graceful error display without exposing sensitive database credentials
    die("<div style='font-family:Segoe UI, sans-serif; text-align:center; padding:50px; background:#F8FAFC; color:#1E293B;'>
            <div style='max-width:600px; margin:auto; background:#FFFFFF; padding:30px; border-radius:12px; box-shadow:0 10px 25px rgba(0,0,0,0.08); border-top:5px solid #EF4444;'>
                <h2 style='color:#DC2626; margin-top:0;'>Database Connection Error</h2>
                <p>Could not connect to the database. Please ensure MySQL is running in XAMPP and the database <code>student_club_management</code> has been imported.</p>
                <p style='color:#64748B; font-size:14px;'>Refer to the documentation to import <code>database/student_club_management.sql</code> via phpMyAdmin.</p>
            </div>
         </div>");
}

/**
 * Dynamically determine the application's base URL
 */
if (!function_exists('get_base_url')) {
    function get_base_url() {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : '';
        $projectRoot = realpath(__DIR__ . '/..');

        if ($docRoot && $projectRoot && strpos($projectRoot, $docRoot) === 0) {
            $subPath = substr($projectRoot, strlen($docRoot));
            $subPath = str_replace('\\', '/', $subPath);
            return rtrim($subPath, '/');
        }

        // Fallback for default XAMPP folder structure
        return '/student-club-management';
    }
}

if (!defined('BASE_URL')) {
    define('BASE_URL', get_base_url());
}

/**
 * Generate absolute URL for application paths
 */
function url($path = '') {
    $path = ltrim($path, '/');
    return BASE_URL . ($path !== '' ? '/' . $path : '');
}

/**
 * Generate absolute URL for assets
 */
function asset($path = '') {
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Generate absolute URL for uploaded files
 */
function upload_url($folder, $filename) {
    if (empty($filename)) {
        if ($folder === 'clubs') {
            return asset('images/default-club.svg');
        } else {
            return asset('images/default-event.svg');
        }
    }
    // Check if the uploaded file exists on disk
    $filePath = __DIR__ . '/../uploads/' . $folder . '/' . $filename;
    if (file_exists($filePath)) {
        return url('uploads/' . $folder . '/' . $filename);
    }
    return asset('images/default-' . ($folder === 'clubs' ? 'club' : 'event') . '.svg');
}

/**
 * Helper to escape HTML characters
 */
function sanitize($value) {
    return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8');
}
