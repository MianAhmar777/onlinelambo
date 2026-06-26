<?php
declare(strict_types=1);

/**
 * Redirect guests to login. Call on every store page except login/register/logout.
 */
function requireCustomerLogin(): void
{
    if (isLoggedIn()) {
        return;
    }

    $self = basename($_SERVER['PHP_SELF'] ?? '');
    $public = ['login.php', 'register.php', 'logout.php', 'age-verify.php'];
    if (in_array($self, $public, true)) {
        return;
    }

    $next = $_SERVER['REQUEST_URI'] ?? '/';
    redirect(SITE_URL . '/login.php?redirect=' . urlencode($next));
}

function redirectIfLoggedIn(string $destination = ''): void
{
    if (!isLoggedIn()) {
        return;
    }
    redirect($destination ?: SITE_URL . '/');
}
