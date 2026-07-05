<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
if (!csrf_check($_GET['csrf'] ?? null)) { flash('error','Invalid token'); redirect('modules/products/'); }
$id = (int)($_GET['id'] ?? 0);
if ($id) { db()->prepare("DELETE FROM products WHERE id=?")->execute([$id]); flash('success','Product deleted.'); }
redirect('modules/products/');
