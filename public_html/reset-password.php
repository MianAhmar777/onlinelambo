<?php
require_once 'includes/config.php';
if (isLoggedIn()) { redirect(SITE_URL . '/'); }

$rawToken = trim($_GET['token'] ?? $_POST['token'] ?? '');
$email    = filter_var(trim($_GET['email'] ?? $_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$error    = '';
$user     = null;

if ($rawToken && $email) {
    $hashedToken = hash('sha256', $rawToken);

    $user = DB::fetch(
        "SELECT id, first_name, email, reset_token, reset_expires
         FROM users
         WHERE email = ? AND is_active = 1 AND reset_expires > NOW()
         LIMIT 1",
        [$email]
    );

    if (!$user || !hash_equals((string)$user['reset_token'], $hashedToken)) {
        $user = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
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
            DB::query(
                "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?",
                [password_hash($pass1, PASSWORD_DEFAULT), $user['id']]
            );

            // Clear any existing user session so they must log in fresh
            $_SESSION = [];
            session_destroy();
            session_start();

            redirect(SITE_URL . '/login.php?reset=done');
        }
    }
}

$tokenInvalid = (!$rawToken || !$email || !$user);
$pageTitle    = 'Reset Password — OnlineLambo';
include 'includes/auth-header.php';
?>

<section class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">Online<span>Lambo</span></div>

        <?php if ($tokenInvalid): ?>
            <!-- Invalid / expired token -->
            <div style="text-align:center;padding:8px 0">
                <div style="width:64px;height:64px;background:rgba(201,168,76,.08);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 18px">
                    <i class="ti ti-link-off" style="font-size:30px;color:var(--gold)"></i>
                </div>
                <h2 style="font-family:'Outfit',sans-serif;font-size:1.2rem;font-weight:700;color:var(--text);margin-bottom:10px">Link Expired</h2>
                <p style="font-size:13px;color:var(--text-3);line-height:1.7;margin-bottom:24px">
                    This password reset link is <strong style="color:var(--text-2)">invalid or has expired</strong>.
                    Reset links are valid for 30 minutes and can only be used once.
                </p>
                <a href="forgot-password.php" class="btn-primary btn-block" style="display:flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;padding:12px;border-radius:9px;margin-bottom:10px">
                    <i class="ti ti-refresh"></i> Request a New Link
                </a>
                <a href="login.php" style="font-size:13px;color:var(--gold);font-weight:600;text-decoration:none">
                    ← Back to Sign In
                </a>
            </div>

        <?php else: ?>
            <!-- Valid token — new password form -->
            <p class="auth-tagline">Hi <?= e($user['first_name']) ?> — choose a strong new password for your account.</p>

            <?php if ($error): ?>
                <div class="alert-error">
                    <i class="ti ti-alert-circle"></i> <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate id="reset-form">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($rawToken) ?>">
                <input type="hidden" name="email"  value="<?= e($email) ?>">

                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <div style="position:relative">
                        <input type="password" id="rp-pass" name="password" class="form-control" required
                               autocomplete="new-password" placeholder="Min. 8 characters"
                               oninput="rpStrength(this.value)"
                               style="padding-right:42px">
                        <button type="button" onclick="rpToggle('rp-pass','rp-icon1')"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-3);padding:4px;display:flex;align-items:center" aria-label="Toggle">
                            <i class="ti ti-eye" id="rp-icon1" style="font-size:16px"></i>
                        </button>
                    </div>
                    <!-- Strength bar -->
                    <div style="height:4px;border-radius:2px;background:rgba(255,255,255,.06);margin-top:8px;overflow:hidden">
                        <div id="rp-bar" style="height:100%;border-radius:2px;transition:width .3s,background .3s;width:0"></div>
                    </div>
                    <div id="rp-strength-label" style="font-size:11px;margin-top:4px;min-height:16px"></div>
                    <!-- Requirements -->
                    <ul style="list-style:none;margin-top:8px;display:flex;flex-direction:column;gap:4px" id="rp-reqs">
                        <li id="rp-req-len"   style="font-size:12px;color:var(--text-3);display:flex;align-items:center;gap:6px"><i class="ti ti-circle" style="font-size:13px"></i> At least 8 characters</li>
                        <li id="rp-req-upper" style="font-size:12px;color:var(--text-3);display:flex;align-items:center;gap:6px"><i class="ti ti-circle" style="font-size:13px"></i> One uppercase letter (A–Z)</li>
                        <li id="rp-req-num"   style="font-size:12px;color:var(--text-3);display:flex;align-items:center;gap:6px"><i class="ti ti-circle" style="font-size:13px"></i> One number (0–9)</li>
                    </ul>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <div style="position:relative">
                        <input type="password" id="rp-pass2" name="password2" class="form-control" required
                               autocomplete="new-password" placeholder="Repeat password"
                               oninput="rpMatch()"
                               style="padding-right:42px">
                        <button type="button" onclick="rpToggle('rp-pass2','rp-icon2')"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-3);padding:4px;display:flex;align-items:center" aria-label="Toggle">
                            <i class="ti ti-eye" id="rp-icon2" style="font-size:16px"></i>
                        </button>
                    </div>
                    <div id="rp-match" style="font-size:12px;margin-top:5px;min-height:16px"></div>
                </div>

                <button type="submit" class="btn-primary btn-block" style="width:100%;margin-top:4px">
                    <i class="ti ti-lock-check"></i> Save New Password
                </button>
                <a href="login.php" style="display:block;text-align:center;margin-top:10px;font-size:13px;color:var(--text-3);text-decoration:none">Cancel</a>
            </form>

            <p style="text-align:center;font-size:11px;color:var(--text-3);margin-top:16px">
                <i class="ti ti-clock" style="font-size:11px;vertical-align:middle"></i>
                Link expires at <?= date('g:i A', strtotime($user['reset_expires'])) ?>
            </p>
        <?php endif; ?>
    </div>
</section>

<script>
function rpToggle(id, iconId) {
    const inp  = document.getElementById(id);
    const icon = document.getElementById(iconId);
    inp.type   = inp.type === 'password' ? 'text' : 'password';
    icon.className = inp.type === 'password' ? 'ti ti-eye' : 'ti ti-eye-off';
}

function rpSetReq(el, ok) {
    el.style.color = ok ? '#22c55e' : 'var(--text-3)';
    el.querySelector('i').className = (ok ? 'ti ti-circle-check' : 'ti ti-circle') + ' ';
    el.querySelector('i').style.fontSize = '13px';
}

function rpStrength(val) {
    const bar   = document.getElementById('rp-bar');
    const label = document.getElementById('rp-strength-label');

    const hasLen   = val.length >= 8;
    const hasUpper = /[A-Z]/.test(val);
    const hasNum   = /[0-9]/.test(val);
    const hasSpec  = /[^A-Za-z0-9]/.test(val);

    rpSetReq(document.getElementById('rp-req-len'),   hasLen);
    rpSetReq(document.getElementById('rp-req-upper'), hasUpper);
    rpSetReq(document.getElementById('rp-req-num'),   hasNum);

    const score = [hasLen, hasUpper, hasNum, hasSpec, val.length >= 12].filter(Boolean).length;
    const cfg   = [
        {w:'0%',   c:'#ef4444', t:''},
        {w:'25%',  c:'#ef4444', t:'Weak'},
        {w:'50%',  c:'#f97316', t:'Fair'},
        {w:'75%',  c:'#eab308', t:'Good'},
        {w:'90%',  c:'#22c55e', t:'Strong'},
        {w:'100%', c:'#16a34a', t:'Very Strong'},
    ][score] || {w:'0%', c:'#ef4444', t:''};

    bar.style.width      = cfg.w;
    bar.style.background = cfg.c;
    label.textContent    = cfg.t;
    label.style.color    = cfg.c;

    rpMatch();
}

function rpMatch() {
    const p1   = document.getElementById('rp-pass').value;
    const p2   = document.getElementById('rp-pass2').value;
    const hint = document.getElementById('rp-match');
    if (!p2) { hint.textContent = ''; return; }
    if (p1 === p2) {
        hint.textContent = '✓ Passwords match';
        hint.style.color = '#22c55e';
    } else {
        hint.textContent = '✗ Passwords do not match';
        hint.style.color = '#dc2626';
    }
}
</script>

<?php include 'includes/auth-footer.php'; ?>
