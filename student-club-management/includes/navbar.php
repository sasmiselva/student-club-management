<?php
/**
 * Navigation Bar Template
 * Student Club Management System
 */
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/db.php';
}
require_once __DIR__ . '/auth.php';

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<header class="navbar">
  <div class="container">
    <a href="<?= url('index.php') ?>" class="nav-brand">
      <img src="<?= asset('images/logo.svg') ?>" alt="Campus Clubs Logo">
      <span>Campus<span class="highlight">Clubs</span></span>
    </a>

    <!-- Mobile Hamburger Toggle -->
    <button class="nav-toggle" id="navToggle" aria-label="Toggle Navigation" aria-expanded="false">&#9776;</button>

    <ul class="nav-menu" id="navMenu">
      <li class="nav-item">
        <a href="<?= url('index.php') ?>" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
      </li>
      <li class="nav-item">
        <a href="<?= url('clubs.php') ?>" class="<?= $currentPage === 'clubs.php' || $currentPage === 'club-details.php' ? 'active' : '' ?>">Clubs</a>
      </li>
      <li class="nav-item">
        <a href="<?= url('events.php') ?>" class="<?= $currentPage === 'events.php' ? 'active' : '' ?>">Events</a>
      </li>

      <?php if (isStudent()): ?>
        <li class="nav-item">
          <a href="<?= url('student-dashboard.php') ?>" class="<?= $currentPage === 'student-dashboard.php' ? 'active' : '' ?>">My Dashboard</a>
        </li>
        <li class="nav-item">
          <a href="<?= url('profile.php') ?>" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">Profile</a>
        </li>
        <!-- Mobile View Actions -->
        <li class="nav-actions-mobile">
          <span class="nav-user-badge">
            <span class="avatar-dot"></span>
            <?= sanitize($_SESSION['user_name'] ?? 'Student') ?>
          </span>
          <a href="<?= url('logout.php') ?>" class="btn btn-outline-white btn-sm">Log Out</a>
        </li>
      <?php elseif (isAdmin()): ?>
        <li class="nav-item">
          <a href="<?= url('admin/dashboard.php') ?>" class="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? 'active' : '' ?>">Admin Panel</a>
        </li>
        <!-- Mobile View Actions -->
        <li class="nav-actions-mobile">
          <span class="nav-user-badge" style="background: rgba(220, 38, 38, 0.25);">
            <span class="avatar-dot" style="background:#EF4444;"></span>
            <?= sanitize($_SESSION['user_name'] ?? 'Admin') ?>
          </span>
          <a href="<?= url('admin/logout.php') ?>" class="btn btn-outline-white btn-sm">Admin Logout</a>
        </li>
      <?php else: ?>
        <!-- Mobile View Actions for Guest -->
        <li class="nav-actions-mobile">
          <a href="<?= url('login.php') ?>" class="btn btn-secondary btn-sm">Student Login</a>
          <a href="<?= url('register.php') ?>" class="btn btn-primary btn-sm">Register</a>
          <a href="<?= url('admin/login.php') ?>" class="btn btn-outline-white btn-sm">Admin Portal</a>
        </li>
      <?php endif; ?>
    </ul>

    <!-- Desktop Navigation Actions -->
    <div class="nav-actions">
      <?php if (isStudent()): ?>
        <div class="nav-user-badge">
          <span class="avatar-dot"></span>
          <span><?= sanitize(explode(' ', $_SESSION['user_name'] ?? 'Student')[0]) ?></span>
        </div>
        <a href="<?= url('logout.php') ?>" class="btn btn-outline-white btn-sm">Logout</a>
      <?php elseif (isAdmin()): ?>
        <div class="nav-user-badge" style="background: rgba(220, 38, 38, 0.25); border-color: rgba(248, 113, 113, 0.4);">
          <span class="avatar-dot" style="background: #F87171;"></span>
          <span>Admin</span>
        </div>
        <a href="<?= url('admin/logout.php') ?>" class="btn btn-outline-white btn-sm">Logout</a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" class="btn btn-outline-white btn-sm">Student Login</a>
        <a href="<?= url('register.php') ?>" class="btn btn-primary btn-sm">Register</a>
        <a href="<?= url('admin/login.php') ?>" class="btn btn-secondary btn-sm" title="Administrator Portal">Admin</a>
      <?php endif; ?>
    </div>
  </div>
</header>
