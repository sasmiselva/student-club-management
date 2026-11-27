<?php
/**
 * Edit Club (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$clubId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($clubId <= 0) {
    setFlash('error', 'Invalid club requested.');
    header('Location: ' . url('admin/manage-clubs.php'));
    exit;
}

$pageTitle = "Edit Club";
$errors = [];

// Fetch Club
try {
    $stmt = $pdo->prepare("SELECT * FROM clubs WHERE club_id = ? LIMIT 1");
    $stmt->execute([$clubId]);
    $club = $stmt->fetch();

    if (!$club) {
        setFlash('error', 'Club not found.');
        header('Location: ' . url('admin/manage-clubs.php'));
        exit;
    }
} catch (PDOException $e) {
    die("Database query error.");
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clubName           = trim($_POST['club_name'] ?? '');
    $category           = trim($_POST['category'] ?? '');
    $description        = trim($_POST['description'] ?? '');
    $objectives         = trim($_POST['objectives'] ?? '');
    $activities         = trim($_POST['activities'] ?? '');
    $meetingInfo        = trim($_POST['meeting_info'] ?? '');
    $facultyCoordinator = trim($_POST['faculty_coordinator'] ?? '');
    $contactEmail       = trim($_POST['contact_email'] ?? '');

    if (empty($clubName)) {
        $errors[] = "Club Name is required.";
    }
    if (empty($category)) {
        $errors[] = "Category is required.";
    }
    if (empty($description)) {
        $errors[] = "Description is required.";
    }
    if (empty($facultyCoordinator)) {
        $errors[] = "Faculty Coordinator is required.";
    }
    if (empty($contactEmail) || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid contact email is required.";
    }

    $logoFilename = $club['logo'];

    // Handle Logo Replacement
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $fileTmp  = $_FILES['logo']['tmp_name'];
        $fileName = $_FILES['logo']['name'];
        $fileSize = $_FILES['logo']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (!in_array($ext, $allowedExts)) {
            $errors[] = "Invalid image format. Allowed: JPG, PNG, WEBP, SVG.";
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $errors[] = "Image size exceeds 2MB limit.";
        } else {
            $newLogoName = 'club_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadTarget = __DIR__ . '/../uploads/clubs/' . $newLogoName;

            if (move_uploaded_file($fileTmp, $uploadTarget)) {
                // Remove previous custom file
                if ($logoFilename && !in_array($logoFilename, ['coding-club.svg', 'robotics-club.svg', 'cultural-club.svg', 'photography-club.svg', 'sports-club.svg', 'default-club.svg'])) {
                    @unlink(__DIR__ . '/../uploads/clubs/' . $logoFilename);
                }
                $logoFilename = $newLogoName;
            } else {
                $errors[] = "Failed to upload new logo image.";
            }
        }
    }

    if (empty($errors)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE clubs 
                SET club_name = ?, category = ?, description = ?, objectives = ?, activities = ?, 
                    meeting_info = ?, faculty_coordinator = ?, contact_email = ?, logo = ? 
                WHERE club_id = ?
            ");
            $updateStmt->execute([
                $clubName,
                $category,
                $description,
                $objectives,
                $activities,
                $meetingInfo,
                $facultyCoordinator,
                $contactEmail,
                $logoFilename,
                $clubId
            ]);

            setFlash('success', 'Club "' . htmlspecialchars($clubName) . '" updated successfully!');
            header('Location: ' . url('admin/manage-clubs.php'));
            exit;
        } catch (PDOException $e) {
            $errors[] = "Failed to update club: " . $e->getMessage();
        }
    }

    // Retain input values on error
    $club['club_name']           = $clubName;
    $club['category']            = $category;
    $club['description']         = $description;
    $club['objectives']          = $objectives;
    $club['activities']          = $activities;
    $club['meeting_info']        = $meetingInfo;
    $club['faculty_coordinator'] = $facultyCoordinator;
    $club['contact_email']       = $contactEmail;
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/../includes/admin-nav.php';
?>

<main class="section" style="padding-top: 25px;">
  <div class="container container-narrow">
    <div style="margin-bottom:24px;">
      <a href="<?= url('admin/manage-clubs.php') ?>" class="btn btn-secondary btn-sm" style="margin-bottom:8px;">&larr; Back to Manage Clubs</a>
      <h1>Edit Club: <?= sanitize($club['club_name']) ?></h1>
      <p style="color:var(--text-muted);">Update organizational information, meeting schedules, and coordinator contact details.</p>
    </div>

    <?= renderFlash() ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <span class="alert-icon">&#10006;</span>
        <div class="alert-text">
          <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $err): ?>
              <li><?= sanitize($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <div class="info-card">
      <form method="POST" action="<?= url('admin/edit-club.php?id=' . $clubId) ?>" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="club_name">Club Name <span class="required">*</span></label>
            <input type="text" id="club_name" name="club_name" class="form-control" value="<?= sanitize($club['club_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="category">Category <span class="required">*</span></label>
            <select id="category" name="category" class="form-control" required>
              <option value="Technical" <?= $club['category'] === 'Technical' ? 'selected' : '' ?>>Technical</option>
              <option value="Cultural" <?= $club['category'] === 'Cultural' ? 'selected' : '' ?>>Cultural</option>
              <option value="Sports" <?= $club['category'] === 'Sports' ? 'selected' : '' ?>>Sports &amp; Athletics</option>
              <option value="Arts" <?= $club['category'] === 'Arts' ? 'selected' : '' ?>>Arts &amp; Media</option>
              <option value="Academic" <?= $club['category'] === 'Academic' ? 'selected' : '' ?>>Academic &amp; Research</option>
              <option value="Social" <?= $club['category'] === 'Social' ? 'selected' : '' ?>>Social &amp; Community Service</option>
              <option value="Leadership" <?= $club['category'] === 'Leadership' ? 'selected' : '' ?>>Leadership &amp; Debate</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Club Description <span class="required">*</span></label>
          <textarea id="description" name="description" class="form-control" required><?= sanitize($club['description']) ?></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="objectives">Objectives &amp; Mission</label>
            <textarea id="objectives" name="objectives" class="form-control"><?= sanitize($club['objectives'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label" for="activities">Activities Conducted</label>
            <textarea id="activities" name="activities" class="form-control"><?= sanitize($club['activities'] ?? '') ?></textarea>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="faculty_coordinator">Faculty Coordinator <span class="required">*</span></label>
            <input type="text" id="faculty_coordinator" name="faculty_coordinator" class="form-control" value="<?= sanitize($club['faculty_coordinator']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="contact_email">Club Contact Email <span class="required">*</span></label>
            <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?= sanitize($club['contact_email']) ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="meeting_info">Meeting Information</label>
            <input type="text" id="meeting_info" name="meeting_info" class="form-control" value="<?= sanitize($club['meeting_info']) ?>">
          </div>

          <div class="form-group">
            <label class="form-label" for="logo">Change Club Logo</label>
            <input type="file" id="logo" name="logo" class="form-control" accept="image/png, image/jpeg, image/webp, image/svg+xml">
            <p class="form-hint">Leave blank to keep current logo.</p>
          </div>
        </div>

        <!-- Current Logo Display -->
        <div style="margin-bottom:20px; display:flex; align-items:center; gap:16px; background:var(--bg-alt); padding:12px; border-radius:var(--radius-md);">
          <img src="<?= upload_url('clubs', $club['logo']) ?>" alt="Current Logo" style="width:70px; height:70px; object-fit:cover; border-radius:var(--radius-sm); border:1px solid var(--border-color);">
          <div>
            <span style="font-size:0.85rem; font-weight:600; color:var(--text-muted);">Current Logo:</span>
            <div style="font-size:0.95rem; font-weight:bold;"><?= sanitize($club['logo'] ?? 'Default Logo') ?></div>
          </div>
        </div>

        <div style="display:flex; gap:12px;">
          <button type="submit" class="btn btn-primary btn-lg">Update Club</button>
          <a href="<?= url('admin/manage-clubs.php') ?>" class="btn btn-secondary btn-lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
