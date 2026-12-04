<?php
$active = 'orders';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$statuses = ['new' => 'New', 'confirmed' => 'Confirmed', 'shipped' => 'Shipped', 'done' => 'Done', 'cancelled' => 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($statuses[$_POST['status'] ?? ''])) {
    csrf_verify();
    $err = set_order_status($pdo, $id, $_POST['status']);
    $err ? flash($err, 'err') : flash('Order status updated.');
    redirect('order.php?id=' . $id);
}
$st = $pdo->prepare('SELECT o.*, c.email AS customer_email FROM orders o LEFT JOIN customers c ON c.id = o.customer_id WHERE o.id = ?'); $st->execute([$id]);
$o = $st->fetch();
if (!$o) { flash('Order not found.', 'err'); redirect('orders.php'); }
$st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id'); $st->execute([$id]);
$items = $st->fetchAll();
require __DIR__ . '/_header.php';
?>
<div class="admin-panel-header">
  <h2>Order <?= e(invoice_no($id)) ?></h2>
  <div style="display:flex;gap:8px;"><a class="btn-secondary" href="orders.php" style="flex:0 0 auto;padding:10px 16px;">← All orders</a>
    <a class="btn-add" href="../invoice.php?id=<?= $id ?>" target="_blank">🖨 Invoice</a></div>
</div>
<div class="form-card" style="display:flex;gap:40px;flex-wrap:wrap;">
  <div><b>Customer</b><br><?= e($o['customer_name']) ?><br><?= e($o['customer_phone']) ?>
    <?php if ($o['customer_email']): ?><br><?= e($o['customer_email']) ?><?php else: ?><br><small>(guest order)</small><?php endif; ?></div>
  <div><b>Delivery address</b><br><?= nl2br(e($o['customer_address'])) ?></div>
  <div><b>Placed</b><br><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></div>
  <div><b>Status</b><br>
    <form method="post" style="margin-top:6px;"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <select class="status-select" name="status" onchange="this.form.submit()">
        <?php foreach ($statuses as $k => $label): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
      </select></form></div>
</div>
<div class="admin-table-wrap"><table>
  <thead><tr><th>Item</th><th>Unit price</th><th>Qty</th><th>Amount</th></tr></thead>
  <tbody>
  <?php foreach ($items as $it): ?>
    <tr><td><?= e($it['product_name']) ?><br><small style="color:var(--color-ink-soft)"><?= e($it['product_code']) ?></small></td>
      <td><?= taka($it['unit_price']) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= taka($it['line_total']) ?></td></tr>
  <?php endforeach; ?>
    <tr><td colspan="3" style="text-align:right;">Subtotal</td><td><?= taka($o['subtotal']) ?></td></tr>
    <tr><td colspan="3" style="text-align:right;">Delivery</td><td><?= taka($o['delivery_charge']) ?></td></tr>
    <tr><td colspan="3" style="text-align:right;"><b>Total</b></td><td><b><?= taka($o['total_amount']) ?></b></td></tr>
  </tbody></table></div>
<p style="font-size:13px;color:var(--color-ink-soft);margin-top:12px;">Cancel করলে stock নিজে থেকে ফেরত যায়; cancelled order আবার চালু করলে stock আবার কাটা হয়।</p>
<?php require __DIR__ . '/_footer.php'; ?>
