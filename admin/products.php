<?php
$active = 'products';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);

    if ($act === 'delete' && $id) {
        foreach (product_images($pdo, $id) as $u) delete_upload($u);
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        flash('Product deleted.'); redirect('products.php');
    }

    if ($act === 'save') {
        $code = trim($_POST['product_code'] ?? ''); $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? ''); $price = $_POST['price'] ?? ''; $stock = trim($_POST['stock'] ?? '');
        $cat = (int)($_POST['category_id'] ?? 0) ?: null;
        if ($code === '' || $name === '' || !is_numeric($price) || $price < 0 || !ctype_digit($stock)) { flash('Code, name, valid price ar stock (0 ba beshi, purno songkha) dao.', 'err'); redirect('products.php?' . ($id ? "edit=$id" : 'new=1')); }

        $dup = $pdo->prepare('SELECT id FROM products WHERE product_code = ? AND id <> ?'); $dup->execute([$code, $id]);
        if ($dup->fetch()) { flash("Product code '$code' age theke ache.", 'err'); redirect('products.php?' . ($id ? "edit=$id" : 'new=1')); }

        if ($id) {
            $pdo->prepare('UPDATE products SET product_code=?, name=?, description=?, price=?, stock=?, category_id=? WHERE id=?')->execute([$code, $name, $desc ?: null, $price, (int)$stock, $cat, $id]);
        } else {
            $pdo->prepare('INSERT INTO products (product_code, name, description, price, stock, category_id) VALUES (?,?,?,?,?,?)')->execute([$code, $name, $desc ?: null, $price, (int)$stock, $cat]);
            $id = (int)$pdo->lastInsertId();
        }
        // chobi remove
        foreach ((array)($_POST['remove_images'] ?? []) as $imgId) {
            $st = $pdo->prepare('SELECT image_url FROM product_images WHERE id = ? AND product_id = ?'); $st->execute([(int)$imgId, $id]);
            if ($u = $st->fetchColumn()) { delete_upload($u); $pdo->prepare('DELETE FROM product_images WHERE id = ?')->execute([(int)$imgId]); }
        }
        // notun chobi
        $next = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM product_images WHERE product_id = $id")->fetchColumn();
        $failed = 0;
        foreach (split_files($_FILES['images'] ?? []) as $f) {
            if ($f['error'] === UPLOAD_ERR_NO_FILE) continue;
            if ($n = save_upload($f)) $pdo->prepare('INSERT INTO product_images (product_id, image_url, sort_order) VALUES (?,?,?)')->execute([$id, $n, $next++]);
            else $failed++;
        }
        flash($failed ? "Product saved, kintu $failed ta chobi upload hoyni (JPG/PNG/WEBP, max 5MB)." : 'Product saved.', $failed ? 'err' : 'ok');
        redirect('products.php');
    }
}

$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$form = null; $formImgs = [];
if (isset($_GET['new'])) $form = ['id' => 0, 'product_code' => '', 'name' => '', 'description' => '', 'price' => '', 'stock' => 10, 'category_id' => null];
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $form = $st->fetch() ?: null;
    if ($form) { $st = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id'); $st->execute([$form['id']]); $formImgs = $st->fetchAll(); }
}
$low = !empty($_GET['low']);
$products = $pdo->query('SELECT ' . PRODUCT_SELECT . ', c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id' . ($low ? ' WHERE p.stock <= 5' : '') . ' ORDER BY ' . ($low ? 'p.stock ASC, ' : '') . 'p.created_at DESC, p.id DESC')->fetchAll();
require __DIR__ . '/_header.php';
?>
<div class="admin-panel-header"><h2>Products</h2><div style="display:flex;gap:8px;flex-wrap:wrap;"><a class="btn-secondary" href="<?= $low ? 'products.php' : '?low=1' ?>" style="flex:0 0 auto;padding:10px 16px;"><?= $low ? 'Show all' : 'Low stock only' ?></a><a class="btn-add" href="?new=1">+ Add product</a></div></div>

<?php if ($form): ?>
<div class="form-card">
  <h3><?= $form['id'] ? 'Edit product' : 'Add product' ?></h3>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
    <div class="field"><label>Photos (একাধিক নেওয়া যাবে)</label>
      <?php if ($formImgs): ?><div class="image-grid">
        <?php foreach ($formImgs as $im): ?>
          <div class="image-grid__item"><img src="<?= e(img_url($im['image_url'])) ?>" alt="">
            <label style="font-size:12px;display:block;"><input type="checkbox" name="remove_images[]" value="<?= (int)$im['id'] ?>"> remove</label></div>
        <?php endforeach; ?></div><?php endif; ?>
      <input type="file" name="images[]" accept="image/*" multiple style="margin-top:8px;"></div>
    <div class="field"><label>Product code</label><input type="text" name="product_code" placeholder="e.g. MNS-001" value="<?= e($form['product_code']) ?>" required></div>
    <div class="field"><label>Name</label><input type="text" name="name" placeholder="e.g. Cotton Kurti — Blue" value="<?= e($form['name']) ?>" required></div>
    <div class="field"><label>Description</label><textarea name="description" rows="3" placeholder="Fabric, fit, size, care instructions…"><?= e($form['description']) ?></textarea></div>
    <div class="field"><label>Price (৳)</label><input type="number" name="price" min="0" step="0.01" value="<?= e($form['price']) ?>" required></div>
    <div class="field"><label>Stock (কয়টা আছে)</label><input type="number" name="stock" min="0" step="1" value="<?= e($form['stock']) ?>" required></div>
    <div class="field"><label>Category</label><select name="category_id">
      <option value="">— None —</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$form['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="form-row"><button class="btn-primary" type="submit" style="flex:0 0 auto;padding:11px 24px;">Save product</button>
      <a class="btn-secondary" href="products.php" style="flex:0 0 auto;padding:11px 18px;">Cancel</a></div>
  </form>
</div>
<?php endif; ?>

<div class="admin-table-wrap"><table>
  <thead><tr><th>Photo</th><th>Code</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($products as $p): ?>
    <tr>
      <td><img class="table-thumb" src="<?= e(img_url($p['first_image'])) ?>" alt=""></td>
      <td><?= e($p['product_code']) ?></td><td><?= e($p['name']) ?></td>
      <td><?= e($p['category_name'] ?? '—') ?></td><td><?= taka($p['price']) ?></td>
      <td><?php $sk = (int)$p['stock']; ?><span class="badge-stock <?= $sk <= 0 ? 'out' : ($sk <= 5 ? 'low' : '') ?>"><?= $sk <= 0 ? 'Out of stock' : $sk ?></span></td>
      <td class="table-actions">
        <a class="icon-btn" href="?edit=<?= (int)$p['id'] ?>">Edit</a>
        <form class="inline-form" method="post" onsubmit="return confirm('Delete this product?');">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="icon-btn danger" type="submit">Delete</button></form></td>
    </tr>
  <?php endforeach; if (!$products): ?><tr><td colspan="7" class="loading-row">No products yet. “+ Add product” e click koro.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php require __DIR__ . '/_footer.php'; ?>
