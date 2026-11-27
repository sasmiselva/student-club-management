<?php
/**
 * Home Page
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = "Home";

// Fetch Dynamic Statistics
try {
    $stats = [
        'students'      => $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn(),
        'clubs'         => $pdo->query("SELECT COUNT(*) FROM clubs")->fetchColumn(),
        'events'        => $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn(),
        'registrations' => $pdo->query("SELECT COUNT(*) FROM event_registrations")->fetchColumn(),
    ];

    // Fetch Featured Clubs (Top 3)
    $stmtClubs = $pdo->query("
        SELECT c.*, COUNT(m.membership_id) AS total_members 
        FROM clubs c 
        LEFT JOIN club_members m ON c.club_id = m.club_id 
        GROUP BY c.club_id 
        ORDER BY total_members DESC, c.club_id ASC 
        LIMIT 3
    ");
    $featuredClubs = $stmtClubs->fetchAll();

    // Fetch Upcoming Events (Top 3 ordered by upcoming date)
    $stmtEvents = $pdo->query("
        SELECT e.*, c.club_name, c.logo AS club_logo 
        FROM events e 
        JOIN clubs c ON e.club_id = c.club_id 
        WHERE e.event_date >= CURDATE() 
        ORDER BY e.event_date ASC, e.event_time ASC 
        LIMIT 3
    ");
    $upcomingEvents = $stmtEvents->fetchAll();
} catch (PDOException $e) {
    $stats = ['students' => 0, 'clubs' => 0, 'events' => 0, 'registrations' => 0];
    $featuredClubs = [];
    $upcomingEvents = [];
}

// Check logged in student's club memberships & event registrations for UI badges
$myClubs = [];
$myEvents = [];
if (isStudent()) {
    $stId = $_SESSION['user_id'];
    $stmtM = $pdo->prepare("SELECT club_id FROM club_members WHERE student_id = ?");
    $stmtM->execute([$stId]);
    $myClubs = $stmtM->fetchAll(PDO::FETCH_COLUMN);

    $stmtR = $pdo->prepare("SELECT event_id FROM event_registrations WHERE student_id = ?");
    $stmtR->execute([$stId]);
    $myEvents = $stmtR->fetchAll(PDO::FETCH_COLUMN);
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main>
  <!-- Hero Section -->
  <section class="hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-pill">
          <span>&#9733;</span> Welcome to Campus Life &amp; Student Activities
        </div>
        <h1 class="hero-title">
          Discover Your <span>Campus Community</span>, Build Skills &amp; Lead
        </h1>
        <p class="hero-description">
          The official Student Club Management System. Connect with passionate peers, join faculty-guided student societies, explore hackathons, cultural festivals, and track all your campus achievements in one unified platform.
        </p>
        <div class="hero-buttons">
          <a href="<?= url('clubs.php') ?>" class="btn btn-primary btn-lg">Explore Clubs &#8594;</a>
          <a href="<?= url('events.php') ?>" class="btn btn-outline-white btn-lg">Upcoming Events</a>
          <?php if (!isLoggedIn()): ?>
            <a href="<?= url('register.php') ?>" class="btn btn-secondary btn-lg">Join as Student</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- Campus Stats Counter Banner -->
  <div class="container">
    <div class="stats-banner">
      <div class="stats-grid">
        <div class="stat-item">
          <div class="stat-number"><?= number_format($stats['students']) ?>+</div>
          <div class="stat-label">Active Students</div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><?= number_format($stats['clubs']) ?></div>
          <div class="stat-label">Student Societies</div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><?= number_format($stats['events']) ?></div>
          <div class="stat-label">Campus Events</div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><?= number_format($stats['registrations']) ?>+</div>
          <div class="stat-label">Event Participations</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Flash Message Banner -->
  <div class="container" style="margin-top: 35px;">
    <?= renderFlash() ?>
  </div>

  <!-- Featured Clubs Section -->
  <section class="section">
    <div class="container">
      <div class="section-title-wrap">
        <span class="section-subtitle">Student Organizations</span>
        <h2 class="section-title">Featured Campus Clubs</h2>
        <p class="section-desc">Find like-minded peers, attend weekly workshops, and gain leadership experience through our active student-led chapters.</p>
      </div>

      <?php if (!empty($featuredClubs)): ?>
        <div class="cards-grid">
          <?php foreach ($featuredClubs as $club): ?>
            <?php 
              $isJoined = in_array($club['club_id'], $myClubs);
              $logoUrl = upload_url('clubs', $club['logo']);
            ?>
            <article class="club-card">
              <div class="club-card-header">
                <img src="<?= $logoUrl ?>" alt="<?= sanitize($club['club_name']) ?>">
                <span class="club-category-badge"><?= sanitize($club['category']) ?></span>
              </div>
              <div class="club-card-body">
                <h3 class="club-card-title"><?= sanitize($club['club_name']) ?></h3>
                <p class="club-card-desc"><?= sanitize($club['description']) ?></p>

                <ul class="club-meta-list">
                  <li class="club-meta-item">
                    <span class="icon">&#128100;</span>
                    <span>Coordinator: <?= sanitize($club['faculty_coordinator']) ?></span>
                  </li>
                  <li class="club-meta-item">
                    <span class="icon">&#128337;</span>
                    <span><?= sanitize($club['meeting_info']) ?></span>
                  </li>
                  <li class="club-meta-item">
                    <span class="icon">&#128101;</span>
                    <span><?= (int)$club['total_members'] ?> registered student members</span>
                  </li>
                </ul>

                <div class="club-card-actions">
                  <a href="<?= url('clubs.php#club-' . $club['club_id']) ?>" class="btn btn-secondary btn-sm">View Details</a>
                  <?php if ($isJoined): ?>
                    <button class="btn btn-success btn-sm disabled" disabled>&#10003; Member</button>
                  <?php else: ?>
                    <a href="<?= url('clubs.php?action=join&club_id=' . $club['club_id'] . '#club-' . $club['club_id']) ?>" class="btn btn-primary btn-sm">Join Club</a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 40px;">
          <a href="<?= url('clubs.php') ?>" class="btn btn-secondary">View All <?= number_format($stats['clubs']) ?> Campus Clubs &#8594;</a>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">&#127979;</div>
          <h3>No Clubs Registered Yet</h3>
          <p>Campus clubs will be listed here once created by administrators.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Upcoming Events Section -->
  <section class="section" style="background-color: var(--bg-alt);">
    <div class="container">
      <div class="section-title-wrap">
        <span class="section-subtitle">Calendar Highlights</span>
        <h2 class="section-title">Upcoming College Events</h2>
        <p class="section-desc">Mark your calendar for upcoming technical hackathons, cultural festivals, exhibitions, and athletic matches.</p>
      </div>

      <?php if (!empty($upcomingEvents)): ?>
        <div class="cards-grid">
          <?php foreach ($upcomingEvents as $event): ?>
            <?php 
              $isRegistered = in_array($event['event_id'], $myEvents);
              $isDeadlinePassed = strtotime($event['registration_deadline']) < time();
              $eventDate = strtotime($event['event_date']);
              $day = date('d', $eventDate);
              $month = date('M', $eventDate);
              $imgUrl = upload_url('events', $event['image']);
            ?>
            <article class="event-card">
              <div class="event-card-header">
                <img src="<?= $imgUrl ?>" alt="<?= sanitize($event['event_name']) ?>">
                <div class="event-date-badge">
                  <div class="day"><?= $day ?></div>
                  <div class="month"><?= $month ?></div>
                </div>
                <div class="event-club-badge"><?= sanitize($event['club_name']) ?></div>
              </div>
              <div class="event-card-body">
                <h3 class="event-card-title"><?= sanitize($event['event_name']) ?></h3>
                <p class="event-card-desc"><?= sanitize($event['description']) ?></p>

                <div class="event-details-grid">
                  <div class="event-detail-item">
                    <span class="label">Date &amp; Time</span>
                    <span class="val"><?= date('D, M d', $eventDate) ?> @ <?= date('g:i A', strtotime($event['event_time'])) ?></span>
                  </div>
                  <div class="event-detail-item">
                    <span class="label">Location</span>
                    <span class="val" title="<?= sanitize($event['venue']) ?>"><?= sanitize($event['venue']) ?></span>
                  </div>
                </div>

                <div class="deadline-indicator <?= $isDeadlinePassed ? 'passed' : 'open' ?>">
                  <span>&#9200;</span>
                  <span>Deadline: <?= date('M d, Y', strtotime($event['registration_deadline'])) ?></span>
                </div>

                <div class="event-card-footer">
                  <?php if ($isRegistered): ?>
                    <button class="btn btn-success btn-block btn-sm disabled" disabled>&#10003; Registered</button>
                  <?php elseif ($isDeadlinePassed): ?>
                    <button class="btn btn-secondary btn-block btn-sm disabled" disabled>Registration Closed</button>
                  <?php else: ?>
                    <a href="<?= url('event-register.php?id=' . $event['event_id']) ?>" class="btn btn-primary btn-block btn-sm">Register Now</a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 40px;">
          <a href="<?= url('events.php') ?>" class="btn btn-primary">Browse All Upcoming Events &#8594;</a>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">&#128197;</div>
          <h3>No Upcoming Events</h3>
          <p>Check back soon! Clubs will announce new events and workshops here.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Call To Action -->
  <section class="section" style="padding: 70px 0; background: linear-gradient(135deg, #0A1C30 0%, #0F2B48 100%); color: #FFFFFF; text-align: center;">
    <div class="container container-narrow">
      <h2 style="color: #FFFFFF; font-size: 2.2rem; margin-bottom: 16px;">Ready to Elevate Your Campus Experience?</h2>
      <p style="color: #CBD5E1; font-size: 1.1rem; margin-bottom: 30px;">
        Join over <?= number_format($stats['students']) ?> students actively participating in technology projects, stage arts, design labs, and athletic leagues.
      </p>
      <div style="display: flex; justify-content: center; gap: 16px; flex-wrap: wrap;">
        <?php if (!isLoggedIn()): ?>
          <a href="<?= url('register.php') ?>" class="btn btn-primary btn-lg">Create Student Account</a>
          <a href="<?= url('login.php') ?>" class="btn btn-outline-white btn-lg">Student Sign In</a>
        <?php else: ?>
          <a href="<?= url('student-dashboard.php') ?>" class="btn btn-primary btn-lg">Go to My Dashboard</a>
          <a href="<?= url('clubs.php') ?>" class="btn btn-outline-white btn-lg">Browse All Clubs</a>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
