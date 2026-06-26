<?php
// logout.php - with success message
session_start();
session_destroy();

// Redirect to login with message
header("Location: /login.php?logout=success");
exit;
?>