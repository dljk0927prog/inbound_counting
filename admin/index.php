<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
ensure_inbound_barcodes();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_fail_redirect('admin/');
    }
    $action = $_POST['action'] ?? '';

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
        redirect_to('admin/');
    }
    $entryDate = $_POST['entry_date'] ?? '';
    $productName = trim($_POST['product_name'] ?? '');
    $orderNo = trim($_POST['entry_order_no'] ?? '');
    $totalQty = (int) ($_POST['total_quantity'] ?? 0);
    $boxQty = max(0, (int) ($_POST['box_quantity'] ?? 0));

    $photoFile = $_FILES['photo'] ?? [];
    $existingPhoto = null;
    if ($action === 'update') {
        $idCheck = (int) ($_POST['id'] ?? 0);
        if ($idCheck > 0) {
            $oldChk = db()->prepare('SELECT photo_path FROM inbound_records WHERE id = ?');
            $oldChk->execute([$idCheck]);
            $existingPhoto = $oldChk->fetch()['photo_path'] ?? null;
        }
    }
    $validationError = validate_admin_inbound_form(
        $action,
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
            if ($action === 'create') {
                $stmt = db()->prepare(
                    'INSERT INTO inbound_records (entry_date, product_name, entry_order_no, total_quantity, box_quantity, created_by)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$entryDate, $productName, $orderNo, $totalQty, $boxQty, $user['id']]);
                $inboundId = (int) db()->lastInsertId();
                assign_inbound_barcode($inboundId);
                if (inbound_photo_file_present($photoFile)) {
                    $photoPath = save_inbound_photo($photoFile, $inboundId);
                    update_inbound_photo_path($inboundId, $photoPath);
                }
                flash('success', 'inbound_saved');
            } elseif ($action === 'update') {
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
            }
        } catch (PDOException $e) {
            flash('error', 'save_failed');
        } catch (RuntimeException $e) {
            $key = $e->getMessage();
            flash('error', in_array($key, ['upload_failed', 'upload_too_large', 'upload_invalid_type'], true) ? $key : 'upload_failed');
        }
    }
    redirect_to('admin/');
}

$search = trim($_GET['q'] ?? '');
$filterType = $_GET['filter'] ?? 'all';
$filterDate = $_GET['filter_date'] ?? '';
$records = fetch_admin_inbound_list($search, $filterType, $filterDate, RECENT_RECORDS_LIMIT);
$totalInbound = count(fetch_admin_inbound_list($search, $filterType, $filterDate, null));

$pageTitle = t('nav_inbound');
$activeNav = 'inbound';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title"><?= e(t('page_admin_inbound')) ?></h1>

<?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>

<div class="card">
    <?= render_inbound_legend() ?>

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
        <button type="button" class="btn btn-primary" data-modal-open="inbound-modal"><?= e(t('add_inbound')) ?></button>
    </form>

    <div class="section-head">
        <h2><?= e(t('recent_records')) ?></h2>
        <?php if ($totalInbound > RECENT_RECORDS_LIMIT): ?>
        <a href="<?= e(app_url('admin/history.php')) ?>" class="btn btn-sm btn-outline"><?= e(t('view_all_records')) ?></a>
        <?php endif; ?>
    </div>
    <?php require dirname(__DIR__) . '/includes/partials/admin_inbound_cards.php'; ?>
</div>

<div class="modal-backdrop" id="inbound-modal">
    <div class="modal">
        <h3 id="form-title"><?= e(t('new_inbound')) ?></h3>
        <form method="post" id="inbound-form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="id" value="">
            <div class="form-group">
                <label for="entry_date"><?= e(t('entry_date')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                <input type="date" id="entry_date" name="entry_date" required value="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
                <label for="product_name"><?= e(t('product_name')) ?></label>
                <input type="text" id="product_name" name="product_name" maxlength="200">
            </div>
            <div class="form-group">
                <label for="entry_order_no"><?= e(t('entry_order_no')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                <input type="text" id="entry_order_no" name="entry_order_no" required maxlength="100">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="total_quantity"><?= e(t('total_quantity')) ?></label>
                    <input type="number" id="total_quantity" name="total_quantity" min="0" step="1">
                </div>
                <div class="form-group">
                    <label for="box_quantity"><?= e(t('box_quantity')) ?></label>
                    <input type="number" id="box_quantity" name="box_quantity" min="0" step="1" value="1">
                </div>
            </div>
            <?php if (is_photo_enabled()): ?>
            <div class="form-group">
                <span class="label-text"><?= e(t('upload_photo')) ?></span>
                <div class="photo-upload-wrap">
                    <label class="photo-upload-zone" id="inbound-photo-zone">
                        <input type="file" id="inbound_photo" name="photo" class="photo-upload-input"
                            accept="image/jpeg,image/png,image/webp,image/gif">
                        <span class="photo-upload-plus" aria-hidden="true">+</span>
                        <img class="photo-upload-img" id="inbound-photo-img" alt="" hidden>
                    </label>
                </div>
                <p class="field-hint"><?= e(t('upload_photo_hint')) ?></p>
            </div>
            <?php endif; ?>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close><?= e(t('cancel')) ?></button>
                <button type="submit" class="btn btn-primary"><?= e(t('save')) ?></button>
            </div>
        </form>
    </div>
</div>

<?php if (is_barcode_enabled()): ?>
<div class="modal-backdrop" id="barcode-modal">
    <div class="modal modal-barcode">
        <h3><?= e(t('barcode_print')) ?></h3>
        <p class="barcode-meta" id="barcode-meta"></p>
        <div class="barcode-modal-stage" id="barcode-modal-stage">
            <svg id="barcode-svg" class="barcode-modal-svg" role="img" aria-labelledby="barcode-text"></svg>
        </div>
        <p class="barcode-text" id="barcode-text"></p>
        <p class="field-hint barcode-modal-hint"><?= e(t('barcode_modal_hint')) ?></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-close><?= e(t('cancel')) ?></button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$pageScripts = is_barcode_enabled()
    ? ['https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js']
    : [];
require dirname(__DIR__) . '/includes/footer.php';
?>
