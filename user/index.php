<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_login();
if ($user['role'] === 'admin') {
    redirect_to('admin/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete') {
        if (!csrf_verify()) {
            csrf_fail_redirect('user/');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM count_records WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $user['id']]);
        flash('success', 'count_deleted');
        redirect(user_count_redirect_url());
    }
    require __DIR__ . '/count-post.php';
}

$myCounts = fetch_user_count_list((int) $user['id'], RECENT_RECORDS_LIMIT);
$totalCounts = count(fetch_user_count_list((int) $user['id'], null));
$returnPage = '';

$pending = fetch_pending_inbound_list(50);

$pageTitle = t('nav_my_count');
$activeNav = 'count';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title"><?= e(t('page_user_count')) ?></h1>

<?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>

<form id="start-count-form" method="post" class="hidden-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="start">
    <input type="hidden" name="inbound_id" id="start_inbound_id" value="">
    <input type="hidden" name="barcode" id="start_barcode" value="">
    <input type="hidden" name="counter_name" value="<?= e($user['username']) ?>">
    <input type="hidden" name="count_date" value="<?= e(date('Y-m-d')) ?>">
</form>

<?php if (is_barcode_enabled()): ?>
<div class="card card-scan">
    <h2><?= e(t('scan_barcode')) ?></h2>
    <div class="scan-toolbar">
        <button type="button" class="btn btn-outline" id="btn-scan-start"><?= e(t('scan_start_camera')) ?></button>
        <button type="button" class="btn btn-outline" id="btn-scan-stop" style="display:none"><?= e(t('scan_stop_camera')) ?></button>
    </div>
    <div id="barcode-reader" class="barcode-reader"></div>
    <div class="scan-manual">
        <div class="autocomplete-wrap scan-manual-ac">
            <input type="text" id="manual-barcode" placeholder="<?= e(t('scan_manual_ph')) ?>" autocomplete="off">
            <ul class="autocomplete-list" id="manual-search-ac" role="listbox"></ul>
        </div>
        <button type="button" class="btn btn-primary" id="btn-manual-lookup"><?= e(t('scan_lookup')) ?></button>
    </div>
    <p class="scan-error alert alert-error" id="scan-error" style="display:none"></p>
</div>
<?php else: ?>
<div class="card card-scan card-inbound-search">
    <h2><?= e(t('search_inbound')) ?></h2>
    <div class="scan-manual">
        <div class="autocomplete-wrap scan-manual-ac">
            <input type="text" id="manual-barcode" placeholder="<?= e(t('search_inbound_ph')) ?>" autocomplete="off">
            <ul class="autocomplete-list" id="manual-search-ac" role="listbox"></ul>
        </div>
        <button type="button" class="btn btn-primary" id="btn-manual-lookup"><?= e(t('scan_lookup')) ?></button>
    </div>
    <p class="scan-error alert alert-error" id="scan-error" style="display:none"></p>
</div>
<?php endif; ?>

<?php if (!empty($pending)): ?>
<div class="card card-pending-start">
    <h2><?= e(t('pending_start')) ?></h2>
    <div class="actions pending-start-actions">
        <?php foreach ($pending as $p): ?>
        <button type="button" class="btn btn-sm btn-primary" data-start-inbound
            data-id="<?= (int) $p['id'] ?>"
            data-order="<?= e($p['entry_order_no']) ?>"
            data-product="<?= e($p['product_name']) ?>"
            data-barcode="<?= e($p['barcode'] ?? '') ?>"
            data-box-quantity="<?= (int) ($p['box_quantity'] ?? 0) ?>"><?= e($p['entry_order_no']) ?><?= html_list_sep() ?><?= e($p['product_name']) ?></button>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="section-head">
        <h2><?= e(t('recent_records')) ?></h2>
        <?php if ($totalCounts > RECENT_RECORDS_LIMIT): ?>
        <a href="<?= e(app_url('user/history.php')) ?>" class="btn btn-sm btn-outline"><?= e(t('view_all_records')) ?></a>
        <?php endif; ?>
    </div>
    <?php require dirname(__DIR__) . '/includes/partials/user_count_cards.php'; ?>
</div>

<?php require dirname(__DIR__) . '/includes/partials/user_count_modals.php'; ?>

<?php
$pageScripts = is_barcode_enabled() ? [asset_url('assets/js/html5-qrcode.min.js')] : [];
require dirname(__DIR__) . '/includes/footer.php';
?>
