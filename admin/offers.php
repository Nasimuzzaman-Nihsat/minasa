<?php
$active = 'offers';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($act === 'delete' && $id) { $pdo->prepare('DELETE FROM offer_pages WHERE id = ?')->execute([$id]); flash('Offer page deleted.'); redirect('offers.php'); }
    if ($act === 'save') {
        $title = trim($_POST['title'] ?? '');
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($_POST['slug'] ?? '')), '-');
        if ($title === '' || $slug === '') { flash('Title ar slug dao (slug e shudhu english letter/number).', 'err'); redirect('offers.php?' . ($id ? "edit=$id" : 'new=1')); }
        $dup = $pdo->prepare('SELECT id FROM offer_pages WHERE slug = ? AND id <> ?'); $dup->execute([$slug, $id]);
        if ($dup->fetch()) { flash("Slug '$slug' age theke ache.", 'err'); redirect('offers.php?' . ($id ? "edit=$id" : 'new=1')); }

        $vals = [$slug, $title, trim($_POST['banner_text'] ?? '') ?: null, $_POST['banner_color'] ?? '#3f1d61', $_POST['banner_text_color'] ?? '#ffffff',
                 trim($_POST['tag'] ?? '') ?: null, trim($_POST['footer_text'] ?? '') ?: null, (int)($_POST['is_active'] ?? 1)];
        $pdo->beginTransaction();
        if ($id) { $pdo->prepare('UPDATE offer_pages SET slug=?, title=?, banner_text=?, banner_color=?, banner_text_color=?, tag=?, footer_text=?, is_active=? WHERE id=?')->execute([...$vals, $id]); }
        else { $pdo->prepare('INSERT INTO offer_pages (slug, title, banner_text, banner_color, banner_text_color, tag, footer_text, is_active) VALUES (?,?,?,?,?,?,?,?)')->execute($vals); $id = (int)$pdo->lastInsertId(); }
        $pdo->prepare('DELETE FROM offer_items WHERE offer_page_id = ?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO offer_items (offer_page_id, product_id, offer_price, sort_order) VALUES (?,?,?,?)');
        $seen = [];
        foreach ((array)($_POST['item_product'] ?? []) as $i => $pid) {
            $pid = (int)$pid; $price = $_POST['item_price'][$i] ?? '';
            if ($pid && is_numeric($price) && $price >= 0 && !isset($seen[$pid])) { $ins->execute([$id, $pid, $price, $i]); $seen[$pid] = 1; }
        }
        $pdo->commit();
        flash('Offer page saved.'); redirect('offers.php');
    }
}
$form = null; $formItems = [];
$products = $pdo->query('SELECT id, product_code, name, price FROM products ORDER BY name')->fetchAll();
if (isset($_GET['new'])) $form = ['id' => 0, 'slug' => '', 'title' => '', 'banner_text' => '', 'banner_color' => '#3f1d61', 'banner_text_color' => '#ffffff', 'tag' => '', 'footer_text' => '', 'is_active' => 1];
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM offer_pages WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $form = $st->fetch() ?: null;
    if ($form) { $st = $pdo->prepare('SELECT * FROM offer_items WHERE offer_page_id = ? ORDER BY sort_order, id'); $st->execute([$form['id']]); $formItems = $st->fetchAll(); }
}
$pages = $pdo->query('SELECT op.*, (SELECT COUNT(*) FROM offer_items WHERE offer_page_id = op.id) AS cnt FROM offer_pages op ORDER BY op.created_at DESC')->fetchAll();
require __DIR__ . '/_header.php';

function product_options(array $products, $sel = null): string {
    $h = '<option value="">— product —</option>';
    foreach ($products as $p) $h .= '<option value="' . (int)$p['id'] . '"' . ((int)$sel === (int)$p['id'] ? ' selected' : '') . '>' . e($p['product_code'] . ' — ' . $p['name'] . ' (' . taka($p['price']) . ')') . '</option>';
    return $h;
}
?>
<div class="admin-panel-header"><h2>Offer pages</h2><a class="btn-add" href="?new=1">+ New offer page</a></div>

<?php if ($form): ?>
<div class="form-card"><h3><?= $form['id'] ? 'Edit offer page' : 'New offer page' ?></h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
    <div class="field"><label>Page title (internal name)</label><input type="text" name="title" placeholder="e.g. Eid Special Offer" value="<?= e($form['title']) ?>" required></div>
    <div class="field"><label>Slug (URL, no spaces)</label><input type="text" name="slug" placeholder="e.g. eid-offer" value="<?= e($form['slug']) ?>" required>
      <small style="color:var(--color-ink-soft);font-size:12px;">Link: <?= e(BASE_URL) ?>/offer.php?slug=<b>your-slug</b></small></div>
    <div class="field"><label>Tag (optional)</label><input type="text" name="tag" placeholder="e.g. ঈদ স্পেশাল" value="<?= e($form['tag']) ?>"></div>
    <div class="field"><label>Banner headline</label><input type="text" name="banner_text" placeholder="e.g. ঈদ অফার — সীমিত সময়ের জন্য!" value="<?= e($form['banner_text']) ?>"></div>
    <div class="form-row">
      <div class="field"><label>Banner background</label><input type="color" name="banner_color" value="<?= e($form['banner_color']) ?>" style="height:40px;width:100%;padding:4px;"></div>
      <div class="field"><label>Banner text color</label><input type="color" name="banner_text_color" value="<?= e($form['banner_text_color']) ?>" style="height:40px;width:100%;padding:4px;"></div>
    </div>
    <div class="field"><label>Footer note (optional)</label><textarea name="footer_text" rows="2"><?= e($form['footer_text']) ?></textarea></div>
    <div class="field"><label>Status</label><select name="is_active"><option value="1" <?= $form['is_active'] ? 'selected' : '' ?>>Active</option><option value="0" <?= !$form['is_active'] ? 'selected' : '' ?>>Inactive</option></select></div>

    <div class="field"><label>Products in this offer</label>
      <div id="items" style="display:flex;flex-direction:column;gap:10px;margin-bottom:8px;">
        <?php foreach ($formItems as $it): ?>
          <div class="form-row item-row"><select name="item_product[]"><?= product_options($products, $it['product_id']) ?></select>
            <input type="number" name="item_price[]" min="0" step="0.01" placeholder="Offer price" value="<?= e($it['offer_price']) ?>" style="max-width:140px;">
            <button type="button" class="icon-btn danger" style="flex:0 0 auto;" onclick="this.parentNode.remove()">✕</button></div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn-add" style="font-size:13px;padding:6px 12px;width:fit-content;" id="addItem">+ Add product</button>
    </div>
    <div class="form-row"><button class="btn-primary" type="submit" style="flex:0 0 auto;padding:11px 24px;">Save offer page</button>
      <a class="btn-secondary" href="offers.php" style="flex:0 0 auto;padding:11px 18px;">Cancel</a></div>
  </form></div>
<template id="itemTpl"><div class="form-row item-row"><select name="item_product[]"><?= product_options($products) ?></select>
  <input type="number" name="item_price[]" min="0" step="0.01" placeholder="Offer price" style="max-width:140px;">
  <button type="button" class="icon-btn danger" style="flex:0 0 auto;" onclick="this.parentNode.remove()">✕</button></div></template>
<script>document.getElementById('addItem').addEventListener('click', function () {
  document.getElementById('items').appendChild(document.getElementById('itemTpl').content.cloneNode(true)); });</script>
<?php endif; ?>

<div class="admin-table-wrap"><table>
  <thead><tr><th>Title</th><th>Slug / Link</th><th>Products</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($pages as $op): ?>
    <tr><td><?= e($op['title']) ?></td>
      <td><a href="<?= BASE_URL ?>/offer.php?slug=<?= e($op['slug']) ?>" target="_blank" style="color:var(--color-forest);"><?= e($op['slug']) ?></a></td>
      <td><?= (int)$op['cnt'] ?></td>
      <td><span class="status-pill <?= $op['is_active'] ? 'done' : '' ?>"><?= $op['is_active'] ? 'Active' : 'Inactive' ?></span></td>
      <td class="table-actions"><a class="icon-btn" href="?edit=<?= (int)$op['id'] ?>">Edit</a>
        <form class="inline-form" method="post" onsubmit="return confirm('Delete this offer page?');"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$op['id'] ?>"><button class="icon-btn danger" type="submit">Delete</button></form></td></tr>
  <?php endforeach; if (!$pages): ?><tr><td colspan="5" class="loading-row">No offer pages yet.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php require __DIR__ . '/_footer.php'; ?>
