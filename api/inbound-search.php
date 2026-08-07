<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['results' => []]);
    exit;
}

$q = trim($_GET['q'] ?? '');
$field = $_GET['field'] ?? 'all';

if ($q === '' || mb_strlen($q) < 1) {
    echo json_encode(['results' => []]);
    exit;
}

$like = '%' . $q . '%';
$sql = inbound_pending_sql();
$params = [];

if ($field === 'order') {
    $sql .= ' AND i.entry_order_no LIKE ?';
    $params[] = $like;
} elseif ($field === 'product') {
    $sql .= ' AND i.product_name LIKE ?';
    $params[] = $like;
} else {
    $sql .= ' AND (i.entry_order_no LIKE ? OR i.product_name LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY i.entry_date DESC, i.id DESC LIMIT 20';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

echo json_encode(['results' => $rows], JSON_UNESCAPED_UNICODE);
