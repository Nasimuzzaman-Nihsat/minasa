<?php
// Add-to-cart AJAX endpoint (JSON)
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
function out(array $a, int $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Invalid request'], 405);
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) out(['ok' => false, 'error' => 'Session expired. Page refresh koro.'], 419);

if (($_POST['action'] ?? '') === 'add') {
    $err = cart_add($pdo, (int)($_POST['product_id'] ?? 0), (int)($_POST['qty'] ?? 1), !empty($_POST['offer']));
    if ($err) out(['ok' => false, 'error' => $err], 422);
    out(['ok' => true, 'count' => cart_count()]);
}
out(['ok' => false, 'error' => 'Unknown action'], 400);
