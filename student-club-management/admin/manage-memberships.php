<?php
/**
 * Manage Club Memberships (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$pageTitle = "Manage Club Memberships";

// Handle Membership Revocation / Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $membershipId = (int)($_GET['id'] ?? 0);
    if ($membershipId > 0) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM club_members WHERE membership_id = ?");
            $delStmt->execute([$membershipId]);
            setFlash('success', 'Student membership removed successfully.');
        } catch (PDOException $e) {
            setFlash('error', 'Failed to remove membership: ' . $e->getMessage());
        }
    }
    header('Location: ' . url('admin/manage-memberships.php'));
    exit;
}

$clubFilter = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0;

try {
    // Fetch all clubs for dropdown filter
    $clubs = $pdo->query("SELECT club_id, club_name FROM clubs ORDER BY club_name ASC")->fetchAll();

    // Query memberships
    $sql = "
        SELECT m.membership_id, m.joined_at, 
               s.student_id, s.student_name, s.register_number, s.department, s.email,
               c.club_id, c.club_name, c.category 
        FROM club_members m 
        JOIN students s ON m.student_id = s.student_id 
        JOIN clubs c ON m.club_id = c.club_id 
    ";
    $params = [];

    if ($clubFilter > 0) {
        $sql .= " WHERE m.club_id = ?";
        $params[] = $clubFilter;
    }

    $sql .= " ORDER BY m.joined_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $memberships = $stmt->fetchAll();
} catch (PDOException $e) {
    $memberships = [];
    $clubs = [];
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/../includes/admin-nav.php';
?>

<main class="section" style="padding-top: 25px;">
  <div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:24px;">
      <div>
        <h1 style="font-size:1.85rem; margin-bottom:4px;">Manage Student Club Memberships</h1>
        <p style="color:var(--text-muted); font-size:0.95rem;">Monitor student enrollments across collegiate societies and manage roster membership.</p>
      </div>

      <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
        <form method="GET" action="<?= url('admin/manage-memberships.php') ?>" style="display:flex; gap:8px;">
          <select name="club_id" class="form-control" style="width:230px;" onchange="this.form.submit()">
            <option value="0">All Clubs (<?= count($memberships) ?>)</option>
            <?php foreach ($clubs as $c): ?>
              <option value="<?= $c['club_id'] ?>" <?= $clubFilter === (int)$c['club_id'] ? 'selected' : '' ?>>
                <?= sanitize($c['club_name']) ?>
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
              <th>Department</th>
              <th>Enrolled Club</th>
              <th>Category</th>
              <th>Joined Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($memberships)): ?>
              <?php foreach ($memberships as $mem): ?>
                <tr>
                  <td>#MEM-<?= $mem['membership_id'] ?></td>
                  <td>
                    <strong><?= sanitize($mem['student_name']) ?></strong><br>
                    <small><a href="mailto:<?= sanitize($mem['email']) ?>" style="color:var(--text-muted);"><?= sanitize($mem['email']) ?></a></small>
                  </td>
                  <td>
                    <span class="badge badge-neutral"><?= sanitize($mem['register_number']) ?></span>
                  </td>
                  <td><?= sanitize($mem['department']) ?></td>
                  <td>
                    <strong><?= sanitize($mem['club_name']) ?></strong>
                  </td>
                  <td>
                    <span class="badge badge-info"><?= sanitize($mem['category']) ?></span>
                  </td>
                  <td><?= date('M d, Y h:i A', strtotime($mem['joined_at'])) ?></td>
                  <td>
                    <a href="<?= url('admin/manage-memberships.php?action=delete&id=' . $mem['membership_id']) ?>" 
                       class="btn btn-danger btn-sm" 
                       onclick="return confirmAction('Are you sure you want to remove this student membership?');">Remove</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" style="text-align:center; padding:40px; color:var(--text-muted);">
                  No club memberships found for this selection.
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
