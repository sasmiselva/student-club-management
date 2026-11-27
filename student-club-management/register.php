<?php
/**
 * Student Registration Page
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// If student is already logged in, redirect to student dashboard
if (isStudent()) {
    header('Location: ' . url('student-dashboard.php'));
    exit;
}

$pageTitle = "Student Registration";
$errors = [];
$formData = [
    'student_name'    => '',
    'register_number' => '',
    'department'      => '',
    'year_of_study'   => '',
    'email'           => '',
    'phone'           => ''
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect & sanitize POST data
    $formData['student_name']    = trim($_POST['student_name'] ?? '');
    $formData['register_number'] = strtoupper(trim($_POST['register_number'] ?? ''));
    $formData['department']      = trim($_POST['department'] ?? '');
    $formData['year_of_study']   = trim($_POST['year_of_study'] ?? '');
    $formData['email']           = strtolower(trim($_POST['email'] ?? ''));
    $formData['phone']           = trim($_POST['phone'] ?? '');
    $password                    = $_POST['password'] ?? '';
    $confirm_password            = $_POST['confirm_password'] ?? '';

    // Validate inputs
    if (empty($formData['student_name'])) {
        $errors[] = "Full Name is required.";
    }

    if (empty($formData['register_number'])) {
        $errors[] = "Register Number is required.";
    }

    if (empty($formData['department'])) {
        $errors[] = "Please select your department.";
    }

    if (empty($formData['year_of_study'])) {
        $errors[] = "Please select your year of study.";
    }

    if (empty($formData['email']) || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid email address is required.";
    }

    if (empty($formData['phone']) || strlen($formData['phone']) < 7) {
        $errors[] = "A valid phone number (minimum 7 digits) is required.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Password confirmation does not match.";
    }

    // Check for duplicate register number or email
    if (empty($errors)) {
        try {
            $checkStmt = $pdo->prepare("SELECT student_id, email, register_number FROM students WHERE email = ? OR register_number = ? LIMIT 1");
            $checkStmt->execute([$formData['email'], $formData['register_number']]);
            $existing = $checkStmt->fetch();

            if ($existing) {
                if (strtolower($existing['email']) === $formData['email']) {
                    $errors[] = "An account with this email address already exists.";
                }
                if (strtoupper($existing['register_number']) === $formData['register_number']) {
                    $errors[] = "This register number is already registered in the system.";
                }
            }
        } catch (PDOException $e) {
            $errors[] = "Database validation error. Please try again.";
        }
    }

    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $insertStmt = $pdo->prepare("
                INSERT INTO students (student_name, register_number, department, year_of_study, email, phone, password, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $insertStmt->execute([
                $formData['student_name'],
                $formData['register_number'],
                $formData['department'],
                $formData['year_of_study'],
                $formData['email'],
                $formData['phone'],
                $hashedPassword
            ]);

            setFlash('success', 'Registration successful! You can now log in with your email and password.');
            header('Location: ' . url('login.php'));
            exit;
        } catch (PDOException $e) {
            $errors[] = "Registration failed due to a server error. Please try again.";
        }
    }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main class="auth-wrapper">
  <div class="auth-card auth-card-wide">
    <div class="auth-header">
      <img src="<?= asset('images/logo.svg') ?>" alt="Logo" class="auth-logo">
      <h1 class="auth-title">Create Student Account</h1>
      <p>Register to join clubs, participate in campus events, and build your portfolio.</p>
    </div>

    <?= renderFlash() ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <span class="alert-icon">&#10006;</span>
        <div class="alert-text">
          <ul style="margin: 0; padding-left: 18px;">
            <?php foreach ($errors as $error): ?>
              <li><?= sanitize($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <form id="registrationForm" method="POST" action="<?= url('register.php') ?>" novalidate>
      <?= csrfField() ?>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="student_name">Full Name <span class="required">*</span></label>
          <input type="text" id="student_name" name="student_name" class="form-control" placeholder="e.g. Alex Johnson" value="<?= sanitize($formData['student_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="register_number">Register / Roll Number <span class="required">*</span></label>
          <input type="text" id="register_number" name="register_number" class="form-control" placeholder="e.g. CS2024001" value="<?= sanitize($formData['register_number']) ?>" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="department">Department / Major <span class="required">*</span></label>
          <select id="department" name="department" class="form-control" required>
            <option value="">-- Select Department --</option>
            <option value="Computer Science and Engineering" <?= $formData['department'] === 'Computer Science and Engineering' ? 'selected' : '' ?>>Computer Science and Engineering</option>
            <option value="Information Technology" <?= $formData['department'] === 'Information Technology' ? 'selected' : '' ?>>Information Technology</option>
            <option value="Electronics and Communication" <?= $formData['department'] === 'Electronics and Communication' ? 'selected' : '' ?>>Electronics and Communication</option>
            <option value="Mechanical Engineering" <?= $formData['department'] === 'Mechanical Engineering' ? 'selected' : '' ?>>Mechanical Engineering</option>
            <option value="Civil Engineering" <?= $formData['department'] === 'Civil Engineering' ? 'selected' : '' ?>>Civil Engineering</option>
            <option value="Business Administration" <?= $formData['department'] === 'Business Administration' ? 'selected' : '' ?>>Business Administration</option>
            <option value="Arts and Media" <?= $formData['department'] === 'Arts and Media' ? 'selected' : '' ?>>Arts and Media</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="year_of_study">Year of Study <span class="required">*</span></label>
          <select id="year_of_study" name="year_of_study" class="form-control" required>
            <option value="">-- Select Year --</option>
            <option value="1st Year" <?= $formData['year_of_study'] === '1st Year' ? 'selected' : '' ?>>1st Year (Freshman)</option>
            <option value="2nd Year" <?= $formData['year_of_study'] === '2nd Year' ? 'selected' : '' ?>>2nd Year (Sophomore)</option>
            <option value="3rd Year" <?= $formData['year_of_study'] === '3rd Year' ? 'selected' : '' ?>>3rd Year (Junior)</option>
            <option value="4th Year" <?= $formData['year_of_study'] === '4th Year' ? 'selected' : '' ?>>4th Year (Senior)</option>
            <option value="Post-Graduate" <?= $formData['year_of_study'] === 'Post-Graduate' ? 'selected' : '' ?>>Post-Graduate</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="email">Campus Email Address <span class="required">*</span></label>
          <input type="email" id="email" name="email" class="form-control" placeholder="name@college.edu" value="<?= sanitize($formData['email']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="phone">Phone Number <span class="required">*</span></label>
          <input type="tel" id="phone" name="phone" class="form-control" placeholder="e.g. 9876543210" value="<?= sanitize($formData['phone']) ?>" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="password">Create Password <span class="required">*</span></label>
          <div class="input-password-group">
            <input type="password" id="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
            <button type="button" class="password-toggle-btn" data-target="password">Show</button>
          </div>
          <p class="form-hint">At least 6 characters</p>
        </div>

        <div class="form-group">
          <label class="form-label" for="confirm_password">Confirm Password <span class="required">*</span></label>
          <div class="input-password-group">
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
            <button type="button" class="password-toggle-btn" data-target="confirm_password">Show</button>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 15px;">Complete Registration</button>
    </form>

    <div class="form-footer">
      Already have an account? <a href="<?= url('login.php') ?>"><strong>Sign in here</strong></a>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
