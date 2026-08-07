<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}

if (!is_barcode_enabled()) {
    echo json_encode(['ok' => false, 'error' => 'barcode_disabled'], JSON_UNESCAPED_UNICODE);
    exit;
}

$barcode = strtoupper(trim($_GET['barcode'] ?? ''));
if ($barcode === '') {
    echo json_encode(['ok' => false, 'error' => 'barcode_empty']);
    exit;
}

$row = resolve_pending_inbound_by_barcode((int) $user['id'], $barcode);
if (!$row) {
    $stmt = db()->prepare('SELECT id FROM inbound_records WHERE UPPER(TRIM(barcode)) = ? LIMIT 1');
    $stmt->execute([$barcode]);
    $exists = $stmt->fetch();
    $error = $exists ? 'barcode_already_counted' : 'barcode_not_found';
    echo json_encode(['ok' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok' => true,
    'inbound' => [
        'id' => (int) $row['id'],
        'entry_order_no' => $row['entry_order_no'],
        'product_name' => $row['product_name'],
        'barcode' => $row['barcode'],
        'box_quantity' => (int) ($row['box_quantity'] ?? 0),
    ],
], JSON_UNESCAPED_UNICODE);
