<?php
/** @var string $pageTitle */
/** @var string|null $activeNav */
$user = current_user();
$locale = current_locale();
$htmlLang = locale_html_lang();
$appTitle = $pageTitle ?? t('app_name');
?>
<!DOCTYPE html>
<html lang="<?= e($htmlLang) ?>" data-theme="light" data-server-ms="<?= server_now_ms() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($appTitle) ?> — <?= e(t('app_name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/mobile.css')) ?>" media="screen and (max-width: 768px)">
    <script>
    (function () {
        var theme = localStorage.getItem('pi_theme');
        if (theme === 'dark' || theme === 'light') {
            document.documentElement.setAttribute('data-theme', theme);
        } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
        if (localStorage.getItem('pi_fullscreen') === '1') {
            document.documentElement.classList.add('layout-fullscreen');
        }
    })();
    </script>
</head>
<body>
<header class="site-header">
    <div class="container-fluid header-inner">
        <a class="brand" href="<?= e($user ? ($user['role'] === 'admin' ? app_url('admin/') : app_url('user/')) : app_url()) ?>"><?= e(t('app_name')) ?></a>
        <?php if ($user): ?>
        <nav class="nav">
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= e(app_url('admin/')) ?>" class="<?= ($activeNav ?? '') === 'inbound' ? 'active' : '' ?>"><?= e(t('nav_inbound')) ?></a>
                <a href="<?= e(app_url('admin/monitor.php')) ?>" class="<?= ($activeNav ?? '') === 'monitor' ? 'active' : '' ?>"><?= e(t('nav_monitor')) ?></a>
                <a href="<?= e(app_url('admin/users.php')) ?>" class="<?= ($activeNav ?? '') === 'users' ? 'active' : '' ?>"><?= e(t('nav_users')) ?></a>
                <a href="<?= e(app_url('admin/history.php')) ?>" class="<?= ($activeNav ?? '') === 'history' ? 'active' : '' ?>"><?= e(t('nav_history')) ?></a>
                <a href="<?= e(app_url('admin/requests.php')) ?>" class="<?= ($activeNav ?? '') === 'requests' ? 'active' : '' ?>"><?= e(t('nav_requests')) ?><?php
                    $pendingReq = function_exists('count_pending_inbound_requests') ? count_pending_inbound_requests() : 0;
                    if ($pendingReq > 0): ?><span class="nav-badge"><?= (int) $pendingReq ?></span><?php endif; ?></a>
                <a href="<?= e(app_url('admin/settings.php')) ?>" class="<?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>"><?= e(t('nav_settings')) ?></a>
            <?php else: ?>
                <a href="<?= e(app_url('user/')) ?>" class="<?= ($activeNav ?? '') === 'count' ? 'active' : '' ?>"><?= e(t('nav_my_count')) ?></a>
                <a href="<?= e(app_url('user/request.php')) ?>" class="<?= ($activeNav ?? '') === 'request' ? 'active' : '' ?>"><?= e(t('nav_request')) ?></a>
                <a href="<?= e(app_url('user/history.php')) ?>" class="<?= ($activeNav ?? '') === 'history' ? 'active' : '' ?>"><?= e(t('nav_history')) ?></a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
        <div class="header-controls">
            <select id="lang-select" class="control-select" aria-label="<?= e(t('language')) ?>">
                <option value="zh-CN" <?= $locale === 'zh-CN' ? 'selected' : '' ?>><?= e(t('lang_zh')) ?></option>
                <option value="en" <?= $locale === 'en' ? 'selected' : '' ?>><?= e(t('lang_en')) ?></option>
            </select>
            <button type="button" id="theme-toggle" class="btn btn-sm btn-outline" title="<?= e(t('theme_dark')) ?>">🌙</button>
            <button type="button" id="fullscreen-toggle" class="btn btn-sm btn-outline" title="<?= e(t('fullscreen_enter')) ?>">⛶</button>
            <?php if ($user): ?>
            <span class="user-name"><?= e($user['username']) ?></span>
            <a href="<?= e(app_url('logout.php')) ?>" class="btn btn-sm btn-outline"><?= e(t('logout')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="container-fluid main-content">
