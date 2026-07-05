<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');
$q = trim($_GET['q'] ?? '');
if ($q === '') { echo '[]'; exit; }
$stmt = db()->prepare("SELECT id,name,sku,stock FROM products WHERE name LIKE ? OR sku LIKE ? ORDER BY name LIMIT 8");
$stmt->execute(["%$q%","%$q%"]);
echo json_encode($stmt->fetchAll());
