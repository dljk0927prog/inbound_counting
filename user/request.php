<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_login();
if ($user['role'] === 'admin') {
    redirect_to('admin/requests.php');
}

ensure_inbound_requests_table();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail_redirect('user/request.php');
    }
    if (($_POST['action'] ?? '') === 'send') {
        $raw = $_POST['items'] ?? [];
        $items = is_array($raw) ? $raw : [];
        $count = create_inbound_requests_from_items((int) $user['id'], $items);
        if ($count > 0) {
            flash('success', 'request_sent', ['n' => $count]);
        } else {
            flash('error', 'request_send_empty');
        }
        redirect_to('user/request.php');
    }
}

$myRequests = fetch_user_inbound_requests((int) $user['id']);

$pageTitle = t('page_user_request');
$activeNav = 'request';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title"><?= e(t('page_user_request')) ?></h1>

<?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>

<div class="card">
    <p class="field-hint request-page-hint"><?= e(t('request_user_hint')) ?></p>
    <form method="post" id="request-send-form" class="request-send-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="send">
        <div id="request-items-list" class="request-items-list">
            <?php
            $requestItemIndex = 0;
            $requestItemPrefix = 'items[0]';
            require dirname(__DIR__) . '/includes/partials/request_item_fields.php';
            ?>
        </div>
        <div class="request-form-toolbar">
            <button type="button" class="btn btn-outline" id="btn-add-request-item"><?= e(t('request_add_item')) ?></button>
            <button type="submit" class="btn btn-primary"><?= e(t('request_send_admin')) ?></button>
        </div>
    </form>
</div>

<?php if (!empty($myRequests)): ?>
<div class="card">
    <h2><?= e(t('request_my_sent')) ?></h2>
    <div class="record-cards-grid request-sent-grid">
        <?php foreach ($myRequests as $row): ?>
        <?php
            $complete = is_inbound_request_complete($row);
            $status = (string) ($row['status'] ?? 'pending');
            $imported = $status === 'imported';
            $ignored = $status === 'ignored';
        ?>
        <article class="request-card inbound-record-card <?= (!$ignored && !$complete) ? 'is-incomplete' : '' ?> <?= $imported ? 'is-imported' : '' ?> <?= $ignored ? 'is-ignored' : '' ?>" role="listitem">
            <header class="inbound-card-head">
                <span class="request-status-badge <?= $imported ? 'badge-imported' : ($ignored ? 'badge-ignored' : ($complete ? 'badge-pending' : 'badge-incomplete')) ?>">
                    <?= e($imported ? t('request_status_imported') : ($ignored ? t('request_status_ignored') : ($complete ? t('request_status_pending') : t('request_status_incomplete')))) ?>
                </span>
                <time datetime="<?= e((string) ($row['created_at'] ?? '')) ?>"><?= e(substr((string) ($row['created_at'] ?? ''), 0, 16)) ?></time>
            </header>
            <dl class="inbound-card-meta">
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('entry_date')) ?></dt>
                    <dd><?= e($row['entry_date'] ?? t('none_dash')) ?></dd>
                </div>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('entry_order_no')) ?></dt>
                    <dd><?= e($row['entry_order_no'] ?: t('none_dash')) ?></dd>
                </div>
                <?php if (trim((string) ($row['product_name'] ?? '')) !== ''): ?>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('product_name')) ?></dt>
                    <dd><?= e($row['product_name']) ?></dd>
                </div>
                <?php endif; ?>
                <?php if ((int) ($row['total_quantity'] ?? 0) > 0): ?>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('total_quantity')) ?></dt>
                    <dd><?= (int) $row['total_quantity'] ?></dd>
                </div>
                <?php endif; ?>
            </dl>
        </article>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<template id="request-item-template">
    <?php
    $requestItemIndex = '__INDEX__';
    $requestItemPrefix = 'items[__INDEX__]';
    require dirname(__DIR__) . '/includes/partials/request_item_fields.php';
    ?>
</template>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
