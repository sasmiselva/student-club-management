<?php
/**
 * Add New Club (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$pageTitle = "Add New Club";
$errors = [];

$formData = [
    'club_name'           => '',
    'category'            => '',
    'description'         => '',
    'objectives'          => '',
    'activities'          => '',
    'meeting_info'        => '',
    'faculty_coordinator' => '',
    'contact_email'       => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['club_name']           = trim($_POST['club_name'] ?? '');
    $formData['category']            = trim($_POST['category'] ?? '');
    $formData['description']         = trim($_POST['description'] ?? '');
    $formData['objectives']          = trim($_POST['objectives'] ?? '');
    $formData['activities']          = trim($_POST['activities'] ?? '');
    $formData['meeting_info']        = trim($_POST['meeting_info'] ?? '');
    $formData['faculty_coordinator'] = trim($_POST['faculty_coordinator'] ?? '');
    $formData['contact_email']       = trim($_POST['contact_email'] ?? '');

    // Validation
    if (empty($formData['club_name'])) {
        $errors[] = "Club Name is required.";
    }
    if (empty($formData['category'])) {
        $errors[] = "Please select a category.";
    }
    if (empty($formData['description'])) {
        $errors[] = "Club Description is required.";
    }
    if (empty($formData['faculty_coordinator'])) {
        $errors[] = "Faculty Coordinator is required.";
    }
    if (empty($formData['contact_email']) || !filter_var($formData['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid contact email is required.";
    }

    // Logo Upload Handling
    $logoFilename = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $fileTmp  = $_FILES['logo']['tmp_name'];
        $fileName = $_FILES['logo']['name'];
        $fileSize = $_FILES['logo']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (!in_array($ext, $allowedExts)) {
            $errors[] = "Invalid image format. Allowed formats: JPG, PNG, WEBP, SVG.";
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $errors[] = "Image size exceeds the 2MB limit.";
        } else {
            $logoFilename = 'club_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadTarget = __DIR__ . '/../uploads/clubs/' . $logoFilename;

            if (!move_uploaded_file($fileTmp, $uploadTarget)) {
                $errors[] = "Failed to upload club logo. Please check directory permissions.";
                $logoFilename = null;
            }
        }
    }

    // Insert into Database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO clubs (club_name, category, description, objectives, activities, meeting_info, faculty_coordinator, contact_email, logo, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $formData['club_name'],
                $formData['category'],
                $formData['description'],
                $formData['objectives'],
                $formData['activities'],
                $formData['meeting_info'],
                $formData['faculty_coordinator'],
                $formData['contact_email'],
                $logoFilename
            ]);

            setFlash('success', 'New club "' . htmlspecialchars($formData['club_name']) . '" created successfully!');
            header('Location: ' . url('admin/manage-clubs.php'));
            exit;
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/../includes/admin-nav.php';
?>

<main class="section" style="padding-top: 25px;">
  <div class="container container-narrow">
    <div style="margin-bottom:24px;">
      <a href="<?= url('admin/manage-clubs.php') ?>" class="btn btn-secondary btn-sm" style="margin-bottom:8px;">&larr; Back to Manage Clubs</a>
      <h1>Add New Campus Club</h1>
      <p style="color:var(--text-muted);">Create and publish a new student-led organization or society on the platform.</p>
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
      <form method="POST" action="<?= url('admin/add-club.php') ?>" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="club_name">Club Name <span class="required">*</span></label>
            <input type="text" id="club_name" name="club_name" class="form-control" placeholder="e.g. Artificial Intelligence &amp; Data Club" value="<?= sanitize($formData['club_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="category">Category <span class="required">*</span></label>
            <select id="category" name="category" class="form-control" required>
              <option value="">-- Select Category --</option>
              <option value="Technical" <?= $formData['category'] === 'Technical' ? 'selected' : '' ?>>Technical</option>
              <option value="Cultural" <?= $formData['category'] === 'Cultural' ? 'selected' : '' ?>>Cultural</option>
              <option value="Sports" <?= $formData['category'] === 'Sports' ? 'selected' : '' ?>>Sports &amp; Athletics</option>
              <option value="Arts" <?= $formData['category'] === 'Arts' ? 'selected' : '' ?>>Arts &amp; Media</option>
              <option value="Academic" <?= $formData['category'] === 'Academic' ? 'selected' : '' ?>>Academic &amp; Research</option>
              <option value="Social" <?= $formData['category'] === 'Social' ? 'selected' : '' ?>>Social &amp; Community Service</option>
              <option value="Leadership" <?= $formData['category'] === 'Leadership' ? 'selected' : '' ?>>Leadership &amp; Debate</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Club Description <span class="required">*</span></label>
          <textarea id="description" name="description" class="form-control" placeholder="A comprehensive overview of what the club does, who should join, and its main focus..." required><?= sanitize($formData['description']) ?></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="objectives">Club Objectives &amp; Mission</label>
            <textarea id="objectives" name="objectives" class="form-control" placeholder="Primary goals, skill outcomes, competition participation..."><?= sanitize($formData['objectives']) ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label" for="activities">Activities Conducted</label>
            <textarea id="activities" name="activities" class="form-control" placeholder="Weekly bootcamps, speaker sessions, project exhibitions..."><?= sanitize($formData['activities']) ?></textarea>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="faculty_coordinator">Faculty Coordinator <span class="required">*</span></label>
            <input type="text" id="faculty_coordinator" name="faculty_coordinator" class="form-control" placeholder="e.g. Dr. Jane Doe" value="<?= sanitize($formData['faculty_coordinator']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="contact_email">Club Contact Email <span class="required">*</span></label>
            <input type="email" id="contact_email" name="contact_email" class="form-control" placeholder="e.g. aiclub@college.edu" value="<?= sanitize($formData['contact_email']) ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="meeting_info">Meeting Information</label>
            <input type="text" id="meeting_info" name="meeting_info" class="form-control" placeholder="e.g. Every Friday at 4:00 PM, Lab 101" value="<?= sanitize($formData['meeting_info']) ?>">
          </div>

          <div class="form-group">
            <label class="form-label" for="logo">Club Logo / Banner Image</label>
            <input type="file" id="logo" name="logo" class="form-control" accept="image/png, image/jpeg, image/webp, image/svg+xml">
            <p class="form-hint">PNG, JPG, SVG or WEBP (Max 2MB). A default icon will be used if omitted.</p>
          </div>
        </div>

        <div style="display:flex; gap:12px; margin-top:15px;">
          <button type="submit" class="btn btn-primary btn-lg">Publish Club</button>
          <a href="<?= url('admin/manage-clubs.php') ?>" class="btn btn-secondary btn-lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
