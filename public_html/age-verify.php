<?php
// age-verify.php
require_once 'includes/config.php';
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false]);
    exit;
}
if ($_POST['verified'] ?? false) {
    $_SESSION['age_verified'] = true;
}
echo json_encode(['success' => true]);
