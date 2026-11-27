<?php
/**
 * Header Template
 * Student Club Management System
 */
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/db.php';
}
require_once __DIR__ . '/auth.php';

$pageTitle = isset($pageTitle) ? $pageTitle . ' - Student Club Management System' : 'Student Club Management System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title><?= sanitize($pageTitle) ?></title>
  <meta name="description" content="Discover campus clubs, join active societies, and register for collegiate events easily.">
  
  <!-- Favicon -->
  <link rel="icon" type="image/svg+xml" href="<?= asset('images/logo.svg') ?>">
  
  <!-- Main Stylesheet -->
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
