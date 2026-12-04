<?php require_once __DIR__ . '/functions.php'; $pageTitle = $pageTitle ?? 'Minasa — Shop'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body>
  <header class="site-header">
    <div class="site-header__inner">
      <a href="<?= BASE_URL ?>/index.php" class="wordmark">Mina<span>sa</span></a>
      <div class="header-tagline">আপনার সব প্রয়োজন, এক ঠিকানায়</div>
      <div class="header-actions">
        <button class="search-btn" id="searchBtn" aria-label="Search">
          <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <span class="hide-sm">Search</span>
        </button>
        <?php $cust = current_customer($pdo); ?>
        <?php if ($cust): ?>
          <a class="header-link" href="<?= BASE_URL ?>/account.php">👤 <span class="hide-sm"><?= e(explode(' ', $cust['name'])[0]) ?></span></a>
          <a class="header-link hide-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
        <?php else: ?>
          <a class="header-link" href="<?= BASE_URL ?>/login.php">Login</a>
          <a class="header-link hide-sm" href="<?= BASE_URL ?>/register.php">Register</a>
        <?php endif; ?>
        <a class="header-link header-cart" href="<?= BASE_URL ?>/cart.php">🛒 Cart <span class="cart-count" id="cartCount"><?= cart_count() ?></span></a>
      </div>
    </div>
  </header>

  <div class="search-overlay" id="searchOverlay">
    <div class="search-box">
      <input type="text" id="searchInput" placeholder="পণ্যের নাম বা কোড লিখুন…" autocomplete="off" />
      <button class="search-close" id="searchClose">&times;</button>
    </div>
    <div class="search-results" id="searchResults"><div class="search-hint">পণ্যের নাম বা কোড লিখুন…</div></div>
  </div>
