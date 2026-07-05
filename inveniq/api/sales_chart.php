<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');
$rows = db()->query(
  "SELECT DATE_FORMAT(sale_date,'%Y-%m') ym, SUM(total_amount) total
   FROM sales WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
   GROUP BY ym ORDER BY ym"
)->fetchAll();
echo json_encode($rows);
