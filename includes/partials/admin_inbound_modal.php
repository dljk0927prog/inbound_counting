<?php
/** @var array<string, string> $historyReturnHidden */
$historyReturnHidden = $historyReturnHidden ?? [];
?>
<div class="modal-backdrop" id="inbound-modal">
    <div class="modal">
        <h3 id="form-title"><?= e(t('new_inbound')) ?></h3>
        <form method="post" id="inbound-form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="id" value="">
            <?php foreach ($historyReturnHidden as $name => $value): ?>
            <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
            <?php endforeach; ?>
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
