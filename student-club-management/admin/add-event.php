<?php
/**
 * Add New Event (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$pageTitle = "Schedule New Event";
$errors = [];

// Fetch clubs for dropdown
try {
    $clubList = $pdo->query("SELECT club_id, club_name FROM clubs ORDER BY club_name ASC")->fetchAll();
} catch (PDOException $e) {
    $clubList = [];
}

$formData = [
    'event_name'            => '',
    'club_id'               => '',
    'category'              => 'General',
    'description'           => '',
    'event_date'            => '',
    'event_time'            => '',
    'venue'                 => '',
    'registration_deadline' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['event_name']            = trim($_POST['event_name'] ?? '');
    $formData['club_id']               = (int)($_POST['club_id'] ?? 0);
    $formData['category']              = trim($_POST['category'] ?? 'General');
    $formData['description']           = trim($_POST['description'] ?? '');
    $formData['event_date']            = trim($_POST['event_date'] ?? '');
    $formData['event_time']            = trim($_POST['event_time'] ?? '');
    $formData['venue']                 = trim($_POST['venue'] ?? '');
    $formData['registration_deadline'] = trim($_POST['registration_deadline'] ?? '');

    // Validation
    if (empty($formData['event_name'])) {
        $errors[] = "Event Name is required.";
    }
    if ($formData['club_id'] <= 0) {
        $errors[] = "Please select the organizing club.";
    }
    if (empty($formData['description'])) {
        $errors[] = "Event description is required.";
    }
    if (empty($formData['event_date'])) {
        $errors[] = "Event date is required.";
    }
    if (empty($formData['event_time'])) {
        $errors[] = "Event time is required.";
    }
    if (empty($formData['venue'])) {
        $errors[] = "Event venue is required.";
    }
    if (empty($formData['registration_deadline'])) {
        $errors[] = "Registration deadline is required.";
    }

    // Image Upload Handling
    $imageFilename = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp  = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileSize = $_FILES['image']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (!in_array($ext, $allowedExts)) {
            $errors[] = "Invalid image format. Allowed formats: JPG, PNG, WEBP, SVG.";
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $errors[] = "Image size exceeds 2MB limit.";
        } else {
            $imageFilename = 'event_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadTarget = __DIR__ . '/../uploads/events/' . $imageFilename;

            if (!move_uploaded_file($fileTmp, $uploadTarget)) {
                $errors[] = "Failed to upload event banner.";
                $imageFilename = null;
            }
        }
    }

    // Insert into Database
    if (empty($errors)) {
        try {
            // Ensure proper datetime formatting for registration_deadline
            $deadline = $formData['registration_deadline'];
            if (strlen($deadline) === 10) {
                $deadline .= ' 23:59:59';
            }

            $stmt = $pdo->prepare("
                INSERT INTO events (club_id, event_name, description, event_date, event_time, venue, registration_deadline, category, image, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $formData['club_id'],
                $formData['event_name'],
                $formData['description'],
                $formData['event_date'],
                $formData['event_time'],
                $formData['venue'],
                $deadline,
                $formData['category'],
                $imageFilename
            ]);

            setFlash('success', 'Event "' . htmlspecialchars($formData['event_name']) . '" scheduled and published successfully!');
            header('Location: ' . url('admin/manage-events.php'));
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
      <a href="<?= url('admin/manage-events.php') ?>" class="btn btn-secondary btn-sm" style="margin-bottom:8px;">&larr; Back to Manage Events</a>
      <h1>Schedule New Campus Event</h1>
      <p style="color:var(--text-muted);">Publish a hackathon, workshop, conference, or tournament for students.</p>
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
      <form method="POST" action="<?= url('admin/add-event.php') ?>" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="event_name">Event Name <span class="required">*</span></label>
            <input type="text" id="event_name" name="event_name" class="form-control" placeholder="e.g. CodeSprint Hackathon 2026" value="<?= sanitize($formData['event_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="club_id">Organizing Club <span class="required">*</span></label>
            <select id="club_id" name="club_id" class="form-control" required>
              <option value="">-- Select Organizing Club --</option>
              <?php foreach ($clubList as $c): ?>
                <option value="<?= $c['club_id'] ?>" <?= (int)$formData['club_id'] === (int)$c['club_id'] ? 'selected' : '' ?>>
                  <?= sanitize($c['club_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Event Description <span class="required">*</span></label>
          <textarea id="description" name="description" class="form-control" placeholder="Details about the event, agenda, prizes, who can attend..." required><?= sanitize($formData['description']) ?></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="event_date">Event Date <span class="required">*</span></label>
            <input type="date" id="event_date" name="event_date" class="form-control" value="<?= sanitize($formData['event_date']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="event_time">Event Time <span class="required">*</span></label>
            <input type="time" id="event_time" name="event_time" class="form-control" value="<?= sanitize($formData['event_time']) ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="venue">Event Venue / Location <span class="required">*</span></label>
            <input type="text" id="venue" name="venue" class="form-control" placeholder="e.g. Main Auditorium / Tech Lab 2" value="<?= sanitize($formData['venue']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="registration_deadline">Registration Deadline <span class="required">*</span></label>
            <input type="date" id="registration_deadline" name="registration_deadline" class="form-control" value="<?= sanitize($formData['registration_deadline']) ?>" required>
            <p class="form-hint">Signups close automatically after this date.</p>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="category">Event Category</label>
            <select id="category" name="category" class="form-control">
              <option value="Technical" <?= $formData['category'] === 'Technical' ? 'selected' : '' ?>>Technical &amp; Coding</option>
              <option value="Cultural" <?= $formData['category'] === 'Cultural' ? 'selected' : '' ?>>Cultural &amp; Music</option>
              <option value="Sports" <?= $formData['category'] === 'Sports' ? 'selected' : '' ?>>Sports &amp; Athletics</option>
              <option value="Arts" <?= $formData['category'] === 'Arts' ? 'selected' : '' ?>>Arts &amp; Media</option>
              <option value="Academic" <?= $formData['category'] === 'Academic' ? 'selected' : '' ?>>Academic &amp; Workshop</option>
              <option value="General" <?= $formData['category'] === 'General' ? 'selected' : '' ?>>General Campus Event</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="image">Event Banner Image</label>
            <input type="file" id="image" name="image" class="form-control" accept="image/png, image/jpeg, image/webp, image/svg+xml">
            <p class="form-hint">PNG, JPG, SVG or WEBP (Max 2MB). A default banner will be used if omitted.</p>
          </div>
        </div>

        <div style="display:flex; gap:12px; margin-top:15px;">
          <button type="submit" class="btn btn-primary btn-lg">Publish Event</button>
          <a href="<?= url('admin/manage-events.php') ?>" class="btn btn-secondary btn-lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
