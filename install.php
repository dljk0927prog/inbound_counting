<?php

/**
 * 产品入库点货记录系统 — 一键安装（需 MySQL 已启动，root 无密码或修改下方配置）
 * 安装完成后请删除本文件
 */

require_once __DIR__ . '/config/database.php';
$appBase = rtrim((string) (defined('APP_BASE_PATH') ? APP_BASE_PATH : '/inbound_counting'), '/');
$dbName = defined('DB_NAME') ? DB_NAME : 'product_inbound';

$config = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
];

$sqlFile = __DIR__ . '/sql/schema.sql';

if (!file_exists($sqlFile)) {
    die('缺少 sql/schema.sql');
}

try {
    $pdo = new PDO(
        'mysql:host=' . $config['host'] . ';charset=utf8mb4',
        $config['user'],
        $config['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $sql = file_get_contents($sqlFile);
    $pdo->exec($sql);

    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>产品入库点货记录系统 - 安装完成</title></head><body style="font-family:sans-serif;padding:2rem;">';
    echo '<h1>产品入库点货记录系统</h1>';
    echo '<h2>安装成功</h2>';
    echo '<p>数据库 <strong>' . htmlspecialchars($dbName) . '</strong> 已创建。</p>';
    echo '<p>默认管理员：<strong>admin</strong> / <strong>admin123</strong></p>';
    echo '<p><a href="' . htmlspecialchars($appBase) . '/login.php">前往登录</a></p>';
    echo '<p style="color:#b45309;">安全提示：请删除 install.php 文件。</p>';
    echo '</body></html>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<pre>安装失败: ' . htmlspecialchars($e->getMessage()) . '</pre>';
    echo '<p>请确认 XAMPP 中 MySQL 已启动，或在 config/database.php 中修改数据库账号密码后，在 phpMyAdmin 手动导入 sql/schema.sql。</p>';
}
