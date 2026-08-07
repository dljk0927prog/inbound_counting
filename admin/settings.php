<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail_redirect('admin/settings.php');
    }
    save_app_settings(
        isset($_POST['enable_photo']),
        isset($_POST['enable_barcode']),
        isset($_POST['enable_auto_timer']),
        isset($_POST['enable_remarks'])
    );
    flash('success', 'settings_saved');
    redirect_to('admin/settings.php');
}

$settingItems = [
    [
        'name' => 'enable_photo',
        'enabled' => is_photo_enabled(),
        'title' => t('settings_enable_photo'),
        'hint' => t('settings_enable_photo_hint'),
        'icon' => '📷',
    ],
    [
        'name' => 'enable_barcode',
        'enabled' => is_barcode_enabled(),
        'title' => t('settings_enable_barcode'),
        'hint' => t('settings_enable_barcode_hint'),
        'icon' => '📊',
    ],
    [
        'name' => 'enable_auto_timer',
        'enabled' => is_auto_timer_enabled(),
        'title' => t('settings_enable_auto_timer'),
        'hint' => t('settings_enable_auto_timer_hint'),
        'icon' => '⏱',
    ],
    [
        'name' => 'enable_remarks',
        'enabled' => is_remarks_enabled(),
        'title' => t('settings_enable_remarks'),
        'hint' => t('settings_enable_remarks_hint'),
        'icon' => '📝',
    ],
];

$pageTitle = t('page_admin_settings');
$activeNav = 'settings';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="settings-page" id="settings-page">
    <div class="settings-ambient" aria-hidden="true">
        <span class="settings-orb settings-orb-a"></span>
        <span class="settings-orb settings-orb-b"></span>
        <span class="settings-orb settings-orb-c"></span>
    </div>

    <header class="settings-page-head">
        <h1 class="page-title settings-page-title"><?= e(t('page_admin_settings')) ?></h1>
        <p class="settings-subtitle"><?= e(t('settings_subtitle')) ?></p>
    </header>

    <?php if ($msg = flash('success')): ?>
    <div class="alert alert-success settings-flash"><?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = flash('error')): ?>
    <div class="alert alert-error settings-flash"><?= e($msg) ?></div>
    <?php endif; ?>

    <div class="card settings-card">
        <div class="settings-intro-banner">
            <span class="settings-intro-icon" aria-hidden="true">ℹ</span>
            <p class="settings-intro"><?= e(t('settings_intro')) ?></p>
        </div>

        <form method="post" class="settings-form" id="settings-form">
            <?= csrf_field() ?>
            <h2 class="settings-section-title"><?= e(t('settings_features')) ?></h2>
            <div class="settings-feature-grid">
                <?php foreach ($settingItems as $idx => $item): ?>
                <label class="settings-feature-card<?= $item['enabled'] ? ' is-on' : '' ?>"
                    style="--settings-i: <?= (int) $idx ?>"
                    data-settings-card>
                    <input type="checkbox" class="settings-feature-input" name="<?= e($item['name']) ?>"
                        value="1" <?= $item['enabled'] ? 'checked' : '' ?>>
                    <span class="settings-feature-glow" aria-hidden="true"></span>
                    <span class="settings-feature-body">
                        <span class="settings-feature-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                        <span class="settings-feature-text">
                            <strong><?= e($item['title']) ?></strong>
                            <small><?= e($item['hint']) ?></small>
                        </span>
                        <span class="settings-switch" aria-hidden="true">
                            <span class="settings-switch-track"></span>
                            <span class="settings-switch-knob"></span>
                        </span>
                    </span>
                    <span class="settings-feature-status"><?= e($item['enabled'] ? t('settings_on') : t('settings_off')) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <div class="settings-actions">
                <button type="submit" class="btn btn-primary settings-save-btn" id="settings-save-btn">
                    <span class="settings-save-label"><?= e(t('save')) ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
