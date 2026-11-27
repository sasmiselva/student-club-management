<?php
/**
 * Manage Events Page (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$pageTitle = "Manage Events";

// Handle Event Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $eventId = (int)($_GET['id'] ?? 0);
    if ($eventId > 0) {
        try {
            // Get image filename
            $imgStmt = $pdo->prepare("SELECT image FROM events WHERE event_id = ?");
            $imgStmt->execute([$eventId]);
            $imageFile = $imgStmt->fetchColumn();

            // Delete event record
            $delStmt = $pdo->prepare("DELETE FROM events WHERE event_id = ?");
            $delStmt->execute([$eventId]);

            // Remove file if custom
            if ($imageFile && !in_array($imageFile, ['hacksprint.svg', 'robowars.svg', 'symphony.svg', 'photowalk.svg', 'futsal.svg', 'default-event.svg'])) {
                $target = __DIR__ . '/../uploads/events/' . $imageFile;
                if (file_exists($target)) {
                    @unlink($target);
                }
            }

            setFlash('success', 'Event and its student registrations deleted successfully.');
        } catch (PDOException $e) {
            setFlash('error', 'Failed to delete event: ' . $e->getMessage());
        }
    }
    header('Location: ' . url('admin/manage-events.php'));
    exit;
}

// Fetch all events with club name and registration count
try {
    $stmt = $pdo->query("
        SELECT e.*, c.club_name, COUNT(r.registration_id) AS total_registrations 
        FROM events e 
        JOIN clubs c ON e.club_id = c.club_id 
        LEFT JOIN event_registrations r ON e.event_id = r.event_id 
        GROUP BY e.event_id 
        ORDER BY e.event_date DESC, e.event_time ASC
    ");
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    $events = [];
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/../includes/admin-nav.php';
?>

<main class="section" style="padding-top: 25px;">
  <div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:24px;">
      <div>
        <h1 style="font-size:1.85rem; margin-bottom:4px;">Manage Campus Events</h1>
        <p style="color:var(--text-muted); font-size:0.95rem;">Schedule hackathons, athletic tournaments, and society workshops across campus.</p>
      </div>

      <div style="display:flex; gap:12px;">
        <input type="text" id="tableSearchInput" placeholder="Filter events by name, club, or venue..." class="form-control" style="width:280px;">
        <a href="<?= url('admin/add-event.php') ?>" class="btn btn-primary">+ Add New Event</a>
      </div>
    </div>

    <?= renderFlash() ?>

    <div class="dashboard-section" style="padding:0; overflow:hidden;">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Event</th>
              <th>Organizing Club</th>
              <th>Date &amp; Time</th>
              <th>Venue</th>
              <th>Deadline</th>
              <th>Registrations</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($events)): ?>
              <?php foreach ($events as $event): ?>
                <?php 
                  $deadlinePassed = strtotime($event['registration_deadline']) < time();
                  $eventPassed = strtotime($event['event_date']) < strtotime(date('Y-m-d'));
                ?>
                <tr>
                  <td>#<?= $event['event_id'] ?></td>
                  <td>
                    <div style="display:flex; align-items:center; gap:12px;">
                      <img src="<?= upload_url('events', $event['image']) ?>" alt="Banner" class="table-thumbnail">
                      <div>
                        <strong><?= sanitize($event['event_name']) ?></strong>
                        <div><span class="badge badge-neutral" style="font-size:0.7rem;"><?= sanitize($event['category'] ?? 'General') ?></span></div>
                      </div>
                    </div>
                  </td>
                  <td><?= sanitize($event['club_name']) ?></td>
                  <td>
                    <?= date('M d, Y', strtotime($event['event_date'])) ?><br>
                    <small style="color:var(--text-muted);"><?= date('g:i A', strtotime($event['event_time'])) ?></small>
                  </td>
                  <td><?= sanitize($event['venue']) ?></td>
                  <td>
                    <span class="badge <?= $deadlinePassed ? 'badge-danger' : 'badge-success' ?>">
                      <?= date('M d, Y', strtotime($event['registration_deadline'])) ?>
                    </span>
                  </td>
                  <td>
                    <a href="<?= url('admin/manage-registrations.php?event_id=' . $event['event_id']) ?>" style="font-weight:bold;">
                      <?= (int)$event['total_registrations'] ?> sign-ups &rarr;
                    </a>
                  </td>
                  <td>
                    <div class="table-actions">
                      <a href="<?= url('events.php') ?>" target="_blank" class="btn btn-secondary btn-sm" title="Preview Public Page">&#128065;</a>
                      <a href="<?= url('admin/edit-event.php?id=' . $event['event_id']) ?>" class="btn btn-primary btn-sm">&#9998; Edit</a>
                      <a href="<?= url('admin/manage-events.php?action=delete&id=' . $event['event_id']) ?>" 
                         class="btn btn-danger btn-sm" 
                         onclick="return confirmAction('Are you sure you want to permanently delete this event and its registrations?');">&#128465; Delete</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" style="text-align:center; padding:40px; color:var(--text-muted);">
                  No events found. Click <strong>+ Add New Event</strong> to schedule your first event.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
