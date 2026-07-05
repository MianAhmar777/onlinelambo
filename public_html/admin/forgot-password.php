<?php
require_once dirname(__DIR__) . '/includes/config.php';
if (isAdminLoggedIn()) { redirect(SITE_URL . '/admin/dashboard.php'); }

$sent  = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid. Refresh and try again.';
    } else {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);

        if (!$email) {
            $error = 'Please enter a valid email address.';
        } else {
            $admin = DB::fetch(
                "SELECT id, name, email, reset_expires FROM admins WHERE email = ? AND is_active = 1 LIMIT 1",
                [$email]
            );

            if ($admin) {
                // Rate-limit: block if a token was sent within the last 5 minutes
                $cooldownOk = empty($admin['reset_expires'])
                    || strtotime($admin['reset_expires']) < (time() + 25 * 60); // expires > 25 min from now means recent

                // Only block if the existing token was issued VERY recently (< 2 min ago = expires > 28 min from now)
                $tooSoon = !empty($admin['reset_expires'])
                    && strtotime($admin['reset_expires']) > (time() + 28 * 60);

                if ($tooSoon) {
                    // Still show success — don't reveal timing to potential attacker
                    $sent = true;
                } else {
                    // Generate a cryptographically secure token
                    $rawToken   = bin2hex(random_bytes(32));          // 64 hex chars
                    $hashedToken = hash('sha256', $rawToken);         // store hash; send raw
                    $expires     = date('Y-m-d H:i:s', time() + 1800); // 30 minutes

                    DB::query(
                        "UPDATE admins SET reset_token = ?, reset_expires = ? WHERE id = ?",
                        [$hashedToken, $expires, $admin['id']]
                    );

                    $resetUrl = SITE_URL . '/admin/reset-password.php?token=' . urlencode($rawToken) . '&email=' . urlencode($email);
                    $siteName = getSetting('site_name', 'OnlineLambo');
                    $adminName = e($admin['name']);

                    $subject = "[$siteName] Admin Password Reset";
                    $body    = "
<!DOCTYPE html>
<html><head><meta charset='UTF-8'></head>
<body style='font-family:Inter,Arial,sans-serif;background:#f3f4f6;margin:0;padding:30px'>
  <div style='max-width:520px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;border:1px solid #e5e7eb'>
    <div style='background:linear-gradient(135deg,#b71c1c,#e53935);padding:28px 32px;text-align:center'>
      <div style='font-family:Georgia,serif;font-size:24px;font-weight:700;color:#fff;letter-spacing:-.5px'>
        Online<em style='color:#ffd54f;font-style:normal'>Lambo</em>
      </div>
      <div style='font-size:12px;color:rgba(255,255,255,.7);margin-top:5px;text-transform:uppercase;letter-spacing:.1em'>Admin Panel</div>
    </div>
    <div style='padding:32px'>
      <h2 style='font-size:1.2rem;color:#18181b;margin-bottom:10px'>Password Reset Request</h2>
      <p style='color:#52525b;font-size:14px;line-height:1.7;margin-bottom:20px'>
        Hi $adminName,<br><br>
        We received a request to reset the password for your admin account.
        Click the button below to set a new password. This link expires in <strong>30 minutes</strong>.
      </p>
      <div style='text-align:center;margin:28px 0'>
        <a href='$resetUrl'
           style='display:inline-block;background:linear-gradient(135deg,#e53935,#c62828);color:#fff;padding:14px 32px;border-radius:9px;font-size:14px;font-weight:700;text-decoration:none;letter-spacing:.02em'>
          Reset My Password →
        </a>
      </div>
      <p style='color:#a1a1aa;font-size:12px;line-height:1.7;margin-bottom:0'>
        If you did not request this, ignore this email — your password will not change.<br>
        For security, this link will expire at <strong>" . date('g:i A', time() + 1800) . " (" . date('T') . ")</strong>.
      </p>
      <hr style='border:none;border-top:1px solid #f4f4f5;margin:20px 0'>
      <p style='color:#d1d5db;font-size:11px'>
        If the button does not work, copy and paste this URL into your browser:<br>
        <span style='color:#e53935;word-break:break-all'>$resetUrl</span>
      </p>
    </div>
    <div style='background:#fafafa;padding:16px 32px;text-align:center;font-size:11px;color:#a1a1aa;border-top:1px solid #f4f4f5'>
      © " . date('Y') . " $siteName Admin Panel · This email was sent automatically
    </div>
  </div>
</body></html>";

                    // Strip CR/LF so a stray newline in the site name can't inject extra mail headers.
                    $safeSiteName = str_replace(["\r", "\n"], '', $siteName);

                    $headers  = "MIME-Version: 1.0\r\n";
                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                    $headers .= "From: $safeSiteName <noreply@onlinelambo.com>\r\n";
                    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

                    mail($email, $subject, $body, $headers);
                }
            }

            // Always show success — prevents email enumeration
            $sent = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Forgot Password — OnlineLambo Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f3f4f6;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;-webkit-font-smoothing:antialiased}
.box{background:#fff;border-radius:18px;padding:44px 40px;width:100%;max-width:420px;box-shadow:0 4px 24px rgba(0,0,0,.08);border:1px solid #e5e7eb}
.box-icon{width:56px;height:56px;background:#fff0f0;border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:20px}
.box-icon i{font-size:26px;color:#e53935}
.box-title{font-family:'Space Grotesk',sans-serif;font-size:1.35rem;font-weight:800;color:#18181b;margin-bottom:6px;letter-spacing:-.02em}
.box-sub{font-size:13px;color:#a1a1aa;line-height:1.6;margin-bottom:28px}
.form-label{display:block;font-size:11px;font-weight:700;color:#52525b;text-transform:uppercase;letter-spacing:.07em;margin-bottom:6px}
.form-control{width:100%;padding:11px 14px;background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:9px;font-size:14px;color:#18181b;font-family:'Inter',sans-serif;transition:border-color .15s,box-shadow .15s}
.form-control:focus{outline:none;border-color:#e53935;box-shadow:0 0 0 3px rgba(229,57,53,.15);background:#fff}
.form-control::placeholder{color:#a1a1aa}
.btn{width:100%;padding:13px;background:linear-gradient(135deg,#e53935,#c62828);color:#fff;border:none;border-radius:9px;font-size:14px;font-weight:700;cursor:pointer;font-family:'Inter',sans-serif;transition:all .15s;margin-top:6px}
.btn:hover{filter:brightness(1.07);box-shadow:0 4px 16px rgba(229,57,53,.3);transform:translateY(-1px)}
.error-box{background:#fff1f2;border:1px solid #fecdd3;color:#be123c;padding:11px 14px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px}
.success-box{background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;padding:16px;border-radius:11px;font-size:13px;line-height:1.6;text-align:center}
.success-box i{display:block;font-size:32px;margin-bottom:10px;color:#22c55e}
.back-link{text-align:center;margin-top:22px;font-size:13px;color:#a1a1aa}
.back-link a{color:#e53935;font-weight:600;text-decoration:none}
.back-link a:hover{text-decoration:underline}
</style>
</head>
<body>

<div class="box">
  <div class="box-icon"><i class="ti ti-lock-open"></i></div>
  <div class="box-title">Forgot Password?</div>

  <?php if ($sent): ?>
    <div class="success-box">
      <i class="ti ti-mail-check"></i>
      <strong>Check your email</strong><br>
      If that address matches an admin account, we've sent a password reset link.
      The link expires in <strong>30 minutes</strong>.
    </div>
    <div class="back-link" style="margin-top:24px">
      <a href="login.php">← Back to Sign In</a>
    </div>

  <?php else: ?>
    <div class="box-sub">Enter your admin email address and we'll send you a link to reset your password.</div>

    <?php if ($error): ?>
      <div class="error-box"><i class="ti ti-alert-circle"></i> <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrf_token() ?>
      <div style="margin-bottom:18px">
        <label class="form-label" for="email">Admin Email</label>
        <input type="email" id="email" name="email" class="form-control" required autofocus
               placeholder="admin@onlinelambo.com"
               value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <button type="submit" class="btn">
        <i class="ti ti-send"></i> Send Reset Link
      </button>
    </form>

    <div class="back-link">
      <a href="login.php">← Back to Sign In</a>
    </div>
  <?php endif; ?>
</div>

</body>
</html>
