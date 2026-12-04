<?php
require_once __DIR__ . '/../config.php';

define('PLACEHOLDER', 'data:image/svg+xml;base64,' . base64_encode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><rect width="200" height="200" fill="#fde3c8"/><text x="50%" y="50%" font-family="sans-serif" font-size="14" fill="#ef7d1f" text-anchor="middle" dy=".3em">No image</text></svg>'
));

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function taka($n): string {
    $n = (float)$n;
    return '৳' . ($n == floor($n) ? number_format($n) : number_format($n, 2));
}

// DB te full URL (purono Supabase chobi) ba uploads/ er file name thake
function img_url(?string $u): string {
    if (!$u) return PLACEHOLDER;
    if (preg_match('#^https?://#i', $u)) return $u;
    return UPLOAD_URL . $u;
}

function get_settings(PDO $pdo): array {
    static $s = null;
    if ($s === null) {
        $s = $pdo->query('SELECT * FROM store_settings WHERE id = 1')->fetch() ?: [
            'delivery_charge' => 60, 'delivery_message' => '', 'hero_title' => '', 'hero_subtitle' => '', 'hero_image_url' => null,
        ];
    }
    return $s;
}

function product_images(PDO $pdo, int $pid): array {
    $st = $pdo->prepare('SELECT image_url FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
    $st->execute([$pid]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

// SQL fragment: product er prothom chobi ar chobir sonkhya
const PRODUCT_SELECT = "p.*,
  (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order, id LIMIT 1) AS first_image,
  (SELECT COUNT(*) FROM product_images WHERE product_id = p.id) AS image_count";

// Active offer e product er sobcheye kom dam (na thakle null)
function offer_price(PDO $pdo, int $pid): ?float {
    $st = $pdo->prepare('SELECT MIN(oi.offer_price) FROM offer_items oi
        JOIN offer_pages op ON op.id = oi.offer_page_id AND op.is_active = 1
        WHERE oi.product_id = ?');
    $st->execute([$pid]);
    $v = $st->fetchColumn();
    return $v === null ? null : (float)$v;
}

// Product card (index, offers, offer page — sob jaygay ek)
function render_card(array $p, ?float $offer = null): void {
    $price = $offer ?? (float)$p['price'];
    $stock = (int)($p['stock'] ?? 0);
    $link = 'product.php?id=' . (int)$p['id'] . ($offer !== null ? '&offer=1' : '');
    $dots = '';
    if ((int)($p['image_count'] ?? 0) > 1) {
        $dots = '<div class="product-card__gallery-dots">';
        for ($i = 0; $i < min((int)$p['image_count'], 6); $i++) $dots .= '<span class="' . ($i === 0 ? 'is-active' : '') . '"></span>';
        $dots .= '</div>';
    }
    $discount = ($offer !== null && $p['price'] > 0) ? (int)round(($p['price'] - $offer) / $p['price'] * 100) : 0;
    ?>
    <div class="product-card<?= $offer !== null ? ' offer-card' : '' ?>">
      <a class="product-card__link" href="<?= BASE_URL . '/' . $link ?>">
        <div class="product-card__image-wrap">
          <span class="product-card__code"><?= e($p['product_code']) ?></span>
          <?php if ($discount > 0): ?><span class="offer-badge">-<?= $discount ?>%</span><?php endif; ?>
          <?php if ($stock <= 0): ?><span class="stock-badge out">Out of stock</span>
          <?php elseif ($stock <= 5): ?><span class="stock-badge low">Only <?= $stock ?> left</span><?php endif; ?>
          <img src="<?= e(img_url($p['first_image'] ?? null)) ?>" alt="<?= e($p['name']) ?>" loading="lazy" />
          <?= $dots ?>
        </div>
        <div class="product-card__body">
          <div class="product-card__name"><?= e($p['name']) ?></div>
          <?php if ($offer === null && !empty($p['description'])): ?>
            <div class="product-card__description"><?= e($p['description']) ?></div>
          <?php endif; ?>
          <?php if ($offer !== null): ?>
            <div class="offer-price-wrap">
              <span class="offer-price__old"><?= taka($p['price']) ?></span>
              <span class="offer-price__new"><?= taka($offer) ?></span>
            </div>
          <?php else: ?>
            <div class="product-card__price"><?= taka($p['price']) ?></div>
          <?php endif; ?>
        </div>
      </a>
      <div class="product-card__body product-card__body--btn-only">
        <?php if ($stock > 0): ?>
          <button class="product-card__order-btn js-add" data-id="<?= (int)$p['id'] ?>" data-offer="<?= $offer !== null ? 1 : 0 ?>">Add to cart</button>
        <?php else: ?>
          <button class="product-card__order-btn" disabled>Out of stock</button>
        <?php endif; ?>
      </div>
    </div>
    <?php
}

// ---------- Admin helpers ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid session token. Page refresh kore abar chesta koro.');
    }
}
function require_admin(): void {
    if (empty($_SESSION['admin_id'])) { header('Location: ' . BASE_URL . '/admin/login.php'); exit; }
}
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$msg, $type]; }
function redirect(string $url): void { header('Location: ' . $url); exit; }

// Chobi upload (JPG/PNG/WEBP/GIF, max 5MB). Return: file name ba null
function save_upload(array $f): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if (!$ext) return null;
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name) ? $name : null;
}
// $_FILES['images'] (multiple) ke ek ek file e vag kore
function split_files(array $f): array {
    $out = [];
    if (!isset($f['name']) || !is_array($f['name'])) return $out;
    foreach ($f['name'] as $i => $_) {
        $out[] = ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}
function delete_upload(?string $u): void {
    if ($u && !preg_match('#^https?://#i', $u) && is_file(UPLOAD_DIR . basename($u))) @unlink(UPLOAD_DIR . basename($u));
}


// ============================================
// CUSTOMER ACCOUNT
// ============================================
function current_customer(PDO $pdo): ?array {
    static $c = false;
    if ($c === false) {
        $c = null;
        if (!empty($_SESSION['customer_id'])) {
            $st = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
            $st->execute([(int)$_SESSION['customer_id']]);
            $c = $st->fetch() ?: null;
            if (!$c) unset($_SESSION['customer_id']);
        }
    }
    return $c;
}
function require_customer(string $next = ''): void {
    if (empty($_SESSION['customer_id'])) redirect(BASE_URL . '/login.php' . ($next ? '?next=' . urlencode($next) : ''));
}
// login er por kothay jabe — shudhu site er nijer page (open redirect ghothte debe na)
function safe_next(?string $n, string $default = 'account.php'): string {
    return ($n && preg_match('/^[a-z_]+\.php(\?[\w=&\-]*)?$/', $n)) ? $n : $default;
}
function normalize_phone(string $p): ?string {
    $p = preg_replace('/[\s\-]/', '', trim($p));
    return preg_match('/^(\+?88)?01[3-9]\d{8}$/', $p) ? $p : null;
}

// ============================================
// SHOPPING CART  (session e thake: $_SESSION['cart'][product_id] = ['qty'=>n, 'offer'=>0/1])
// ============================================
function cart_count(): int {
    return (int)array_sum(array_column($_SESSION['cart'] ?? [], 'qty'));
}
// Return: error message ba null (success)
function cart_add(PDO $pdo, int $pid, int $qty, bool $offer): ?string {
    $st = $pdo->prepare('SELECT name, stock FROM products WHERE id = ?');
    $st->execute([$pid]);
    $p = $st->fetch();
    if (!$p) return 'Product not found.';
    $have = (int)($_SESSION['cart'][$pid]['qty'] ?? 0);
    $qty = max(1, $qty);
    if ((int)$p['stock'] <= 0) return 'Sorry, this product is out of stock.';
    if ($have + $qty > (int)$p['stock']) return 'Only ' . (int)$p['stock'] . ' in stock' . ($have ? " (you already have $have in your cart)." : '.');
    $_SESSION['cart'][$pid] = ['qty' => $have + $qty, 'offer' => (int)($offer || !empty($_SESSION['cart'][$pid]['offer']))];
    return null;
}
// Cart er line gulo DB theke fresh dam/stock soho ane. Stock bodle cart nijei thik kore dey.
function cart_lines(PDO $pdo): array {
    $cart = $_SESSION['cart'] ?? [];
    $out = ['lines' => [], 'subtotal' => 0.0, 'notes' => [], 'count' => 0];
    if (!$cart) return $out;
    $in = implode(',', array_map('intval', array_keys($cart)));
    $byId = [];
    foreach ($pdo->query('SELECT ' . PRODUCT_SELECT . " FROM products p WHERE p.id IN ($in)")->fetchAll() as $r) $byId[(int)$r['id']] = $r;

    foreach ($cart as $pid => $c) {
        $pid = (int)$pid; $p = $byId[$pid] ?? null;
        if (!$p) { unset($_SESSION['cart'][$pid]); $out['notes'][] = 'একটি পণ্য আর পাওয়া যায় না, কার্ট থেকে সরানো হয়েছে।'; continue; }
        $stock = (int)$p['stock'];
        if ($stock <= 0) { unset($_SESSION['cart'][$pid]); $out['notes'][] = '“' . $p['name'] . '” এর stock শেষ, কার্ট থেকে সরানো হয়েছে।'; continue; }
        $qty = (int)$c['qty'];
        if ($qty > $stock) { $qty = $stock; $_SESSION['cart'][$pid]['qty'] = $qty; $out['notes'][] = '“' . $p['name'] . "” এর মাত্র $stock টি আছে, তাই পরিমাণ কমানো হয়েছে।"; }
        $price = (float)$p['price']; $isOffer = false;
        if (!empty($c['offer']) && ($op = offer_price($pdo, $pid)) !== null) { $price = $op; $isOffer = true; }
        $out['lines'][] = ['product' => $p, 'qty' => $qty, 'unit' => $price, 'total' => $price * $qty, 'offer' => $isOffer, 'stock' => $stock];
        $out['subtotal'] += $price * $qty;
        $out['count'] += $qty;
    }
    return $out;
}

// ============================================
// ORDERS + STOCK
// ============================================
function invoice_no(int $id): string { return 'INV-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT); }

// Cart theke order toiri. Transaction + row lock: duijon ek shathe last piece kinte parbe na.
function place_order(PDO $pdo, string $name, string $phone, string $addr, ?int $customerId): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) return ['ok' => false, 'error' => 'Your cart is empty.'];
    $delivery = (float)get_settings($pdo)['delivery_charge'];
    try {
        $pdo->beginTransaction();
        $items = []; $sub = 0.0;
        foreach ($cart as $pid => $c) {
            $st = $pdo->prepare('SELECT id, product_code, name, price, stock FROM products WHERE id = ? FOR UPDATE');
            $st->execute([(int)$pid]);
            $p = $st->fetch(); $qty = (int)$c['qty'];
            if (!$p) throw new RuntimeException('A product in your cart is no longer available.');
            if ((int)$p['stock'] < $qty) throw new RuntimeException('Sorry, only ' . (int)$p['stock'] . ' left of “' . $p['name'] . '”. Please update your cart.');
            $price = (float)$p['price'];
            if (!empty($c['offer']) && ($o = offer_price($pdo, (int)$pid)) !== null) $price = $o;
            $items[] = ['id' => (int)$p['id'], 'code' => $p['product_code'], 'name' => $p['name'], 'price' => $price, 'qty' => $qty];
            $sub += $price * $qty;
        }
        $pdo->prepare('INSERT INTO orders (customer_id, customer_name, customer_phone, customer_address, subtotal, delivery_charge, total_amount) VALUES (?,?,?,?,?,?,?)')
            ->execute([$customerId, $name, $phone, $addr, $sub, $delivery, $sub + $delivery]);
        $oid = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_code, product_name, unit_price, quantity, line_total) VALUES (?,?,?,?,?,?,?)');
        $dec = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        foreach ($items as $it) {
            $ins->execute([$oid, $it['id'], $it['code'], $it['name'], $it['price'], $it['qty'], $it['price'] * $it['qty']]);
            $dec->execute([$it['qty'], $it['id']]);
        }
        $pdo->commit();
    } catch (RuntimeException $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => $e->getMessage()];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['ok' => false, 'error' => 'Something went wrong placing your order. Please try again.'];
    }
    $_SESSION['cart'] = [];
    $_SESSION['my_orders'][] = $oid;   // guest ao nijer order/invoice dekhte pabe
    return ['ok' => true, 'order_id' => $oid];
}

// Status bodale stock ঠিক রাখে: cancel -> stock ferot, cancel theke abar chalu -> stock kete nei
function set_order_status(PDO $pdo, int $id, string $new): ?string {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
    $st->execute([$id]);
    $old = $st->fetchColumn();
    if ($old === false) { $pdo->rollBack(); return 'Order not found.'; }
    if ($old === $new) { $pdo->rollBack(); return null; }
    $st = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
    $st->execute([$id]);
    $items = $st->fetchAll();
    if ($new === 'cancelled') {
        $up = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        foreach ($items as $it) $up->execute([$it['quantity'], $it['product_id']]);
    } elseif ($old === 'cancelled') {
        $up = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
        foreach ($items as $it) {
            $up->execute([$it['quantity'], $it['product_id'], $it['quantity']]);
            if ($up->rowCount() === 0) { $pdo->rollBack(); return 'Stock kom — cancelled order ta abar chalu kora gelo na.'; }
        }
    }
    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $id]);
    $pdo->commit();
    return null;
}

// Order delete: ekhono pathano hoyni (new/confirmed) hole stock ferot dey
function delete_order(PDO $pdo, int $id): void {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
    $st->execute([$id]);
    $status = $st->fetchColumn();
    if ($status === 'new' || $status === 'confirmed') {
        $pdo->prepare('UPDATE products p JOIN order_items oi ON oi.product_id = p.id AND oi.order_id = ? SET p.stock = p.stock + oi.quantity')->execute([$id]);
    }
    $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);
    $pdo->commit();
}

// Invoice/order dekhar permission: admin, order er malik customer, ba ei session e order dewa guest
function can_view_order(array $o): bool {
    if (!empty($_SESSION['admin_id'])) return true;
    if (!empty($_SESSION['customer_id']) && (int)$o['customer_id'] === (int)$_SESSION['customer_id']) return true;
    return in_array((int)$o['id'], $_SESSION['my_orders'] ?? [], true);
}
function status_label(string $s): string {
    return ['new' => 'New', 'confirmed' => 'Confirmed', 'shipped' => 'Shipped', 'done' => 'Done', 'cancelled' => 'Cancelled'][$s] ?? $s;
}

// Public page e flash message dekhano (admin ar same session key)
function flash_html(): string {
    if (empty($_SESSION['flash'])) return '';
    [$m, $t] = $_SESSION['flash']; unset($_SESSION['flash']);
    return '<div class="flash ' . e($t) . '">' . e($m) . '</div>';
}
