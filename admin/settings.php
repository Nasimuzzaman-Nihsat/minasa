<?php
$active = 'settings';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $s = get_settings($pdo);
    if (($_POST['action'] ?? '') === 'delivery') {
        $pdo->prepare('UPDATE store_settings SET delivery_charge = ?, delivery_message = ? WHERE id = 1')
            ->execute([max(0, (float)($_POST['delivery_charge'] ?? 0)), trim($_POST['delivery_message'] ?? '')]);
        flash('Delivery settings saved.');
    } elseif (($_POST['action'] ?? '') === 'hero') {
        $img = $s['hero_image_url'];
        if (!empty($_POST['remove_banner'])) { delete_upload($img); $img = null; }
        if (!empty($_FILES['banner']['name']) && ($n = save_upload($_FILES['banner']))) { delete_upload($img); $img = $n; }
        $pdo->prepare('UPDATE store_settings SET hero_title = ?, hero_subtitle = ?, hero_image_url = ? WHERE id = 1')
            ->execute([trim($_POST['hero_title'] ?? ''), trim($_POST['hero_subtitle'] ?? ''), $img]);
        flash('Hero section saved.');
    }
    redirect('settings.php');
}
$s = get_settings($pdo);
require __DIR__ . '/_header.php';
?>
<div class="admin-panel-header"><h2>Settings</h2></div>
<div class="form-card"><h3>Delivery</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delivery">
    <div class="field"><label>Delivery charge (৳)</label><input type="number" name="delivery_charge" min="0" step="1" value="<?= e($s['delivery_charge']) ?>" required></div>
    <div class="field"><label>Delivery message shown to customers</label><textarea name="delivery_message" rows="3"><?= e($s['delivery_message']) ?></textarea></div>
    <button class="btn-primary" type="submit" style="width:fit-content;padding:12px 24px;">Save settings</button>
  </form></div>

<div class="form-card"><h3>Homepage hero</h3>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="hero">
    <div class="field"><label>শিরোনাম (Title)</label><input type="text" name="hero_title" value="<?= e($s['hero_title']) ?>"></div>
    <div class="field"><label>সাবটাইটেল</label><textarea name="hero_subtitle" rows="2"><?= e($s['hero_subtitle']) ?></textarea></div>
    <div class="field"><label>ব্যানার ছবি</label>
      <?php if ($s['hero_image_url']): ?>
        <img src="<?= e(img_url($s['hero_image_url'])) ?>" style="max-width:100%;max-height:160px;border-radius:var(--radius-sm);object-fit:cover;" alt="">
        <label style="font-size:13px;"><input type="checkbox" name="remove_banner" value="1"> ছবি সরাও</label>
      <?php endif; ?>
      <input type="file" name="banner" accept="image/*"></div>
    <button class="btn-primary" type="submit" style="width:fit-content;padding:12px 24px;">Save hero</button>
  </form></div>
<div class="form-card"><h3>Old data</h3>
  <p style="font-size:14px;margin-bottom:12px;">পুরনো Supabase সাইটের product/order/offer এখানে আনো।</p>
  <a class="btn-add" href="import.php">Import from Supabase CSV</a></div>
<?php require __DIR__ . '/_footer.php'; ?>
