<?php
require_once __DIR__ . '/includes/functions.php';
$s = get_settings($pdo);
$cat = (int)($_GET['cat'] ?? 0);

$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$sql = 'SELECT ' . PRODUCT_SELECT . ' FROM products p' . ($cat ? ' WHERE p.category_id = ?' : '') . ' ORDER BY p.created_at DESC, p.id DESC';
$st = $pdo->prepare($sql);
$st->execute($cat ? [$cat] : []);
$products = $st->fetchAll();

$pageTitle = 'Minasa — Shop';
require __DIR__ . '/includes/header.php';
?>
  <section class="hero">
    <div>
      <h1><?= e($s['hero_title'] ?: 'আপনার পছন্দের পণ্য, এক জায়গায়') ?></h1>
      <p><?= e($s['hero_subtitle']) ?></p>
    </div>
  </section>
  <?php if (!empty($s['hero_image_url'])): ?>
    <div class="hero-banner-wrap" style="display:block;"><img src="<?= e(img_url($s['hero_image_url'])) ?>" alt="Banner" class="hero-banner-img" /></div>
  <?php endif; ?>

  <?php if ($cats): ?>
  <nav class="filter-bar">
    <a class="filter-chip <?= !$cat ? 'is-active' : '' ?>" href="index.php">All products</a>
    <?php foreach ($cats as $c): ?>
      <a class="filter-chip <?= $cat === (int)$c['id'] ? 'is-active' : '' ?>" href="index.php?cat=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
    <a href="offers.php" class="filter-chip filter-chip--offers">🏷️ Offers</a>
  </nav>
  <?php endif; ?>

  <main>
    <div class="product-grid">
      <?php if (!$products): ?>
        <div class="empty-state" style="grid-column:1/-1;">
          <div class="empty-state__title">No products here yet</div>
          <p>Check back soon, or browse another category.</p>
        </div>
      <?php endif; ?>
      <?php foreach ($products as $p) render_card($p); ?>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
