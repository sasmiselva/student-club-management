<?php
/**
 * Manage Event Registrations (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$pageTitle = "Manage Event Registrations";

// Handle Status Change
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $regId  = (int)($_POST['registration_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'Registered');

    $allowedStatuses = ['Registered', 'Confirmed', 'Attended', 'Cancelled'];
    if ($regId > 0 && in_array($status, $allowedStatuses)) {
        try {
            $upStmt = $pdo->prepare("UPDATE event_registrations SET status = ? WHERE registration_id = ?");
            $upStmt->execute([$status, $regId]);
            setFlash('success', 'Registration status updated to "' . $status . '".');
        } catch (PDOException $e) {
            setFlash('error', 'Failed to update status.');
        }
    }
    header('Location: ' . url('admin/manage-registrations.php' . (isset($_GET['event_id']) ? '?event_id=' . (int)$_GET['event_id'] : '')));
    exit;
}

// Handle Registration Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $regId = (int)($_GET['id'] ?? 0);
    if ($regId > 0) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM event_registrations WHERE registration_id = ?");
            $delStmt->execute([$regId]);
            setFlash('success', 'Event registration removed successfully.');
        } catch (PDOException $e) {
            setFlash('error', 'Failed to remove registration.');
        }
    }
    header('Location: ' . url('admin/manage-registrations.php' . (isset($_GET['event_id']) ? '?event_id=' . (int)$_GET['event_id'] : '')));
    exit;
}

$eventFilter = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

try {
    // Fetch all events for filter
    $events = $pdo->query("SELECT event_id, event_name, event_date FROM events ORDER BY event_date DESC")->fetchAll();

    // Query Registrations
    $sql = "
        SELECT r.registration_id, r.registration_date, r.status,
               s.student_id, s.student_name, s.register_number, s.department, s.email,
               e.event_id, e.event_name, e.event_date, e.event_time, e.venue,
               c.club_name 
        FROM event_registrations r 
        JOIN students s ON r.student_id = s.student_id 
        JOIN events e ON r.event_id = e.event_id 
        JOIN clubs c ON e.club_id = c.club_id 
    ";
    $params = [];

    if ($eventFilter > 0) {
        $sql .= " WHERE r.event_id = ?";
        $params[] = $eventFilter;
    }

    $sql .= " ORDER BY r.registration_date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $registrations = $stmt->fetchAll();
} catch (PDOException $e) {
    $registrations = [];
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
        <h1 style="font-size:1.85rem; margin-bottom:4px;">Manage Event Registrations</h1>
        <p style="color:var(--text-muted); font-size:0.95rem;">Track attendance, confirm passes, and verify collegiate participants.</p>
      </div>

      <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
        <form method="GET" action="<?= url('admin/manage-registrations.php') ?>" style="display:flex; gap:8px;">
          <select name="event_id" class="form-control" style="width:250px;" onchange="this.form.submit()">
            <option value="0">All Events (<?= count($registrations) ?>)</option>
            <?php foreach ($events as $ev): ?>
              <option value="<?= $ev['event_id'] ?>" <?= $eventFilter === (int)$ev['event_id'] ? 'selected' : '' ?>>
                <?= sanitize($ev['event_name']) ?> (<?= date('M d', strtotime($ev['event_date'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <input type="text" id="tableSearchInput" placeholder="Quick search..." class="form-control" style="width:200px;">
      </div>
    </div>

    <?= renderFlash() ?>

    <div class="dashboard-section" style="padding:0; overflow:hidden;">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>#ID</th>
              <th>Student Name</th>
              <th>Register No</th>
              <th>Event Name</th>
              <th>Organizing Club</th>
              <th>Event Date</th>
              <th>Current Status</th>
              <th>Update Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($registrations)): ?>
              <?php foreach ($registrations as $reg): ?>
                <?php 
                  $badgeClass = 'badge-info';
                  if ($reg['status'] === 'Confirmed') $badgeClass = 'badge-success';
                  if ($reg['status'] === 'Attended')  $badgeClass = 'badge-success';
                  if ($reg['status'] === 'Cancelled') $badgeClass = 'badge-danger';
                ?>
                <tr>
                  <td>#REG-<?= $reg['registration_id'] ?></td>
                  <td>
                    <strong><?= sanitize($reg['student_name']) ?></strong><br>
                    <small><a href="mailto:<?= sanitize($reg['email']) ?>" style="color:var(--text-muted);"><?= sanitize($reg['email']) ?></a></small>
                  </td>
                  <td>
                    <span class="badge badge-neutral"><?= sanitize($reg['register_number']) ?></span>
                  </td>
                  <td>
                    <strong><?= sanitize($reg['event_name']) ?></strong>
                  </td>
                  <td><?= sanitize($reg['club_name']) ?></td>
                  <td>
                    <?= date('M d, Y', strtotime($reg['event_date'])) ?><br>
                    <small style="color:var(--text-muted);"><?= date('g:i A', strtotime($reg['event_time'])) ?></small>
                  </td>
                  <td>
                    <span class="badge <?= $badgeClass ?>"><?= sanitize($reg['status']) ?></span>
                  </td>
                  <td>
                    <form method="POST" action="<?= url('admin/manage-registrations.php' . ($eventFilter ? '?event_id=' . $eventFilter : '')) ?>" style="display:flex; gap:6px; align-items:center;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="registration_id" value="<?= $reg['registration_id'] ?>">
                      <select name="status" class="form-control" style="padding:4px 8px; font-size:0.85rem; width:120px;" onchange="this.form.submit()">
                        <option value="Registered" <?= $reg['status'] === 'Registered' ? 'selected' : '' ?>>Registered</option>
                        <option value="Confirmed" <?= $reg['status'] === 'Confirmed' ? 'selected' : '' ?>>Confirmed</option>
                        <option value="Attended" <?= $reg['status'] === 'Attended' ? 'selected' : '' ?>>Attended</option>
                        <option value="Cancelled" <?= $reg['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                      </select>
                    </form>
                  </td>
                  <td>
                    <a href="<?= url('admin/manage-registrations.php?action=delete&id=' . $reg['registration_id'] . ($eventFilter ? '&event_id=' . $eventFilter : '')) ?>" 
                       class="btn btn-danger btn-sm" 
                       onclick="return confirmAction('Are you sure you want to remove this registration record?');">Remove</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="9" style="text-align:center; padding:40px; color:var(--text-muted);">
                  No event registrations found for this selection.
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
