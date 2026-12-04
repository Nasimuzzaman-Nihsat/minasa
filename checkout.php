<?php
require_once __DIR__ . '/includes/functions.php';
$cart = cart_lines($pdo);
if (!$cart['lines']) { flash('Your cart is empty.', 'err'); redirect('cart.php'); }

$cust = current_customer($pdo);
$v = ['name' => $cust['name'] ?? '', 'phone' => $cust['phone'] ?? '', 'address' => $cust['address'] ?? ''];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $v = ['name' => trim($_POST['name'] ?? ''), 'phone' => trim($_POST['phone'] ?? ''), 'address' => trim($_POST['address'] ?? '')];
    $phone = normalize_phone($v['phone']);
    if ($v['name'] === '' || $v['address'] === '' || $v['phone'] === '') $error = 'Please fill in every field.';
    elseif (!$phone) $error = 'সঠিক মোবাইল নম্বর দাও (যেমন 01XXXXXXXXX)।';
    else {
        $r = place_order($pdo, $v['name'], $phone, $v['address'], $cust ? (int)$cust['id'] : null);
        if ($r['ok']) redirect('order_success.php?id=' . $r['order_id']);
        $error = $r['error'];
        $cart = cart_lines($pdo);               // stock bodlale refresh
        if (!$cart['lines']) { flash($error, 'err'); redirect('cart.php'); }
    }
}
$delivery = (float)get_settings($pdo)['delivery_charge'];
$pageTitle = 'Minasa — Checkout';
require __DIR__ . '/includes/header.php';
?>
  <main class="page-wrap">
    <h1>Checkout</h1>
    <div class="page-notes">
      <?php foreach ($cart['notes'] as $n): ?><div class="flash err"><?= e($n) ?></div><?php endforeach; ?>
      <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?></div>
    <div class="cart-layout">
      <form method="post" class="form-panel"><?= csrf_field() ?>
        <?php if (!$cust): ?><p style="font-size:14px;color:var(--color-ink-soft);">Account আছে? <a href="login.php?next=checkout.php" style="color:var(--color-forest);text-decoration:underline;">Login করো</a> — তাহলে তথ্য নিজে থেকে বসে যাবে আর order history থাকবে।</p><?php endif; ?>
        <div class="field"><label for="name">Your name</label><input type="text" id="name" name="name" value="<?= e($v['name']) ?>" required></div>
        <div class="field"><label for="phone">Phone number</label><input type="tel" id="phone" name="phone" placeholder="01XXXXXXXXX" value="<?= e($v['phone']) ?>" required></div>
        <div class="field"><label for="address">Delivery address</label><textarea id="address" name="address" rows="3" placeholder="House, road, area, district" required><?= e($v['address']) ?></textarea></div>
        <p style="font-size:14px;"><b>Payment:</b> Cash on Delivery</p>
        <button class="btn-primary" type="submit">Place order</button>
      </form>
      <aside class="summary-card">
        <h3>Your order</h3>
        <?php foreach ($cart['lines'] as $l): ?>
          <div class="summary-row"><span><?= e($l['product']['name']) ?> × <?= (int)$l['qty'] ?></span><span><?= taka($l['total']) ?></span></div>
        <?php endforeach; ?>
        <div class="summary-row" style="border-top:1px solid var(--color-line);margin-top:6px;padding-top:10px;"><span>Subtotal</span><span><?= taka($cart['subtotal']) ?></span></div>
        <div class="summary-row"><span>Delivery charge</span><span><?= taka($delivery) ?></span></div>
        <div class="summary-row total"><span>Total</span><span><?= taka($cart['subtotal'] + $delivery) ?></span></div>
        <p class="delivery-note" style="margin-top:10px;"><?= e(get_settings($pdo)['delivery_message']) ?></p>
        <p style="margin-top:10px;font-size:13px;"><a href="cart.php" style="color:var(--color-forest);text-decoration:underline;">← Edit cart</a></p>
      </aside>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
