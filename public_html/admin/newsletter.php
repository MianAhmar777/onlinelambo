<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireAdmin();

$db = DB::getInstance();

// Delete subscriber (POST + CSRF only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $db->query("DELETE FROM newsletter WHERE id = ?", [(int)($_POST['id'] ?? 0)]);
    $_SESSION['admin_flash'] = ['msg' => 'Subscriber removed.', 'type' => 'success'];
    redirect('/admin/newsletter.php');
}

// Export CSV
if (isset($_GET['export'])) {
    $subs = $db->query("SELECT email, subscribed_at FROM newsletter ORDER BY subscribed_at DESC")->fetchAll();
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="newsletter_subscribers_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Email', 'Subscribed At']);
    foreach ($subs as $s) fputcsv($out, [$s['email'], $s['subscribed_at']]);
    fclose($out);
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 30;
$search = sanitize($_GET['search'] ?? '');

$where = ['1=1']; $params = [];
if ($search) { $where[] = 'email LIKE ?'; $params[] = "%{$search}%"; }
$where_sql = implode(' AND ', $where);

$total = $db->query("SELECT COUNT(*) FROM newsletter WHERE {$where_sql}", $params)->fetchColumn();
$offset = ($page-1)*$per_page;
$subscribers = $db->query("SELECT * FROM newsletter WHERE {$where_sql} ORDER BY subscribed_at DESC LIMIT {$per_page} OFFSET {$offset}", $params)->fetchAll();
$pages = ceil($total/$per_page);

$adminPageTitle = 'Newsletter';
include 'includes/admin-header.php';
?>
<div class="admin-topbar">
    <h1>📧 Newsletter Subscribers</h1>
    <div class="admin-topbar-right">
        <a href="newsletter.php?export=1" class="btn btn-outline">⬇ Export CSV</a>
    </div>
</div>
<div class="admin-content">

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px">
    <div class="card" style="text-align:center;padding:24px">
        <div style="font-size:32px;font-weight:700;color:var(--gold)"><?= number_format($total) ?></div>
        <div style="color:var(--text-muted);margin-top:4px">Total Subscribers</div>
    </div>
    <div class="card" style="text-align:center;padding:24px">
        <div style="font-size:32px;font-weight:700;color:var(--green)"><?= $db->query("SELECT COUNT(*) FROM newsletter WHERE subscribed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn() ?></div>
        <div style="color:var(--text-muted);margin-top:4px">New (Last 30 Days)</div>
    </div>
    <div class="card" style="text-align:center;padding:24px">
        <div style="font-size:32px;font-weight:700;color:var(--blue)"><?= $db->query("SELECT COUNT(*) FROM newsletter WHERE subscribed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn() ?></div>
        <div style="color:var(--text-muted);margin-top:4px">New (Last 7 Days)</div>
    </div>
</div>

<div class="card" style="padding:16px;margin-bottom:20px">
    <form method="GET" style="display:flex;gap:10px">
        <input type="text" name="search" class="form-control" placeholder="Search email…" value="<?= e($search) ?>" style="max-width:360px">
        <button type="submit" class="btn btn-outline">Search</button>
        <?php if ($search): ?><a href="newsletter.php" class="btn btn-outline">Clear</a><?php endif; ?>
    </form>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
        <h2>Subscribers <?php if ($search): ?><small style="color:var(--text-muted);font-size:14px">– showing results for "<?= e($search) ?>"</small><?php endif; ?></h2>
        <span style="color:var(--text-muted)"><?= number_format($total) ?> total</span>
    </div>
    <?php if (empty($subscribers)): ?>
        <p style="text-align:center;color:var(--text-muted);padding:40px">No subscribers found.</p>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>#</th><th>Email</th><th>Subscribed</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($subscribers as $i => $s): ?>
        <tr>
            <td style="color:var(--text-muted)"><?= $offset + $i + 1 ?></td>
            <td><?= e($s['email']) ?></td>
            <td style="color:var(--text-muted)"><?= date('M j, Y g:i A', strtotime($s['subscribed_at'])) ?></td>
            <td>
                <form method="POST" style="display:inline;margin:0" onsubmit="return confirm('Remove subscriber?')">
                    <?= csrf_token() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Remove</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:6px;margin-top:20px">
        <?php for ($p=1;$p<=$pages;$p++): ?>
        <a href="?page=<?= $p ?><?= $search ? '&search='.urlencode($search) : '' ?>" class="btn btn-sm <?= $p===$page ? 'btn-gold' : 'btn-outline' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
</div>
<?php include 'includes/admin-footer.php'; ?>
