<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();
$active = $active ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? APP_NAME) ?> — <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark">IQ</div>
      <div>
        <div class="brand-name"><?= e(APP_NAME) ?></div>
        <div class="brand-tag"><?= e(APP_TAGLINE) ?></div>
      </div>
    </div>
    <nav class="nav-menu">
      <a class="<?= $active==='dashboard'?'active':'' ?>" href="<?= BASE_URL ?>modules/dashboard/"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <a class="<?= $active==='products'?'active':'' ?>" href="<?= BASE_URL ?>modules/products/"><i class="bi bi-box-seam"></i> Products</a>
      <a class="<?= $active==='categories'?'active':'' ?>" href="<?= BASE_URL ?>modules/categories/"><i class="bi bi-tags"></i> Categories</a>
      <a class="<?= $active==='suppliers'?'active':'' ?>" href="<?= BASE_URL ?>modules/suppliers/"><i class="bi bi-truck"></i> Suppliers</a>
      <a class="<?= $active==='inventory'?'active':'' ?>" href="<?= BASE_URL ?>modules/inventory/"><i class="bi bi-arrow-left-right"></i> Inventory</a>
      <a class="<?= $active==='ai'?'active':'' ?>" href="<?= BASE_URL ?>modules/ai/"><i class="bi bi-cpu"></i> AI Insights</a>
      <a class="<?= $active==='reports'?'active':'' ?>" href="<?= BASE_URL ?>modules/reports/"><i class="bi bi-file-earmark-bar-graph"></i> Reports</a>
      <a class="<?= $active==='notifications'?'active':'' ?>" href="<?= BASE_URL ?>modules/notifications/"><i class="bi bi-bell"></i> Notifications</a>
    </nav>
    <div class="sidebar-foot">
      <div class="user-chip">
        <div class="avatar"><?= e(strtoupper(substr($user['name'],0,1))) ?></div>
        <div>
          <div class="u-name"><?= e($user['name']) ?></div>
          <div class="u-role"><?= e(ucfirst($user['role'])) ?></div>
        </div>
      </div>
      <a class="logout" href="<?= BASE_URL ?>modules/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>
  </aside>
  <main class="main">
    <header class="topbar">
      <button class="btn btn-light d-md-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <div class="search">
        <i class="bi bi-search"></i>
        <input id="globalSearch" class="form-control" placeholder="Search products by name or SKU...">
        <div id="searchResults" class="search-results"></div>
      </div>
      <div class="topbar-actions">
        <button class="theme-toggle" id="themeToggle" title="Toggle theme"><i class="bi bi-moon-stars"></i></button>
        <a href="<?= BASE_URL ?>modules/notifications/" class="bell">
          <i class="bi bi-bell"></i>
          <?php
            $n = db()->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
            if ($n > 0) echo '<span class="badge">' . (int)$n . '</span>';
          ?>
        </a>
      </div>
    </header>
    <section class="content">
      <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($msg = flash('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
