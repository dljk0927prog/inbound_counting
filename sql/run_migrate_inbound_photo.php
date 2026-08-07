<?php
require_once dirname(__DIR__) . '/config/database.php';
$sql = file_get_contents(__DIR__ . '/migrate_inbound_photo.sql');
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    if ($stmt !== '' && !str_starts_with($stmt, '--') && !str_starts_with(strtoupper($stmt), 'USE ')) {
        try {
            db()->exec($stmt);
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate column')) {
                echo "Column already exists.\n";
            } else {
                throw $e;
            }
        }
    }
}
echo "Inbound photo migration done.\n";
