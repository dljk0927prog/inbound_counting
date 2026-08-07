<?php
require dirname(__DIR__) . '/config/database.php';

$sql = file_get_contents(__DIR__ . '/migrate_fix_count_start_time.sql');
db()->exec($sql);
echo "OK: in-progress count start times aligned with created_at.\n";
