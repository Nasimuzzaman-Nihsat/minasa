<?php
require_once __DIR__ . '/includes/functions.php';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if (current_customer($pdo)) redirect($next);
$error = ''; $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $st = $pdo->prepare('SELECT * FROM customers WHERE email = ?'); $st->execute([strtolower($email)]);
    $c = $st->fetch();
    if ($c && password_verify($_POST['password'] ?? '', $c['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int)$c['id'];
        redirect($next);
    }
    $error = 'Incorrect email or password.';
}
$pageTitle = 'Minasa — Login';
require __DIR__ . '/includes/header.php';
?>
  <main class="page-wrap"><div class="auth-card">
    <h1>Login</h1>
    <?= flash_html() ?>
    <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-panel"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($email) ?>" required autocomplete="username"></div>
      <div class="field"><label>Password</label><input type="password" name="password" required autocomplete="current-password"></div>
      <button class="btn-primary" type="submit">Login</button>
    </form>
    <p class="alt-link">নতুন? <a href="register.php?next=<?= urlencode($next) ?>">Account খোলো</a></p>
  </div></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
