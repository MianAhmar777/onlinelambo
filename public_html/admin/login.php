<?php
require_once dirname(__DIR__) . '/includes/config.php';
if (isAdminLoggedIn()) { redirect(SITE_URL . '/admin/dashboard.php'); }

// Simple rate-limit: track failed attempts in session (resets on browser restart)
if (!isset($_SESSION['admin_login_fails'])) $_SESSION['admin_login_fails'] = 0;
if (!isset($_SESSION['admin_login_locked_until'])) $_SESSION['admin_login_locked_until'] = 0;

$locked    = time() < $_SESSION['admin_login_locked_until'];
$lockSecs  = max(0, $_SESSION['admin_login_locked_until'] - time());
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$locked) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid. Refresh the page and try again.';
    } else {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $pass  = $_POST['password'] ?? '';

        if ($email && $pass) {
            $admin = DB::fetch(
                "SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1",
                [$email]
            );

            if ($admin && password_verify($pass, $admin['password'])) {
                // Successful login — reset fail counter
                $_SESSION['admin_login_fails'] = 0;
                $_SESSION['admin_login_locked_until'] = 0;
                session_regenerate_id(true);

                $_SESSION['admin_id']    = $admin['id'];
                $_SESSION['admin_name']  = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role']  = $admin['role'];

                if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
                    DB::query("UPDATE admins SET password = ? WHERE id = ?",
                        [password_hash($pass, PASSWORD_DEFAULT), $admin['id']]);
                }
                DB::query("UPDATE admins SET last_login = NOW() WHERE id = ?", [$admin['id']]);
                redirect(SITE_URL . '/admin/dashboard.php');
            }
        }

        // Failed — increment counter and lock after 5 attempts
        $_SESSION['admin_login_fails']++;
        if ($_SESSION['admin_login_fails'] >= 5) {
            $_SESSION['admin_login_locked_until'] = time() + 300; // 5-min lockout
            $error = 'Too many failed attempts. Account locked for 5 minutes.';
        } else {
            $remaining = 5 - $_SESSION['admin_login_fails'];
            $error = 'Invalid email or password.' . ($remaining <= 2 ? " $remaining attempt(s) remaining." : '');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — OnlineLambo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f3f4f6;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;-webkit-font-smoothing:antialiased}

.login-split{display:flex;width:100%;max-width:880px;min-height:520px;border-radius:20px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.15)}

/* Left — red brand panel */
.login-brand{flex:1;background:linear-gradient(160deg,#b71c1c 0%,#e53935 50%,#c62828 100%);padding:48px 40px;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden}
.login-brand::before{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E")}
.brand-logo{font-family:'Space Grotesk',sans-serif;font-size:26px;font-weight:800;color:#fff;letter-spacing:-.02em;position:relative}
.brand-logo span{opacity:.7}
.brand-tagline{position:relative}
.brand-tagline h2{font-family:'Space Grotesk',sans-serif;font-size:1.6rem;font-weight:800;color:#fff;line-height:1.25;margin-bottom:10px}
.brand-tagline p{font-size:13px;color:rgba(255,255,255,.65);line-height:1.7}
.brand-dots{display:flex;gap:8px;position:relative}
.brand-dots span{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.3)}
.brand-dots span:first-child{background:#fff}

/* Right — white form panel */
.login-form-wrap{width:380px;flex-shrink:0;background:#fff;padding:44px 40px;display:flex;flex-direction:column;justify-content:center}
.form-title{font-family:'Space Grotesk',sans-serif;font-size:1.4rem;font-weight:800;color:#18181b;margin-bottom:4px;letter-spacing:-.02em}
.form-sub{font-size:13px;color:#a1a1aa;margin-bottom:28px}

.form-group{margin-bottom:18px}
.form-label{display:block;font-size:11px;font-weight:700;color:#52525b;text-transform:uppercase;letter-spacing:.07em;margin-bottom:6px}
.input-wrap{position:relative}
.form-control{width:100%;padding:11px 14px;background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:9px;font-size:14px;color:#18181b;font-family:'Inter',sans-serif;transition:border-color .15s,box-shadow .15s}
.form-control:focus{outline:none;border-color:#e53935;box-shadow:0 0 0 3px rgba(229,57,53,.15);background:#fff}
.form-control::placeholder{color:#a1a1aa}
.toggle-pass{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#a1a1aa;padding:4px;display:flex;align-items:center}
.toggle-pass:hover{color:#e53935}

.btn-login{width:100%;padding:13px;background:linear-gradient(135deg,#e53935,#c62828);color:#fff;border:none;border-radius:9px;font-size:14px;font-weight:700;cursor:pointer;margin-top:6px;font-family:'Inter',sans-serif;transition:all .15s;letter-spacing:.02em}
.btn-login:hover{filter:brightness(1.07);box-shadow:0 4px 16px rgba(229,57,53,.35);transform:translateY(-1px)}
.btn-login:active{transform:scale(.98)}
.btn-login:disabled{opacity:.6;cursor:not-allowed;filter:none;transform:none}

.error-box{background:#fff1f2;border:1px solid #fecdd3;color:#be123c;padding:11px 14px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px}
.lock-box{background:#fef3c7;border:1px solid #fde68a;color:#b45309;padding:11px 14px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px}

.forgot-link{text-align:right;margin-top:-10px;margin-bottom:18px}
.forgot-link a{font-size:12px;color:#e53935;font-weight:600;text-decoration:none}
.forgot-link a:hover{text-decoration:underline}

.login-footer{margin-top:28px;padding-top:20px;border-top:1px solid #f4f4f5;display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#a1a1aa}
.login-footer a{color:#e53935;font-weight:500;text-decoration:none}
.login-footer a:hover{text-decoration:underline}

@media(max-width:640px){
  .login-split{flex-direction:column;max-width:420px}
  .login-brand{min-height:160px;padding:28px 24px}
  .login-form-wrap{width:100%;padding:32px 24px}
  .brand-tagline h2{font-size:1.2rem}
}
</style>
</head>
<body>

<div class="login-split">
  <!-- Brand panel -->
  <div class="login-brand">
    <div class="brand-logo">Online<span>Lambo</span></div>
    <div class="brand-tagline">
      <h2>Welcome back, Admin</h2>
      <p>Sign in to manage your store, orders, products, and customers from one place.</p>
    </div>
    <div class="brand-dots">
      <span></span><span></span><span></span>
    </div>
  </div>

  <!-- Form panel -->
  <div class="login-form-wrap">
    <div class="form-title">Sign In</div>
    <div class="form-sub">Admin Control Panel</div>

    <?php if ($locked): ?>
      <div class="lock-box">
        <i class="ti ti-lock"></i>
        Account locked. Try again in <?= $lockSecs ?> seconds.
      </div>
    <?php elseif ($error): ?>
      <div class="error-box">
        <i class="ti ti-alert-circle"></i>
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($_GET['reset']) === 'done'): ?>
      <div style="background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;padding:11px 14px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px">
        <i class="ti ti-circle-check"></i> Password reset successful. Please sign in.
      </div>
    <?php endif; ?>

    <?php if (!empty($_GET['reset']) && $_GET['reset'] === 'done'): ?>
      <div style="background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;padding:11px 14px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px">
        <i class="ti ti-circle-check"></i> Password reset successful. Please sign in with your new password.
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrf_token() ?>

      <div class="form-group">
        <label class="form-label" for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" required
               autofocus autocomplete="email"
               placeholder="admin@onlinelambo.com"
               value="<?= e($_POST['email'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <div class="input-wrap">
          <input type="password" id="password" name="password" class="form-control" required
                 autocomplete="current-password" placeholder="••••••••"
                 style="padding-right:42px">
          <button type="button" class="toggle-pass" onclick="togglePass()" title="Show/hide password" aria-label="Toggle password visibility">
            <i class="ti ti-eye" id="pass-icon"></i>
          </button>
        </div>
      </div>

      <div class="forgot-link">
        <a href="forgot-password.php">Forgot password?</a>
      </div>

      <button type="submit" class="btn-login" <?= $locked ? 'disabled' : '' ?>>
        <i class="ti ti-login"></i> Sign In to Admin
      </button>
    </form>

    <div class="login-footer">
      <a href="<?= SITE_URL ?>">← Back to Store</a>
      <span>OnlineLambo © <?= date('Y') ?></span>
    </div>
  </div>
</div>

<script>
function togglePass() {
  const inp  = document.getElementById('password');
  const icon = document.getElementById('pass-icon');
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.className = 'ti ti-eye-off';
  } else {
    inp.type = 'password';
    icon.className = 'ti ti-eye';
  }
}
</script>
</body>
</html>
