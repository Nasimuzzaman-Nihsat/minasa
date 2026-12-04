<?php
// Customer order submit (AJAX). Dam ar delivery charge SERVER theke hisab hoy — browser er dam trust kora hoy na.
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

function fail(string $m, int $code = 422) { http_response_code($code); echo json_encode(['ok' => false, 'error' => $m], JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request', 405);

$pid   = (int)($_POST['product_id'] ?? 0);
$qty   = (int)($_POST['qty'] ?? 1);
$name  = trim($_POST['name'] ?? '');
$phone = preg_replace('/[\s\-]/', '', trim($_POST['phone'] ?? ''));
$addr  = trim($_POST['address'] ?? '');
$useOffer = !empty($_POST['use_offer']);

if ($name === '' || $phone === '' || $addr === '' || $qty < 1) fail('Please fill in every field before placing your order.');
if ($qty > 1000) fail('Quantity is too large.');
if (!preg_match('/^(\+?88)?01[3-9]\d{8}$/', $phone)) fail('সঠিক মোবাইল নম্বর দাও (যেমন 01XXXXXXXXX)।');

$st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$st->execute([$pid]);
$p = $st->fetch();
if (!$p) fail('Product not found.', 404);

$price = (float)$p['price'];
if ($useOffer && ($o = offer_price($pdo, $pid)) !== null) $price = $o;

$delivery = (float)get_settings($pdo)['delivery_charge'];
$total = $price * $qty + $delivery;

$pdo->prepare('INSERT INTO orders (product_id, product_code, product_name, quantity, product_price, delivery_charge, total_amount, customer_name, customer_phone, customer_address)
               VALUES (?,?,?,?,?,?,?,?,?,?)')
    ->execute([$pid, $p['product_code'], $p['name'], $qty, $price, $delivery, $total, $name, $phone, $addr]);

echo json_encode(['ok' => true, 'product' => $p['name'], 'customer' => $name], JSON_UNESCAPED_UNICODE);
