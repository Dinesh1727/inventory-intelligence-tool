<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/ai_engine.php';
require_login();
$active = 'dashboard'; $title = 'Dashboard';

$pdo = db();
$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$lowStock      = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= reorder_level")->fetchColumn();
$overStock     = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE max_threshold>0 AND stock >= max_threshold")->fetchColumn();
$invValue      = (float)$pdo->query("SELECT COALESCE(SUM(stock*cost_price),0) FROM products")->fetchColumn();
$health        = AIEngine::healthScore();

$monthly = $pdo->query(
  "SELECT DATE_FORMAT(sale_date,'%Y-%m') ym, SUM(total_amount) total
   FROM sales
   WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
   GROUP BY ym ORDER BY ym"
)->fetchAll();

$products = $pdo->query("SELECT * FROM products")->fetchAll();
$recs = [];
foreach ($products as $p) {
    $c = AIEngine::classify($p);
    if (in_array($c, ['SHORTAGE','OVERSTOCK','DEAD','FAST'], true)) {
        $recs[] = [
            'product' => $p,
            'class'   => $c,
            'reorder' => AIEngine::reorderSuggestion($p),
            'forecast'=> AIEngine::forecastNextMonth((int)$p['id']),
            'conf'    => AIEngine::confidence((int)$p['id']),
        ];
    }
    if (count($recs) >= 6) break;
}

$recent = $pdo->query(
  "SELECT t.*, p.name AS product_name
   FROM inventory_transactions t JOIN products p ON p.id=t.product_id
   ORDER BY t.created_at DESC LIMIT 8"
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Welcome back, <?= e(current_user()['name']) ?> 👋</h1>
    <div class="sub">Here's what's happening across your inventory today.</div>
  </div>
  <form method="post" action="<?= BASE_URL ?>modules/ai/scan.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button class="btn btn-grad"><i class="bi bi-cpu"></i> Run AI Scan</button>
  </form>
</div>

<div class="kpi-grid">
  <div class="kpi"><div class="icon"><i class="bi bi-box-seam"></i></div>
    <div class="label">Total Products</div><div class="value"><?= $totalProducts ?></div>
    <div class="delta">+ live count</div></div>
  <div class="kpi"><div class="icon"><i class="bi bi-exclamation-triangle"></i></div>
    <div class="label">Low Stock</div><div class="value"><?= $lowStock ?></div>
    <div class="delta <?= $lowStock?'neg':'' ?>"><?= $lowStock?'Action needed':'All good' ?></div></div>
  <div class="kpi"><div class="icon"><i class="bi bi-archive"></i></div>
    <div class="label">Overstock Risk</div><div class="value"><?= $overStock ?></div>
    <div class="delta <?= $overStock?'neg':'' ?>"><?= $overStock?'Run promotions':'Balanced' ?></div></div>
  <div class="kpi"><div class="icon"><i class="bi bi-cash-stack"></i></div>
    <div class="label">Inventory Value</div><div class="value"><?= money($invValue) ?></div>
    <div class="delta">Cost basis</div></div>
</div>

<div class="grid-2">
  <div class="card">
    <h3><i class="bi bi-graph-up"></i> Monthly Sales <span class="pill">Last 6 months</span></h3>
    <canvas id="salesChart" height="110"></canvas>
  </div>
  <div class="card">
    <h3><i class="bi bi-heart-pulse"></i> Inventory Health</h3>
    <div class="health-ring">
      <div class="ring" style="--p:<?= $health ?>"><span><?= $health ?>%</span></div>
      <div>
        <div style="font-weight:600"><?= $health>=80?'Excellent':($health>=60?'Healthy':($health>=40?'Needs Attention':'Critical')) ?></div>
        <div class="sub" style="color:var(--muted);font-size:13px">Composite of stockout, overstock & turnover signals.</div>
      </div>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <h3><i class="bi bi-cpu"></i> AI Smart Recommendations <span class="pill">Live</span></h3>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Product</th><th>Status</th><th>Forecast (next mo.)</th><th>Reorder qty</th><th>Confidence</th></tr></thead>
        <tbody>
          <?php foreach ($recs as $r): ?>
          <tr>
            <td><?= e($r['product']['name']) ?> <small style="color:var(--muted)">· <?= e($r['product']['sku']) ?></small></td>
            <td><span class="badge-status <?= $r['class'] ?>"><?= $r['class'] ?></span></td>
            <td><?= $r['forecast'] ?> units</td>
            <td><?= $r['reorder'] ?: '—' ?></td>
            <td><?= $r['conf'] ?>%</td>
          </tr>
          <?php endforeach; if (!$recs): ?>
            <tr><td colspan="5" class="text-center" style="color:var(--muted)">No actionable insights — inventory is healthy.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <h3><i class="bi bi-clock-history"></i> Recent Transactions</h3>
    <ul class="list-unstyled mb-0">
      <?php foreach ($recent as $t): ?>
        <li class="d-flex justify-content-between py-2" style="border-bottom:1px solid var(--border)">
          <span><?= $t['type']==='IN'?'<i class="bi bi-arrow-down-circle text-success"></i>':'<i class="bi bi-arrow-up-circle text-danger"></i>' ?>
            <?= e($t['product_name']) ?></span>
          <small style="color:var(--muted)"><?= $t['type'] ?> <?= (int)$t['quantity'] ?> · <?= date('d M', strtotime($t['created_at'])) ?></small>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<script>
const ctx = document.getElementById('salesChart');
new Chart(ctx, {
  type:'line',
  data:{ labels: <?= json_encode(array_map(fn($r)=>$r['ym'],$monthly)) ?>,
    datasets:[{ label:'Sales (₹)', data: <?= json_encode(array_map(fn($r)=>(float)$r['total'],$monthly)) ?>,
      borderColor:'#4f46e5', backgroundColor:'rgba(79,70,229,.15)', fill:true, tension:.35, pointRadius:4 }]},
  options:{ plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true } } }
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
