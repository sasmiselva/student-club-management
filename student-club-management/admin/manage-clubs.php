<?php
/**
 * Manage Clubs Page (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$pageTitle = "Manage Clubs";

// Handle Club Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $clubId = (int)($_GET['id'] ?? 0);
    if ($clubId > 0) {
        try {
            // Get logo path before deleting
            $logoStmt = $pdo->prepare("SELECT logo FROM clubs WHERE club_id = ?");
            $logoStmt->execute([$clubId]);
            $logoFile = $logoStmt->fetchColumn();

            // Delete club record (cascades to events, memberships)
            $deleteStmt = $pdo->prepare("DELETE FROM clubs WHERE club_id = ?");
            $deleteStmt->execute([$clubId]);

            // If non-default image file exists on disk, remove it
            if ($logoFile && !in_array($logoFile, ['coding-club.svg', 'robotics-club.svg', 'cultural-club.svg', 'photography-club.svg', 'sports-club.svg', 'default-club.svg'])) {
                $targetPath = __DIR__ . '/../uploads/clubs/' . $logoFile;
                if (file_exists($targetPath)) {
                    @unlink($targetPath);
                }
            }

            setFlash('success', 'Club deleted successfully along with its associated events and memberships.');
        } catch (PDOException $e) {
            setFlash('error', 'Failed to delete club: ' . $e->getMessage());
        }
    }
    header('Location: ' . url('admin/manage-clubs.php'));
    exit;
}

// Fetch All Clubs with member & event counts
try {
    $stmt = $pdo->query("
        SELECT c.*, 
               COUNT(DISTINCT m.membership_id) AS total_members,
               COUNT(DISTINCT e.event_id) AS total_events
        FROM clubs c 
        LEFT JOIN club_members m ON c.club_id = m.club_id 
        LEFT JOIN events e ON c.club_id = e.club_id 
        GROUP BY c.club_id 
        ORDER BY c.club_name ASC
    ");
    $clubs = $stmt->fetchAll();
} catch (PDOException $e) {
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
        <h1 style="font-size:1.85rem; margin-bottom:4px;">Manage Campus Clubs</h1>
        <p style="color:var(--text-muted); font-size:0.95rem;">Add new student societies, update faculty coordinators, or remove inactive clubs.</p>
      </div>

      <div style="display:flex; gap:12px;">
        <input type="text" id="tableSearchInput" placeholder="Filter clubs by name or category..." class="form-control" style="width:260px;">
        <a href="<?= url('admin/add-club.php') ?>" class="btn btn-primary">+ Add New Club</a>
      </div>
    </div>

    <?= renderFlash() ?>

    <div class="dashboard-section" style="padding:0; overflow:hidden;">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Club</th>
              <th>Category</th>
              <th>Faculty Coordinator</th>
              <th>Contact Email</th>
              <th>Members</th>
              <th>Events</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($clubs)): ?>
              <?php foreach ($clubs as $club): ?>
                <tr>
                  <td>#<?= $club['club_id'] ?></td>
                  <td>
                    <div style="display: flex; align-items: center; gap: 12px;">
                      <img src="<?= upload_url('clubs', $club['logo']) ?>" alt="Logo" class="table-thumbnail">
                      <div>
                        <strong><?= sanitize($club['club_name']) ?></strong>
                        <div style="font-size:0.8rem; color:var(--text-muted);"><?= sanitize($club['meeting_info']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="badge badge-info"><?= sanitize($club['category']) ?></span>
                  </td>
                  <td><?= sanitize($club['faculty_coordinator']) ?></td>
                  <td><a href="mailto:<?= sanitize($club['contact_email']) ?>"><?= sanitize($club['contact_email']) ?></a></td>
                  <td><strong><?= (int)$club['total_members'] ?></strong></td>
                  <td><strong><?= (int)$club['total_events'] ?></strong></td>
                  <td><?= date('M d, Y', strtotime($club['created_at'])) ?></td>
                  <td>
                    <div class="table-actions">
                      <a href="<?= url('clubs.php#club-' . $club['club_id']) ?>" target="_blank" class="btn btn-secondary btn-sm" title="Preview Public Page">&#128065;</a>
                      <a href="<?= url('admin/edit-club.php?id=' . $club['club_id']) ?>" class="btn btn-primary btn-sm">&#9998; Edit</a>
                      <a href="<?= url('admin/manage-clubs.php?action=delete&id=' . $club['club_id']) ?>" 
                         class="btn btn-danger btn-sm" 
                         onclick="return confirmAction('Are you sure you want to permanently delete \'<?= addslashes(sanitize($club['club_name'])) ?>\' and all associated records?');">&#128465; Delete</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="9" style="text-align:center; padding:40px; color:var(--text-muted);">
                  No clubs found. Click <strong>+ Add New Club</strong> to register the first student society.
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
