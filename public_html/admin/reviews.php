<?php
require_once '../includes/config.php';
require_once 'includes/admin-auth.php';
requireAdmin();

$db = DB::getInstance();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Approve (POST + CSRF only)
if ($action === 'approve' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    $db->query("UPDATE reviews SET is_approved = 1 WHERE id = ?", [$id]);
    $_SESSION['admin_flash'] = ['msg' => 'Review approved.', 'type' => 'success'];
    redirect('/admin/reviews.php');
}

// Reject / delete (POST + CSRF only)
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
    $id = (int)($_POST['id'] ?? 0);
    $db->query("DELETE FROM reviews WHERE id = ?", [$id]);
    $_SESSION['admin_flash'] = ['msg' => 'Review deleted.', 'type' => 'success'];
    redirect('/admin/reviews.php');
}

$filter = sanitize($_GET['filter'] ?? 'pending');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;

$where = ['1=1']; $params = [];
if ($filter === 'pending') { $where[] = 'r.is_approved = 0'; }
elseif ($filter === 'approved') { $where[] = 'r.is_approved = 1'; }
$where_sql = implode(' AND ', $where);

$total = $db->query("SELECT COUNT(*) FROM reviews r WHERE {$where_sql}", $params)->fetchColumn();
$offset = ($page-1)*$per_page;
$reviews = $db->query("
    SELECT r.*, p.name as product_name, CONCAT(u.first_name,' ',u.last_name) as user_name, u.email as user_email
    FROM reviews r
    LEFT JOIN products p ON p.id = r.product_id
    LEFT JOIN users u ON u.id = r.user_id
    WHERE {$where_sql}
    ORDER BY r.created_at DESC
    LIMIT {$per_page} OFFSET {$offset}
", $params)->fetchAll();
$pages = ceil($total / $per_page);

$pending_count = $db->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
$approved_count = $db->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 1")->fetchColumn();

$adminPageTitle = 'Reviews';
include 'includes/admin-header.php';
?>
<div class="admin-topbar">
    <h1>⭐ Reviews</h1>
    <div class="admin-topbar-right">
        <?php if ($pending_count > 0): ?>
        <span class="badge badge-yellow"><?= $pending_count ?> pending</span>
        <?php endif; ?>
    </div>
</div>
<div class="admin-content">

<!-- Filter Tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px">
    <a href="reviews.php?filter=pending" class="btn btn-sm <?= $filter === 'pending' ? 'btn-gold' : 'btn-outline' ?>">
        Pending <span class="badge badge-yellow" style="margin-left:4px"><?= $pending_count ?></span>
    </a>
    <a href="reviews.php?filter=approved" class="btn btn-sm <?= $filter === 'approved' ? 'btn-gold' : 'btn-outline' ?>">
        Approved <span class="badge badge-green" style="margin-left:4px"><?= $approved_count ?></span>
    </a>
    <a href="reviews.php?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-gold' : 'btn-outline' ?>">All</a>
</div>

<div class="card">
    <?php if (empty($reviews)): ?>
        <p style="text-align:center;color:var(--text-muted);padding:40px">No reviews in this category.</p>
    <?php else: ?>
    <?php foreach ($reviews as $r): ?>
    <div style="border-bottom:1px solid var(--border);padding:20px 0;display:grid;grid-template-columns:1fr auto;gap:16px" class="review-item">
        <div>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px">
                <div style="color:#f5b400;font-size:18px"><?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5-$r['rating']) ?></div>
                <strong><?= e($r['user_name'] ?? 'Guest') ?></strong>
                <span style="color:var(--text-muted);font-size:12px"><?= e($r['user_email'] ?? '') ?></span>
                <span style="color:var(--text-muted);font-size:12px"><?= date('M j, Y', strtotime($r['created_at'])) ?></span>
            </div>
            <div style="margin-bottom:6px">
                <span style="color:var(--text-muted)">Product:</span>
                <a href="../product.php?id=<?= $r['product_id'] ?>" target="_blank" style="color:var(--gold)"><?= e($r['product_name']) ?></a>
            </div>
            <?php if ($r['title'] ?? ''): ?>
            <p style="font-weight:600;margin-bottom:4px"><?= e($r['title']) ?></p>
            <?php endif; ?>
            <p style="color:var(--text-muted);line-height:1.6"><?= e($r['body']) ?></p>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;min-width:100px">
            <span class="badge <?= $r['is_approved'] ? 'badge-green' : 'badge-yellow' ?>"><?= $r['is_approved'] ? 'Approved' : 'Pending' ?></span>
            <?php if (!$r['is_approved']): ?>
            <form method="POST" action="reviews.php?action=approve" style="display:inline">
                <?= csrf_token() ?>
                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button type="submit" class="btn btn-sm btn-gold" style="width:100%">Approve</button>
            </form>
            <?php endif; ?>
            <form method="POST" action="reviews.php?action=delete" style="display:inline" onsubmit="return confirm('Delete this review?')">
                <?= csrf_token() ?>
                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" style="width:100%">Delete</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php if ($pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:6px;margin-top:20px">
        <?php for ($p=1;$p<=$pages;$p++): ?>
        <a href="?filter=<?= $filter ?>&page=<?= $p ?>" class="btn btn-sm <?= $p===$page ? 'btn-gold' : 'btn-outline' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

</div>
<?php include 'includes/admin-footer.php'; ?>
