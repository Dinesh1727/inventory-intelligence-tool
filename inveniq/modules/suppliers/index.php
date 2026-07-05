<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$active='suppliers'; $title='Suppliers';
$pdo = db();
if ($_SERVER['REQUEST_METHOD']==='POST' && csrf_check($_POST['csrf']??null)) {
    if (!empty($_POST['delete_id'])) {
        $pdo->prepare("DELETE FROM suppliers WHERE id=?")->execute([(int)$_POST['delete_id']]);
    } else {
        $pdo->prepare("INSERT INTO suppliers (name,email,phone,address) VALUES (?,?,?,?)")
            ->execute([trim($_POST['name']),trim($_POST['email']??''),trim($_POST['phone']??''),trim($_POST['address']??'')]);
    }
    flash('success','Suppliers updated.'); redirect('modules/suppliers/');
}
$rows = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Suppliers</h1></div>
<div class="grid-2">
  <div class="card">
    <h3>Vendor directory</h3>
    <table class="table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th></th></tr></thead><tbody>
    <?php foreach($rows as $r): ?>
      <tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['phone']) ?></td>
        <td class="text-end"><form method="post" onsubmit="return confirm('Delete?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="delete_id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
  <form class="card" method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h3>New supplier</h3>
    <div class="mb-2"><label>Name</label><input class="form-control" name="name" required></div>
    <div class="mb-2"><label>Email</label><input class="form-control" name="email" type="email"></div>
    <div class="mb-2"><label>Phone</label><input class="form-control" name="phone"></div>
    <div class="mb-3"><label>Address</label><textarea class="form-control" name="address"></textarea></div>
    <button class="btn btn-grad">Add</button>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
