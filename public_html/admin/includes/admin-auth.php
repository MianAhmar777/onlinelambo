<?php
// admin/includes/admin-auth.php
require_once dirname(__DIR__, 2) . '/includes/config.php';

/*
 * Centralized admin authentication.
 * Every admin page should call requireAdmin() (or requireSuperAdmin())
 * right after including this file. This is the single source of truth
 * for the auth check — do not duplicate inline checks in each page.
 *
 * Standard admin session variables (all set in admin/login.php):
 *   $_SESSION['admin_id']    — admin user ID
 *   $_SESSION['admin_name']  — admin full name
 *   $_SESSION['admin_email'] — admin email address
 *   $_SESSION['admin_role']  — 'admin' or 'superadmin'
 */

function isAdmin(): bool {
    return !empty($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (empty($_SESSION['admin_id'])) {
        redirect(SITE_URL . '/admin/login.php');
    }

    // Re-check against the DB on every request: a session started before an
    // admin was deactivated (or deleted) must not keep working until logout.
    $admin = DB::fetch("SELECT is_active FROM admins WHERE id = ?", [$_SESSION['admin_id']]);
    if (!$admin || !$admin['is_active']) {
        $_SESSION = [];
        session_destroy();
        redirect(SITE_URL . '/admin/login.php');
    }
}

function requireSuperAdmin(): void {
    requireAdmin();
    // Schema enum is 'superadmin' (no underscore). Accept both spellings
    // so existing rows and any legacy session data both work.
    $role = $_SESSION['admin_role'] ?? '';
    if ($role !== 'superadmin' && $role !== 'super_admin') {
        redirect(SITE_URL . '/admin/dashboard.php');
    }
}
