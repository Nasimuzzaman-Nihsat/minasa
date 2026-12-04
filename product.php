<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$st->execute([$id]);
$p = $st->fetch();

if (!$p) http_response_code(404);
$pageTitle = $p ? 'Minasa — ' . $p['name'] : 'Minasa — Product';
require __DIR__ . '/includes/header.php';

if (!$p): ?>
  <main><div class="product-detail"><div class="empty-state">
    <div class="empty-state__title">Product not found</div>
    <p>This product may have been removed. <a href="index.php" style="color:var(--color-forest);text-decoration:underline;">Back to shop</a></p>
  </div></div></main>
<?php require __DIR__ . '/includes/footer.php'; exit; endif;

$images = product_images($pdo, $id) ?: [null];
$offer = !empty($_GET['offer']) ? offer_price($pdo, $id) : null;
$price = $offer ?? (float)$p['price'];
?>
  <main>
    <div class="product-detail">
      <a href="index.php" class="product-detail__back">&larr; Back to shop</a>
      <div class="product-detail__layout">
        <div class="product-detail__gallery">
          <div class="product-detail__main-image-wrap">
            <span class="product-card__code"><?= e($p['product_code']) ?></span>
            <img id="productMainImage" src="<?= e(img_url($images[0])) ?>" alt="<?= e($p['name']) ?>" />
          </div>
          <?php if (count($images) > 1): ?>
          <div class="product-detail__thumbs">
            <?php foreach ($images as $i => $u): ?>
              <button class="product-detail__thumb <?= $i === 0 ? 'is-active' : '' ?>" data-src="<?= e(img_url($u)) ?>"><img src="<?= e(img_url($u)) ?>" alt="" /></button>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="product-detail__info">
          <h1 class="product-detail__name"><?= e($p['name']) ?></h1>
          <div class="product-detail__price">
            <?php if ($offer !== null): ?>
              <span class="offer-price__old"><?= taka($p['price']) ?></span> <span class="offer-price__new"><?= taka($offer) ?></span>
            <?php else: echo taka($p['price']); endif; ?>
          </div>
          <?php if ($p['description']): ?>
            <p class="product-detail__description"><?= nl2br(e($p['description'])) ?></p>
          <?php else: ?>
            <p class="product-detail__description product-detail__description--empty">No description added yet.</p>
          <?php endif; ?>
          <?php $stock = (int)$p['stock']; ?>
          <?php if ($stock <= 0): ?><div class="stock-note out">Out of stock</div>
          <?php elseif ($stock <= 5): ?><div class="stock-note low">Only <?= $stock ?> left!</div>
          <?php else: ?><div class="stock-note in">In stock</div><?php endif; ?>
          <?= flash_html() ?>
          <?php if ($stock > 0): ?>
          <form method="post" action="cart.php"><?= csrf_field() ?>
            <input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="offer" value="<?= $offer !== null ? 1 : 0 ?>">
            <div class="field" style="margin-bottom:12px;"><label for="qty">Quantity</label>
              <input type="number" id="qty" name="qty" value="1" min="1" max="<?= $stock ?>" style="width:100px;"></div>
            <div class="buy-row">
              <button class="btn-primary" type="submit" name="go" value="cart">Add to cart</button>
              <button class="btn-outline" type="submit" name="go" value="checkout">Buy now</button>
            </div>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
  <script>
    document.addEventListener('click', function (ev) {
      var t = ev.target.closest('.product-detail__thumb'); if (!t) return;
      document.getElementById('productMainImage').src = t.dataset.src;
      document.querySelectorAll('.product-detail__thumb').forEach(function (x) { x.classList.remove('is-active'); });
      t.classList.add('is-active');
    });
  </script>
<?php require __DIR__ . '/includes/footer.php'; ?>
