<?php
/**
 * Manage Students Page (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$pageTitle = "Manage Students";

// Optional server-side search
$searchQuery = trim($_GET['search'] ?? '');

try {
    $sql = "
        SELECT s.*, 
               COUNT(DISTINCT m.membership_id) AS clubs_count,
               COUNT(DISTINCT r.registration_id) AS events_count 
        FROM students s 
        LEFT JOIN club_members m ON s.student_id = m.student_id 
        LEFT JOIN event_registrations r ON s.student_id = r.student_id 
    ";
    $params = [];

    if (!empty($searchQuery)) {
        $sql .= " WHERE (s.student_name LIKE ? OR s.register_number LIKE ? OR s.email LIKE ? OR s.department LIKE ?)";
        $term = "%{$searchQuery}%";
        $params = [$term, $term, $term, $term];
    }

    $sql .= " GROUP BY s.student_id ORDER BY s.student_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    $students = [];
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/../includes/admin-nav.php';
?>

<main class="section" style="padding-top: 25px;">
  <div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:24px;">
      <div>
        <h1 style="font-size:1.85rem; margin-bottom:4px;">Enrolled Students Directory</h1>
        <p style="color:var(--text-muted); font-size:0.95rem;">Review registered collegiate accounts, monitor society involvement, and check event participation.</p>
      </div>

      <div style="display:flex; gap:12px;">
        <input type="text" id="tableSearchInput" placeholder="Search by name, roll no, or major..." class="form-control" style="width:280px;" value="<?= sanitize($searchQuery) ?>">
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
              <th>Register Number</th>
              <th>Department / Major</th>
              <th>Year</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Clubs</th>
              <th>Events</th>
              <th>Joined Date</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($students)): ?>
              <?php foreach ($students as $st): ?>
                <tr>
                  <td>#<?= $st['student_id'] ?></td>
                  <td>
                    <strong><?= sanitize($st['student_name']) ?></strong>
                  </td>
                  <td>
                    <span class="badge badge-neutral"><?= sanitize($st['register_number']) ?></span>
                  </td>
                  <td><?= sanitize($st['department']) ?></td>
                  <td><?= sanitize($st['year_of_study']) ?></td>
                  <td>
                    <a href="mailto:<?= sanitize($st['email']) ?>"><?= sanitize($st['email']) ?></a>
                  </td>
                  <td><?= sanitize($st['phone']) ?></td>
                  <td>
                    <span class="badge badge-info" title="Clubs Joined">
                      <?= (int)$st['clubs_count'] ?> clubs
                    </span>
                  </td>
                  <td>
                    <span class="badge badge-success" title="Event Registrations">
                      <?= (int)$st['events_count'] ?> events
                    </span>
                  </td>
                  <td><?= date('M d, Y', strtotime($st['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="10" style="text-align:center; padding:40px; color:var(--text-muted);">
                  No students found matching your criteria.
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
