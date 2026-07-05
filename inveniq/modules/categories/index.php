<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$active='categories'; $title='Categories';
$pdo = db();
if ($_SERVER['REQUEST_METHOD']==='POST' && csrf_check($_POST['csrf']??null)) {
    if (!empty($_POST['delete_id'])) {
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([(int)$_POST['delete_id']]);
    } else {
        $pdo->prepare("INSERT INTO categories (name, description) VALUES (?,?)")
            ->execute([trim($_POST['name']), trim($_POST['description'] ?? '')]);
    }
    flash('success','Categories updated.'); redirect('modules/categories/');
}
$rows = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS pcount FROM categories c ORDER BY name")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Categories</h1></div>
<div class="grid-2">
  <div class="card">
    <h3>All categories</h3>
    <table class="table"><thead><tr><th>Name</th><th>Description</th><th>Products</th><th></th></tr></thead><tbody>
    <?php foreach($rows as $r): ?>
      <tr><td><?= e($r['name']) ?></td><td><?= e($r['description']) ?></td><td><?= (int)$r['pcount'] ?></td>
        <td class="text-end"><form method="post" onsubmit="return confirm('Delete?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="delete_id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
  <form class="card" method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h3>Add category</h3>
    <div class="mb-2"><label>Name</label><input class="form-control" name="name" required></div>
    <div class="mb-3"><label>Description</label><textarea class="form-control" name="description"></textarea></div>
    <button class="btn btn-grad">Add</button>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
