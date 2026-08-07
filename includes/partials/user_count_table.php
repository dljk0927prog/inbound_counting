<?php
/** @var array<int, array<string, mixed>> $myCounts */
/** @var string $returnPage '' 或 'history' */
$returnHidden = $returnPage === 'history' ? ['return' => 'history'] : [];
$showPhoto = is_photo_enabled();
$autoTimer = is_auto_timer_enabled();
$showRemarks = is_remarks_enabled();
$userCountColspan = 8 + ($showPhoto ? 1 : 0) + ($showRemarks ? 1 : 0);
?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th><?= e(t('entry_order_no')) ?></th>
                <th><?= e(t('product_name')) ?></th>
                <?php if ($showPhoto): ?><th><?= e(t('photo')) ?></th><?php endif; ?>
                <th><?= e(t('count_date')) ?></th>
                <th><?= e(t('box_quantity')) ?></th>
                <th><?= e(t('time_col')) ?></th>
                <th><?= e(t('counted_qty')) ?></th>
                <th><?= e(t('count_person')) ?></th>
                <?php if ($showRemarks): ?><th><?= e(t('remarks')) ?></th><?php endif; ?>
                <th><?= e(t('actions')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($myCounts)): ?>
            <tr><td colspan="<?= (int) $userCountColspan ?>" class="empty-state"><?= e(t('no_count_records')) ?></td></tr>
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
            <tr class="<?= $active ? 'row-counting' : '' ?><?= $paused ? ' row-paused' : '' ?>">
                <td><?= e($row['entry_order_no']) ?></td>
                <td><?= e($row['inbound_product']) ?></td>
                <?php if ($showPhoto): ?>
                <td class="photo-cell"><?= render_photo_thumb($row['photo_path'] ?? null, (string) $row['inbound_product']) ?></td>
                <?php endif; ?>
                <td><?= e($row['count_date']) ?></td>
                <td><?= (int) ($row['box_quantity'] ?? 0) ?></td>
                <td class="time-cell">
                    <?php if ($active):
                        $elapsedSec = count_elapsed_seconds($row);
                    ?>
                        <div class="time-in-progress">
                            <div class="time-in-progress-main">
                                <span class="time-elapsed-label"><?= e(t('timer_elapsed')) ?></span>
                                <span class="row-timer"
                                    data-elapsed-base="<?= (int) $elapsedSec ?>"
                                    data-sync-ms="<?= (int) server_now_ms() ?>"
                                    data-start-ms="<?= (int) count_started_timestamp_ms($row) ?>"><?= e(format_elapsed_display($elapsedSec)) ?></span>
                            </div>
                            <span class="time-start-at"><?= e(t('started_at')) ?> <?= e(format_count_start_clock($row)) ?></span>
                            <span class="badge-counting"><?= e(t('counting')) ?></span>
                        </div>
                    <?php else: ?>
                        <span class="count-time-ranges"><?= e(format_count_time_ranges_display($row, $autoTimer)) ?></span>
                        <?php if ($paused): ?>
                        <span class="badge-paused"><?= e(t('count_paused')) ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td><?= ($active && $autoTimer) ? '—' : (int) $row['total_counted'] ?></td>
                <td><?= e($row['counter_name']) ?></td>
                <?php if ($showRemarks): ?><td><?= e($row['remarks'] ?? '') ?></td><?php endif; ?>
                <td class="actions">
                    <?php if ($paused): ?>
                    <form method="post" class="inline-form">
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
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
