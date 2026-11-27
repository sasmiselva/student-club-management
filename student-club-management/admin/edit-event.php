<?php
/**
 * Edit Event (Administrator)
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($eventId <= 0) {
    setFlash('error', 'Invalid event selected.');
    header('Location: ' . url('admin/manage-events.php'));
    exit;
}

$pageTitle = "Edit Event";
$errors = [];

// Fetch Clubs for dropdown
try {
    $clubList = $pdo->query("SELECT club_id, club_name FROM clubs ORDER BY club_name ASC")->fetchAll();
    
    // Fetch Event
    $stmt = $pdo->prepare("SELECT * FROM events WHERE event_id = ? LIMIT 1");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        setFlash('error', 'Event not found.');
        header('Location: ' . url('admin/manage-events.php'));
        exit;
    }
} catch (PDOException $e) {
    die("Database query error.");
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eventName            = trim($_POST['event_name'] ?? '');
    $clubId               = (int)($_POST['club_id'] ?? 0);
    $category             = trim($_POST['category'] ?? 'General');
    $description          = trim($_POST['description'] ?? '');
    $eventDate            = trim($_POST['event_date'] ?? '');
    $eventTime            = trim($_POST['event_time'] ?? '');
    $venue                = trim($_POST['venue'] ?? '');
    $registrationDeadline = trim($_POST['registration_deadline'] ?? '');

    if (empty($eventName)) {
        $errors[] = "Event Name is required.";
    }
    if ($clubId <= 0) {
        $errors[] = "Please select the organizing club.";
    }
    if (empty($description)) {
        $errors[] = "Description is required.";
    }
    if (empty($eventDate)) {
        $errors[] = "Event Date is required.";
    }
    if (empty($eventTime)) {
        $errors[] = "Event Time is required.";
    }
    if (empty($venue)) {
        $errors[] = "Venue is required.";
    }
    if (empty($registrationDeadline)) {
        $errors[] = "Registration deadline is required.";
    }

    $imageFilename = $event['image'];

    // Handle Image Replacement
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp  = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileSize = $_FILES['image']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (!in_array($ext, $allowedExts)) {
            $errors[] = "Invalid image format. Allowed: JPG, PNG, WEBP, SVG.";
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $errors[] = "Image size exceeds 2MB limit.";
        } else {
            $newImageName = 'event_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadTarget = __DIR__ . '/../uploads/events/' . $newImageName;

            if (move_uploaded_file($fileTmp, $uploadTarget)) {
                // Remove previous custom image
                if ($imageFilename && !in_array($imageFilename, ['hacksprint.svg', 'robowars.svg', 'symphony.svg', 'photowalk.svg', 'futsal.svg', 'default-event.svg'])) {
                    @unlink(__DIR__ . '/../uploads/events/' . $imageFilename);
                }
                $imageFilename = $newImageName;
            } else {
                $errors[] = "Failed to upload new event banner.";
            }
        }
    }

    if (empty($errors)) {
        try {
            $deadline = $registrationDeadline;
            if (strlen($deadline) === 10) {
                $deadline .= ' 23:59:59';
            }

            $updateStmt = $pdo->prepare("
                UPDATE events 
                SET club_id = ?, event_name = ?, description = ?, event_date = ?, 
                    event_time = ?, venue = ?, registration_deadline = ?, category = ?, image = ? 
                WHERE event_id = ?
            ");
            $updateStmt->execute([
                $clubId,
                $eventName,
                $description,
                $eventDate,
                $eventTime,
                $venue,
                $deadline,
                $category,
                $imageFilename,
                $eventId
            ]);

            setFlash('success', 'Event "' . htmlspecialchars($eventName) . '" updated successfully!');
            header('Location: ' . url('admin/manage-events.php'));
            exit;
        } catch (PDOException $e) {
            $errors[] = "Failed to update event: " . $e->getMessage();
        }
    }

    // Retain inputs on error
    $event['event_name']            = $eventName;
    $event['club_id']               = $clubId;
    $event['category']              = $category;
    $event['description']           = $description;
    $event['event_date']            = $eventDate;
    $event['event_time']            = $eventTime;
    $event['venue']                 = $venue;
    $event['registration_deadline'] = $registrationDeadline;
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
include __DIR__ . '/../includes/admin-nav.php';
?>

<main class="section" style="padding-top: 25px;">
  <div class="container container-narrow">
    <div style="margin-bottom:24px;">
      <a href="<?= url('admin/manage-events.php') ?>" class="btn btn-secondary btn-sm" style="margin-bottom:8px;">&larr; Back to Manage Events</a>
      <h1>Edit Event: <?= sanitize($event['event_name']) ?></h1>
      <p style="color:var(--text-muted);">Modify schedule, location, registration limits, and event details.</p>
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
      <form method="POST" action="<?= url('admin/edit-event.php?id=' . $eventId) ?>" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="event_name">Event Name <span class="required">*</span></label>
            <input type="text" id="event_name" name="event_name" class="form-control" value="<?= sanitize($event['event_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="club_id">Organizing Club <span class="required">*</span></label>
            <select id="club_id" name="club_id" class="form-control" required>
              <?php foreach ($clubList as $c): ?>
                <option value="<?= $c['club_id'] ?>" <?= (int)$event['club_id'] === (int)$c['club_id'] ? 'selected' : '' ?>>
                  <?= sanitize($c['club_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Event Description <span class="required">*</span></label>
          <textarea id="description" name="description" class="form-control" required><?= sanitize($event['description']) ?></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="event_date">Event Date <span class="required">*</span></label>
            <input type="date" id="event_date" name="event_date" class="form-control" value="<?= sanitize($event['event_date']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="event_time">Event Time <span class="required">*</span></label>
            <input type="time" id="event_time" name="event_time" class="form-control" value="<?= sanitize($event['event_time']) ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="venue">Event Venue / Location <span class="required">*</span></label>
            <input type="text" id="venue" name="venue" class="form-control" value="<?= sanitize($event['venue']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="registration_deadline">Registration Deadline <span class="required">*</span></label>
            <input type="date" id="registration_deadline" name="registration_deadline" class="form-control" value="<?= date('Y-m-d', strtotime($event['registration_deadline'])) ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="category">Event Category</label>
            <select id="category" name="category" class="form-control">
              <option value="Technical" <?= ($event['category'] ?? '') === 'Technical' ? 'selected' : '' ?>>Technical &amp; Coding</option>
              <option value="Cultural" <?= ($event['category'] ?? '') === 'Cultural' ? 'selected' : '' ?>>Cultural &amp; Music</option>
              <option value="Sports" <?= ($event['category'] ?? '') === 'Sports' ? 'selected' : '' ?>>Sports &amp; Athletics</option>
              <option value="Arts" <?= ($event['category'] ?? '') === 'Arts' ? 'selected' : '' ?>>Arts &amp; Media</option>
              <option value="Academic" <?= ($event['category'] ?? '') === 'Academic' ? 'selected' : '' ?>>Academic &amp; Workshop</option>
              <option value="General" <?= ($event['category'] ?? '') === 'General' ? 'selected' : '' ?>>General Campus Event</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="image">Change Event Banner</label>
            <input type="file" id="image" name="image" class="form-control" accept="image/png, image/jpeg, image/webp, image/svg+xml">
            <p class="form-hint">Leave blank to keep current banner.</p>
          </div>
        </div>

        <!-- Current Banner Thumbnail -->
        <div style="margin-bottom:20px; display:flex; align-items:center; gap:16px; background:var(--bg-alt); padding:12px; border-radius:var(--radius-md);">
          <img src="<?= upload_url('events', $event['image']) ?>" alt="Current Banner" style="width:100px; height:60px; object-fit:cover; border-radius:var(--radius-sm); border:1px solid var(--border-color);">
          <div>
            <span style="font-size:0.85rem; font-weight:600; color:var(--text-muted);">Current Banner Image:</span>
            <div style="font-size:0.95rem; font-weight:bold;"><?= sanitize($event['image'] ?? 'Default Banner') ?></div>
          </div>
        </div>

        <div style="display:flex; gap:12px;">
          <button type="submit" class="btn btn-primary btn-lg">Update Event</button>
          <a href="<?= url('admin/manage-events.php') ?>" class="btn btn-secondary btn-lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
