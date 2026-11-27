<?php
/**
 * Administrator Login Page
 * Student Club Management System
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// If already logged in as admin, redirect to admin dashboard
if (isAdmin()) {
    header('Location: ' . url('admin/dashboard.php'));
    exit;
}

$pageTitle = "Administrator Portal Login";
$error = '';
$email = '';

// Handle Admin Login Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both administrator email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);

                // Set admin session
                $_SESSION['user_id']    = $admin['admin_id'];
                $_SESSION['user_name']  = $admin['admin_name'];
                $_SESSION['user_email'] = $admin['email'];
                $_SESSION['user_role']  = 'admin';

                setFlash('success', 'Welcome, ' . htmlspecialchars($admin['admin_name']) . '! Administrative session active.');

                $redirect = $_SESSION['admin_redirect'] ?? url('admin/dashboard.php');
                unset($_SESSION['admin_redirect']);
                header('Location: ' . $redirect);
                exit;
            } else {
                $error = "Invalid administrator credentials. Access denied.";
            }
        } catch (PDOException $e) {
            $error = "Database authentication error. Please try again.";
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<main class="auth-wrapper" style="background: linear-gradient(135deg, #0A1C30 0%, #0F2B48 100%);">
  <div class="auth-card" style="border-top: 5px solid #EF4444;">
    <div class="auth-header">
      <div style="width: 56px; height: 56px; background: #FEF2F2; color: #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 16px;">
        &#128272;
      </div>
      <h1 class="auth-title">Administrator Portal</h1>
      <p style="color: var(--text-muted); font-size: 0.9rem;">Sign in to access system records, manage clubs, and monitor campus event registrations.</p>
    </div>

    <?= renderFlash() ?>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error">
        <span class="alert-icon">&#10006;</span>
        <span class="alert-text"><?= sanitize($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= url('admin/login.php') ?>" novalidate>
      <?= csrfField() ?>

      <div class="form-group">
        <label class="form-label" for="email">Admin Email Address <span class="required">*</span></label>
        <input type="email" id="email" name="email" class="form-control" placeholder="admin@college.edu" value="<?= sanitize($email) ?>" required autofocus>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password <span class="required">*</span></label>
        <div class="input-password-group">
          <input type="password" id="password" name="password" class="form-control" placeholder="Enter admin password" required>
          <button type="button" class="password-toggle-btn" data-target="password">Show</button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg" style="background-color: var(--primary-navy); margin-top: 15px;">Authenticate &amp; Enter Dashboard</button>
    </form>

    <div class="form-footer" style="border-top: 1px solid var(--border-color); padding-top: 16px; margin-top: 24px;">
      <small style="color: var(--text-muted);">
        Default Admin: <strong>admin@college.edu</strong> &bull; Password: <strong>Admin@123</strong>
      </small>
      <div style="margin-top: 10px;">
        <a href="<?= url('login.php') ?>">&larr; Return to Student Login</a>
      </div>
    </div>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
