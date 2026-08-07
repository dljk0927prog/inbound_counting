<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$admin = require_admin();
ensure_inbound_requests_table();
ensure_inbound_barcodes();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail_redirect('admin/requests.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'import_one') {
        $id = (int) ($_POST['id'] ?? 0);
        $inboundId = import_inbound_request_to_record($id, (int) $admin['id']);
        if ($inboundId !== null) {
            flash('success', 'request_imported_one');
        } else {
            flash('error', 'request_import_failed');
        }
        redirect_to('admin/requests.php');
    }

    if ($action === 'import_all') {
        $result = import_all_complete_inbound_requests((int) $admin['id']);
        if ($result['imported'] > 0) {
            flash('success', 'request_imported_bulk', ['n' => $result['imported']]);
        }
        if ($result['imported'] === 0) {
            flash('error', $result['skipped'] > 0 ? 'request_import_none_ready' : 'request_import_none');
        }
        redirect_to('admin/requests.php');
    }

    if ($action === 'ignore_one') {
        $id = (int) ($_POST['id'] ?? 0);
        if (ignore_inbound_request($id)) {
            flash('success', 'request_ignored_one');
        } else {
            flash('error', 'request_ignore_failed');
        }
        redirect_to('admin/requests.php');
    }
}

$pending = fetch_pending_inbound_requests();
$completeCount = 0;
foreach ($pending as $row) {
    if (is_inbound_request_complete($row)) {
        $completeCount++;
    }
}

$pageTitle = t('page_admin_requests');
$activeNav = 'requests';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title"><?= e(t('page_admin_requests')) ?></h1>

<?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>

<div class="card">
    <div class="section-head request-admin-head">
        <div>
            <h2><?= e(t('request_pending_title')) ?> <span class="record-total">(<?= count($pending) ?>)</span></h2>
            <p class="field-hint"><?= e(t('request_admin_hint')) ?></p>
        </div>
        <?php if ($completeCount > 0): ?>
        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="import_all">
            <button type="submit" class="btn btn-primary" data-confirm="confirm_import_all_requests">
                <?= e(t('request_import_all')) ?> (<?= (int) $completeCount ?>)
            </button>
        </form>
        <?php endif; ?>
    </div>

    <?php if (empty($pending)): ?>
        <p class="empty-state"><?= e(t('request_pending_empty')) ?></p>
    <?php else: ?>
    <div class="record-cards-grid request-admin-grid">
        <?php foreach ($pending as $row): ?>
        <?php $complete = is_inbound_request_complete($row); ?>
        <article class="request-card inbound-record-card <?= $complete ? '' : 'is-incomplete' ?>" role="listitem">
            <header class="inbound-card-head">
                <span class="request-submitter"><?= e($row['submitter_name'] ?? '') ?></span>
                <time datetime="<?= e((string) ($row['created_at'] ?? '')) ?>"><?= e(substr((string) ($row['created_at'] ?? ''), 0, 16)) ?></time>
            </header>
            <?php if (!$complete): ?>
            <p class="request-incomplete-warn"><?= e(t('request_incomplete_warn')) ?></p>
            <?php endif; ?>
            <dl class="inbound-card-meta">
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('entry_date')) ?></dt>
                    <dd><?= e($row['entry_date'] ?? t('none_dash')) ?></dd>
                </div>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('entry_order_no')) ?></dt>
                    <dd><?= e($row['entry_order_no'] ?: t('none_dash')) ?></dd>
                </div>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('product_name')) ?></dt>
                    <dd><?= e($row['product_name'] ?: t('none_dash')) ?></dd>
                </div>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('total_quantity')) ?></dt>
                    <dd><?= (int) ($row['total_quantity'] ?? 0) ?></dd>
                </div>
            </dl>
            <footer class="inbound-card-actions request-card-actions">
                <?php if ($complete): ?>
                <form method="post" class="inline-form request-import-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="import_one">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-primary"><?= e(t('request_import_one')) ?></button>
                </form>
                <?php else: ?>
                <button type="button" class="btn btn-sm btn-outline request-action-import" disabled title="<?= e(t('request_import_disabled')) ?>"><?= e(t('request_import_one')) ?></button>
                <?php endif; ?>
                <form method="post" class="inline-form request-ignore-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="ignore_one">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline" data-confirm="confirm_ignore_request"><?= e(t('request_ignore')) ?></button>
                </form>
            </footer>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
