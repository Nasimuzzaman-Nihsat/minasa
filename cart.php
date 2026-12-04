<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $act = $_POST['action'] ?? ''; $pid = (int)($_POST['product_id'] ?? 0);

    if ($act === 'add') {                       // product page theke (Add to cart / Buy now)
        $err = cart_add($pdo, $pid, (int)($_POST['qty'] ?? 1), !empty($_POST['offer']));
        if ($err) { flash($err, 'err'); redirect('product.php?id=' . $pid . (!empty($_POST['offer']) ? '&offer=1' : '')); }
        redirect(($_POST['go'] ?? '') === 'checkout' ? 'checkout.php' : 'cart.php');
    }
    if ($act === 'update' && isset($_SESSION['cart'][$pid])) {
        $qty = (int)($_POST['qty'] ?? 1);
        $st = $pdo->prepare('SELECT stock FROM products WHERE id = ?'); $st->execute([$pid]);
        $stock = (int)$st->fetchColumn();
        if ($qty < 1) unset($_SESSION['cart'][$pid]);
        elseif ($qty > $stock) { $_SESSION['cart'][$pid]['qty'] = $stock; flash("Only $stock in stock, tai $stock kora holo.", 'err'); }
        else $_SESSION['cart'][$pid]['qty'] = $qty;
    }
    if ($act === 'remove') unset($_SESSION['cart'][$pid]);
    if ($act === 'clear') $_SESSION['cart'] = [];
    redirect('cart.php');
}

$cart = cart_lines($pdo);
$delivery = (float)get_settings($pdo)['delivery_charge'];
$pageTitle = 'Minasa — Cart';
require __DIR__ . '/includes/header.php';
?>
  <main class="page-wrap">
    <h1>🛒 Your cart</h1>
    <div class="page-notes"><?= flash_html() ?>
      <?php foreach ($cart['notes'] as $n): ?><div class="flash err"><?= e($n) ?></div><?php endforeach; ?></div>

    <?php if (!$cart['lines']): ?>
      <div class="empty-state"><div class="empty-state__title">আপনার কার্ট খালি</div>
        <p><a href="index.php" style="color:var(--color-forest);text-decoration:underline;">কেনাকাটা শুরু করুন</a></p></div>
    <?php else: ?>
    <div class="cart-layout">
      <div>
        <?php foreach ($cart['lines'] as $l): $p = $l['product']; ?>
          <div class="cart-line">
            <a href="product.php?id=<?= (int)$p['id'] ?>"><img src="<?= e(img_url($p['first_image'])) ?>" alt=""></a>
            <div class="cart-line__info">
              <div class="cart-line__name"><a href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></div>
              <div class="cart-line__meta"><?= e($p['product_code']) ?> · <?= taka($l['unit']) ?> each
                <?php if ($l['offer']): ?><span style="color:var(--color-clay);font-weight:700;">(offer price)</span><?php endif; ?></div>
              <div class="cart-line__row">
                <form method="post" class="cart-line__row"><?= csrf_field() ?>
                  <input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <input type="number" name="qty" value="<?= (int)$l['qty'] ?>" min="1" max="<?= (int)$l['stock'] ?>">
                  <button class="link-btn primary" type="submit">Update</button></form>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button class="link-btn" type="submit">Remove</button></form>
                <span class="cart-line__total"><?= taka($l['total']) ?></span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
        <form method="post" onsubmit="return confirm('Clear the whole cart?');"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="link-btn" type="submit">Clear cart</button></form>
      </div>
      <aside class="summary-card">
        <h3>Order summary</h3>
        <div class="summary-row"><span>Subtotal (<?= (int)$cart['count'] ?> items)</span><span><?= taka($cart['subtotal']) ?></span></div>
        <div class="summary-row"><span>Delivery charge</span><span><?= taka($delivery) ?></span></div>
        <div class="summary-row total"><span>Total</span><span><?= taka($cart['subtotal'] + $delivery) ?></span></div>
        <p class="delivery-note" style="margin-top:10px;"><?= e(get_settings($pdo)['delivery_message']) ?></p>
        <a class="btn-primary" href="checkout.php">Proceed to checkout</a>
      </aside>
    </div>
    <?php endif; ?>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
