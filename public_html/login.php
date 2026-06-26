<?php
require_once 'includes/config.php';
require_once 'includes/auth-guard.php';
redirectIfLoggedIn();

$error = '';
$redirect = $_GET['redirect'] ?? '';
if ($redirect && (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//'))) {
    $redirect = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Security error. Please refresh the page.';
    } else {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $pass  = $_POST['password'] ?? '';

        if ($email && $pass) {
            $user = DB::fetch("SELECT * FROM users WHERE email = ?", [$email]);

            if ($user && password_verify($pass, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                $_SESSION['user_email'] = $user['email'];
                redirect($redirect ?: SITE_URL . '/');
            }
        }
        $error = 'Invalid email or password.';
    }
}

$pageTitle = 'Sign In — OnlineLambo';
include 'includes/auth-header.php';
?>

<section class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">Online<span>Lambo</span></div>
        <p class="auth-tagline">Sign in to access our premium catalog, place orders, and track deliveries.</p>

        <?php if ($error): ?>
            <div class="alert-error">
                <i class="ti ti-alert-circle"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required autofocus placeholder="you@email.com">
            </div>
            <div class="form-group">
                <label class="form-label" style="display:flex;justify-content:space-between;align-items:center">
                    <span>Password</span>
                    <a href="forgot-password.php" style="font-size:11px;font-weight:600;color:var(--gold);text-decoration:none;letter-spacing:.01em">Forgot password?</a>
                </label>
                <div style="position:relative">
                    <input type="password" name="password" id="login-pass" class="form-control" required placeholder="Your password" style="padding-right:42px">
                    <button type="button" onclick="toggleLoginPass()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-3);padding:4px;display:flex;align-items:center" aria-label="Toggle password">
                        <i class="ti ti-eye" id="login-pass-icon" style="font-size:16px"></i>
                    </button>
                </div>
            </div>
            <?php if (!empty($_GET['reset']) && $_GET['reset'] === 'done'): ?>
            <div style="background:var(--green-bg);border:1px solid #86efac;color:var(--green);padding:11px 14px;border-radius:9px;font-size:13px;margin-bottom:12px;display:flex;align-items:center;gap:8px">
                <i class="ti ti-circle-check"></i> Password reset successful. Sign in with your new password.
            </div>
            <?php endif; ?>
            <button type="submit" class="btn-primary btn-block" style="width:100%;margin-top:8px;">
                <i class="ti ti-login"></i> Sign In &amp; Continue
            </button>
        </form>
        <script>
        function toggleLoginPass(){
            const i=document.getElementById('login-pass'),ic=document.getElementById('login-pass-icon');
            i.type=i.type==='password'?'text':'password';
            ic.className=i.type==='password'?'ti ti-eye':'ti ti-eye-off';
        }
        </script>

        <div class="auth-divider">New here?</div>
        <p style="text-align:center;font-size:14px;color:var(--text-3);">
            <a href="register.php" class="auth-link">Create your account <i class="ti ti-arrow-right" style="font-size:13px;"></i></a>
        </p>

        <div class="auth-features">
            <div class="auth-feature"><i class="ti ti-shield-check"></i> Age verified 21+</div>
            <div class="auth-feature"><i class="ti ti-truck"></i> Fast Houston ship</div>
            <div class="auth-feature"><i class="ti ti-discount"></i> 15% first order</div>
            <div class="auth-feature"><i class="ti ti-lock"></i> Secure checkout</div>
        </div>
    </div>
</section>

<?php include 'includes/auth-footer.php'; ?>
