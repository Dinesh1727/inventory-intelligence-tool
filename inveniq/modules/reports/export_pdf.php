<?php
/**
 * Print-friendly HTML — use browser's "Save as PDF" from print dialog.
 * Keeps the project framework-free (no FPDF/Dompdf dependency for setup ease).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$pdo = db();
$from = $_GET['from'] ?? date('Y-m-01', strtotime('-2 months'));
$to   = $_GET['to']   ?? date('Y-m-d');
$stmt = $pdo->prepare("SELECT s.*, p.name AS product_name, p.sku FROM sales s JOIN products p ON p.id=s.product_id WHERE s.sale_date BETWEEN ? AND ? ORDER BY s.sale_date");
$stmt->execute([$from,$to]); $sales = $stmt->fetchAll();
$total = array_sum(array_map(fn($r)=>(float)$r['total_amount'],$sales));
?>
<!doctype html><html><head><meta charset="utf-8"><title>InvenIQ Report</title>
<style>
  body{font-family:Arial,sans-serif;margin:30px;color:#0f172a}
  h1{margin:0;color:#4f46e5} .tag{color:#64748b}
  table{width:100%;border-collapse:collapse;margin-top:20px}
  th,td{border:1px solid #e5e9f2;padding:8px;text-align:left;font-size:13px}
  th{background:#eef2ff}
  .total{text-align:right;margin-top:14px;font-size:16px;font-weight:bold}
  @media print { .noprint{display:none} }
</style></head><body>
<h1>InvenIQ — Sales Report</h1>
<div class="tag">Period: <?= e($from) ?> → <?= e($to) ?> · Generated: <?= date('d M Y, H:i') ?></div>
<button class="noprint" onclick="window.print()" style="margin-top:14px;padding:8px 14px;background:#4f46e5;color:#fff;border:none;border-radius:6px;cursor:pointer">Print / Save as PDF</button>
<table><thead><tr><th>Date</th><th>Product</th><th>SKU</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead><tbody>
<?php foreach($sales as $s): ?>
<tr><td><?= e($s['sale_date']) ?></td><td><?= e($s['product_name']) ?></td><td><?= e($s['sku']) ?></td><td><?= (int)$s['quantity'] ?></td><td>₹<?= number_format($s['unit_price'],2) ?></td><td>₹<?= number_format($s['total_amount'],2) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<div class="total">Grand Total: ₹<?= number_format($total,2) ?></div>
</body></html>
