<?php
require_once __DIR__ . '/includes/functions.php';
if (current_customer($pdo)) redirect('account.php');
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
$v = ['name' => '', 'email' => '', 'phone' => '', 'address' => ''];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pass = $_POST['password'] ?? ''; $phone = normalize_phone($v['phone']);
    $dup = $pdo->prepare('SELECT id FROM customers WHERE email = ?'); $dup->execute([strtolower($v['email'])]);
    if ($v['name'] === '') $error = 'Name dao.';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $error = 'Valid email dao.';
    elseif (!$phone) $error = 'সঠিক মোবাইল নম্বর দাও (যেমন 01XXXXXXXXX)।';
    elseif (strlen($pass) < 6) $error = 'Password komopokkhe 6 okkhor hote hobe.';
    elseif ($pass !== ($_POST['password2'] ?? '')) $error = 'Duita password mile ni.';
    elseif ($dup->fetch()) $error = 'Ei email diye age theke account ache. Login koro.';
    else {
        $pdo->prepare('INSERT INTO customers (name, email, phone, address, password_hash) VALUES (?,?,?,?,?)')
            ->execute([$v['name'], strtolower($v['email']), $phone, $v['address'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int)$pdo->lastInsertId();
        flash('Account toiri hoyeche. Welcome!');
        redirect($next);
    }
}
$pageTitle = 'Minasa — Register';
require __DIR__ . '/includes/header.php';
?>
  <main class="page-wrap"><div class="auth-card">
    <h1>Create account</h1>
    <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-panel"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="field"><label>Full name</label><input type="text" name="name" value="<?= e($v['name']) ?>" required></div>
      <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($v['email']) ?>" required></div>
      <div class="field"><label>Phone</label><input type="tel" name="phone" placeholder="01XXXXXXXXX" value="<?= e($v['phone']) ?>" required></div>
      <div class="field"><label>Address (optional)</label><textarea name="address" rows="2"><?= e($v['address']) ?></textarea></div>
      <div class="field"><label>Password (min 6)</label><input type="password" name="password" required minlength="6" autocomplete="new-password"></div>
      <div class="field"><label>Confirm password</label><input type="password" name="password2" required minlength="6" autocomplete="new-password"></div>
      <button class="btn-primary" type="submit">Register</button>
    </form>
    <p class="alt-link">Account আছে? <a href="login.php?next=<?= urlencode($next) ?>">Login</a></p>
  </div></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
