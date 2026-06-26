<?php
// age-verify.php
require_once 'includes/config.php';
if ($_POST['verified'] ?? false) {
    $_SESSION['age_verified'] = true;
}
echo json_encode(['success' => true]);
