<?php
/**
 * Event Listing Page
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = "Upcoming Campus Events";

$searchQuery = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? 'all');

try {
    // Distinct event categories
    $catStmt = $pdo->query("SELECT DISTINCT category FROM events WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

    // Query events with organizing club info
    $sql = "
        SELECT e.*, c.club_name, c.logo AS club_logo 
        FROM events e 
        JOIN clubs c ON e.club_id = c.club_id 
    ";
    $params = [];
    $where = [];

    if (!empty($searchQuery)) {
        $where[] = "(e.event_name LIKE ? OR e.description LIKE ? OR c.club_name LIKE ? OR e.venue LIKE ?)";
        $term = "%{$searchQuery}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    if (!empty($categoryFilter) && $categoryFilter !== 'all') {
        $where[] = "e.category = ?";
        $params[] = $categoryFilter;
    }

    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }

    $sql .= " ORDER BY e.event_date ASC, e.event_time ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    $events = [];
    $categories = [];
}

// Student registered events for UI badges
$myEvents = [];
if (isStudent()) {
    $stId = $_SESSION['user_id'];
    $stmtR = $pdo->prepare("SELECT event_id FROM event_registrations WHERE student_id = ?");
    $stmtR->execute([$stId]);
    $myEvents = $stmtR->fetchAll(PDO::FETCH_COLUMN);
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main class="section">
  <div class="container">
    <div class="section-title-wrap">
      <span class="section-subtitle">Campus Calendar</span>
      <h1 class="section-title">Upcoming Events, Hackathons &amp; Workshops</h1>
      <p class="section-desc">Register for inter-college hackathons, musical nights, hardware challenges, and sports championships organized by university clubs.</p>
    </div>

    <?= renderFlash() ?>

    <!-- Search & Filter Toolbar -->
    <div class="filter-toolbar">
      <div class="search-input-group">
        <span class="search-icon">&#128269;</span>
        <input type="text" id="eventSearchInput" placeholder="Search events by title, club, or venue..." value="<?= sanitize($searchQuery) ?>">
      </div>

      <div class="filter-group">
        <label for="eventCategoryFilter" style="font-size:0.9rem; font-weight:600; color:var(--text-muted);">Category:</label>
        <select id="eventCategoryFilter" class="filter-select">
          <option value="all">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= sanitize($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= sanitize($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Event Cards Grid -->
    <div class="cards-grid" id="eventsGrid">
      <?php if (!empty($events)): ?>
        <?php foreach ($events as $event): ?>
          <?php 
            $isRegistered = in_array($event['event_id'], $myEvents);
            $deadlineTime = strtotime($event['registration_deadline']);
            $isDeadlinePassed = $deadlineTime < time();
            $eventDate = strtotime($event['event_date']);
            $day = date('d', $eventDate);
            $month = date('M', $eventDate);
            $imgUrl = upload_url('events', $event['image']);
          ?>
          <article class="event-card event-card-item"
                   data-name="<?= sanitize($event['event_name']) ?>"
                   data-category="<?= sanitize($event['category'] ?? 'General') ?>"
                   data-club="<?= sanitize($event['club_name']) ?>"
                   data-venue="<?= sanitize($event['venue']) ?>">
            <div class="event-card-header">
              <img src="<?= $imgUrl ?>" alt="<?= sanitize($event['event_name']) ?>">
              <div class="event-date-badge">
                <div class="day"><?= $day ?></div>
                <div class="month"><?= $month ?></div>
              </div>
              <div class="event-club-badge"><?= sanitize($event['club_name']) ?></div>
            </div>
            <div class="event-card-body">
              <h2 class="event-card-title"><?= sanitize($event['event_name']) ?></h2>
              <p class="event-card-desc"><?= sanitize($event['description']) ?></p>

              <div class="event-details-grid">
                <div class="event-detail-item">
                  <span class="label">Date &amp; Time</span>
                  <span class="val"><?= date('D, M d, Y', $eventDate) ?><br><?= date('g:i A', strtotime($event['event_time'])) ?></span>
                </div>
                <div class="event-detail-item">
                  <span class="label">Venue</span>
                  <span class="val" title="<?= sanitize($event['venue']) ?>"><?= sanitize($event['venue']) ?></span>
                </div>
              </div>

              <div class="deadline-indicator <?= $isDeadlinePassed ? 'passed' : 'open' ?>">
                <span>&#9200;</span>
                <span>
                  <?php if ($isDeadlinePassed): ?>
                    Deadline Passed (<?= date('M d, Y', $deadlineTime) ?>)
                  <?php else: ?>
                    Registration Deadline: <?= date('M d, Y', $deadlineTime) ?>
                  <?php endif; ?>
                </span>
              </div>

              <div class="event-card-footer">
                <?php if ($isRegistered): ?>
                  <button class="btn btn-success btn-block btn-sm disabled" disabled>&#10003; Registered</button>
                <?php elseif ($isDeadlinePassed): ?>
                  <button class="btn btn-secondary btn-block btn-sm disabled" disabled>Registration Closed</button>
                <?php else: ?>
                  <a href="<?= url('event-register.php?id=' . $event['event_id']) ?>" class="btn btn-primary btn-block btn-sm">Register Now &rarr;</a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Empty State -->
    <div id="noEventsFound" class="empty-state" style="<?= empty($events) ? 'display:block;' : 'display:none;' ?> margin-top: 30px;">
      <div class="empty-state-icon">&#128197;</div>
      <h3>No Events Found</h3>
      <p>There are no events matching your criteria right now. Check back soon for announcements.</p>
      <a href="<?= url('events.php') ?>" class="btn btn-secondary">Clear Filters</a>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
