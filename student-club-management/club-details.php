<?php
/**
 * Club Details Page
 * Redirects to the single-page clubs view with direct club focus
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$clubId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0);
$action = $_GET['action'] ?? '';

if ($clubId > 0 && !empty($action)) {
    header('Location: ' . url('clubs.php?action=' . urlencode($action) . '&club_id=' . $clubId . '#club-' . $clubId));
    exit;
} elseif ($clubId > 0) {
    header('Location: ' . url('clubs.php#club-' . $clubId));
    exit;
} else {
    header('Location: ' . url('clubs.php'));
    exit;
}
