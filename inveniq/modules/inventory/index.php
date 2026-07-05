<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$active='inventory'; $title='Inventory';
$pdo = db();

if ($_SERVER['REQUEST_METHOD']==='POST' && csrf_check($_POST['csrf']??null)) {
    $pid = (int)$_POST['product_id']; $type = $_POST['type']==='OUT'?'OUT':'IN';
    $qty = max(1,(int)$_POST['quantity']); $note = trim($_POST['note'] ?? '');
    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO inventory_transactions (product_id,type,quantity,note,created_at) VALUES (?,?,?,?,NOW())")
            ->execute([$pid,$type,$qty,$note]);
        $delta = $type==='IN' ? $qty : -$qty;
        $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock + ?) WHERE id=?")->execute([$delta,$pid]);

        // If OUT, also create a sales row (simplified)
        if ($type==='OUT') {
            $price = (float)$pdo->query("SELECT sell_price FROM products WHERE id=$pid")->fetchColumn();
            $pdo->prepare("INSERT INTO sales (product_id,quantity,unit_price,total_amount,sale_date) VALUES (?,?,?,?,CURDATE())")
                ->execute([$pid,$qty,$price,$price*$qty]);
        }
        $pdo->commit();
        flash('success','Transaction recorded.');
    } catch (Throwable $e) { $pdo->rollBack(); flash('error',$e->getMessage()); }
    redirect('modules/inventory/');
}

$products = $pdo->query("SELECT id,name,sku,stock FROM products ORDER BY name")->fetchAll();
$tx = $pdo->query("SELECT t.*, p.name AS product_name FROM inventory_transactions t JOIN products p ON p.id=t.product_id ORDER BY t.created_at DESC LIMIT 50")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Inventory movements</h1><div class="sub">Record incoming / outgoing stock and view history.</div></div>
<div class="grid-2">
  <form class="card" method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h3><i class="bi bi-arrow-left-right"></i> New transaction</h3>
    <div class="mb-2"><label>Product</label>
      <select class="form-select" name="product_id" required>
        <?php foreach($products as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?> · <?= e($p['sku']) ?> (stock: <?= (int)$p['stock'] ?>)</option><?php endforeach; ?>
      </select></div>
    <div class="row g-2">
      <div class="col-md-4"><label>Type</label><select class="form-select" name="type"><option value="IN">IN (purchase)</option><option value="OUT">OUT (sale)</option></select></div>
      <div class="col-md-4"><label>Quantity</label><input class="form-control" type="number" name="quantity" min="1" value="1" required></div>
      <div class="col-md-4"><label>Note</label><input class="form-control" name="note" placeholder="Optional"></div>
    </div>
    <button class="btn btn-grad mt-3">Record</button>
  </form>
  <div class="card">
    <h3><i class="bi bi-clock-history"></i> Recent history</h3>
    <div class="table-responsive">
      <table class="table"><thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>Note</th></tr></thead><tbody>
      <?php foreach($tx as $t): ?>
        <tr><td><?= date('d M, H:i', strtotime($t['created_at'])) ?></td>
          <td><?= e($t['product_name']) ?></td>
          <td><span class="badge-status <?= $t['type']==='IN'?'HEALTHY':'SHORTAGE' ?>"><?= $t['type'] ?></span></td>
          <td><?= (int)$t['quantity'] ?></td><td><?= e($t['note']) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
