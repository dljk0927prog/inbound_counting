<?php

/** @var array $user 当前登录用户 */

if (!csrf_verify()) {
    csrf_fail_redirect('user/');
}

$action = $_POST['action'] ?? '';
$countId = (int) ($_POST['id'] ?? 0);
$inboundId = (int) ($_POST['inbound_id'] ?? 0);
$orderNo = trim($_POST['entry_order_no'] ?? '');
$productName = trim($_POST['product_name'] ?? '');
$barcode = trim($_POST['barcode'] ?? '');
$countDate = $_POST['count_date'] ?? date('Y-m-d');
$totalCounted = (int) ($_POST['total_counted'] ?? 0);
$counterName = trim($_POST['counter_name'] ?? '') ?: $user['username'];
$remarksRaw = trim($_POST['remarks'] ?? '');
$remarks = user_count_remarks_for_write($countId, (int) $user['id'], $remarksRaw);
$startTimeInput = trim($_POST['start_time'] ?? '');
$finishTimeInput = trim($_POST['finish_time'] ?? '');
$autoTimer = is_auto_timer_enabled();

if ($action === 'cancel_count') {
    if ($countId > 0) {
        $stmt = db()->prepare('DELETE FROM count_records WHERE id = ? AND user_id = ? AND finish_time IS NULL');
        $stmt->execute([$countId, $user['id']]);
        flash('success', 'count_cancelled');
    }
    redirect(user_count_redirect_url());
}

if ($action === 'create_manual') {
    if ($autoTimer) {
        flash('error', 'count_save_failed');
        redirect(user_count_redirect_url());
    }
    $inbound = null;
    if ($inboundId > 0) {
        $inbound = resolve_pending_inbound($user['id'], $inboundId, '', '');
    }
    if (!$inbound) {
        flash('error', 'inbound_not_found');
    } elseif ($startTimeInput === '' || $finishTimeInput === '') {
        flash('error', 'count_time_required');
    } elseif (trim((string) ($_POST['total_counted'] ?? '')) === '') {
        flash('error', 'count_fill_required');
    } else {
        try {
            if (count_create_manual_record(
                (int) $inbound['id'],
                (int) $user['id'],
                $counterName,
                $startTimeInput,
                $finishTimeInput,
                $totalCounted,
                $remarks
            )) {
                flash('success', 'count_saved');
            } else {
                flash('error', 'count_time_required');
            }
        } catch (PDOException $e) {
            flash('error', is_pdo_duplicate_key($e) ? 'inbound_already_counted' : 'count_save_failed');
        }
    }
} elseif ($action === 'start') {
    if (!$autoTimer) {
        flash('error', 'count_save_failed');
        redirect(user_count_redirect_url());
    }
    $inbound = null;
    if ($barcode !== '') {
        $inbound = resolve_pending_inbound_by_barcode($user['id'], $barcode);
    }
    if (!$inbound && $inboundId > 0) {
        $inbound = resolve_pending_inbound($user['id'], $inboundId, '', '');
    }
    if (!$inbound) {
        $inbound = resolve_pending_inbound($user['id'], 0, $orderNo, $productName);
    }
    if (!$inbound) {
        flash('error', $barcode !== '' ? 'barcode_not_found' : ($orderNo !== '' || $productName !== '' ? 'inbound_ambiguous' : 'inbound_not_found'));
    } else {
        try {
            ensure_count_time_segments();
            app_init_timezone();
            $countDate = date('Y-m-d');
            $startTime = date('H:i:s');
            $segments = json_encode([['start' => $startTime, 'end' => null]], JSON_UNESCAPED_UNICODE);
            $stmt = db()->prepare(
                'INSERT INTO count_records (inbound_id, user_id, counter_name, count_date, start_time, finish_time, time_segments, total_counted, remarks)
                 VALUES (?, ?, ?, ?, ?, NULL, ?, 0, NULL)'
            );
            $stmt->execute([$inbound['id'], $user['id'], $counterName, $countDate, $startTime, $segments]);
            flash('success', 'count_started');
        } catch (PDOException $e) {
            flash('error', is_pdo_duplicate_key($e) ? 'inbound_already_counted' : 'count_start_failed');
        }
    }
} elseif ($action === 'pause') {
    if (!$autoTimer) {
        flash('error', 'count_save_failed');
    } elseif ($countId <= 0) {
        flash('error', 'count_fill_required');
    } elseif ($totalCounted < 0 || trim((string) ($_POST['total_counted'] ?? '')) === '') {
        flash('error', 'count_pause_qty_required');
    } elseif (count_pause_record($countId, (int) $user['id'], $totalCounted, $remarks)) {
        flash('success', 'count_paused_msg');
    } else {
        flash('error', 'count_save_failed');
    }
} elseif ($action === 'resume') {
    if (!$autoTimer) {
        flash('error', 'count_save_failed');
    } elseif ($countId <= 0) {
        flash('error', 'count_save_failed');
    } else {
        $stmt = db()->prepare('SELECT * FROM count_records WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$countId, $user['id']]);
        $row = $stmt->fetch();
        if (!$row || !is_count_paused($row)) {
            flash('error', 'count_save_failed');
        } else {
            app_init_timezone();
            $segments = count_normalize_segments($row);
            $segments[] = ['start' => date('H:i:s'), 'end' => null];
            count_save_segments($countId, $segments);
            flash('success', 'count_resumed');
        }
    }
} elseif ($action === 'finish') {
    if ($countId <= 0) {
        flash('error', 'count_fill_required');
    } elseif (!$autoTimer) {
        if ($startTimeInput === '' || $finishTimeInput === '') {
            flash('error', 'count_time_required');
        } elseif (trim((string) ($_POST['total_counted'] ?? '')) === '') {
            flash('error', 'count_fill_required');
        } elseif (count_finish_with_manual_times(
            $countId,
            (int) $user['id'],
            $startTimeInput,
            $finishTimeInput,
            $totalCounted,
            $remarks
        )) {
            flash('success', 'count_saved');
        } else {
            flash('error', 'count_save_failed');
        }
    } elseif (count_finish_record($countId, (int) $user['id'], $totalCounted, $remarks)) {
        flash('success', 'count_saved');
    } else {
        flash('error', 'count_save_failed');
    }
} elseif ($action === 'update') {
    $normalizedCountDate = normalize_count_date($countDate);
    if ($countId <= 0 || $normalizedCountDate === null) {
        flash('error', 'count_fill_required');
    } elseif (!$autoTimer) {
        if ($startTimeInput === '' || $finishTimeInput === '') {
            flash('error', 'count_time_required');
        } elseif (count_update_manual_record(
            $countId,
            (int) $user['id'],
            $normalizedCountDate,
            $startTimeInput,
            $finishTimeInput,
            $totalCounted,
            $remarks
        )) {
            flash('success', 'count_updated');
        } else {
            flash('error', 'count_save_failed');
        }
    } else {
        $own = db()->prepare('SELECT id, finish_time FROM count_records WHERE id = ? AND user_id = ? LIMIT 1');
        $own->execute([$countId, $user['id']]);
        $row = $own->fetch();
        if (!$row || is_count_in_progress($row)) {
            flash('error', 'count_save_failed');
        } else {
            $stmt = db()->prepare(
                'UPDATE count_records SET count_date = ?, total_counted = ?'
                . (is_remarks_enabled() ? ', remarks = ?' : '')
                . ' WHERE id = ? AND user_id = ?'
            );
            if (is_remarks_enabled()) {
                $stmt->execute([$normalizedCountDate, $totalCounted, $remarks, $countId, $user['id']]);
            } else {
                $stmt->execute([$normalizedCountDate, $totalCounted, $countId, $user['id']]);
            }
            flash('success', 'count_updated');
        }
    }
}

redirect(user_count_redirect_url());
