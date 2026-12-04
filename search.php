<?php
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
$q = trim($_GET['q'] ?? '');
if ($q === '') { echo '[]'; exit; }
$like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
$st = $pdo->prepare('SELECT ' . PRODUCT_SELECT . ' FROM products p
    WHERE p.name LIKE ? OR p.product_code LIKE ? OR p.description LIKE ? ORDER BY p.created_at DESC LIMIT 20');
$st->execute([$like, $like, $like]);
echo json_encode(array_map(fn($p) => [
    'id' => (int)$p['id'], 'name' => $p['name'], 'code' => $p['product_code'],
    'price' => taka($p['price']), 'image' => img_url($p['first_image']),
], $st->fetchAll()), JSON_UNESCAPED_UNICODE);
