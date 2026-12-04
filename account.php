<?php
require_once __DIR__ . '/includes/functions.php';
require_customer('account.php');
$cust = current_customer($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'profile') {
        $phone = normalize_phone($_POST['phone'] ?? ''); $name = trim($_POST['name'] ?? '');
        if ($name === '' || !$phone) flash('Valid name ar mobile number dao.', 'err');
        else { $pdo->prepare('UPDATE customers SET name=?, phone=?, address=? WHERE id=?')->execute([$name, $phone, trim($_POST['address'] ?? '') ?: null, $cust['id']]); flash('Profile updated.'); }
    } elseif (($_POST['action'] ?? '') === 'password') {
        if (!password_verify($_POST['current'] ?? '', $cust['password_hash'])) flash('Current password thik na.', 'err');
        elseif (strlen($_POST['new'] ?? '') < 6) flash('Notun password komopokkhe 6 okkhor.', 'err');
        else { $pdo->prepare('UPDATE customers SET password_hash=? WHERE id=?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $cust['id']]); flash('Password changed.'); }
    }
    redirect('account.php');
}
$st = $pdo->prepare('SELECT o.*, (SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_id = o.id) AS qty FROM orders o WHERE o.customer_id = ? ORDER BY o.created_at DESC, o.id DESC');
$st->execute([$cust['id']]);
$orders = $st->fetchAll();
$pageTitle = 'Minasa — My account';
require __DIR__ . '/includes/header.php';
?>
  <main class="page-wrap">
    <h1>My account</h1>
    <?= flash_html() ?>
    <div class="account-grid">
      <div style="display:flex;flex-direction:column;gap:20px;">
        <form method="post" class="form-panel"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
          <h3 style="font-family:var(--font-display);">Profile</h3>
          <div class="field"><label>Email</label><input type="text" value="<?= e($cust['email']) ?>" disabled></div>
          <div class="field"><label>Name</label><input type="text" name="name" value="<?= e($cust['name']) ?>" required></div>
          <div class="field"><label>Phone</label><input type="tel" name="phone" value="<?= e($cust['phone']) ?>" required></div>
          <div class="field"><label>Address</label><textarea name="address" rows="2"><?= e($cust['address']) ?></textarea></div>
          <button class="btn-primary" type="submit">Save profile</button>
        </form>
        <form method="post" class="form-panel"><?= csrf_field() ?><input type="hidden" name="action" value="password">
          <h3 style="font-family:var(--font-display);">Change password</h3>
          <div class="field"><label>Current password</label><input type="password" name="current" required autocomplete="current-password"></div>
          <div class="field"><label>New password</label><input type="password" name="new" required minlength="6" autocomplete="new-password"></div>
          <button class="btn-primary" type="submit">Change password</button>
        </form>
      </div>
      <div>
        <h3 style="font-family:var(--font-display);margin-bottom:12px;">Order history</h3>
        <div class="admin-table-wrap" style="overflow-x:auto;"><table>
          <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($orders as $o): ?>
            <tr><td><?= e(invoice_no((int)$o['id'])) ?></td><td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td><td><?= (int)$o['qty'] ?></td>
              <td><?= taka($o['total_amount']) ?></td><td><span class="status-pill <?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
              <td><a class="icon-btn" href="invoice.php?id=<?= (int)$o['id'] ?>" style="text-decoration:none;">Invoice</a></td></tr>
          <?php endforeach; if (!$orders): ?><tr><td colspan="6" class="loading-row">এখনও কোনো অর্ডার নেই।</td></tr><?php endif; ?>
          </tbody></table></div>
      </div>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
