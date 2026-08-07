<?php
/** @var array<int, array<string, mixed>> $myCounts */
/** @var string $returnPage '' 或 'history' */
$returnHidden = $returnPage === 'history' ? ['return' => 'history'] : [];
$autoTimer = is_auto_timer_enabled();
$showRemarks = is_remarks_enabled();
?>
<div class="record-cards-grid" role="list">
    <?php if (empty($myCounts)): ?>
        <p class="record-cards-empty empty-state" role="listitem"><?= e(t('no_count_records')) ?></p>
    <?php else: ?>
        <?php foreach ($myCounts as $row):
            $inProgress = is_count_in_progress($row);
            $paused = $autoTimer && $inProgress && is_count_paused($row);
            $active = $autoTimer && $inProgress && is_count_active($row);
            $needsFinish = $inProgress && (!$autoTimer || $active || $paused);
            $keepFinishQty = $paused || (int) ($row['total_counted'] ?? 0) > 0;
            $timeStart = count_record_start_time_value($row);
            $timeFinish = count_record_finish_time_value($row);
        ?>
        <article class="inbound-record-card user-count-card<?= $active ? ' is-counting' : '' ?><?= $paused ? ' is-paused' : '' ?>" role="listitem">
            <header class="inbound-card-head">
                <span class="inbound-card-status">
                    <?php if ($active): ?>
                        <span class="badge-counting"><?= e(t('counting')) ?></span>
                    <?php elseif ($paused): ?>
                        <span class="badge-paused"><?= e(t('count_paused')) ?></span>
                    <?php else: ?>
                        <span class="user-count-time-range"><?= e(format_count_time_ranges_display($row, false)) ?></span>
                    <?php endif; ?>
                </span>
                <time class="inbound-card-date" datetime="<?= e($row['count_date']) ?>"><?= e($row['count_date']) ?></time>
            </header>
            <?php if (is_photo_enabled()): ?>
            <div class="inbound-card-photo">
                <?= render_photo_thumb($row['photo_path'] ?? null, (string) $row['inbound_product']) ?>
            </div>
            <?php endif; ?>
            <h3 class="inbound-card-product" title="<?= e($row['inbound_product']) ?>"><?= e($row['inbound_product']) ?></h3>
            <p class="inbound-card-order"><?= e($row['entry_order_no']) ?></p>
            <dl class="inbound-card-meta">
                <?php if ($active):
                    $elapsedSec = count_elapsed_seconds($row);
                ?>
                <div class="inbound-card-meta-row inbound-card-meta-timer">
                    <dt><?= e(t('timer_elapsed')) ?></dt>
                    <dd>
                        <div class="time-in-progress">
                            <span class="row-timer"
                                data-elapsed-base="<?= (int) $elapsedSec ?>"
                                data-sync-ms="<?= (int) server_now_ms() ?>"
                                data-start-ms="<?= (int) count_started_timestamp_ms($row) ?>"><?= e(format_elapsed_display($elapsedSec)) ?></span>
                            <span class="time-start-at"><?= e(t('started_at')) ?> <?= e(format_count_start_clock($row)) ?></span>
                        </div>
                    </dd>
                </div>
                <?php else: ?>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('time_col')) ?></dt>
                    <dd class="count-time-ranges"><?= e(format_count_time_ranges_display($row, $autoTimer)) ?></dd>
                </div>
                <?php endif; ?>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('box_quantity')) ?></dt>
                    <dd><?= (int) ($row['box_quantity'] ?? 0) ?></dd>
                </div>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('counted_qty')) ?></dt>
                    <dd><?= ($active && $autoTimer) ? '—' : (int) $row['total_counted'] ?></dd>
                </div>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('count_person')) ?></dt>
                    <dd><?= e($row['counter_name']) ?></dd>
                </div>
                <?php if ($showRemarks && trim((string) ($row['remarks'] ?? '')) !== ''): ?>
                <div class="inbound-card-meta-row">
                    <dt><?= e(t('remarks')) ?></dt>
                    <dd><?= e($row['remarks']) ?></dd>
                </div>
                <?php endif; ?>
            </dl>
            <footer class="inbound-card-actions user-count-card-actions actions">
                <?php if ($paused): ?>
                <form method="post" class="inline-form count-resume-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="resume">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <?php foreach ($returnHidden as $name => $value): ?>
                    <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-sm btn-primary"><?= e(t('count_resume')) ?></button>
                </form>
                <?php endif; ?>
                <?php if ($needsFinish): ?>
                <button type="button" class="btn btn-sm <?= ($active && $autoTimer) || !$autoTimer ? 'btn-primary' : 'btn-outline' ?>" data-finish-count
                    data-id="<?= (int) $row['id'] ?>"
                    data-order="<?= e($row['entry_order_no']) ?>"
                    data-product="<?= e($row['inbound_product']) ?>"
                    data-box-quantity="<?= (int) ($row['box_quantity'] ?? 0) ?>"
                    data-total="<?= (int) $row['total_counted'] ?>"
                    data-start="<?= e($timeStart) ?>"
                    data-finish="<?= e($timeFinish) ?>"
                    data-keep-qty="<?= $keepFinishQty ? '1' : '0' ?>"
                    data-remarks="<?= e($row['remarks'] ?? '') ?>"><?= e($autoTimer ? t('timer_end') : t('finish_count')) ?></button>
                <?= render_post_delete_button((int) $row['id'], 'confirm_cancel_count', 'cancel_count', $returnHidden, 'cancel_count') ?>
                <?php else: ?>
                <button type="button" class="btn btn-sm btn-outline" data-edit-count
                    data-id="<?= (int) $row['id'] ?>"
                    data-order="<?= e($row['entry_order_no']) ?>"
                    data-product="<?= e($row['inbound_product']) ?>"
                    data-box-quantity="<?= (int) ($row['box_quantity'] ?? 0) ?>"
                    data-count-date="<?= e($row['count_date']) ?>"
                    data-time-ranges="<?= e(format_count_time_ranges_display($row, false)) ?>"
                    data-start="<?= e($timeStart) ?>"
                    data-finish="<?= e($timeFinish) ?>"
                    data-total="<?= (int) $row['total_counted'] ?>"
                    data-counter="<?= e($row['counter_name']) ?>"
                    data-remarks="<?= e($row['remarks'] ?? '') ?>"><?= e(t('edit')) ?></button>
                <?= render_post_delete_button((int) $row['id'], 'confirm_delete_count', 'delete', $returnHidden) ?>
                <?php endif; ?>
            </footer>
        </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
