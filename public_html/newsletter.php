<?php
require_once 'includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security error.']);
    exit;
}

$email = sanitize($_POST['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

$db = DB::getInstance();

// Check if already subscribed
$existing = $db->query("SELECT id FROM newsletter WHERE email = ?", [$email])->fetch();
if ($existing) {
    echo json_encode(['success' => true, 'message' => "You're already subscribed!"]);
    exit;
}

$db->query("INSERT INTO newsletter (email, subscribed_at) VALUES (?, NOW())", [$email]);
echo json_encode(['success' => true, 'message' => 'Thanks for subscribing! 🎉']);
