<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$active='reports'; $title='Reports';
$pdo = db();
$from = $_GET['from'] ?? date('Y-m-01', strtotime('-2 months'));
$to   = $_GET['to']   ?? date('Y-m-d');

$sales = $pdo->prepare("SELECT s.*, p.name AS product_name FROM sales s JOIN products p ON p.id=s.product_id WHERE s.sale_date BETWEEN ? AND ? ORDER BY s.sale_date DESC");
$sales->execute([$from,$to]); $sales = $sales->fetchAll();
$totalSales = array_sum(array_map(fn($r)=>(float)$r['total_amount'],$sales));
$totalCost  = 0;
foreach ($sales as $s) {
    $cp = (float)$pdo->query("SELECT cost_price FROM products WHERE id=".(int)$s['product_id'])->fetchColumn();
    $totalCost += $cp * (int)$s['quantity'];
}
$profit = $totalSales - $totalCost;
$inv = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.name")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <div><h1>Reports</h1><div class="sub">Sales, inventory and profitability snapshots.</div></div>
  <div class="d-flex gap-2">
    <a class="btn btn-light" href="export_csv.php?from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-filetype-csv"></i> CSV</a>
    <a class="btn btn-grad" href="export_pdf.php?from=<?= e($from) ?>&to=<?= e($to) ?>" target="_blank"><i class="bi bi-filetype-pdf"></i> PDF</a>
  </div>
</div>
<form class="card row g-2" method="get">
  <div class="col-md-4"><label>From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-4"><label>To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-4 d-grid align-items-end"><button class="btn btn-grad">Apply</button></div>
</form>
<div class="kpi-grid">
  <div class="kpi"><div class="icon"><i class="bi bi-cash"></i></div><div class="label">Total sales</div><div class="value"><?= money($totalSales) ?></div></div>
  <div class="kpi"><div class="icon"><i class="bi bi-wallet2"></i></div><div class="label">COGS</div><div class="value"><?= money($totalCost) ?></div></div>
  <div class="kpi"><div class="icon"><i class="bi bi-graph-up-arrow"></i></div><div class="label">Estimated profit</div><div class="value"><?= money($profit) ?></div></div>
</div>
<div class="card">
  <h3>Sales report</h3>
  <table class="table"><thead><tr><th>Date</th><th>Product</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead><tbody>
  <?php foreach($sales as $s): ?>
    <tr><td><?= e($s['sale_date']) ?></td><td><?= e($s['product_name']) ?></td><td><?= (int)$s['quantity'] ?></td><td><?= money($s['unit_price']) ?></td><td><?= money($s['total_amount']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
</div>
<div class="card">
  <h3>Inventory snapshot</h3>
  <table class="table"><thead><tr><th>Product</th><th>Category</th><th>Stock</th><th>Cost</th><th>Sell</th><th>Stock value</th></tr></thead><tbody>
  <?php foreach($inv as $p): ?>
    <tr><td><?= e($p['name']) ?></td><td><?= e($p['category_name'] ?? '—') ?></td><td><?= (int)$p['stock'] ?></td><td><?= money($p['cost_price']) ?></td><td><?= money($p['sell_price']) ?></td><td><?= money($p['stock']*$p['cost_price']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
