<?php
/** @var array<string, string> $historyReturnHidden */
$historyReturnHidden = $historyReturnHidden ?? [];
?>
<div class="modal-backdrop" id="admin-count-modal">
    <div class="modal">
        <h3 id="admin-count-form-title"><?= e(t('edit_count')) ?></h3>
        <form method="post" id="admin-count-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="admin_update_count">
            <input type="hidden" name="id" value="">
            <?php foreach ($historyReturnHidden as $name => $value): ?>
            <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
            <?php endforeach; ?>
            <div class="form-group">
                <label><?= e(t('entry_order_no')) ?></label>
                <input type="text" id="admin_edit_order_no" readonly tabindex="-1">
            </div>
            <div class="form-group">
                <label><?= e(t('product_name')) ?></label>
                <input type="text" id="admin_edit_product_name" readonly tabindex="-1">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="admin_count_date"><?= e(t('count_date')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="date" id="admin_count_date" name="count_date" required>
                </div>
                <div class="form-group">
                    <label for="admin_counter_name"><?= e(t('count_person')) ?></label>
                    <input type="text" id="admin_counter_name" readonly tabindex="-1">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="admin_start_time"><?= e(t('start_time')) ?></label>
                    <input type="time" id="admin_start_time" readonly tabindex="-1">
                </div>
                <div class="form-group">
                    <label for="admin_finish_time"><?= e(t('finish_time')) ?></label>
                    <input type="time" id="admin_finish_time" readonly tabindex="-1">
                </div>
            </div>
            <div class="form-group">
                <label for="admin_total_counted"><?= e(t('total_counted')) ?></label>
                <input type="text" id="admin_total_counted" name="total_counted" class="input-numeric-only"
                    inputmode="numeric" pattern="[0-9]*" autocomplete="off" required>
            </div>
            <div class="form-group">
                <label for="admin_remarks"><?= e(t('remarks')) ?></label>
                <textarea id="admin_remarks" name="remarks"></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close><?= e(t('cancel')) ?></button>
                <button type="submit" class="btn btn-primary"><?= e(t('save')) ?></button>
            </div>
        </form>
    </div>
</div>
