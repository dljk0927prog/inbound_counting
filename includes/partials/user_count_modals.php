<?php
/** @var string $returnPage '' 或 'history' */
$manualCountTime = !is_auto_timer_enabled();
$showRemarks = is_remarks_enabled();
$returnHidden = $returnPage === 'history' ? ['return' => 'history'] : [];
?>
<div class="modal-backdrop" id="start-count-modal">
    <div class="modal">
        <?php if ($manualCountTime): ?>
        <h3><?= e(t('start_count_title')) ?></h3>
        <p class="field-hint" id="start-count-meta"></p>
        <p class="field-hint"><?= e(t('start_count_hint_manual')) ?></p>
        <form method="post" id="manual-create-count-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_manual">
            <input type="hidden" name="inbound_id" id="manual_inbound_id" value="">
            <input type="hidden" name="counter_name" value="<?= e($user['username'] ?? '') ?>">
            <?php foreach ($returnHidden as $name => $value): ?>
            <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
            <?php endforeach; ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="manual_start_time"><?= e(t('start_time')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="time" id="manual_start_time" name="start_time" required>
                </div>
                <div class="form-group">
                    <label for="manual_finish_time"><?= e(t('finish_time')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="time" id="manual_finish_time" name="finish_time" required>
                </div>
            </div>
            <div class="form-group">
                <label for="manual_total_counted"><?= e(t('total_counted')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                <input type="text" id="manual_total_counted" name="total_counted" class="input-numeric-only"
                    inputmode="numeric" pattern="[0-9]*" autocomplete="off" required>
            </div>
            <?php if ($showRemarks): ?>
            <div class="form-group">
                <label for="manual_remarks"><?= e(t('remarks')) ?></label>
                <textarea id="manual_remarks" name="remarks"></textarea>
            </div>
            <?php endif; ?>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close><?= e(t('cancel')) ?></button>
                <button type="submit" class="btn btn-primary"><?= e(t('save_count')) ?></button>
            </div>
        </form>
        <?php else: ?>
        <h3><?= e(t('start_count_title')) ?></h3>
        <p class="field-hint" id="start-count-meta"></p>
        <p class="field-hint"><?= e(t('start_count_hint')) ?></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-close><?= e(t('cancel')) ?></button>
            <button type="button" class="btn btn-primary" id="btn-start-count-confirm"><?= e(t('start_count_btn')) ?></button>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal-backdrop" id="finish-modal">
    <div class="modal">
        <h3 id="finish-form-title"><?= e(t('finish_count')) ?></h3>
        <p class="field-hint" id="finish-form-meta"></p>
        <?php if (!$manualCountTime): ?>
        <p class="field-hint finish-modal-hint"><?= e(t('count_pause_modal_hint')) ?></p>
        <?php endif; ?>
        <form method="post" id="finish-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="finish">
            <?php if ($returnPage === 'history'): ?>
            <input type="hidden" name="return" value="history">
            <?php endif; ?>
            <input type="hidden" name="id" id="finish_count_id" value="">
            <?php if ($manualCountTime): ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="finish_start_time"><?= e(t('start_time')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="time" id="finish_start_time" name="start_time" required>
                </div>
                <div class="form-group">
                    <label for="finish_finish_time"><?= e(t('finish_time')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="time" id="finish_finish_time" name="finish_time" required>
                </div>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="finish_total_counted"><?= e(t('total_counted')) ?></label>
                <input type="text" id="finish_total_counted" name="total_counted" class="input-numeric-only"
                    inputmode="numeric" pattern="[0-9]*" autocomplete="off" required>
            </div>
            <?php if ($showRemarks): ?>
            <div class="form-group">
                <label for="finish_remarks"><?= e(t('remarks')) ?></label>
                <textarea id="finish_remarks" name="remarks"></textarea>
            </div>
            <?php endif; ?>
            <div class="modal-actions finish-modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close><?= e(t('cancel')) ?></button>
                <?php if (!$manualCountTime): ?>
                <button type="button" class="btn btn-outline" id="btn-pause-count"><?= e(t('count_pause_leave')) ?></button>
                <button type="submit" class="btn btn-primary"><?= e(t('timer_end')) ?></button>
                <?php else: ?>
                <button type="submit" class="btn btn-primary"><?= e(t('save_count')) ?></button>
                <?php endif; ?>
            </div>
        </form>
        <?php if (!$manualCountTime): ?>
        <form method="post" id="pause-count-form" class="hidden-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="pause">
            <input type="hidden" name="id" id="pause_count_id" value="">
            <input type="hidden" name="total_counted" id="pause_total_counted" value="">
            <?php if ($showRemarks): ?>
            <input type="hidden" name="remarks" id="pause_remarks" value="">
            <?php endif; ?>
            <?php if ($returnPage === 'history'): ?>
            <input type="hidden" name="return" value="history">
            <?php endif; ?>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="modal-backdrop" id="count-modal">
    <div class="modal">
        <h3 id="count-form-title"><?= e(t('edit_count')) ?></h3>
        <form method="post" id="count-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <?php if ($returnPage === 'history'): ?>
            <input type="hidden" name="return" value="history">
            <?php endif; ?>
            <input type="hidden" name="id" value="">
            <div class="form-group">
                <label><?= e(t('entry_order_no')) ?></label>
                <input type="text" id="edit_order_no" readonly>
            </div>
            <div class="form-group">
                <label><?= e(t('product_name')) ?></label>
                <input type="text" id="edit_product_name" readonly>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="count_date"><?= e(t('count_date')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="date" id="count_date" name="count_date" required>
                </div>
                <div class="form-group">
                    <label for="counter_name"><?= e(t('counter_name')) ?></label>
                    <input type="text" id="counter_name" readonly tabindex="-1">
                </div>
            </div>
            <div class="form-group">
                <label for="edit_box_quantity"><?= e(t('box_quantity')) ?></label>
                <input type="text" id="edit_box_quantity" readonly tabindex="-1">
            </div>
            <?php if ($manualCountTime): ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_start_time"><?= e(t('start_time')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="time" id="edit_start_time" name="start_time" required>
                </div>
                <div class="form-group">
                    <label for="edit_finish_time"><?= e(t('finish_time')) ?> <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="time" id="edit_finish_time" name="finish_time" required>
                </div>
            </div>
            <?php else: ?>
            <div class="form-group">
                <label for="start_time"><?= e(t('time_col')) ?></label>
                <input type="text" id="start_time" readonly tabindex="-1">
            </div>
            <input type="hidden" id="finish_time" value="">
            <?php endif; ?>
            <div class="form-group">
                <label for="total_counted"><?= e(t('total_counted')) ?></label>
                <input type="text" id="total_counted" name="total_counted" class="input-numeric-only"
                    inputmode="numeric" pattern="[0-9]*" autocomplete="off" required>
            </div>
            <?php if ($showRemarks): ?>
            <div class="form-group">
                <label for="remarks"><?= e(t('remarks')) ?></label>
                <textarea id="remarks" name="remarks"></textarea>
            </div>
            <?php endif; ?>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close><?= e(t('cancel')) ?></button>
                <button type="submit" class="btn btn-primary"><?= e(t('save')) ?></button>
            </div>
        </form>
    </div>
</div>
