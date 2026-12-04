<?php
require_once __DIR__ . '/includes/functions.php';
$st = $pdo->prepare('SELECT * FROM orders WHERE id = ?'); $st->execute([(int)($_GET['id'] ?? 0)]);
$o = $st->fetch();
if (!$o || !can_view_order($o)) { http_response_code(404); $o = null; }
$pageTitle = 'Minasa — Order placed';
require __DIR__ . '/includes/header.php';
?>
  <main class="page-wrap">
  <?php if (!$o): ?>
    <div class="empty-state"><div class="empty-state__title">Order not found</div><p><a href="index.php" style="color:var(--color-forest);text-decoration:underline;">Back to shop</a></p></div>
  <?php else: ?>
    <div class="order-success">
      <div class="order-success__icon">&#10003;</div>
      <div class="order-success__title">Order placed!</div>
      <p class="order-success__text">ধন্যবাদ, <?= e($o['customer_name']) ?>! আপনার অর্ডার <b><?= e(invoice_no((int)$o['id'])) ?></b> পেয়েছি (মোট <?= taka($o['total_amount']) ?>)। ডেলিভারি কনফার্ম করতে আমরা শীঘ্রই যোগাযোগ করব।</p>
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:20px;">
        <a class="btn-add" href="invoice.php?id=<?= (int)$o['id'] ?>" style="text-decoration:none;">View / Print invoice</a>
        <?php if (!empty($_SESSION['customer_id'])): ?><a class="btn-secondary" href="account.php" style="flex:0 0 auto;padding:10px 18px;text-decoration:none;">My orders</a><?php endif; ?>
        <a class="btn-secondary" href="index.php" style="flex:0 0 auto;padding:10px 18px;text-decoration:none;">Continue shopping</a>
      </div>
    </div>
  <?php endif; ?>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
