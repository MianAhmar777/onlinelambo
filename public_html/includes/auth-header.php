<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = $pageTitle ?? 'OnlineLambo';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_value(), ENT_QUOTES) ?>">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='16' fill='%23C41230'/><text y='.9em' font-size='72' x='50%' text-anchor='middle' font-family='Arial,sans-serif' font-weight='900' fill='white'>L</text></svg>">
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/premium.css">
</head>
<body class="auth-body">
<!-- Age verification gate: hidden by default, shown by main.js unless
     localStorage already has age_verified=1 (see assets/js/main.js). -->
<div id="age-gate" role="dialog" aria-modal="true" aria-labelledby="age-gate-title">
  <div class="age-gate-card">
    <div class="age-gate-logo">Online<span>Lambo</span></div>
    <h2 id="age-gate-title">You must be 21+ to enter</h2>
    <p>This site sells age-restricted products. Please confirm your age to continue.</p>
    <div class="age-gate-actions">
      <button type="button" class="btn-glow" onclick="ageVerify()">I am 21 or older — Enter</button>
      <a href="https://www.google.com" class="age-gate-exit">I am under 21 — Exit</a>
    </div>
  </div>
</div>
<div class="bg-mesh" aria-hidden="true"></div>
<div class="bg-orbs" aria-hidden="true">
  <span class="orb orb-1"></span>
  <span class="orb orb-2"></span>
  <span class="orb orb-3"></span>
</div>
