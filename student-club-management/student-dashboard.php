<?php
/**
 * Student Dashboard
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Ensure user is authenticated as student
requireStudentLogin();

$studentId = $_SESSION['user_id'];
$pageTitle = "My Student Dashboard";

try {
    // 1. Fetch updated student profile
    $stmtProfile = $pdo->prepare("SELECT * FROM students WHERE student_id = ? LIMIT 1");
    $stmtProfile->execute([$studentId]);
    $student = $stmtProfile->fetch();

    if (!$student) {
        session_destroy();
        header('Location: ' . url('login.php'));
        exit;
    }

    // 2. Fetch Joined Clubs
    $stmtClubs = $pdo->prepare("
        SELECT c.*, m.joined_at, m.membership_id 
        FROM club_members m 
        JOIN clubs c ON m.club_id = c.club_id 
        WHERE m.student_id = ? 
        ORDER BY m.joined_at DESC
    ");
    $stmtClubs->execute([$studentId]);
    $joinedClubs = $stmtClubs->fetchAll();

    // 3. Fetch Registered Events
    $stmtEvents = $pdo->prepare("
        SELECT e.*, c.club_name, r.registration_id, r.registration_date, r.status 
        FROM event_registrations r 
        JOIN events e ON r.event_id = e.event_id 
        JOIN clubs c ON e.club_id = c.club_id 
        WHERE r.student_id = ? 
        ORDER BY e.event_date ASC, e.event_time ASC
    ");
    $stmtEvents->execute([$studentId]);
    $registeredEvents = $stmtEvents->fetchAll();

    $totalClubs = count($joinedClubs);
    $totalEvents = count($registeredEvents);

    // Count upcoming events
    $upcomingCount = 0;
    foreach ($registeredEvents as $re) {
        if (strtotime($re['event_date']) >= strtotime(date('Y-m-d'))) {
            $upcomingCount++;
        }
    }
} catch (PDOException $e) {
    die("Error loading dashboard data.");
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main>
  <!-- Dashboard Hero Header -->
  <header class="dashboard-header">
    <div class="container">
      <div class="dashboard-welcome">
        <h1>Welcome, <?= sanitize($student['student_name']) ?>!</h1>
        <p>
          <span>Reg No: <strong><?= sanitize($student['register_number']) ?></strong></span> &bull; 
          <span>Dept: <strong><?= sanitize($student['department']) ?></strong></span> &bull; 
          <span>Year: <strong><?= sanitize($student['year_of_study']) ?></strong></span>
        </p>
      </div>

      <div class="dashboard-actions">
        <a href="<?= url('profile.php') ?>" class="btn btn-outline-white btn-sm">&#9881; Edit Profile</a>
        <a href="<?= url('logout.php') ?>" class="btn btn-secondary btn-sm">Log Out</a>
      </div>
    </div>
  </header>

  <div class="container">
    <?= renderFlash() ?>

    <!-- Summary Statistics Grid -->
    <div class="dashboard-stats-grid">
      <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-icon-blue">&#127979;</div>
        <div class="stat-card-info">
          <h3><?= $totalClubs ?></h3>
          <p>Clubs Joined</p>
        </div>
      </div>

      <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-icon-green">&#127915;</div>
        <div class="stat-card-info">
          <h3><?= $totalEvents ?></h3>
          <p>Total Registrations</p>
        </div>
      </div>

      <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-icon-purple">&#9200;</div>
        <div class="stat-card-info">
          <h3><?= $upcomingCount ?></h3>
          <p>Upcoming Events</p>
        </div>
      </div>

      <div class="dashboard-stat-card">
        <div class="stat-icon-wrapper stat-icon-amber">&#127942;</div>
        <div class="stat-card-info">
          <h3>Active</h3>
          <p>Campus Standing</p>
        </div>
      </div>
    </div>

    <!-- Section 1: My Joined Clubs -->
    <section class="dashboard-section">
      <div class="dashboard-section-header">
        <h2 class="dashboard-section-title">&#128101; My Club Memberships (<?= $totalClubs ?>)</h2>
        <a href="<?= url('clubs.php') ?>" class="btn btn-primary btn-sm">+ Join More Clubs</a>
      </div>

      <?php if (!empty($joinedClubs)): ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Club Name</th>
                <th>Category</th>
                <th>Faculty Coordinator</th>
                <th>Meeting Schedule</th>
                <th>Joined Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($joinedClubs as $club): ?>
                <tr>
                  <td>
                    <div style="display: flex; align-items: center; gap: 12px;">
                      <img src="<?= upload_url('clubs', $club['logo']) ?>" alt="Logo" class="table-thumbnail">
                      <div>
                        <strong><?= sanitize($club['club_name']) ?></strong>
                        <div style="font-size:0.8rem; color:var(--text-muted);"><?= sanitize($club['contact_email']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="badge badge-info"><?= sanitize($club['category']) ?></span>
                  </td>
                  <td><?= sanitize($club['faculty_coordinator']) ?></td>
                  <td><?= sanitize($club['meeting_info']) ?></td>
                  <td><?= date('M d, Y', strtotime($club['joined_at'])) ?></td>
                  <td>
                    <div class="table-actions">
                      <a href="<?= url('clubs.php#club-' . $club['club_id']) ?>" class="btn btn-secondary btn-sm">Details</a>
                      <a href="<?= url('clubs.php?action=leave&club_id=' . $club['club_id']) ?>" 
                         class="btn btn-sm" 
                         style="color: var(--danger); border: 1px solid var(--danger-border); background: var(--danger-bg);"
                         onclick="return confirmAction('Are you sure you want to leave this club?');">Leave</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">&#128101;</div>
          <h3>You Haven't Joined Any Clubs Yet</h3>
          <p>Join student-led clubs to collaborate on coding hackathons, cultural events, photography, and athletics.</p>
          <a href="<?= url('clubs.php') ?>" class="btn btn-primary">Browse Campus Clubs</a>
        </div>
      <?php endif; ?>
    </section>

    <!-- Section 2: My Event Registrations -->
    <section class="dashboard-section">
      <div class="dashboard-section-header">
        <h2 class="dashboard-section-title">&#127915; My Event Registrations (<?= $totalEvents ?>)</h2>
        <a href="<?= url('events.php') ?>" class="btn btn-primary btn-sm">+ Discover More Events</a>
      </div>

      <?php if (!empty($registeredEvents)): ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Event</th>
                <th>Organized By</th>
                <th>Date &amp; Time</th>
                <th>Venue</th>
                <th>Status</th>
                <th>Registered On</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registeredEvents as $reg): ?>
                <?php 
                  $isPast = strtotime($reg['event_date']) < strtotime(date('Y-m-d'));
                  $statusBadge = 'badge-success';
                  if ($reg['status'] === 'Registered') $statusBadge = 'badge-info';
                  if ($reg['status'] === 'Cancelled') $statusBadge = 'badge-danger';
                ?>
                <tr>
                  <td>
                    <strong><?= sanitize($reg['event_name']) ?></strong>
                    <?php if ($isPast): ?>
                      <span class="badge badge-neutral" style="margin-left: 6px; font-size: 0.7rem;">Completed</span>
                    <?php endif; ?>
                  </td>
                  <td><?= sanitize($reg['club_name']) ?></td>
                  <td>
                    <?= date('M d, Y', strtotime($reg['event_date'])) ?><br>
                    <small style="color:var(--text-muted);"><?= date('g:i A', strtotime($reg['event_time'])) ?></small>
                  </td>
                  <td><?= sanitize($reg['venue']) ?></td>
                  <td>
                    <span class="badge <?= $statusBadge ?>"><?= sanitize($reg['status']) ?></span>
                  </td>
                  <td><?= date('M d, Y', strtotime($reg['registration_date'])) ?></td>
                  <td>
                    <?php if (!$isPast): ?>
                      <a href="<?= url('event-register.php?id=' . $reg['event_id'] . '&action=cancel') ?>" 
                         class="btn btn-sm" 
                         style="color: var(--danger); border: 1px solid var(--danger-border); background: var(--danger-bg);"
                         onclick="return confirmAction('Are you sure you want to cancel your event registration?');">Cancel</a>
                    <?php else: ?>
                      <span style="font-size: 0.85rem; color: var(--text-muted);">Attended</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">&#127915;</div>
          <h3>No Event Registrations Found</h3>
          <p>Register for hackathons, guest lectures, cultural fests, and athletic competitions.</p>
          <a href="<?= url('events.php') ?>" class="btn btn-primary">Explore Upcoming Events</a>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
