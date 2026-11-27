<?php
/**
 * Administrator Dashboard
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$pageTitle = "Administrator Dashboard";

try {
    // 1. Core Metrics
    $totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $totalClubs    = (int)$pdo->query("SELECT COUNT(*) FROM clubs")->fetchColumn();
    $totalEvents   = (int)$pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
    $totalRegs     = (int)$pdo->query("SELECT COUNT(*) FROM event_registrations")->fetchColumn();
    $totalMembers  = (int)$pdo->query("SELECT COUNT(*) FROM club_members")->fetchColumn();

    // 2. Recent Students (Last 5)
    $stmtRecentStudents = $pdo->query("
        SELECT * FROM students 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recentStudents = $stmtRecentStudents->fetchAll();

    // 3. Recent Event Registrations (Last 5)
    $stmtRecentRegs = $pdo->query("
        SELECT r.*, s.student_name, s.register_number, e.event_name, c.club_name 
        FROM event_registrations r 
        JOIN students s ON r.student_id = s.student_id 
        JOIN events e ON r.event_id = e.event_id 
        JOIN clubs c ON e.club_id = c.club_id 
        ORDER BY r.registration_date DESC 
        LIMIT 5
    ");
    $recentRegs = $stmtRecentRegs->fetchAll();

} catch (PDOException $e) {
    die("Database error loading dashboard.");
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/../includes/admin-nav.php';
?>

<main>
  <!-- Admin Header -->
  <header class="dashboard-header" style="background: linear-gradient(135deg, #0A1C30 0%, #1E293B 100%);">
    <div class="container">
      <div class="dashboard-welcome">
        <h1 style="display:flex; align-items:center; gap:10px;">
          <span>&#128187;</span> Administrator Central Dashboard
        </h1>
        <p>Monitor club vitality, review student enrollments, and coordinate upcoming campus events.</p>
      </div>

      <div class="dashboard-actions">
        <a href="<?= url('admin/add-club.php') ?>" class="btn btn-primary btn-sm">+ Add Club</a>
        <a href="<?= url('admin/add-event.php') ?>" class="btn btn-outline-white btn-sm">+ Add Event</a>
        <a href="<?= url('admin/logout.php') ?>" class="btn btn-secondary btn-sm">Log Out</a>
      </div>
    </div>
  </header>

  <div class="container">
    <?= renderFlash() ?>

    <!-- 4 Stats Cards -->
    <div class="dashboard-stats-grid">
      <!-- Total Students -->
      <a href="<?= url('admin/manage-students.php') ?>" style="text-decoration:none;">
        <div class="dashboard-stat-card">
          <div class="stat-icon-wrapper stat-icon-blue">&#128100;</div>
          <div class="stat-card-info">
            <h3><?= number_format($totalStudents) ?></h3>
            <p>Total Students</p>
          </div>
        </div>
      </a>

      <!-- Total Clubs -->
      <a href="<?= url('admin/manage-clubs.php') ?>" style="text-decoration:none;">
        <div class="dashboard-stat-card">
          <div class="stat-icon-wrapper stat-icon-purple">&#127979;</div>
          <div class="stat-card-info">
            <h3><?= number_format($totalClubs) ?></h3>
            <p>Active Clubs</p>
          </div>
        </div>
      </a>

      <!-- Total Events -->
      <a href="<?= url('admin/manage-events.php') ?>" style="text-decoration:none;">
        <div class="dashboard-stat-card">
          <div class="stat-icon-wrapper stat-icon-amber">&#128197;</div>
          <div class="stat-card-info">
            <h3><?= number_format($totalEvents) ?></h3>
            <p>Total Events</p>
          </div>
        </div>
      </a>

      <!-- Total Registrations -->
      <a href="<?= url('admin/manage-registrations.php') ?>" style="text-decoration:none;">
        <div class="dashboard-stat-card">
          <div class="stat-icon-wrapper stat-icon-green">&#127915;</div>
          <div class="stat-card-info">
            <h3><?= number_format($totalRegs) ?></h3>
            <p>Event Sign-ups</p>
          </div>
        </div>
      </a>
    </div>

    <!-- Quick Action Shortcut Pills -->
    <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:20px; margin-bottom:30px; display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
      <strong style="font-size:0.9rem; color:var(--primary-navy); margin-right:8px;">Administrative Tools:</strong>
      <a href="<?= url('admin/manage-students.php') ?>" class="btn btn-secondary btn-sm">&#128100; Manage Students</a>
      <a href="<?= url('admin/manage-clubs.php') ?>" class="btn btn-secondary btn-sm">&#127979; Manage Clubs</a>
      <a href="<?= url('admin/manage-events.php') ?>" class="btn btn-secondary btn-sm">&#128197; Manage Events</a>
      <a href="<?= url('admin/manage-memberships.php') ?>" class="btn btn-secondary btn-sm">&#128101; Club Memberships (<?= $totalMembers ?>)</a>
      <a href="<?= url('admin/manage-registrations.php') ?>" class="btn btn-secondary btn-sm">&#127915; Event Registrations (<?= $totalRegs ?>)</a>
    </div>

    <!-- Recent Event Registrations Section -->
    <section class="dashboard-section">
      <div class="dashboard-section-header">
        <h2 class="dashboard-section-title">&#127915; Recent Event Registrations</h2>
        <a href="<?= url('admin/manage-registrations.php') ?>" class="btn btn-secondary btn-sm">View All Registrations &rarr;</a>
      </div>

      <?php if (!empty($recentRegs)): ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Registration ID</th>
                <th>Student</th>
                <th>Register No</th>
                <th>Event</th>
                <th>Organizing Club</th>
                <th>Date</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentRegs as $reg): ?>
                <tr>
                  <td>#REG-<?= $reg['registration_id'] ?></td>
                  <td><strong><?= sanitize($reg['student_name']) ?></strong></td>
                  <td><?= sanitize($reg['register_number']) ?></td>
                  <td><?= sanitize($reg['event_name']) ?></td>
                  <td><?= sanitize($reg['club_name']) ?></td>
                  <td><?= date('M d, Y h:i A', strtotime($reg['registration_date'])) ?></td>
                  <td>
                    <span class="badge <?= $reg['status'] === 'Confirmed' ? 'badge-success' : ($reg['status'] === 'Cancelled' ? 'badge-danger' : 'badge-info') ?>">
                      <?= sanitize($reg['status']) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p style="color:var(--text-muted); font-style:italic;">No event registrations recorded yet.</p>
      <?php endif; ?>
    </section>

    <!-- Recent Student Registrations Section -->
    <section class="dashboard-section">
      <div class="dashboard-section-header">
        <h2 class="dashboard-section-title">&#128100; Recently Enrolled Students</h2>
        <a href="<?= url('admin/manage-students.php') ?>" class="btn btn-secondary btn-sm">View All Students &rarr;</a>
      </div>

      <?php if (!empty($recentStudents)): ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Student Name</th>
                <th>Register Number</th>
                <th>Department</th>
                <th>Year</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Enrolled Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentStudents as $st): ?>
                <tr>
                  <td><strong><?= sanitize($st['student_name']) ?></strong></td>
                  <td><span class="badge badge-neutral"><?= sanitize($st['register_number']) ?></span></td>
                  <td><?= sanitize($st['department']) ?></td>
                  <td><?= sanitize($st['year_of_study']) ?></td>
                  <td><?= sanitize($st['email']) ?></td>
                  <td><?= sanitize($st['phone']) ?></td>
                  <td><?= date('M d, Y', strtotime($st['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p style="color:var(--text-muted); font-style:italic;">No students registered yet.</p>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
