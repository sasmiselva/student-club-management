<?php
/**
 * Footer Template
 * Student Club Management System
 */
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/db.php';
}
?>
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <!-- Col 1: Brand & About -->
      <div class="footer-brand">
        <h3>Campus<span style="color:#38BDF8;">Clubs</span></h3>
        <p>A unified digital platform empowering college students to discover campus communities, collaborate in student-led organizations, and participate in collegiate hackathons, cultural festivals, and athletic tournaments.</p>
      </div>

      <!-- Col 2: Navigation -->
      <div class="footer-col">
        <h4>Navigation</h4>
        <ul class="footer-links">
          <li><a href="<?= url('index.php') ?>">Home</a></li>
          <li><a href="<?= url('clubs.php') ?>">Explore Clubs</a></li>
          <li><a href="<?= url('events.php') ?>">Upcoming Events</a></li>
          <?php if (isStudent()): ?>
            <li><a href="<?= url('student-dashboard.php') ?>">My Dashboard</a></li>
          <?php else: ?>
            <li><a href="<?= url('register.php') ?>">Student Registration</a></li>
            <li><a href="<?= url('login.php') ?>">Student Login</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- Col 3: Management -->
      <div class="footer-col">
        <h4>Portals</h4>
        <ul class="footer-links">
          <?php if (isAdmin()): ?>
            <li><a href="<?= url('admin/dashboard.php') ?>">Admin Dashboard</a></li>
            <li><a href="<?= url('admin/manage-clubs.php') ?>">Manage Clubs</a></li>
            <li><a href="<?= url('admin/manage-events.php') ?>">Manage Events</a></li>
            <li><a href="<?= url('admin/logout.php') ?>">Admin Logout</a></li>
          <?php else: ?>
            <li><a href="<?= url('admin/login.php') ?>">Admin Portal</a></li>
            <li><a href="<?= url('clubs.php') ?>">Club Categories</a></li>
            <li><a href="<?= url('events.php') ?>">Event Calendar</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- Col 4: Contact & Campus -->
      <div class="footer-col">
        <h4>Campus Office</h4>
        <ul class="footer-contact footer-links">
          <li>
            <span>&#128205;</span>
            <span>Student Activity Center, Room 102, University Campus</span>
          </li>
          <li>
            <span>&#9993;</span>
            <span>clubs@college.edu</span>
          </li>
          <li>
            <span>&#9742;</span>
            <span>+1 (800) 555-CLUB</span>
          </li>
          <li>
            <span>&#128339;</span>
            <span>Mon - Fri: 9:00 AM - 5:00 PM</span>
          </li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> Student Club Management System. Built with HTML5, CSS3, JavaScript, PHP, and MySQL. All rights reserved.</p>
    </div>
  </div>
</footer>

<!-- Interactive Scripts -->
<script src="<?= asset('js/script.js') ?>"></script>
</body>
</html>
