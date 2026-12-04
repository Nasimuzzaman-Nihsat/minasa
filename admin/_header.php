<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$active = $active ?? 'analytics';
$newCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'new'")->fetchColumn();
$tabs = ['analytics' => ['index.php', 'Analytics'], 'products' => ['products.php', 'Products'],
         'categories' => ['categories.php', 'Categories'], 'orders' => ['orders.php', 'Orders'], 'customers' => ['customers.php', 'Customers'],
         'offers' => ['offers.php', 'Offers'], 'settings' => ['settings.php', 'Settings']];
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Minasa — Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body class="admin-shell">
  <header class="admin-header">
    <div class="admin-header__inner">
      <a class="wordmark" href="<?= BASE_URL ?>/index.php" style="text-decoration:none;">Mina<span>sa</span></a>
      <a class="admin-signout" href="logout.php" style="text-decoration:none;">Sign out</a>
    </div>
  </header>
  <nav class="admin-tabs">
    <?php foreach ($tabs as $key => [$file, $label]): ?>
      <a class="admin-tab <?= $active === $key ? 'is-active' : '' ?>" href="<?= $file ?>"><?= $label ?>
        <?php if ($key === 'orders' && $newCount): ?><span class="badge"><?= $newCount ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <main class="admin-main">
    <section class="admin-panel is-active">
    <?php if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
