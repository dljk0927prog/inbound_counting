<?php
/** @var string|int $requestItemIndex */
/** @var string $requestItemPrefix */
$requestItemIndex = $requestItemIndex ?? 0;
$requestItemPrefix = $requestItemPrefix ?? 'items[' . $requestItemIndex . ']';
$isTemplate = (string) $requestItemIndex === '__INDEX__';
?>
<div class="request-item-card" data-request-item<?= $isTemplate ? ' data-request-template' : '' ?>>
    <div class="request-item-head">
        <span class="request-item-label"><?= e(t('request_item_label')) ?> <span class="request-item-num"><?= $isTemplate ? '' : ((int) $requestItemIndex + 1) ?></span></span>
        <button type="button" class="btn btn-sm btn-outline request-item-remove" data-remove-request-item aria-label="<?= e(t('request_remove_item')) ?>"><?= e(t('delete')) ?></button>
    </div>
    <div class="request-item-fields">
        <div class="form-group">
            <label><?= e(t('entry_date')) ?> <span class="field-required" aria-hidden="true">*</span></label>
            <input type="date" name="<?= e($requestItemPrefix) ?>[entry_date]" value="<?= $isTemplate ? '' : e(date('Y-m-d')) ?>" data-request-date>
        </div>
        <div class="form-group">
            <label><?= e(t('entry_order_no')) ?> <span class="field-required" aria-hidden="true">*</span></label>
            <input type="text" name="<?= e($requestItemPrefix) ?>[entry_order_no]" maxlength="100" data-request-order>
        </div>
        <div class="form-group">
            <label><?= e(t('product_name')) ?></label>
            <input type="text" name="<?= e($requestItemPrefix) ?>[product_name]" maxlength="200">
        </div>
        <div class="form-group">
            <label><?= e(t('total_quantity')) ?></label>
            <input type="number" name="<?= e($requestItemPrefix) ?>[total_quantity]" min="0" step="1">
        </div>
    </div>
</div>
