<?php
require_once __DIR__ . '/includes/functions.php';
$st = $pdo->prepare('SELECT * FROM offer_pages WHERE slug = ? AND is_active = 1');
$st->execute([$_GET['slug'] ?? '']);
$offer = $st->fetch();

if (!$offer) http_response_code(404);
$pageTitle = $offer ? 'Minasa — ' . $offer['title'] : 'Minasa — Offer';
require __DIR__ . '/includes/header.php';

if (!$offer): ?>
  <main><div class="empty-state">
    <div class="empty-state__title">Offer not found</div>
    <p>This offer may have ended. <a href="index.php" style="color:var(--color-forest);text-decoration:underline;">Back to shop</a></p>
  </div></main>
<?php require __DIR__ . '/includes/footer.php'; exit; endif;

$st = $pdo->prepare('SELECT ' . PRODUCT_SELECT . ', oi.offer_price FROM offer_items oi
    JOIN products p ON p.id = oi.product_id WHERE oi.offer_page_id = ? ORDER BY oi.sort_order, oi.id');
$st->execute([$offer['id']]);
$items = $st->fetchAll();
?>
  <div class="offer-banner" style="display:block;background:<?= e($offer['banner_color']) ?>;color:<?= e($offer['banner_text_color']) ?>;">
    <?php if ($offer['tag']): ?><div class="offer-banner__tag" style="display:inline-block;"><?= e($offer['tag']) ?></div><?php endif; ?>
    <h1 class="offer-banner__title"><?= e($offer['banner_text'] ?: $offer['title']) ?></h1>
  </div>
  <main>
    <div class="offer-grid">
      <?php if (!$items): ?>
        <div class="empty-state" style="grid-column:1/-1;"><div class="empty-state__title">No products in this offer yet</div></div>
      <?php endif; ?>
      <?php foreach ($items as $p) render_card($p, (float)$p['offer_price']); ?>
    </div>
    <?php if ($offer['footer_text']): ?><div class="offer-footer" style="display:block;"><?= e($offer['footer_text']) ?></div><?php endif; ?>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
