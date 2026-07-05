<?php
require_once dirname(__DIR__) . '/includes/config.php';
if (!isAdminLoggedIn()) { redirect(SITE_URL . '/admin/login.php'); }

$results = null;

// State-changing action: require POST + CSRF, same as every other admin
// action that mutates the database.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }

    $results = [];
    $statements = [
        // users — password reset columns
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `age_verified` TINYINT(1) DEFAULT 0",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `reset_token` VARCHAR(64) NULL",
        "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `reset_expires` DATETIME NULL",
        // admins — password reset columns
        "ALTER TABLE `admins` ADD COLUMN IF NOT EXISTS `reset_token` VARCHAR(64) NULL AFTER `last_login`",
        "ALTER TABLE `admins` ADD COLUMN IF NOT EXISTS `reset_expires` DATETIME NULL AFTER `reset_token`",
    ];

    foreach ($statements as $sql) {
        try {
            DB::query($sql, []);
            $results[] = ['ok' => true,  'sql' => $sql];
        } catch (Exception $e) {
            $results[] = ['ok' => false, 'sql' => $sql, 'err' => $e->getMessage()];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DB Migration — OnlineLambo Admin</title>
<style>
body{font-family:sans-serif;background:#f3f4f6;padding:40px;color:#18181b}
h1{font-size:1.3rem;margin-bottom:24px}
.row{display:flex;align-items:flex-start;gap:12px;background:#fff;border-radius:8px;padding:14px 16px;margin-bottom:10px;border:1px solid #e5e7eb;font-size:13px}
.ok{color:#16a34a;font-weight:700;white-space:nowrap}
.fail{color:#dc2626;font-weight:700;white-space:nowrap}
code{background:#f4f4f5;padding:2px 6px;border-radius:4px;font-size:12px;color:#3f3f46;word-break:break-all}
.err{color:#dc2626;font-size:12px;margin-top:4px}
.back{display:inline-block;margin-top:24px;padding:10px 20px;background:#e53935;color:#fff;border-radius:8px;text-decoration:none;font-weight:600;font-size:13px}
</style>
</head>
<body>
<h1>Database Migration</h1>

<?php if ($results === null): ?>
<p>This applies a fixed set of idempotent <code>ADD COLUMN IF NOT EXISTS</code> statements. Safe to re-run.</p>
<form method="POST">
    <?= csrf_token() ?>
    <button type="submit" class="back" style="border:none;cursor:pointer">Run Migration</button>
</form>
<?php else: ?>

<?php foreach ($results as $r): ?>
<div class="row">
    <span class="<?= $r['ok'] ? 'ok' : 'fail' ?>"><?= $r['ok'] ? '✓ OK' : '✗ FAIL' ?></span>
    <div>
        <code><?= htmlspecialchars($r['sql']) ?></code>
        <?php if (!$r['ok']): ?>
            <div class="err"><?= htmlspecialchars($r['err']) ?></div>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>

<?php $allOk = array_reduce($results, fn($c,$r) => $c && $r['ok'], true); ?>
<?php if ($allOk): ?>
<p style="color:#16a34a;font-weight:600;margin-top:16px">✓ All migrations applied. You can delete this file now.</p>
<?php else: ?>
<p style="color:#dc2626;font-weight:600;margin-top:16px">Some statements failed — see errors above.</p>
<?php endif; ?>

<?php endif; ?>

<a href="dashboard.php" class="back">← Back to Dashboard</a>
</body>
</html>
