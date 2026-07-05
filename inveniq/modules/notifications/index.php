<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$active='notifications'; $title='Notifications';
$pdo = db();
if (isset($_GET['mark'])) {
    $pdo->exec("UPDATE notifications SET is_read=1");
    redirect('modules/notifications/');
}
$rows = $pdo->query("SELECT n.*, p.name AS product_name FROM notifications n LEFT JOIN products p ON p.id=n.product_id ORDER BY n.created_at DESC LIMIT 100")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Notifications</h1><a class="btn btn-grad" href="?mark=1"><i class="bi bi-check2-all"></i> Mark all read</a></div>
<div class="card"><ul class="list-unstyled mb-0">
  <?php foreach($rows as $n): ?>
    <li class="d-flex justify-content-between py-2" style="border-bottom:1px solid var(--border)">
      <span><span class="badge-status <?= e($n['type']) ?>"><?= e($n['type']) ?></span> <?= e($n['message']) ?></span>
      <small style="color:var(--muted)"><?= date('d M, H:i', strtotime($n['created_at'])) ?></small>
    </li>
  <?php endforeach; if (!$rows): ?><li class="text-muted text-center py-3">No notifications yet — run an AI scan from the dashboard.</li><?php endif; ?>
</ul></div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
