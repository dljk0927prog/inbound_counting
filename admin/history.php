<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
ensure_inbound_barcodes();

$search = trim($_GET['q'] ?? $_POST['return_q'] ?? '');
$filterType = $_GET['filter'] ?? $_POST['return_filter'] ?? 'all';
$filterDate = $_GET['filter_date'] ?? $_POST['return_filter_date'] ?? '';
$perPage = LIST_PAGE_SIZE;
$inboundPage = list_page_from_request('page_inbound');
$countPage = list_page_from_request('page_count');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['return_page_inbound'] ?? '') !== '') {
    $inboundPage = max(1, (int) $_POST['return_page_inbound']);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['return_page_count'] ?? '') !== '') {
    $countPage = max(1, (int) $_POST['return_page_count']);
}
$historyReturnHidden = admin_history_return_hidden($search, $filterType, $filterDate, $inboundPage, $countPage);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail_redirect('admin/history.php');
    }
    $action = $_POST['action'] ?? '';
    $redirectUrl = admin_history_redirect_url();

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $old = db()->prepare('SELECT photo_path FROM inbound_records WHERE id = ?');
        $old->execute([$id]);
        $oldRow = $old->fetch();
        $stmt = db()->prepare('DELETE FROM inbound_records WHERE id = ?');
        $stmt->execute([$id]);
        if ($oldRow) {
            delete_uploaded_photo($oldRow['photo_path'] ?? null);
        }
        flash('success', 'record_deleted');
        redirect($redirectUrl);
    }

    if ($action === 'delete_count') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = db()->prepare('DELETE FROM count_records WHERE id = ?');
            $stmt->execute([$id]);
        }
        flash('success', 'count_deleted');
        redirect($redirectUrl);
    }

    if ($action === 'admin_update_count') {
        $countId = (int) ($_POST['id'] ?? 0);
        $totalCounted = (int) ($_POST['total_counted'] ?? 0);
        $remarks = trim($_POST['remarks'] ?? '');
        $normalizedCountDate = normalize_count_date($_POST['count_date'] ?? '');
        if ($countId <= 0 || $normalizedCountDate === null) {
            flash('error', 'count_fill_required');
        } else {
            $chk = db()->prepare('SELECT id, finish_time FROM count_records WHERE id = ? LIMIT 1');
            $chk->execute([$countId]);
            $row = $chk->fetch();
            if (!$row || is_count_in_progress($row)) {
                flash('error', 'count_save_failed');
            } else {
                $stmt = db()->prepare(
                    'UPDATE count_records SET count_date = ?, total_counted = ?, remarks = ? WHERE id = ?'
                );
                $stmt->execute([
                    $normalizedCountDate,
                    max(0, $totalCounted),
                    $remarks !== '' ? $remarks : null,
                    $countId,
                ]);
                flash('success', 'count_updated');
            }
        }
        redirect($redirectUrl);
    }

    if ($action === 'update') {
        $entryDate = $_POST['entry_date'] ?? '';
        $productName = trim($_POST['product_name'] ?? '');
        $orderNo = trim($_POST['entry_order_no'] ?? '');
        $totalQty = (int) ($_POST['total_quantity'] ?? 0);
        $boxQty = max(0, (int) ($_POST['box_quantity'] ?? 0));
        $photoFile = $_FILES['photo'] ?? [];
        $existingPhoto = null;
        $idCheck = (int) ($_POST['id'] ?? 0);
        if ($idCheck > 0) {
            $oldChk = db()->prepare('SELECT photo_path FROM inbound_records WHERE id = ?');
            $oldChk->execute([$idCheck]);
            $existingPhoto = $oldChk->fetch()['photo_path'] ?? null;
        }
        $validationError = validate_admin_inbound_form(
            'update',
            $entryDate,
            $productName,
            $orderNo,
            $totalQty,
            $photoFile,
            $existingPhoto
        );
        if ($validationError !== null) {
            flash('error', $validationError);
        } else {
            try {
                $id = (int) ($_POST['id'] ?? 0);
                $old = db()->prepare('SELECT photo_path FROM inbound_records WHERE id = ?');
                $old->execute([$id]);
                $oldRow = $old->fetch();
                $stmt = db()->prepare(
                    'UPDATE inbound_records SET entry_date = ?, product_name = ?, entry_order_no = ?, total_quantity = ?, box_quantity = ?
                     WHERE id = ?'
                );
                $stmt->execute([$entryDate, $productName, $orderNo, $totalQty, $boxQty, $id]);
                $chk = db()->prepare('SELECT barcode FROM inbound_records WHERE id = ?');
                $chk->execute([$id]);
                $row = $chk->fetch();
                if (empty($row['barcode'])) {
                    assign_inbound_barcode($id);
                }
                if (inbound_photo_file_present($photoFile)) {
                    $photoPath = save_inbound_photo($photoFile, $id, $oldRow['photo_path'] ?? null);
                    update_inbound_photo_path($id, $photoPath);
                }
                flash('success', 'inbound_updated');
            } catch (PDOException $e) {
                flash('error', 'save_failed');
            } catch (RuntimeException $e) {
                $key = $e->getMessage();
                flash('error', in_array($key, ['upload_failed', 'upload_too_large', 'upload_invalid_type'], true) ? $key : 'upload_failed');
            }
        }
        redirect($redirectUrl);
    }

    redirect($redirectUrl);
}

$totalInbound = count_admin_inbound_list($search, $filterType, $filterDate);
$totalCountRows = count_admin_count_monitor_list($search, $filterType, $filterDate);
$inboundRecords = fetch_admin_inbound_list(
    $search,
    $filterType,
    $filterDate,
    $perPage,
    ($inboundPage - 1) * $perPage
);
$countRows = fetch_admin_count_monitor_list(
    $search,
    $filterType,
    $filterDate,
    $perPage,
    ($countPage - 1) * $perPage
);
$paginationPreserve = ['q' => $search, 'filter' => $filterType, 'filter_date' => $filterDate];
$showPhoto = is_photo_enabled();
$showBarcode = is_barcode_enabled();
$inboundColspan = 8 + ($showBarcode ? 1 : 0) + ($showPhoto ? 1 : 0);
$countColspan = 11 + ($showPhoto ? 1 : 0);

$pageTitle = t('page_history');
$activeNav = 'history';
$pageScripts = is_barcode_enabled()
    ? ['https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js']
    : [];
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title"><?= e(t('page_history')) ?></h1>

<?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>

<div class="card">
    <form method="get" class="toolbar auto-filter-form">
        <div class="form-group">
            <label><?= e(t('search_inbound')) ?></label>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('search_placeholder')) ?>">
        </div>
        <div class="form-group">
            <label><?= e(t('date_filter')) ?></label>
            <select name="filter" id="filter_type">
                <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>><?= e(t('all')) ?></option>
                <option value="today" <?= $filterType === 'today' ? 'selected' : '' ?>><?= e(t('today')) ?></option>
                <option value="7days" <?= $filterType === '7days' ? 'selected' : '' ?>><?= e(t('last_7_days')) ?></option>
                <option value="date" <?= $filterType === 'date' ? 'selected' : '' ?>><?= e(t('specific_date')) ?></option>
            </select>
        </div>
        <div class="form-group filter-date-field">
            <label><?= e(t('specific_date')) ?></label>
            <input type="date" name="filter_date" value="<?= e($filterDate) ?>">
        </div>
        <a href="<?= e(app_url('admin/')) ?>" class="btn btn-outline"><?= e(t('back_to_manage')) ?></a>
    </form>
</div>

<div class="card collapsible-section" id="inbound-records" data-collapsible-section data-storage-key="pi-history-inbound">
    <div class="section-head collapsible-section-head">
        <button type="button" class="collapsible-toggle" aria-expanded="true" aria-controls="inbound-records-panel"
            data-expand-label="<?= e(t('section_expand')) ?>" data-collapse-label="<?= e(t('section_collapse')) ?>">
            <h2><?= e(t('all_inbound_records')) ?> <span class="record-total">(<?= (int) $totalInbound ?>)</span></h2>
            <span class="collapsible-toggle-hint"><?= e(t('section_collapse')) ?></span>
            <span class="collapsible-chevron" aria-hidden="true"></span>
        </button>
    </div>
    <div class="collapsible-panel" id="inbound-records-panel">
    <?= render_inbound_legend() ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th><?= e(t('status')) ?></th>
                    <th><?= e(t('entry_date')) ?></th>
                    <th><?= e(t('product_name')) ?></th>
                    <th><?= e(t('entry_order_no')) ?></th>
                    <?php if ($showBarcode): ?><th><?= e(t('barcode')) ?></th><?php endif; ?>
                    <th><?= e(t('total_quantity')) ?></th>
                    <th><?= e(t('box_quantity')) ?></th>
                    <?php if ($showPhoto): ?><th><?= e(t('photo')) ?></th><?php endif; ?>
                    <th><?= e(t('count_info')) ?></th>
                    <th><?= e(t('actions')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($inboundRecords)): ?>
                <tr><td colspan="<?= (int) $inboundColspan ?>" class="empty-state"><?= e(t('no_records')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($inboundRecords as $row): ?>
                <tr<?= is_inbound_record_complete($row) ? '' : ' class="is-incomplete"' ?>>
                    <td class="status-cell"><?= render_inbound_status_html($row) ?></td>
                    <td><?= e($row['entry_date']) ?></td>
                    <td><?= e($row['product_name']) ?></td>
                    <td><?= e($row['entry_order_no']) ?></td>
                    <?php if ($showBarcode): ?>
                    <td class="barcode-cell">
                        <?= render_barcode_inline(
                            (string) ($row['barcode'] ?? ''),
                            (string) $row['product_name'],
                            (string) $row['entry_order_no']
                        ) ?>
                    </td>
                    <?php endif; ?>
                    <td><?= (int) $row['total_quantity'] ?></td>
                    <td><?= (int) ($row['box_quantity'] ?? 0) ?></td>
                    <?php if ($showPhoto): ?>
                    <td><?= render_photo_thumb($row['photo_path'] ?? null, $row['product_name']) ?></td>
                    <?php endif; ?>
                    <td class="count-info-cell"><?= render_admin_inbound_count_info($row) ?></td>
                    <td class="actions">
                        <button type="button" class="btn btn-sm btn-outline"
                            data-edit-inbound
                            data-id="<?= (int) $row['id'] ?>"
                            data-entry-date="<?= e($row['entry_date']) ?>"
                            data-product-name="<?= e($row['product_name']) ?>"
                            data-entry-order-no="<?= e($row['entry_order_no']) ?>"
                            data-total-quantity="<?= (int) $row['total_quantity'] ?>"
                            data-box-quantity="<?= (int) ($row['box_quantity'] ?? 0) ?>"
                            data-photo-path="<?= e($row['photo_path'] ?? '') ?>"><?= e(t('edit')) ?></button>
                        <?= render_post_delete_button(
                            (int) $row['id'],
                            'confirm_delete_inbound',
                            'delete',
                            $historyReturnHidden
                        ) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_list_pagination($totalInbound, $inboundPage, $perPage, 'page_inbound', array_merge($paginationPreserve, ['page_count' => $countPage > 1 ? $countPage : null])) ?>
    </div>
</div>

<div class="card collapsible-section" id="count-records" data-collapsible-section data-storage-key="pi-history-count">
    <div class="section-head collapsible-section-head">
        <button type="button" class="collapsible-toggle" aria-expanded="true" aria-controls="count-records-panel"
            data-expand-label="<?= e(t('section_expand')) ?>" data-collapse-label="<?= e(t('section_collapse')) ?>">
            <h2><?= e(t('all_count_records')) ?> <span class="record-total">(<?= (int) $totalCountRows ?>)</span></h2>
            <span class="collapsible-toggle-hint"><?= e(t('section_collapse')) ?></span>
            <span class="collapsible-chevron" aria-hidden="true"></span>
        </button>
    </div>
    <div class="collapsible-panel" id="count-records-panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th><?= e(t('entry_order_no')) ?></th>
                    <th><?= e(t('product_name')) ?></th>
                    <?php if ($showPhoto): ?><th><?= e(t('photo')) ?></th><?php endif; ?>
                    <th><?= e(t('inbound_qty')) ?></th>
                    <th><?= e(t('count_person')) ?></th>
                    <th><?= e(t('count_date')) ?></th>
                    <th><?= e(t('time_range')) ?></th>
                    <th><?= e(t('counted_qty')) ?></th>
                    <th><?= e(t('is_match')) ?></th>
                    <th><?= e(t('remarks')) ?></th>
                    <th><?= e(t('system_user')) ?></th>
                    <th><?= e(t('actions')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($countRows)): ?>
                <tr><td colspan="<?= (int) $countColspan ?>" class="empty-state"><?= e(t('no_count_records')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($countRows as $row):
                    $inProgress = is_count_in_progress($row);
                    $countId = (int) ($row['count_id'] ?? 0);
                ?>
                <tr>
                    <td><?= e($row['entry_order_no']) ?></td>
                    <td><?= e($row['product_name']) ?></td>
                    <?php if ($showPhoto): ?>
                    <td><?= render_photo_thumb($row['photo_path'] ?? null, $row['product_name']) ?></td>
                    <?php endif; ?>
                    <td><?= (int) $row['total_quantity'] ?></td>
                    <td><?= e($row['counter_name']) ?></td>
                    <td><?= e($row['count_date']) ?></td>
                    <td>
                        <?= e(format_count_time_ranges_display($row)) ?>
                    </td>
                    <td><?= (int) $row['total_counted'] ?></td>
                    <td class="status-cell"><?= render_count_match_html((int) $row['total_quantity'], (int) $row['total_counted']) ?></td>
                    <td><?= e($row['remarks'] ?? '') ?></td>
                    <td><?= e($row['username']) ?></td>
                    <td class="actions">
                        <?php if ($inProgress): ?>
                        <?= render_post_delete_button(
                            $countId,
                            'confirm_cancel_count',
                            'cancel_count',
                            $historyReturnHidden,
                            'delete_count'
                        ) ?>
                        <?php else: ?>
                        <button type="button" class="btn btn-sm btn-outline" data-edit-admin-count
                            data-id="<?= $countId ?>"
                            data-order="<?= e($row['entry_order_no']) ?>"
                            data-product="<?= e($row['product_name']) ?>"
                            data-count-date="<?= e($row['count_date']) ?>"
                            data-start="<?= e(substr($row['start_time'], 0, 5)) ?>"
                            data-finish="<?= e(substr($row['finish_time'], 0, 5)) ?>"
                            data-total="<?= (int) $row['total_counted'] ?>"
                            data-counter="<?= e($row['counter_name']) ?>"
                            data-remarks="<?= e($row['remarks'] ?? '') ?>"><?= e(t('edit')) ?></button>
                        <?= render_post_delete_button(
                            $countId,
                            'confirm_delete_count',
                            'delete',
                            $historyReturnHidden,
                            'delete_count'
                        ) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_list_pagination($totalCountRows, $countPage, $perPage, 'page_count', array_merge($paginationPreserve, ['page_inbound' => $inboundPage > 1 ? $inboundPage : null])) ?>
    </div>
</div>

<?php
require dirname(__DIR__) . '/includes/partials/admin_inbound_modal.php';
require dirname(__DIR__) . '/includes/partials/admin_count_modal.php';
require dirname(__DIR__) . '/includes/footer.php';
