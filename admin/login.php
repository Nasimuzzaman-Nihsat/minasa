<?php
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['admin_id'])) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $st = $pdo->prepare('SELECT * FROM admins WHERE email = ?');
    $st->execute([trim($_POST['email'] ?? '')]);
    $a = $st->fetch();
    if ($a && password_verify($_POST['password'] ?? '', $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$a['id'];
        redirect('index.php');
    }
    $error = 'Incorrect email or password.';
}
$hasAdmin = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Minasa — Admin Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body class="admin-shell">
  <div class="login-wrap">
    <div class="login-card">
      <div class="wordmark">Mina<span>sa</span></div>
      <div class="login-card__subtitle">Admin dashboard</div>
      <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" required autocomplete="username" /></div>
        <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="current-password" /></div>
        <?php if ($error): ?><div class="form-error is-visible"><?= e($error) ?></div><?php endif; ?>
        <?php if (!$hasAdmin): ?><div class="form-error is-visible">কোনো admin নেই। আগে <a href="<?= BASE_URL ?>/setup.php">setup.php</a> চালাও।</div><?php endif; ?>
        <button class="btn-primary" type="submit">Log in</button>
      </form>
    </div>
  </div>
</body>
</html>
