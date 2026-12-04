<?php
$active = 'orders';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$statuses = ['new' => 'New', 'confirmed' => 'Confirmed', 'shipped' => 'Shipped', 'done' => 'Done', 'cancelled' => 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'status' && isset($statuses[$_POST['status'] ?? ''])) {
        $err = set_order_status($pdo, $id, $_POST['status']);
        $err ? flash($err, 'err') : flash('Order status updated.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        delete_order($pdo, $id); flash('Order deleted.');
    }
    redirect('orders.php' . (!empty($_POST['back']) ? '?status=' . urlencode($_POST['back']) : ''));
}
$filter = $_GET['status'] ?? '';
$st = $pdo->prepare('SELECT o.*, (SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_id = o.id) AS qty,
    (SELECT GROUP_CONCAT(CONCAT(product_name, " ×", quantity) SEPARATOR ", ") FROM order_items WHERE order_id = o.id) AS summary
    FROM orders o' . (isset($statuses[$filter]) ? ' WHERE o.status = ?' : '') . ' ORDER BY o.created_at DESC, o.id DESC');
$st->execute(isset($statuses[$filter]) ? [$filter] : []);
$orders = $st->fetchAll();
require __DIR__ . '/_header.php';
?>
<div class="admin-panel-header"><h2>Orders</h2></div>
<div class="date-filter-bar">
  <a class="date-filter-pill <?= $filter === '' ? 'is-active' : '' ?>" href="orders.php">All</a>
  <?php foreach ($statuses as $k => $label): ?><a class="date-filter-pill <?= $filter === $k ? 'is-active' : '' ?>" href="?status=<?= $k ?>"><?= $label ?></a><?php endforeach; ?>
</div>
<div class="admin-table-wrap" style="overflow-x:auto;"><table>
  <thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td><a href="order.php?id=<?= (int)$o['id'] ?>" style="color:var(--color-forest);font-weight:600;"><?= e(invoice_no((int)$o['id'])) ?></a></td>
      <td><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></td>
      <td><?= e($o['customer_name']) ?><br><small style="color:var(--color-ink-soft)"><?= e($o['customer_phone']) ?><?= $o['customer_id'] ? '' : ' · guest' ?></small></td>
      <td style="max-width:260px;"><?= e($o['summary']) ?></td>
      <td><?= taka($o['total_amount']) ?></td>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="back" value="<?= e($filter) ?>">
        <select class="status-select" name="status" onchange="this.form.submit()">
          <?php foreach ($statuses as $k => $label): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
        </select></form></td>
      <td class="table-actions">
        <a class="icon-btn" href="order.php?id=<?= (int)$o['id'] ?>" style="text-decoration:none;">View</a>
        <a class="icon-btn" href="../invoice.php?id=<?= (int)$o['id'] ?>" target="_blank" style="text-decoration:none;">Invoice</a>
        <form class="inline-form" method="post" onsubmit="return confirm('Delete this order?');"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="back" value="<?= e($filter) ?>"><button class="icon-btn danger" type="submit">Delete</button></form></td>
    </tr>
  <?php endforeach; if (!$orders): ?><tr><td colspan="7" class="loading-row">No orders yet.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php require __DIR__ . '/_footer.php'; ?>
