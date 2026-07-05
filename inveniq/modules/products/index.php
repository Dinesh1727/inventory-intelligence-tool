<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/ai_engine.php';
require_login();
$active='products'; $title='Products';

$pdo = db();
$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);

$sql = "SELECT p.*, c.name AS category_name, s.name AS supplier_name
        FROM products p
        LEFT JOIN categories c ON c.id=p.category_id
        LEFT JOIN suppliers s ON s.id=p.supplier_id
        WHERE 1=1";
$args = [];
if ($q !== '') { $sql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)"; $args[]="%$q%"; $args[]="%$q%"; $args[]="%$q%"; }
if ($cat)      { $sql .= " AND p.category_id=?"; $args[]=$cat; }
$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($args);
$rows = $stmt->fetchAll();
$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <div><h1>Products</h1><div class="sub">Manage your catalog, SKUs and suppliers.</div></div>
  <a class="btn btn-grad" href="add.php"><i class="bi bi-plus-lg"></i> New product</a>
</div>

<div class="card">
  <form class="row g-2 mb-3" method="get">
    <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search by name, SKU or barcode..."></div>
    <div class="col-md-4">
      <select class="form-select" name="cat">
        <option value="0">All categories</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-grad">Filter</button></div>
  </form>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Image</th><th>Name</th><th>SKU</th><th>Category</th><th>Stock</th><th>Price</th><th>AI</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $p):
        $cls = AIEngine::classify($p);
        $img = $p['image'] ? BASE_URL.'uploads/'.$p['image'] : 'https://placehold.co/60x60?text=IQ';
      ?>
        <tr>
          <td><img src="<?= e($img) ?>" width="44" height="44" style="border-radius:8px;object-fit:cover"></td>
          <td><strong><?= e($p['name']) ?></strong><br><small style="color:var(--muted)"><?= e($p['supplier_name'] ?? '—') ?></small></td>
          <td><code><?= e($p['sku']) ?></code></td>
          <td><?= e($p['category_name'] ?? '—') ?></td>
          <td><?= (int)$p['stock'] ?></td>
          <td><?= money($p['sell_price']) ?></td>
          <td><span class="badge-status <?= $cls ?>"><?= $cls ?></span></td>
          <td class="text-end">
            <a class="btn btn-sm btn-light" href="edit.php?id=<?= $p['id'] ?>"><i class="bi bi-pencil"></i></a>
            <a class="btn btn-sm btn-light text-danger" href="delete.php?id=<?= $p['id'] ?>&csrf=<?= e(csrf_token()) ?>" onclick="return confirm('Delete this product?')"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No products match your filters.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
