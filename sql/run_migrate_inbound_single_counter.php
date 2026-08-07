<?php
require_once dirname(__DIR__) . '/config/database.php';
$sql = file_get_contents(__DIR__ . '/migrate_inbound_single_counter.sql');
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    if ($stmt !== '' && !str_starts_with($stmt, '--')) {
        try {
            db()->exec($stmt);
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate key name')
                || str_contains($e->getMessage(), "Can't DROP")
                || str_contains($e->getMessage(), 'check that column/key exists')) {
                echo "Skip: {$e->getMessage()}\n";
            } else {
                throw $e;
            }
        }
    }
}
echo "Inbound single counter migration done.\n";
