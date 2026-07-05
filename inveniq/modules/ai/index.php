<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/ai_engine.php';
require_login();
$active='ai'; $title='AI Insights';
$pdo = db();
$products = $pdo->query("SELECT * FROM products ORDER BY name")->fetchAll();
$rows = [];
foreach ($products as $p) {
    $rows[] = [
      'p'=>$p,'class'=>AIEngine::classify($p),
      'reorder'=>AIEngine::reorderSuggestion($p),
      'forecast'=>AIEngine::forecastNextMonth((int)$p['id']),
      'conf'=>AIEngine::confidence((int)$p['id']),
      'turnover'=>AIEngine::turnover((int)$p['id']),
    ];
}
usort($rows, fn($a,$b)=>['SHORTAGE'=>0,'OVERSTOCK'=>1,'DEAD'=>2,'FAST'=>3,'HEALTHY'=>4][$a['class']] - ['SHORTAGE'=>0,'OVERSTOCK'=>1,'DEAD'=>2,'FAST'=>3,'HEALTHY'=>4][$b['class']]);
$health = AIEngine::healthScore();
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <div><h1>AI Smart Insights</h1><div class="sub">Predictive signals computed from your transaction history.</div></div>
  <form method="post" action="<?= BASE_URL ?>modules/ai/scan.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-grad"><i class="bi bi-cpu"></i> Re-run scan</button></form>
</div>
<div class="kpi-grid">
  <div class="kpi"><div class="icon"><i class="bi bi-heart-pulse"></i></div><div class="label">Health score</div><div class="value"><?= $health ?>%</div></div>
  <div class="kpi"><div class="icon"><i class="bi bi-lightning-charge"></i></div><div class="label">Fast movers</div><div class="value"><?= count(array_filter($rows, fn($r)=>$r['class']==='FAST')) ?></div></div>
  <div class="kpi"><div class="icon"><i class="bi bi-exclamation-triangle"></i></div><div class="label">Shortages</div><div class="value"><?= count(array_filter($rows, fn($r)=>$r['class']==='SHORTAGE')) ?></div></div>
  <div class="kpi"><div class="icon"><i class="bi bi-archive"></i></div><div class="label">Dead stock</div><div class="value"><?= count(array_filter($rows, fn($r)=>$r['class']==='DEAD')) ?></div></div>
</div>
<div class="card">
  <h3><i class="bi bi-cpu"></i> Predictions per product</h3>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Product</th><th>Status</th><th>Forecast (next mo.)</th><th>Reorder qty</th><th>Turnover</th><th>Confidence</th></tr></thead>
      <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td><strong><?= e($r['p']['name']) ?></strong><br><small style="color:var(--muted)">SKU <?= e($r['p']['sku']) ?> · Stock <?= (int)$r['p']['stock'] ?></small></td>
          <td><span class="badge-status <?= $r['class'] ?>"><?= $r['class'] ?></span></td>
          <td><?= $r['forecast'] ?> units</td>
          <td><?= $r['reorder']?:'—' ?></td>
          <td><?= $r['turnover'] ?>×</td>
          <td>
            <div class="progress" style="height:8px;background:var(--border)">
              <div class="progress-bar" style="width:<?= $r['conf'] ?>%;background:var(--grad)"></div>
            </div>
            <small><?= $r['conf'] ?>%</small>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
