<?php

require_once dirname(__DIR__) . '/config/database.php';

$steps = [
    'ALTER TABLE inbound_records ADD COLUMN barcode VARCHAR(32) DEFAULT NULL AFTER entry_order_no',
    "UPDATE inbound_records SET barcode = CONCAT('PI', LPAD(id, 8, '0')) WHERE barcode IS NULL OR barcode = ''",
    'ALTER TABLE inbound_records ADD UNIQUE KEY uk_barcode (barcode)',
];

foreach ($steps as $stmt) {
    try {
        db()->exec($stmt);
        echo "OK: " . substr($stmt, 0, 60) . "...\n";
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'Duplicate column')
            || str_contains($e->getMessage(), 'Duplicate key name')) {
            echo "Skipped (exists): " . substr($stmt, 0, 60) . "...\n";
        } else {
            throw $e;
        }
    }
}

echo "migrate_barcode 完成。\n";
