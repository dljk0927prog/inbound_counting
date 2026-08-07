<?php

function ensure_count_time_segments(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        db()->query('SELECT time_segments FROM count_records LIMIT 1');
    } catch (PDOException $e) {
        try {
            db()->exec(
                'ALTER TABLE count_records ADD COLUMN time_segments JSON DEFAULT NULL AFTER finish_time'
            );
            db()->exec(
                "UPDATE count_records SET time_segments = JSON_ARRAY(JSON_OBJECT('start', TIME_FORMAT(start_time, '%H:%i:%s'), 'end', IF(finish_time IS NULL, NULL, TIME_FORMAT(finish_time, '%H:%i:%s'))))
                 WHERE time_segments IS NULL"
            );
        } catch (PDOException $e2) {
            // 列已存在等
        }
    }
    $ready = true;
}

/** @return array<int, array{start: string, end: ?string}> */
function count_normalize_segments(array $row): array
{
    $raw = $row['time_segments'] ?? null;
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && $decoded !== []) {
            $out = [];
            foreach ($decoded as $seg) {
                if (!is_array($seg) || empty($seg['start'])) {
                    continue;
                }
                $end = $seg['end'] ?? null;
                $out[] = [
                    'start' => substr((string) $seg['start'], 0, 8),
                    'end' => ($end !== null && $end !== '') ? substr((string) $end, 0, 8) : null,
                ];
            }
            if ($out !== []) {
                return $out;
            }
        }
    }
    $start = substr((string) ($row['start_time'] ?? ''), 0, 8);
    if ($start === '') {
        return [];
    }
    $finish = $row['finish_time'] ?? null;

    return [[
        'start' => $start,
        'end' => ($finish !== null && $finish !== '') ? substr((string) $finish, 0, 8) : null,
    ]];
}

function is_count_paused(array $row): bool
{
    if (!is_count_in_progress($row)) {
        return false;
    }
    $segments = count_normalize_segments($row);
    if ($segments === []) {
        return false;
    }
    $last = $segments[count($segments) - 1];

    return !empty($last['end']);
}

function is_count_active(array $row): bool
{
    return is_count_in_progress($row) && !is_count_paused($row);
}

function normalize_count_date(string $raw): ?string
{
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $raw);

    return ($dt !== false && $dt->format('Y-m-d') === $raw) ? $raw : null;
}

function count_segment_datetime(array $row, string $time): int
{
    app_init_timezone();
    $date = (string) ($row['count_date'] ?? date('Y-m-d'));
    $time = substr($time, 0, 8);
    try {
        $dt = new DateTime($date . ' ' . $time, new DateTimeZone(APP_TIMEZONE));

        return (int) $dt->format('U');
    } catch (Exception $e) {
        $ts = strtotime($date . ' ' . $time);

        return $ts !== false ? $ts : time();
    }
}

function format_count_time_ranges_display(array $row, bool $inProgressLabel = true): string
{
    $segments = count_normalize_segments($row);
    if ($segments === []) {
        return t('none_dash');
    }
    $parts = [];
    foreach ($segments as $seg) {
        $start = substr($seg['start'], 0, 5);
        $end = $seg['end'] ?? null;
        if ($end !== null && $end !== '') {
            $parts[] = $start . '~' . substr($end, 0, 5);
        } elseif ($inProgressLabel && is_count_in_progress($row)) {
            $parts[] = $start . '~' . t('counting');
        } else {
            $parts[] = $start . '~' . substr($end ?? $start, 0, 5);
        }
    }

    return implode(', ', $parts);
}

function count_save_segments(int $countId, array $segments): void
{
    ensure_count_time_segments();
    $first = $segments[0]['start'] ?? '00:00:00';
    $json = json_encode($segments, JSON_UNESCAPED_UNICODE);
    $stmt = db()->prepare('UPDATE count_records SET time_segments = ?, start_time = ? WHERE id = ?');
    $stmt->execute([$json, $first, $countId]);
}

function count_close_open_segment(array $segments, string $endTime): array
{
    if ($segments === []) {
        return $segments;
    }
    $last = count($segments) - 1;
    if (empty($segments[$last]['end'])) {
        $segments[$last]['end'] = $endTime;
    }

    return $segments;
}

function count_pause_record(int $countId, int $userId, int $totalCounted, ?string $remarks): bool
{
    $stmt = db()->prepare('SELECT * FROM count_records WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$countId, $userId]);
    $row = $stmt->fetch();
    if (!$row || !is_count_active($row)) {
        return false;
    }
    app_init_timezone();
    $endTime = date('H:i:s');
    $segments = count_normalize_segments($row);
    $segments = count_close_open_segment($segments, $endTime);
    $first = $segments[0]['start'] ?? '00:00:00';
    $json = json_encode($segments, JSON_UNESCAPED_UNICODE);
    $upd = db()->prepare(
        'UPDATE count_records SET time_segments = ?, start_time = ?, total_counted = ?, remarks = ?
         WHERE id = ? AND user_id = ?'
    );
    $upd->execute([
        $json,
        $first,
        max(0, $totalCounted),
        $remarks !== null && $remarks !== '' ? $remarks : null,
        $countId,
        $userId,
    ]);

    return true;
}

function count_finish_record(int $countId, int $userId, int $totalCounted, ?string $remarks): bool
{
    $stmt = db()->prepare('SELECT * FROM count_records WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$countId, $userId]);
    $row = $stmt->fetch();
    if (!$row || !is_count_in_progress($row)) {
        return false;
    }
    app_init_timezone();
    $endTime = date('H:i:s');
    $segments = count_normalize_segments($row);
    $segments = count_close_open_segment($segments, $endTime);
    $json = json_encode($segments, JSON_UNESCAPED_UNICODE);
    $upd = db()->prepare(
        'UPDATE count_records SET finish_time = ?, time_segments = ?, total_counted = ?, remarks = ?
         WHERE id = ? AND user_id = ?'
    );
    $upd->execute([
        $endTime,
        $json,
        max(0, $totalCounted),
        $remarks !== null && $remarks !== '' ? $remarks : null,
        $countId,
        $userId,
    ]);

    return true;
}

function parse_count_time_input(string $raw): ?string
{
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    if (preg_match('/^\d{1,2}:\d{2}$/', $raw)) {
        return $raw . ':00';
    }
    if (preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $raw)) {
        return $raw;
    }

    return null;
}

/** @return array<int, array{start: string, end: string}>|null */
function count_segments_from_manual_range(string $startTime, string $finishTime): ?array
{
    $start = parse_count_time_input($startTime);
    $finish = parse_count_time_input($finishTime);
    if ($start === null || $finish === null) {
        return null;
    }

    return [['start' => $start, 'end' => $finish]];
}

function count_record_start_time_value(array $row): string
{
    $segments = count_normalize_segments($row);

    return substr($segments[0]['start'] ?? '', 0, 5);
}

function count_record_finish_time_value(array $row): string
{
    $segments = count_normalize_segments($row);
    if ($segments === []) {
        return '';
    }
    $last = $segments[count($segments) - 1];
    $end = $last['end'] ?? null;

    return ($end !== null && $end !== '') ? substr((string) $end, 0, 5) : '';
}

function count_create_manual_record(
    int $inboundId,
    int $userId,
    string $counterName,
    string $startTime,
    string $finishTime,
    int $totalCounted,
    ?string $remarks,
    ?string $countDate = null
): bool {
    $segments = count_segments_from_manual_range($startTime, $finishTime);
    if ($segments === null) {
        return false;
    }
    ensure_count_time_segments();
    app_init_timezone();
    $countDate = normalize_count_date($countDate ?? '') ?? date('Y-m-d');
    $first = $segments[0]['start'];
    $finish = $segments[0]['end'];
    $json = json_encode($segments, JSON_UNESCAPED_UNICODE);
    $stmt = db()->prepare(
        'INSERT INTO count_records (inbound_id, user_id, counter_name, count_date, start_time, finish_time, time_segments, total_counted, remarks)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $inboundId,
        $userId,
        $counterName,
        $countDate,
        $first,
        $finish,
        $json,
        max(0, $totalCounted),
        $remarks !== null && $remarks !== '' ? $remarks : null,
    ]);

    return true;
}

function count_finish_with_manual_times(
    int $countId,
    int $userId,
    string $startTime,
    string $finishTime,
    int $totalCounted,
    ?string $remarks
): bool {
    $stmt = db()->prepare('SELECT * FROM count_records WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$countId, $userId]);
    $row = $stmt->fetch();
    if (!$row || !is_count_in_progress($row)) {
        return false;
    }
    $segments = count_segments_from_manual_range($startTime, $finishTime);
    if ($segments === null) {
        return false;
    }
    $first = $segments[0]['start'];
    $finish = $segments[0]['end'];
    $json = json_encode($segments, JSON_UNESCAPED_UNICODE);
    $upd = db()->prepare(
        'UPDATE count_records SET start_time = ?, finish_time = ?, time_segments = ?, total_counted = ?, remarks = ?
         WHERE id = ? AND user_id = ?'
    );
    $upd->execute([
        $first,
        $finish,
        $json,
        max(0, $totalCounted),
        $remarks !== null && $remarks !== '' ? $remarks : null,
        $countId,
        $userId,
    ]);

    return true;
}

function count_update_manual_record(
    int $countId,
    int $userId,
    string $countDate,
    string $startTime,
    string $finishTime,
    int $totalCounted,
    ?string $remarks
): bool {
    $stmt = db()->prepare('SELECT id, finish_time FROM count_records WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$countId, $userId]);
    $row = $stmt->fetch();
    if (!$row || is_count_in_progress($row)) {
        return false;
    }
    $segments = count_segments_from_manual_range($startTime, $finishTime);
    if ($segments === null) {
        return false;
    }
    $first = $segments[0]['start'];
    $finish = $segments[0]['end'];
    $json = json_encode($segments, JSON_UNESCAPED_UNICODE);
    $upd = db()->prepare(
        'UPDATE count_records SET count_date = ?, start_time = ?, finish_time = ?, time_segments = ?, total_counted = ?, remarks = ?
         WHERE id = ? AND user_id = ?'
    );
    $upd->execute([
        $countDate,
        $first,
        $finish,
        $json,
        max(0, $totalCounted),
        $remarks !== null && $remarks !== '' ? $remarks : null,
        $countId,
        $userId,
    ]);

    return true;
}
