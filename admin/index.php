<?php
$active = 'analytics';
require __DIR__ . '/_header.php';

$range = $_GET['range'] ?? '7days';
$where = ['today' => 'DATE(created_at) = CURDATE()', '7days' => 'created_at >= NOW() - INTERVAL 7 DAY',
          '30days' => 'created_at >= NOW() - INTERVAL 30 DAY',
          'month' => 'YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())', 'all' => '1=1'];
if (!isset($where[$range])) $range = '7days';
$orders = $pdo->query("SELECT * FROM orders WHERE {$where[$range]} ORDER BY created_at")->fetchAll();

$active_o = array_filter($orders, fn($o) => $o['status'] !== 'cancelled');   // cancelled bad
$sales = array_sum(array_column($active_o, 'total_amount'));
$total = count($active_o);
$pending = count(array_filter($orders, fn($o) => in_array($o['status'], ['new', 'confirmed'])));
$delivered = count(array_filter($orders, fn($o) => in_array($o['status'], ['done', 'shipped'])));
$cancelled = count(array_filter($orders, fn($o) => $o['status'] === 'cancelled'));
$customers = count(array_unique(array_column($active_o, 'customer_phone')));
$avg = $total ? $sales / $total : 0;

$byDay = [];
foreach ($active_o as $o) { $d = substr($o['created_at'], 0, 10); $byDay[$d] = ($byDay[$d] ?? 0) + $o['total_amount']; }
$lowStock = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 5')->fetchColumn();
$top = $pdo->query("SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS revenue
    FROM order_items oi JOIN orders o ON o.id = oi.order_id
    WHERE o.status <> 'cancelled' AND {$where[$range]} GROUP BY oi.product_id, oi.product_name ORDER BY qty DESC LIMIT 5")->fetchAll();
$pills = ['today' => 'Today', '7days' => '7 days', '30days' => '30 days', 'month' => 'This month', 'all' => 'All time'];
?>
<div class="admin-panel-header"><h2>Analytics</h2></div>
<div class="date-filter-bar">
  <?php foreach ($pills as $k => $label): ?>
    <a class="date-filter-pill <?= $range === $k ? 'is-active' : '' ?>" href="?range=<?= $k ?>"><?= $label ?></a>
  <?php endforeach; ?>
</div>
<div class="stat-grid">
  <div class="stat-card"><div class="stat-card__label">Sales</div><div class="stat-card__value"><?= taka($sales) ?></div></div>
  <div class="stat-card"><div class="stat-card__label">Total Orders</div><div class="stat-card__value"><?= $total ?></div></div>
  <div class="stat-card accent-clay"><div class="stat-card__label">Pending</div><div class="stat-card__value"><?= $pending ?></div></div>
  <div class="stat-card accent-success"><div class="stat-card__label">Delivered</div><div class="stat-card__value"><?= $delivered ?></div></div>
  <div class="stat-card accent-danger"><div class="stat-card__label">Cancelled</div><div class="stat-card__value"><?= $cancelled ?></div></div>
  <div class="stat-card"><div class="stat-card__label">Total Customers</div><div class="stat-card__value"><?= $customers ?></div></div>
  <div class="stat-card"><div class="stat-card__label">Avg order value</div><div class="stat-card__value"><?= taka($avg) ?></div></div>
  <a href="products.php?low=1" style="text-decoration:none;color:inherit;"><div class="stat-card accent-danger"><div class="stat-card__label">Low / out of stock</div><div class="stat-card__value"><?= $lowStock ?></div></div></a>
</div>
<div class="chart-card">
  <h3>Sales trend</h3>
  <?php if ($byDay): ?><canvas id="salesChart" height="90"></canvas>
  <?php else: ?><div class="chart-empty">এই সময়ে কোনো sales নেই।</div><?php endif; ?>
</div>
<div class="chart-card">
  <h3>Top selling products</h3>
  <?php if ($top): ?><div class="admin-table-wrap"><table><thead><tr><th>Product</th><th>Qty sold</th><th>Revenue</th></tr></thead><tbody>
    <?php foreach ($top as $t): ?><tr><td><?= e($t['product_name']) ?></td><td><?= (int)$t['qty'] ?></td><td><?= taka($t['revenue']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php else: ?><div class="chart-empty">এই সময়ে কোনো sales নেই।</div><?php endif; ?>
</div>
<?php if ($byDay): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
  new Chart(document.getElementById('salesChart'), {
    type: 'line',
    data: { labels: <?= json_encode(array_keys($byDay)) ?>,
            datasets: [{ label: 'Sales (৳)', data: <?= json_encode(array_values($byDay)) ?>, borderColor: '#5b2a86', backgroundColor: 'rgba(91,42,134,.12)', fill: true, tension: .3 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
  });
</script>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>
