<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$active='products'; $title='Product form';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$product = ['id'=>0,'name'=>'','sku'=>'','barcode'=>'','category_id'=>0,'supplier_id'=>0,
            'cost_price'=>0,'sell_price'=>0,'stock'=>0,'reorder_level'=>5,'max_threshold'=>100,
            'warehouse'=>'Main','expiry_date'=>'','image'=>''];
if ($isEdit) {
    $stmt=$pdo->prepare("SELECT * FROM products WHERE id=?"); $stmt->execute([$id]);
    $product = $stmt->fetch() ?: $product;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error','Invalid token'); redirect('modules/products/'); }
    $data = [
      'name'=>trim($_POST['name']),'sku'=>trim($_POST['sku']),'barcode'=>trim($_POST['barcode'] ?? ''),
      'category_id'=>(int)$_POST['category_id'] ?: null, 'supplier_id'=>(int)$_POST['supplier_id'] ?: null,
      'cost_price'=>(float)$_POST['cost_price'],'sell_price'=>(float)$_POST['sell_price'],
      'stock'=>(int)$_POST['stock'],'reorder_level'=>(int)$_POST['reorder_level'],
      'max_threshold'=>(int)$_POST['max_threshold'],'warehouse'=>trim($_POST['warehouse'] ?? 'Main'),
      'expiry_date'=>$_POST['expiry_date'] ?: null,
    ];
    // Image upload
    $imageName = $product['image'];
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error']===UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp','gif'], true)) {
            $imageName = 'p_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../../uploads/' . $imageName);
        }
    }
    $data['image'] = $imageName;

    if ($isEdit) {
        $sql = "UPDATE products SET name=:name,sku=:sku,barcode=:barcode,category_id=:category_id,supplier_id=:supplier_id,
                 cost_price=:cost_price,sell_price=:sell_price,stock=:stock,reorder_level=:reorder_level,
                 max_threshold=:max_threshold,warehouse=:warehouse,expiry_date=:expiry_date,image=:image,updated_at=NOW()
                 WHERE id=:id";
        $data['id']=$id; $pdo->prepare($sql)->execute($data);
        flash('success','Product updated.');
    } else {
        $sql = "INSERT INTO products (name,sku,barcode,category_id,supplier_id,cost_price,sell_price,stock,reorder_level,max_threshold,warehouse,expiry_date,image,created_at)
                VALUES (:name,:sku,:barcode,:category_id,:supplier_id,:cost_price,:sell_price,:stock,:reorder_level,:max_threshold,:warehouse,:expiry_date,:image,NOW())";
        $pdo->prepare($sql)->execute($data);
    $newId = (int)$pdo->lastInsertId();
        // initial stock as IN transaction
        if ($data['stock']>0) {
            $pdo->prepare("INSERT INTO inventory_transactions (product_id,type,quantity,note,created_at) VALUES (?, 'IN', ?, 'Initial stock', NOW())")
                ->execute([$newId,$data['stock']]);
        }
        flash('success','Product created.');
    }
    redirect('modules/products/');
}

$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$sups = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1><?= $isEdit?'Edit':'Add' ?> Product</h1></div>
<form class="card" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <div class="row g-3">
    <div class="col-md-6"><label>Name</label><input class="form-control" name="name" required value="<?= e($product['name']) ?>"></div>
    <div class="col-md-3"><label>SKU</label><input class="form-control" name="sku" required value="<?= e($product['sku']) ?>"></div>
    <div class="col-md-3"><label>Barcode</label><input class="form-control" name="barcode" value="<?= e($product['barcode']) ?>"></div>
    <div class="col-md-4"><label>Category</label>
      <select name="category_id" class="form-select"><option value="0">—</option>
        <?php foreach($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $product['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-md-4"><label>Supplier</label>
      <select name="supplier_id" class="form-select"><option value="0">—</option>
        <?php foreach($sups as $s): ?><option value="<?= $s['id'] ?>" <?= $product['supplier_id']==$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-md-4"><label>Warehouse</label><input class="form-control" name="warehouse" value="<?= e($product['warehouse']) ?>"></div>
    <div class="col-md-3"><label>Cost price</label><input class="form-control" type="number" step="0.01" name="cost_price" value="<?= e($product['cost_price']) ?>"></div>
    <div class="col-md-3"><label>Sell price</label><input class="form-control" type="number" step="0.01" name="sell_price" value="<?= e($product['sell_price']) ?>"></div>
    <div class="col-md-2"><label>Stock</label><input class="form-control" type="number" name="stock" value="<?= e($product['stock']) ?>"></div>
    <div class="col-md-2"><label>Reorder lvl</label><input class="form-control" type="number" name="reorder_level" value="<?= e($product['reorder_level']) ?>"></div>
    <div class="col-md-2"><label>Max threshold</label><input class="form-control" type="number" name="max_threshold" value="<?= e($product['max_threshold']) ?>"></div>
    <div class="col-md-4"><label>Expiry date</label><input class="form-control" type="date" name="expiry_date" value="<?= e($product['expiry_date']) ?>"></div>
    <div class="col-md-8"><label>Image</label><input class="form-control" type="file" name="image" accept="image/*">
      <?php if ($product['image']): ?><img src="<?= BASE_URL ?>uploads/<?= e($product['image']) ?>" height="60" class="mt-2" style="border-radius:8px"><?php endif; ?>
    </div>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-grad"><?= $isEdit?'Save changes':'Create product' ?></button>
    <a class="btn btn-light" href="<?= BASE_URL ?>modules/products/">Cancel</a>
  </div>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
