<?php
require_once dirname(__DIR__) . '/includes/config.php';
if (isAdminLoggedIn()) { redirect(SITE_URL . '/admin/dashboard.php'); }

$rawToken = trim($_GET['token'] ?? $_POST['token'] ?? '');
$email    = filter_var(trim($_GET['email'] ?? $_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$error    = '';
$admin    = null;

// Validate the token on every request (GET and POST)
if ($rawToken && $email) {
    $hashedToken = hash('sha256', $rawToken);

    $admin = DB::fetch(
        "SELECT id, name, email, reset_token, reset_expires
         FROM admins
         WHERE email = ? AND is_active = 1 AND reset_expires > NOW()
         LIMIT 1",
        [$email]
    );

    // Constant-time comparison to prevent timing attacks
    if (!$admin || !hash_equals((string)$admin['reset_token'], $hashedToken)) {
        $admin = null;
    }
}

// Handle the new-password form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid. Please start over.';
    } else {
        $pass1 = $_POST['password']  ?? '';
        $pass2 = $_POST['password2'] ?? '';

        if (strlen($pass1) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif (!preg_match('/[A-Z]/', $pass1)) {
            $error = 'Password must contain at least one uppercase letter.';
        } elseif (!preg_match('/[0-9]/', $pass1)) {
            $error = 'Password must contain at least one number.';
        } elseif ($pass1 !== $pass2) {
            $error = 'Passwords do not match.';
        } else {
            // All good — update password and clear the reset token
            DB::query(
                "UPDATE admins SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?",
                [password_hash($pass1, PASSWORD_DEFAULT), $admin['id']]
            );

            // Destroy any active admin sessions for this admin (force re-login)
            $_SESSION = [];
            session_destroy();
            session_start();

            redirect(SITE_URL . '/admin/login.php?reset=done');
        }
    }
}

$tokenInvalid = (!$rawToken || !$email || !$admin);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password — OnlineLambo Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f3f4f6;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;-webkit-font-smoothing:antialiased}
.box{background:#fff;border-radius:18px;padding:44px 40px;width:100%;max-width:420px;box-shadow:0 4px 24px rgba(0,0,0,.08);border:1px solid #e5e7eb}
.box-icon{width:56px;height:56px;background:#fff0f0;border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:20px}
.box-icon i{font-size:26px;color:#e53935}
.box-icon.invalid{background:#fefce8}
.box-icon.invalid i{color:#d97706}
.box-title{font-family:'Space Grotesk',sans-serif;font-size:1.35rem;font-weight:800;color:#18181b;margin-bottom:6px;letter-spacing:-.02em}
.box-sub{font-size:13px;color:#a1a1aa;line-height:1.6;margin-bottom:28px}

.form-label{display:block;font-size:11px;font-weight:700;color:#52525b;text-transform:uppercase;letter-spacing:.07em;margin-bottom:6px}
.input-wrap{position:relative}
.form-control{width:100%;padding:11px 14px;background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:9px;font-size:14px;color:#18181b;font-family:'Inter',sans-serif;transition:border-color .15s,box-shadow .15s}
.form-control:focus{outline:none;border-color:#e53935;box-shadow:0 0 0 3px rgba(229,57,53,.15);background:#fff}
.form-control::placeholder{color:#a1a1aa}
.form-group{margin-bottom:18px}
.form-hint{font-size:11px;color:#a1a1aa;margin-top:5px}

.toggle-pass{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#a1a1aa;padding:4px;display:flex;align-items:center}
.toggle-pass:hover{color:#e53935}

/* Password strength meter */
.strength-bar{height:4px;border-radius:2px;background:#f3f4f6;margin-top:8px;overflow:hidden}
.strength-bar-fill{height:100%;border-radius:2px;transition:width .3s,background .3s;width:0}
.strength-label{font-size:11px;margin-top:4px;color:#a1a1aa}

.btn{width:100%;padding:13px;background:linear-gradient(135deg,#e53935,#c62828);color:#fff;border:none;border-radius:9px;font-size:14px;font-weight:700;cursor:pointer;font-family:'Inter',sans-serif;transition:all .15s;margin-top:6px}
.btn:hover{filter:brightness(1.07);box-shadow:0 4px 16px rgba(229,57,53,.3);transform:translateY(-1px)}
.btn-outline{background:#fff;border:1.5px solid #e5e7eb;color:#52525b;border-radius:9px;padding:11px;font-size:13px;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;width:100%;margin-top:8px;transition:border-color .15s}
.btn-outline:hover{border-color:#e53935;color:#e53935}

.error-box{background:#fff1f2;border:1px solid #fecdd3;color:#be123c;padding:11px 14px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px}
.warn-box{background:#fef3c7;border:1px solid #fde68a;color:#b45309;padding:16px;border-radius:11px;font-size:13px;line-height:1.6;text-align:center}
.warn-box i{display:block;font-size:28px;margin-bottom:8px;color:#d97706}
.back-link{text-align:center;margin-top:22px;font-size:13px;color:#a1a1aa}
.back-link a{color:#e53935;font-weight:600;text-decoration:none}
.back-link a:hover{text-decoration:underline}

/* Requirements checklist */
.reqs{list-style:none;margin-top:8px;display:flex;flex-direction:column;gap:4px}
.reqs li{font-size:12px;color:#a1a1aa;display:flex;align-items:center;gap:6px}
.reqs li i{font-size:13px}
.reqs li.ok{color:#16a34a}
.reqs li.ok i{color:#22c55e}
</style>
</head>
<body>

<div class="box">

  <?php if ($tokenInvalid): ?>
    <!-- Invalid / expired token -->
    <div class="box-icon invalid"><i class="ti ti-link-off"></i></div>
    <div class="box-title">Link Expired</div>
    <div class="warn-box" style="text-align:left;margin-bottom:0">
      <i class="ti ti-clock-x" style="display:block;font-size:28px;margin-bottom:8px;color:#d97706"></i>
      This password reset link is <strong>invalid or has expired</strong>.
      Reset links are only valid for 30 minutes and can only be used once.
    </div>
    <div style="margin-top:20px">
      <a href="forgot-password.php" class="btn" style="display:flex;align-items:center;justify-content:center;gap:8px;text-decoration:none">
        <i class="ti ti-refresh"></i> Request a New Link
      </a>
    </div>
    <div class="back-link"><a href="login.php">← Back to Sign In</a></div>

  <?php else: ?>
    <!-- Valid token — show the form -->
    <div class="box-icon"><i class="ti ti-key"></i></div>
    <div class="box-title">Set New Password</div>
    <div class="box-sub">Hi <?= e($admin['name']) ?> — choose a strong new password for your admin account.</div>

    <?php if ($error): ?>
      <div class="error-box"><i class="ti ti-alert-circle"></i> <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate id="reset-form">
      <?= csrf_token() ?>
      <input type="hidden" name="token" value="<?= e($rawToken) ?>">
      <input type="hidden" name="email" value="<?= e($email) ?>">

      <div class="form-group">
        <label class="form-label" for="password">New Password</label>
        <div class="input-wrap">
          <input type="password" id="password" name="password" class="form-control" required
                 autocomplete="new-password" placeholder="Min. 8 characters"
                 oninput="checkStrength(this.value)"
                 style="padding-right:42px">
          <button type="button" class="toggle-pass" onclick="togglePass('password','icon1')" aria-label="Toggle password">
            <i class="ti ti-eye" id="icon1"></i>
          </button>
        </div>
        <!-- Strength bar -->
        <div class="strength-bar"><div class="strength-bar-fill" id="strength-fill"></div></div>
        <div class="strength-label" id="strength-label"></div>
        <!-- Requirements -->
        <ul class="reqs" id="reqs" style="margin-top:10px">
          <li id="req-len"><i class="ti ti-circle"></i> At least 8 characters</li>
          <li id="req-upper"><i class="ti ti-circle"></i> One uppercase letter (A-Z)</li>
          <li id="req-num"><i class="ti ti-circle"></i> One number (0-9)</li>
        </ul>
      </div>

      <div class="form-group">
        <label class="form-label" for="password2">Confirm New Password</label>
        <div class="input-wrap">
          <input type="password" id="password2" name="password2" class="form-control" required
                 autocomplete="new-password" placeholder="Repeat password"
                 oninput="checkMatch()"
                 style="padding-right:42px">
          <button type="button" class="toggle-pass" onclick="togglePass('password2','icon2')" aria-label="Toggle password">
            <i class="ti ti-eye" id="icon2"></i>
          </button>
        </div>
        <div class="form-hint" id="match-hint"></div>
      </div>

      <button type="submit" class="btn" id="submit-btn">
        <i class="ti ti-lock-check"></i> Save New Password
      </button>
      <a href="login.php" class="btn-outline" style="display:block;text-align:center;text-decoration:none;box-sizing:border-box">Cancel</a>
    </form>

    <div class="back-link" style="margin-top:16px">
      <i class="ti ti-clock" style="font-size:11px;vertical-align:middle"></i>
      Link expires at <?= date('g:i A', strtotime($admin['reset_expires'])) ?>
    </div>

  <?php endif; ?>
</div>

<script>
function togglePass(id, iconId) {
  const inp  = document.getElementById(id);
  const icon = document.getElementById(iconId);
  inp.type   = inp.type === 'password' ? 'text' : 'password';
  icon.className = inp.type === 'password' ? 'ti ti-eye' : 'ti ti-eye-off';
}

function checkStrength(val) {
  const fill  = document.getElementById('strength-fill');
  const label = document.getElementById('strength-label');
  const reqLen   = document.getElementById('req-len');
  const reqUpper = document.getElementById('req-upper');
  const reqNum   = document.getElementById('req-num');

  const hasLen   = val.length >= 8;
  const hasUpper = /[A-Z]/.test(val);
  const hasNum   = /[0-9]/.test(val);
  const hasSpec  = /[^A-Za-z0-9]/.test(val);

  setReq(reqLen,   hasLen);
  setReq(reqUpper, hasUpper);
  setReq(reqNum,   hasNum);

  const score = [hasLen, hasUpper, hasNum, hasSpec, val.length >= 12].filter(Boolean).length;
  const configs = [
    {w:'0%',   c:'#ef4444', t:''},
    {w:'25%',  c:'#ef4444', t:'Weak'},
    {w:'50%',  c:'#f97316', t:'Fair'},
    {w:'75%',  c:'#eab308', t:'Good'},
    {w:'90%',  c:'#22c55e', t:'Strong'},
    {w:'100%', c:'#16a34a', t:'Very Strong'},
  ];
  const cfg = configs[score] ?? configs[0];
  fill.style.width      = cfg.w;
  fill.style.background = cfg.c;
  label.textContent     = cfg.t;
  label.style.color     = cfg.c;

  checkMatch();
}

function setReq(el, ok) {
  el.className = ok ? 'ok' : '';
  el.querySelector('i').className = ok ? 'ti ti-circle-check' : 'ti ti-circle';
}

function checkMatch() {
  const p1   = document.getElementById('password').value;
  const p2   = document.getElementById('password2').value;
  const hint = document.getElementById('match-hint');
  if (!p2) { hint.textContent = ''; return; }
  if (p1 === p2) {
    hint.textContent = '✓ Passwords match';
    hint.style.color = '#16a34a';
  } else {
    hint.textContent = '✗ Passwords do not match';
    hint.style.color = '#dc2626';
  }
}
</script>
</body>
</html>
