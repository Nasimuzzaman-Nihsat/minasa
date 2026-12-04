<?php
require_once __DIR__ . '/includes/functions.php';
$cat = (int)($_GET['cat'] ?? 0);

// Sob active offer er product, ekoi product ekadhik offer e thakle kom dam ta
$st = $pdo->query('SELECT ' . PRODUCT_SELECT . ', MIN(oi.offer_price) AS offer_price
    FROM offer_items oi
    JOIN offer_pages op ON op.id = oi.offer_page_id AND op.is_active = 1
    JOIN products p ON p.id = oi.product_id
    GROUP BY p.id ORDER BY p.created_at DESC');
$all = $st->fetchAll();

$usedCatIds = array_unique(array_filter(array_column($all, 'category_id')));
$cats = [];
if ($usedCatIds) {
    $in = implode(',', array_map('intval', $usedCatIds));
    $cats = $pdo->query("SELECT * FROM categories WHERE id IN ($in) ORDER BY name")->fetchAll();
}
$items = $cat ? array_filter($all, fn($r) => (int)$r['category_id'] === $cat) : $all;

$pageTitle = 'Minasa — Offers';
require __DIR__ . '/includes/header.php';
?>
  <section class="hero"><div><h1>🏷️ Offers</h1><p>চলমান সব অফার এক জায়গায়</p></div></section>
  <?php if ($cats): ?>
  <nav class="filter-bar">
    <a class="filter-chip <?= !$cat ? 'is-active' : '' ?>" href="offers.php">All Offers</a>
    <?php foreach ($cats as $c): ?>
      <a class="filter-chip <?= $cat === (int)$c['id'] ? 'is-active' : '' ?>" href="offers.php?cat=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>
  <main>
    <div class="offer-grid">
      <?php if (!$items): ?>
        <div class="empty-state" style="grid-column:1/-1;">
          <div class="empty-state__title">কোনো অফার নেই</div><p>এই মুহূর্তে কোনো সক্রিয় অফার নেই।</p>
        </div>
      <?php endif; ?>
      <?php foreach ($items as $p) render_card($p, (float)$p['offer_price']); ?>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
