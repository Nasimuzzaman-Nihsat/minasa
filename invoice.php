<?php
// Printable invoice. Admin, order er malik, ba order dewa guest (same session) dekhte pabe.
require_once __DIR__ . '/includes/functions.php';
$st = $pdo->prepare('SELECT * FROM orders WHERE id = ?'); $st->execute([(int)($_GET['id'] ?? 0)]);
$o = $st->fetch();
if ($o && !can_view_order($o)) { if (empty($_SESSION['customer_id'])) redirect('login.php?next=account.php'); $o = null; }
if (!$o) { http_response_code(404); exit('<p style="font-family:sans-serif;padding:40px;">Invoice not found. <a href="index.php">Back to shop</a></p>'); }
$st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id'); $st->execute([$o['id']]);
$items = $st->fetchAll();
$back = !empty($_SESSION['admin_id']) ? 'admin/order.php?id=' . (int)$o['id'] : (!empty($_SESSION['customer_id']) ? 'account.php' : 'index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(invoice_no((int)$o['id'])) ?> — Minasa</title>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
  <div class="invoice-bar">
    <a href="<?= e($back) ?>">← Back</a>
    <button class="print" onclick="window.print()">🖨 Print invoice</button>
  </div>
  <div class="invoice">
    <div class="invoice__head">
      <div><div class="wordmark">Mina<span>sa</span></div><div style="font-size:13px;color:var(--color-ink-soft);">আপনার সব প্রয়োজন, এক ঠিকানায়</div></div>
      <div class="invoice__meta"><strong>INVOICE</strong><br><?= e(invoice_no((int)$o['id'])) ?><br>
        Date: <?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?><br>
        Status: <?= e(status_label($o['status'])) ?></div>
    </div>
    <div class="invoice__cols">
      <div><h4>Bill to</h4><b><?= e($o['customer_name']) ?></b><br><?= e($o['customer_phone']) ?><br><?= nl2br(e($o['customer_address'])) ?></div>
      <div><h4>Payment</h4>Cash on Delivery</div>
    </div>
    <div style="overflow-x:auto;"><table>
      <thead><tr><th>#</th><th>Item</th><th class="num">Unit price</th><th class="num">Qty</th><th class="num">Amount</th></tr></thead>
      <tbody>
      <?php foreach ($items as $i => $it): ?>
        <tr><td><?= $i + 1 ?></td><td><?= e($it['product_name']) ?><br><small style="color:var(--color-ink-soft)"><?= e($it['product_code']) ?></small></td>
          <td class="num"><?= taka($it['unit_price']) ?></td><td class="num"><?= (int)$it['quantity'] ?></td><td class="num"><?= taka($it['line_total']) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <div class="invoice__totals">
      <div><span>Subtotal</span><span><?= taka($o['subtotal']) ?></span></div>
      <div><span>Delivery charge</span><span><?= taka($o['delivery_charge']) ?></span></div>
      <div class="grand"><span>Total</span><span><?= taka($o['total_amount']) ?></span></div>
    </div>
    <div class="invoice__foot">ধন্যবাদ! আমাদের সাথে কেনাকাটা করার জন্য। · Thank you for shopping with Minasa.</div>
  </div>
</body>
</html>
