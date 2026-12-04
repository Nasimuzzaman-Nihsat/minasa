<?php
$active = 'categories';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? '');
    if ($act === 'save' && $name !== '') {
        if ($id) { $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]); flash('Category updated.'); }
        else { $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]); flash('Category added.'); }
    } elseif ($act === 'delete' && $id) {
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]); flash('Category deleted. (Products thakbe, shudhu category chhara.)');
    }
    redirect('categories.php');
}
$edit = null;
if (!empty($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM categories WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch(); }
$cats = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) AS cnt FROM categories c ORDER BY c.name')->fetchAll();
require __DIR__ . '/_header.php';
?>
<div class="admin-panel-header"><h2>Categories</h2></div>
<div class="form-card">
  <h3><?= $edit ? 'Edit category' : 'Add category' ?></h3>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-row">
      <input type="text" name="name" placeholder="e.g. Sarees" value="<?= e($edit['name'] ?? '') ?>" required>
      <button class="btn-primary" type="submit" style="flex:0 0 auto;padding:11px 24px;">Save</button>
      <?php if ($edit): ?><a class="btn-secondary" href="categories.php" style="flex:0 0 auto;padding:11px 18px;">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
<div class="admin-table-wrap"><table>
  <thead><tr><th>Name</th><th>Products in category</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($cats as $c): ?>
    <tr><td><?= e($c['name']) ?></td><td><?= (int)$c['cnt'] ?></td>
      <td class="table-actions">
        <a class="icon-btn" href="?edit=<?= (int)$c['id'] ?>">Edit</a>
        <form class="inline-form" method="post" onsubmit="return confirm('Delete this category?');">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="icon-btn danger" type="submit">Delete</button></form>
      </td></tr>
  <?php endforeach; if (!$cats): ?><tr><td colspan="3" class="loading-row">No categories yet.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php require __DIR__ . '/_footer.php'; ?>
