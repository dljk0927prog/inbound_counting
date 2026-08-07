<?php
/** @var array<int, array<string, mixed>> $records */
?>
<div class="record-cards-grid" role="list">
    <?php if (empty($records)): ?>
        <p class="record-cards-empty empty-state" role="listitem"><?= e(t('no_records')) ?></p>
    <?php else: ?>
        <?php foreach ($records as $row): ?>
        <article class="inbound-record-card<?= is_inbound_record_complete($row) ? '' : ' is-incomplete' ?>" role="listitem">
            <header class="inbound-card-head">
                <span class="inbound-card-status"><?= render_inbound_status_html($row) ?></span>
                <time class="inbound-card-date" datetime="<?= e($row['entry_date']) ?>"><?= e($row['entry_date']) ?></time>
            </header>
            <?php if (is_photo_enabled()): ?>
            <div class="inbound-card-photo">
                <?= render_photo_thumb($row['photo_path'] ?? null, (string) $row['product_name']) ?>
            </div>
            <?php endif; ?>
            <h3 class="inbound-card-product" title="<?= e($row['product_name']) ?>"><?= e($row['product_name']) ?></h3>
            <p class="inbound-card-order"><?= e($row['entry_order_no']) ?></p>
            <dl class="inbound-card-meta">
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('total_quantity')) ?></dt>
                    <dd><?= (int) $row['total_quantity'] ?></dd>
                </div>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('box_quantity')) ?></dt>
                    <dd><?= (int) ($row['box_quantity'] ?? 0) ?></dd>
                </div>
                <div class="inbound-card-meta-row inbound-card-meta-count">
                    <dt><?= e(t('count_info')) ?></dt>
                    <dd><?= render_admin_inbound_count_info($row) ?></dd>
                </div>
            </dl>
            <?php if (is_barcode_enabled()): ?>
            <div class="inbound-card-barcode">
                <?= render_barcode_inline(
                    (string) ($row['barcode'] ?? ''),
                    (string) $row['product_name'],
                    (string) $row['entry_order_no']
                ) ?>
            </div>
            <?php endif; ?>
            <footer class="inbound-card-actions actions">
                <button type="button" class="btn btn-sm btn-outline"
                    data-edit-inbound
                    data-id="<?= (int) $row['id'] ?>"
                    data-entry-date="<?= e($row['entry_date']) ?>"
                    data-product-name="<?= e($row['product_name']) ?>"
                    data-entry-order-no="<?= e($row['entry_order_no']) ?>"
                    data-total-quantity="<?= (int) $row['total_quantity'] ?>"
                    data-box-quantity="<?= (int) ($row['box_quantity'] ?? 0) ?>"
                    data-photo-path="<?= e($row['photo_path'] ?? '') ?>"><?= e(t('edit')) ?></button>
                <?= render_post_delete_button((int) $row['id'], 'confirm_delete_inbound') ?>
            </footer>
        </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
