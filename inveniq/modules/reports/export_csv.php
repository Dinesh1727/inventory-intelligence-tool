<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$pdo = db();
$from = $_GET['from'] ?? date('Y-m-01', strtotime('-2 months'));
$to   = $_GET['to']   ?? date('Y-m-d');
$stmt = $pdo->prepare("SELECT s.sale_date, p.name, p.sku, s.quantity, s.unit_price, s.total_amount FROM sales s JOIN products p ON p.id=s.product_id WHERE s.sale_date BETWEEN ? AND ? ORDER BY s.sale_date");
$stmt->execute([$from,$to]);
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="inveniq_sales_'.$from.'_to_'.$to.'.csv"');
$out = fopen('php://output','w');
fputcsv($out, ['Date','Product','SKU','Quantity','Unit price','Total']);
while ($r = $stmt->fetch(PDO::FETCH_NUM)) fputcsv($out,$r);
fclose($out);
