<?php
require_once 'includes/config.php';
if (isLoggedIn()) { redirect(SITE_URL . '/'); }

$sent  = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid. Please refresh and try again.';
    } else {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);

        if (!$email) {
            $error = 'Please enter a valid email address.';
        } else {
            $user = DB::fetch(
                "SELECT id, first_name, email, reset_expires FROM users WHERE email = ? AND is_active = 1 LIMIT 1",
                [$email]
            );

            if ($user) {
                // Rate-limit: don't allow a new token within 2 minutes of the last one
                $tooSoon = !empty($user['reset_expires'])
                    && strtotime($user['reset_expires']) > (time() + 28 * 60);

                if (!$tooSoon) {
                    $rawToken    = bin2hex(random_bytes(32));
                    $hashedToken = hash('sha256', $rawToken);
                    $expires     = date('Y-m-d H:i:s', time() + 1800); // 30 minutes

                    DB::query(
                        "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?",
                        [$hashedToken, $expires, $user['id']]
                    );

                    $resetUrl  = SITE_URL . '/reset-password.php?token=' . urlencode($rawToken) . '&email=' . urlencode($email);
                    $siteName  = getSetting('site_name', 'OnlineLambo');
                    $firstName = e($user['first_name']);
                    $expTime   = date('g:i A', time() + 1800);

                    $subject = "[$siteName] Reset Your Password";
                    $body    = "
<!DOCTYPE html>
<html><head><meta charset='UTF-8'></head>
<body style='font-family:Inter,Arial,sans-serif;background:#0a0a0a;margin:0;padding:30px'>
  <div style='max-width:520px;margin:0 auto;background:#111;border-radius:16px;overflow:hidden;border:1px solid #1a1a1a'>
    <div style='background:linear-gradient(135deg,#1a1400,#111);padding:28px 32px;text-align:center;border-bottom:1px solid #2a2200'>
      <div style='font-family:Georgia,serif;font-size:24px;font-weight:700;color:#fff;letter-spacing:-.5px'>
        Online<em style='color:#C9A84C;font-style:normal'>Lambo</em>
      </div>
      <div style='font-size:12px;color:rgba(255,255,255,.5);margin-top:5px;text-transform:uppercase;letter-spacing:.1em'>Password Reset</div>
    </div>
    <div style='padding:32px'>
      <h2 style='font-size:1.2rem;color:#fff;margin-bottom:10px'>Reset Your Password</h2>
      <p style='color:#888;font-size:14px;line-height:1.7;margin-bottom:20px'>
        Hi $firstName,<br><br>
        We received a request to reset the password for your OnlineLambo account.
        Click the button below to create a new password.
        This link is valid for <strong style='color:#C9A84C'>30 minutes</strong>.
      </p>
      <div style='text-align:center;margin:28px 0'>
        <a href='$resetUrl'
           style='display:inline-block;background:#C9A84C;color:#000;padding:14px 32px;border-radius:9px;font-size:14px;font-weight:700;text-decoration:none;letter-spacing:.02em'>
          Reset My Password →
        </a>
      </div>
      <p style='color:#555;font-size:12px;line-height:1.7'>
        If you didn't request this, you can safely ignore this email — your password won't change.<br>
        Link expires at <strong style='color:#aaa'>$expTime</strong>.
      </p>
      <hr style='border:none;border-top:1px solid #1a1a1a;margin:20px 0'>
      <p style='color:#333;font-size:11px'>
        If the button doesn't work, paste this link into your browser:<br>
        <span style='color:#C9A84C;word-break:break-all'>$resetUrl</span>
      </p>
    </div>
    <div style='background:#050505;padding:16px 32px;text-align:center;font-size:11px;color:#333;border-top:1px solid #111'>
      © " . date('Y') . " $siteName · Houston, TX · Must be 21+ to purchase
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

$pageTitle = 'Forgot Password — OnlineLambo';
include 'includes/auth-header.php';
?>

<section class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">Online<span>Lambo</span></div>

        <?php if ($sent): ?>
            <!-- Success state -->
            <div style="text-align:center;padding:8px 0">
                <div style="width:64px;height:64px;background:rgba(201,168,76,.12);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 18px">
                    <i class="ti ti-mail-check" style="font-size:30px;color:var(--gold)"></i>
                </div>
                <h2 style="font-family:'Outfit',sans-serif;font-size:1.25rem;font-weight:700;color:var(--text);margin-bottom:10px">Check your inbox</h2>
                <p style="font-size:13px;color:var(--text-3);line-height:1.7;margin-bottom:24px">
                    If that email matches an account, we've sent a password reset link.
                    The link expires in <strong style="color:var(--text-2)">30 minutes</strong>.
                </p>
                <div style="background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:10px;padding:14px;font-size:12px;color:var(--text-3);text-align:left;line-height:1.7;margin-bottom:20px">
                    <i class="ti ti-info-circle" style="color:var(--gold);vertical-align:middle"></i>
                    <strong style="color:var(--text-2)">Didn't get it?</strong> Check your spam folder.
                    Wait 2 minutes before requesting another link.
                </div>
                <a href="forgot-password.php" style="display:block;padding:11px;border:1.5px solid var(--border-2);border-radius:9px;font-size:13px;font-weight:600;color:var(--text-2);text-decoration:none;text-align:center;margin-bottom:10px">
                    <i class="ti ti-refresh"></i> Send another link
                </a>
                <a href="login.php" style="font-size:13px;color:var(--gold);font-weight:600;text-decoration:none">
                    ← Back to Sign In
                </a>
            </div>

        <?php else: ?>
            <!-- Request form -->
            <p class="auth-tagline">Enter your email and we'll send a link to reset your password.</p>

            <?php if ($error): ?>
                <div class="alert-error">
                    <i class="ti ti-alert-circle"></i> <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required autofocus
                           placeholder="you@email.com"
                           value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <button type="submit" class="btn-primary btn-block" style="width:100%;margin-top:4px">
                    <i class="ti ti-send"></i> Send Reset Link
                </button>
            </form>

            <div class="auth-divider">Remember it?</div>
            <p style="text-align:center;font-size:14px;color:var(--text-3)">
                <a href="login.php" class="auth-link">← Back to Sign In</a>
            </p>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/auth-footer.php'; ?>
