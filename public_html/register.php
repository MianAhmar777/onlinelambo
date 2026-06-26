<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
redirectIfLoggedIn();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security error. Please refresh and try again.';
    } else {
        $firstName = sanitize($_POST['first_name'] ?? '');
        $lastName  = sanitize($_POST['last_name'] ?? '');
        $email     = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone     = sanitize($_POST['phone'] ?? '');
        $pass      = $_POST['password'] ?? '';
        $pass2     = $_POST['password2'] ?? '';
        $ageCheck  = !empty($_POST['age_confirm']);

        if (!$firstName || !$lastName) $errors[] = 'Full name is required.';
        if (!$email) $errors[] = 'Valid email is required.';
        if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
        if (!$ageCheck) $errors[] = 'You must confirm you are 21+.';

        if (empty($errors)) {
            $exists = DB::fetch("SELECT id FROM users WHERE email = ?", [$email]);
            if ($exists) {
                $errors[] = 'An account with this email already exists.';
            } else {
                DB::query(
                    "INSERT INTO users (first_name, last_name, email, phone, password, created_at) VALUES (?,?,?,?,?, NOW())",
                    [$firstName, $lastName, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]
                );
                session_regenerate_id(true);
                $_SESSION['user_id']    = DB::lastInsertId();
                $_SESSION['user_name']  = trim($firstName . ' ' . $lastName);
                $_SESSION['user_email'] = $email;
                redirect(SITE_URL . '/');
            }
        }
    }
}

$pageTitle = 'Create Account — OnlineLambo';
include 'includes/auth-header.php';
?>

<section class="auth-page">
    <div class="auth-card" style="max-width:480px;">
        <div class="auth-logo">Online<span>Lambo</span></div>
        <p class="auth-tagline">Join Houston's premium community. Register to shop, order, and track your deliveries.</p>

        <?php foreach ($errors as $e): ?>
            <div class="alert-error">
                <i class="ti ti-alert-circle"></i> <?= e($e) ?>
            </div>
        <?php endforeach; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">First Name</label>
                    <input type="text" name="first_name" class="form-control" required placeholder="John">
                </div>
                <div class="form-group">
                    <label class="form-label">Last Name</label>
                    <input type="text" name="last_name" class="form-control" required placeholder="Doe">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="you@email.com">
            </div>
            <div class="form-group">
                <label class="form-label">Phone (optional)</label>
                <input type="tel" name="phone" class="form-control" placeholder="+1 234 567 8900">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" minlength="8" required placeholder="Min 8 chars">
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm</label>
                    <input type="password" name="password2" class="form-control" required placeholder="Repeat">
                </div>
            </div>
            <label style="display:flex;align-items:flex-start;gap:10px;font-size:13px;margin:16px 0;cursor:pointer;color:var(--text-2);">
                <input type="checkbox" name="age_confirm" value="1" required style="accent-color:var(--primary);width:18px;height:18px;margin-top:2px;">
                <span>I confirm I am <strong style="color:var(--primary);">21 years or older</strong> and agree to the terms of service.</span>
            </label>
            <button type="submit" class="btn-primary btn-block" style="width:100%;">
                <i class="ti ti-user-plus"></i> Create Account &amp; Shop
            </button>
        </form>

        <div class="auth-divider">Already registered?</div>
        <p style="text-align:center;font-size:14px;color:var(--text-3);">
            <a href="login.php" class="auth-link">Sign in instead <i class="ti ti-arrow-right"></i></a>
        </p>
    </div>
</section>

<?php include 'includes/auth-footer.php'; ?>
