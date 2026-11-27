<?php
/**
 * Student Profile Update Page
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireStudentLogin();

$studentId = $_SESSION['user_id'];
$pageTitle = "My Student Profile";
$errors = [];

// Fetch current student record
try {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ? LIMIT 1");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();

    if (!$student) {
        session_destroy();
        header('Location: ' . url('login.php'));
        exit;
    }
} catch (PDOException $e) {
    die("Database error loading profile.");
}

// Handle Profile Information Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? 'info';

    if ($formType === 'info') {
        $studentName = trim($_POST['student_name'] ?? '');
        $department  = trim($_POST['department'] ?? '');
        $yearOfStudy = trim($_POST['year_of_study'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');

        if (empty($studentName)) {
            $errors[] = "Full Name is required.";
        }
        if (empty($department)) {
            $errors[] = "Department is required.";
        }
        if (empty($yearOfStudy)) {
            $errors[] = "Year of study is required.";
        }
        if (empty($phone) || strlen($phone) < 7) {
            $errors[] = "A valid phone number is required.";
        }

        if (empty($errors)) {
            try {
                $updateStmt = $pdo->prepare("
                    UPDATE students 
                    SET student_name = ?, department = ?, year_of_study = ?, phone = ? 
                    WHERE student_id = ?
                ");
                $updateStmt->execute([$studentName, $department, $yearOfStudy, $phone, $studentId]);

                // Update session
                $_SESSION['user_name']     = $studentName;
                $_SESSION['department']    = $department;
                $_SESSION['year_of_study'] = $yearOfStudy;

                setFlash('success', 'Profile information updated successfully!');
                header('Location: ' . url('profile.php'));
                exit;
            } catch (PDOException $e) {
                $errors[] = "Failed to update profile due to a database error.";
            }
        }
    } elseif ($formType === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || !password_verify($currentPassword, $student['password'])) {
            $errors[] = "The current password you entered is incorrect.";
        }

        if (strlen($newPassword) < 6) {
            $errors[] = "New password must be at least 6 characters long.";
        }

        if ($newPassword !== $confirmPassword) {
            $errors[] = "New password and confirmation do not match.";
        }

        if (empty($errors)) {
            try {
                $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
                $pwdStmt = $pdo->prepare("UPDATE students SET password = ? WHERE student_id = ?");
                $pwdStmt->execute([$hashed, $studentId]);

                setFlash('success', 'Password changed successfully!');
                header('Location: ' . url('profile.php'));
                exit;
            } catch (PDOException $e) {
                $errors[] = "Failed to update password.";
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main class="section">
  <div class="container container-narrow">
    <div class="section-title-wrap" style="text-align: left; margin-bottom: 25px;">
      <a href="<?= url('student-dashboard.php') ?>" class="btn btn-secondary btn-sm" style="margin-bottom: 12px;">&larr; Back to Dashboard</a>
      <h1 class="section-title">My Account &amp; Profile</h1>
      <p class="section-desc">Manage your academic details and account security credentials.</p>
    </div>

    <?= renderFlash() ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <span class="alert-icon">&#10006;</span>
        <div class="alert-text">
          <ul style="margin: 0; padding-left: 18px;">
            <?php foreach ($errors as $err): ?>
              <li><?= sanitize($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <!-- Personal Info Card -->
    <div class="info-card">
      <h2 class="info-card-title">&#128100; Personal &amp; Academic Details</h2>
      <form method="POST" action="<?= url('profile.php') ?>">
        <?= csrfField() ?>
        <input type="hidden" name="form_type" value="info">

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Register Number</label>
            <input type="text" class="form-control" value="<?= sanitize($student['register_number']) ?>" disabled style="background:#F1F5F9; cursor:not-allowed;">
            <p class="form-hint">Register number cannot be changed once issued.</p>
          </div>

          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" class="form-control" value="<?= sanitize($student['email']) ?>" disabled style="background:#F1F5F9; cursor:not-allowed;">
            <p class="form-hint">Primary campus login email.</p>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="student_name">Full Name <span class="required">*</span></label>
            <input type="text" id="student_name" name="student_name" class="form-control" value="<?= sanitize($student['student_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="phone">Phone Number <span class="required">*</span></label>
            <input type="tel" id="phone" name="phone" class="form-control" value="<?= sanitize($student['phone']) ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="department">Department / Major <span class="required">*</span></label>
            <select id="department" name="department" class="form-control" required>
              <option value="Computer Science and Engineering" <?= $student['department'] === 'Computer Science and Engineering' ? 'selected' : '' ?>>Computer Science and Engineering</option>
              <option value="Information Technology" <?= $student['department'] === 'Information Technology' ? 'selected' : '' ?>>Information Technology</option>
              <option value="Electronics and Communication" <?= $student['department'] === 'Electronics and Communication' ? 'selected' : '' ?>>Electronics and Communication</option>
              <option value="Mechanical Engineering" <?= $student['department'] === 'Mechanical Engineering' ? 'selected' : '' ?>>Mechanical Engineering</option>
              <option value="Civil Engineering" <?= $student['department'] === 'Civil Engineering' ? 'selected' : '' ?>>Civil Engineering</option>
              <option value="Business Administration" <?= $student['department'] === 'Business Administration' ? 'selected' : '' ?>>Business Administration</option>
              <option value="Arts and Media" <?= $student['department'] === 'Arts and Media' ? 'selected' : '' ?>>Arts and Media</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="year_of_study">Year of Study <span class="required">*</span></label>
            <select id="year_of_study" name="year_of_study" class="form-control" required>
              <option value="1st Year" <?= $student['year_of_study'] === '1st Year' ? 'selected' : '' ?>>1st Year (Freshman)</option>
              <option value="2nd Year" <?= $student['year_of_study'] === '2nd Year' ? 'selected' : '' ?>>2nd Year (Sophomore)</option>
              <option value="3rd Year" <?= $student['year_of_study'] === '3rd Year' ? 'selected' : '' ?>>3rd Year (Junior)</option>
              <option value="4th Year" <?= $student['year_of_study'] === '4th Year' ? 'selected' : '' ?>>4th Year (Senior)</option>
              <option value="Post-Graduate" <?= $student['year_of_study'] === 'Post-Graduate' ? 'selected' : '' ?>>Post-Graduate</option>
            </select>
          </div>
        </div>

        <button type="submit" class="btn btn-primary">Save Profile Changes</button>
      </form>
    </div>

    <!-- Security & Password Card -->
    <div class="info-card">
      <h2 class="info-card-title">&#128274; Change Password</h2>
      <form method="POST" action="<?= url('profile.php') ?>">
        <?= csrfField() ?>
        <input type="hidden" name="form_type" value="password">

        <div class="form-group">
          <label class="form-label" for="current_password">Current Password <span class="required">*</span></label>
          <div class="input-password-group">
            <input type="password" id="current_password" name="current_password" class="form-control" required>
            <button type="button" class="password-toggle-btn" data-target="current_password">Show</button>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="new_password">New Password <span class="required">*</span></label>
            <div class="input-password-group">
              <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Min. 6 characters" required>
              <button type="button" class="password-toggle-btn" data-target="new_password">Show</button>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="confirm_password">Confirm New Password <span class="required">*</span></label>
            <div class="input-password-group">
              <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
              <button type="button" class="password-toggle-btn" data-target="confirm_password">Show</button>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-secondary">Update Password</button>
      </form>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
