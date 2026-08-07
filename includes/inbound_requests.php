<?php

/** 是否未填写任何有效内容（仅有默认日期不算填写） */
function is_inbound_request_item_empty(array $item): bool
{
    return trim((string) ($item['entry_order_no'] ?? '')) === ''
        && trim((string) ($item['product_name'] ?? '')) === ''
        && max(0, (int) ($item['total_quantity'] ?? 0)) === 0;
}

/** 入库申请是否已填齐（日期、单号） */
function is_inbound_request_complete(array $row): bool
{
    $date = $row['entry_date'] ?? '';
    $order = trim((string) ($row['entry_order_no'] ?? ''));

    return $date !== '' && $date !== null && $order !== '';
}

function inbound_requests_table_ddl(): string
{
    return <<<'SQL'
CREATE TABLE IF NOT EXISTS inbound_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  entry_date DATE DEFAULT NULL,
  entry_order_no VARCHAR(100) NOT NULL DEFAULT '',
  product_name VARCHAR(200) NOT NULL DEFAULT '',
  total_quantity INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending', 'imported', 'ignored') NOT NULL DEFAULT 'pending',
  inbound_record_id INT UNSIGNED DEFAULT NULL,
  imported_by INT UNSIGNED DEFAULT NULL,
  imported_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status_created (status, created_at),
  INDEX idx_user_id (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (inbound_record_id) REFERENCES inbound_records(id) ON DELETE SET NULL,
  FOREIGN KEY (imported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;
}

function ensure_inbound_requests_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        db()->query('SELECT 1 FROM inbound_requests LIMIT 1');
        ensure_inbound_request_status_enum();
        $ready = true;

        return;
    } catch (PDOException $e) {
        // 表不存在，下面尝试创建
    }
    try {
        db()->exec(inbound_requests_table_ddl());
    } catch (PDOException $e) {
        if (!str_contains($e->getMessage(), 'already exists')) {
            throw $e;
        }
    }
    ensure_inbound_request_status_enum();
    $ready = true;
}

/** 为已有库补充 ignored 状态 */
function ensure_inbound_request_status_enum(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    try {
        db()->exec(
            "ALTER TABLE inbound_requests MODIFY COLUMN status
             ENUM('pending','imported','ignored') NOT NULL DEFAULT 'pending'"
        );
    } catch (PDOException $e) {
        // 已包含 ignored 或无法 ALTER 时忽略
    }
    $done = true;
}

function count_pending_inbound_requests(): int
{
    try {
        ensure_inbound_requests_table();
        $stmt = db()->query("SELECT COUNT(*) FROM inbound_requests WHERE status = 'pending'");

        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/** @return array<int, array<string, mixed>> */
function fetch_pending_inbound_requests(): array
{
    ensure_inbound_requests_table();
    $stmt = db()->query(
        'SELECT r.*, u.username AS submitter_name
         FROM inbound_requests r
         INNER JOIN users u ON u.id = r.user_id
         WHERE r.status = \'pending\'
         ORDER BY r.created_at ASC, r.id ASC'
    );

    return $stmt->fetchAll() ?: [];
}

/** @return array<int, array<string, mixed>> */
function fetch_user_inbound_requests(int $userId, int $limit = 30): array
{
    ensure_inbound_requests_table();
    $stmt = db()->prepare(
        'SELECT r.* FROM inbound_requests r
         WHERE r.user_id = ?
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT ' . (int) $limit
    );
    $stmt->execute([$userId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * @param array<int, array<string, mixed>> $items
 * @return int 成功插入条数
 */
function create_inbound_requests_from_items(int $userId, array $items): int
{
    ensure_inbound_requests_table();
    $stmt = db()->prepare(
        'INSERT INTO inbound_requests (user_id, entry_date, entry_order_no, product_name, total_quantity)
         VALUES (?, ?, ?, ?, ?)'
    );
    $inserted = 0;
    foreach ($items as $item) {
        if (!is_array($item) || is_inbound_request_item_empty($item)) {
            continue;
        }
        $date = trim((string) ($item['entry_date'] ?? ''));
        $order = trim((string) ($item['entry_order_no'] ?? ''));
        $product = trim((string) ($item['product_name'] ?? ''));
        $total = max(0, (int) ($item['total_quantity'] ?? 0));
        $stmt->execute([
            $userId,
            $date !== '' ? $date : null,
            $order,
            $product,
            $total,
        ]);
        $inserted++;
    }

    return $inserted;
}

/** @return int|null 新建 inbound_records.id；失败返回 null */
function import_inbound_request_to_record(int $requestId, int $adminId): ?int
{
    ensure_inbound_requests_table();
    $stmt = db()->prepare('SELECT * FROM inbound_requests WHERE id = ? AND status = \'pending\'');
    $stmt->execute([$requestId]);
    $row = $stmt->fetch();
    if (!$row || !is_inbound_request_complete($row)) {
        return null;
    }

    $entryDate = (string) $row['entry_date'];
    $orderNo = trim((string) $row['entry_order_no']);
    $productName = trim((string) ($row['product_name'] ?? ''));
    $totalQty = max(0, (int) ($row['total_quantity'] ?? 0));

    db()->beginTransaction();
    try {
        $ins = db()->prepare(
            'INSERT INTO inbound_records (entry_date, product_name, entry_order_no, total_quantity, created_by)
             VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$entryDate, $productName, $orderNo, $totalQty, $adminId]);
        $inboundId = (int) db()->lastInsertId();
        assign_inbound_barcode($inboundId);
        $upd = db()->prepare(
            'UPDATE inbound_requests SET status = \'imported\', inbound_record_id = ?, imported_by = ?, imported_at = NOW()
             WHERE id = ?'
        );
        $upd->execute([$inboundId, $adminId, $requestId]);
        db()->commit();

        return $inboundId;
    } catch (Throwable $e) {
        db()->rollBack();

        return null;
    }
}

/** @return array{imported: int, skipped: int} */
function import_all_complete_inbound_requests(int $adminId): array
{
    $rows = fetch_pending_inbound_requests();
    $imported = 0;
    $skipped = 0;
    foreach ($rows as $row) {
        if (!is_inbound_request_complete($row)) {
            $skipped++;
            continue;
        }
        if (import_inbound_request_to_record((int) $row['id'], $adminId) !== null) {
            $imported++;
        } else {
            $skipped++;
        }
    }

    return ['imported' => $imported, 'skipped' => $skipped];
}

function ignore_inbound_request(int $requestId): bool
{
    ensure_inbound_requests_table();
    ensure_inbound_request_status_enum();
    $stmt = db()->prepare(
        "UPDATE inbound_requests SET status = 'ignored' WHERE id = ? AND status = 'pending'"
    );
    $stmt->execute([$requestId]);

    return $stmt->rowCount() > 0;
}
