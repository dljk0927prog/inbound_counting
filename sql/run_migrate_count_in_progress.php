<?php

require_once dirname(__DIR__) . '/config/database.php';

try {
    db()->exec(
        'ALTER TABLE count_records MODIFY finish_time TIME NULL DEFAULT NULL'
    );
    echo "migrate_count_in_progress 完成。\n";
} catch (PDOException $e) {
    echo '迁移失败: ' . $e->getMessage() . "\n";
}
