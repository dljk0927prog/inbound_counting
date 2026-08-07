<?php

/**
 * 邮件配置说明：
 * 1. 复制本文件为 mail.php（与 database.php 同级）
 * 2. 将 enabled 改为 true，并填写您的 SMTP 信息
 * 3. 邮箱需开启 SMTP，并使用「授权码/应用专用密码」（不是登录密码）
 *
 * QQ 邮箱示例：
 *   host: smtp.qq.com, port: 465, encryption: ssl
 *   在 QQ 邮箱 → 设置 → 账户 → POP3/SMTP → 开启服务 → 生成授权码
 *
 * Gmail 示例（Windows/XAMPP 建议用 465+ssl）：
 *   host: smtp.gmail.com, port: 465, encryption: ssl
 *   需开启两步验证，用该 Gmail 账号生成「应用专用密码」填入 password
 */

return [
    'enabled' => true,

    'host' => 'smtp.qq.com',
    'port' => 465,
    'encryption' => 'ssl',

    'username' => 'your_email@qq.com',
    'password' => 'your_smtp_authorization_code',

    'from_email' => 'your_email@qq.com',
    'from_name' => '产品入库点货记录系统',
];
