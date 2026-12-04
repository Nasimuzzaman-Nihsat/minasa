<?php
$active = 'customers';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$rows = $pdo->query("SELECT c.*, COUNT(o.id) AS orders_count,
    COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total_amount END), 0) AS spent
    FROM customers c LEFT JOIN orders o ON o.customer_id = c.id GROUP BY c.id ORDER BY c.created_at DESC")->fetchAll();
require __DIR__ . '/_header.php';
?>
<div class="admin-panel-header"><h2>Customers</h2></div>
<div class="admin-table-wrap" style="overflow-x:auto;"><table>
  <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total spent</th><th>Joined</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $c): ?>
    <tr><td><?= e($c['name']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['phone']) ?></td>
      <td><?= (int)$c['orders_count'] ?></td><td><?= taka($c['spent']) ?></td><td><?= e(date('d M Y', strtotime($c['created_at']))) ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="loading-row">কোনো registered customer নেই।</td></tr><?php endif; ?>
  </tbody></table></div>
<?php require __DIR__ . '/_footer.php'; ?>
