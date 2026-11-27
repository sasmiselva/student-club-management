<?php
/**
 * Student Login Page
 * Student Club Management System
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// If student is already logged in, redirect to student dashboard
if (isStudent()) {
    header('Location: ' . url('student-dashboard.php'));
    exit;
}

$pageTitle = "Student Login";
$error = '';
$email = '';

// Handle Login Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both your email address and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM students WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $student = $stmt->fetch();

            if ($student && password_verify($password, $student['password'])) {
                // Prevent session fixation
                session_regenerate_id(true);

                // Set session variables
                $_SESSION['user_id']         = $student['student_id'];
                $_SESSION['user_name']       = $student['student_name'];
                $_SESSION['user_email']      = $student['email'];
                $_SESSION['register_number'] = $student['register_number'];
                $_SESSION['department']      = $student['department'];
                $_SESSION['year_of_study']   = $student['year_of_study'];
                $_SESSION['user_role']       = 'student';

                setFlash('success', 'Welcome back, ' . htmlspecialchars($student['student_name']) . '!');

                // Redirect to return URL or student dashboard
                $redirectUrl = $_SESSION['redirect_after_login'] ?? url('student-dashboard.php');
                unset($_SESSION['redirect_after_login']);
                header('Location: ' . $redirectUrl);
                exit;
            } else {
                $error = "Invalid email address or password. Please try again.";
            }
        } catch (PDOException $e) {
            $error = "An error occurred during authentication. Please try again.";
        }
    }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-header">
      <img src="<?= asset('images/logo.svg') ?>" alt="Logo" class="auth-logo">
      <h1 class="auth-title">Student Portal Login</h1>
      <p>Enter your credentials to access your club memberships and event passes.</p>
    </div>

    <?= renderFlash() ?>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error">
        <span class="alert-icon">&#10006;</span>
        <span class="alert-text"><?= sanitize($error) ?></span>
      </div>
    <?php endif; ?>

    <form id="loginForm" method="POST" action="<?= url('login.php') ?>" novalidate>
      <?= csrfField() ?>

      <div class="form-group">
        <label class="form-label" for="email">Student Email Address <span class="required">*</span></label>
        <input type="email" id="email" name="email" class="form-control" placeholder="e.g. alex@college.edu" value="<?= sanitize($email) ?>" required autofocus>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password <span class="required">*</span></label>
        <div class="input-password-group">
          <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
          <button type="button" class="password-toggle-btn" data-target="password">Show</button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 10px;">Sign In to Dashboard</button>
    </form>

    <div class="form-footer">
      Don't have a student account? <a href="<?= url('register.php') ?>"><strong>Register here</strong></a>
      <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid var(--border-color); font-size: 0.85rem;">
        Are you a college staff / admin? <a href="<?= url('admin/login.php') ?>">Administrator Login &rarr;</a>
      </div>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
