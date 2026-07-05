<?php
// age-verify.php
require_once 'includes/config.php';
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false]);
    exit;
}
if ($_POST['verified'] ?? false) {
    $_SESSION['age_verified'] = true;
    // Persist for logged-in customers too, so the admin panel's customer
    // list (which reads users.age_verified) reflects reality.
    if (isLoggedIn()) {
        DB::query("UPDATE users SET age_verified = 1 WHERE id = ?", [$_SESSION['user_id']]);
    }
}
echo json_encode(['success' => true]);
