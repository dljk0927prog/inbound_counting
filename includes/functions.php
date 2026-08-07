<?php

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** 列表字段分隔符（HTML 实体，避免 PHP 源文件编码导致线上显示乱码） */
function html_list_sep(): string
{
    return '<span class="list-sep" aria-hidden="true">&middot;</span>';
}

/** 入库数量与点货数量之差（入库 − 点货，正数为少货） */
function quantity_difference(int $inboundQty, int $countedQty): int
{
    return $inboundQty - $countedQty;
}

/** 数量不一致时显示差异文案（HTML） */
function render_quantity_difference_html(int $inboundQty, int $countedQty): string
{
    $diff = quantity_difference($inboundQty, $countedQty);
    if ($diff === 0) {
        return '';
    }
    if ($diff > 0) {
        $text = t('qty_short_by', ['n' => $diff]);
        $class = 'qty-diff qty-diff-short';
    } else {
        $text = t('qty_over_by', ['n' => abs($diff)]);
        $class = 'qty-diff qty-diff-over';
    }

    return '<span class="' . $class . '">' . e($text) . '</span>';
}

/** 管理端入库列表状态列（已点货：绿点 + 蓝/橙；未点货：红点） */
function render_inbound_status_html(array $row): string
{
    if (!inbound_has_count($row)) {
        return '<span class="status-dots-inline">'
            . '<span class="status-dot dot-red" title="' . e(t('status_none')) . '"></span> '
            . e(t('status_none'))
            . '</span>';
    }

    $qtyStatus = inbound_quantity_status($row);
    $html = '<span class="status-dots-inline">'
        . '<span class="status-dot dot-green" title="' . e(t('status_counted')) . '"></span>';

    if ($qtyStatus === 'match') {
        $html .= '<span class="status-dot dot-blue" title="' . e(t('status_match')) . '"></span> '
            . e(t('status_match'));
    } elseif ($qtyStatus === 'mismatch') {
        $html .= '<span class="status-dot dot-orange" title="' . e(t('status_mismatch')) . '"></span> '
            . e(t('status_mismatch'));
        $html .= ' ' . render_quantity_difference_html(
            (int) ($row['total_quantity'] ?? 0),
            (int) ($row['counted_total'] ?? 0)
        );
    } else {
        $html .= ' ' . e(t('status_counted'));
    }

    return $html . '</span>';
}

/** 点货记录「是否一致」列（绿点表示已点货 + 蓝/橙表示数量比对） */
function render_count_match_html(int $inboundQty, int $countedQty): string
{
    $html = '<span class="status-dots-inline">'
        . '<span class="status-dot dot-green" title="' . e(t('status_counted')) . '"></span>';

    if ($inboundQty < 1) {
        return $html . ' ' . e(t('status_counted')) . '</span>';
    }

    if ($inboundQty === $countedQty) {
        $html .= '<span class="status-dot dot-blue" title="' . e(t('status_match')) . '"></span> '
            . e(t('status_match'));
    } else {
        $html .= '<span class="status-dot dot-orange" title="' . e(t('status_mismatch')) . '"></span> '
            . e(t('status_mismatch'));
        $html .= ' ' . render_quantity_difference_html($inboundQty, $countedQty);
    }

    return $html . '</span>';
}

/** 管理端入库列表「点货信息」单元格 */
function render_admin_inbound_count_info(array $row): string
{
    if ((int) ($row['count_qty'] ?? 0) <= 0) {
        return e(t('none_dash'));
    }
    $sep = html_list_sep();
    $time = e(format_count_time_ranges_display($row));

    $html = e((string) ($row['counter_name'] ?? '')) . $sep
        . e((string) ($row['count_date'] ?? '')) . $sep
        . $time . $sep
        . e(t('count_qty_short')) . ' ' . (int) ($row['counted_total'] ?? 0);

    if (inbound_quantity_status($row) === 'mismatch') {
        $html .= $sep . render_quantity_difference_html(
            (int) ($row['total_quantity'] ?? 0),
            (int) ($row['counted_total'] ?? 0)
        );
    }

    return $html;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** 站内相对路径跳转，如 admin/、user/history.php */
function redirect_to(string $relativePath = ''): void
{
    redirect(app_url($relativePath));
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

function csrf_fail_redirect(string $fallbackPath = ''): void
{
    flash('error', 'csrf_invalid');
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $base = app_base_path();
    if ($referer !== '' && ($base === '' || str_contains($referer, $base))) {
        redirect($referer);
    }
    redirect_to($fallbackPath);
}

/** POST 删除按钮（替代 GET ?delete=） */
function render_post_delete_button(
    int $id,
    string $confirmKey,
    string $labelKey = 'delete',
    array $extraHidden = [],
    string $action = 'delete'
): string {
    $html = '<form method="post" class="inline-delete-form">'
        . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="id" value="' . (int) $id . '">';
    foreach ($extraHidden as $name => $value) {
        if ($value === '' || $value === null) {
            continue;
        }
        $html .= '<input type="hidden" name="' . e((string) $name) . '" value="' . e((string) $value) . '">';
    }
    $html .= '<button type="submit" class="btn btn-sm btn-danger" data-confirm="'
        . e($confirmKey) . '">' . e(t($labelKey)) . '</button></form>';

    return $html;
}

/** 应用 URL 路径前缀，如 /inbound_counting；根目录部署时为 '' */
function app_base_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    if (defined('APP_BASE_PATH')) {
        $path = rtrim((string) APP_BASE_PATH, '/');

        return $path;
    }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#^(/.+)/(admin|user|api)(/|$)#', $script, $m)) {
        $path = $m[1];
    } elseif (preg_match('#^(.+)/[^/]+\.php$#', $script, $m)) {
        $path = $m[1];
    } else {
        $path = '/inbound_counting';
    }

    return $path;
}

function asset_url(string $relativePath, bool $versioned = true): string
{
    $relativePath = ltrim($relativePath, '/');
    $base = app_base_path();
    $url = ($base === '' ? '' : $base) . '/' . $relativePath;
    if ($versioned) {
        $full = dirname(__DIR__) . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($full)) {
            $url .= '?v=' . filemtime($full);
        }
    }

    return $url;
}

function app_url(string $relativePath = ''): string
{
    $relativePath = ltrim($relativePath, '/');
    $base = app_base_path();
    if ($relativePath === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return ($base === '' ? '' : $base) . '/' . $relativePath;
}

function app_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . app_base_path();
}

function generate_reset_code(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/** @return array{id: int}|null */
function validate_reset_code(string $email, string $code): ?array
{
    $email = trim($email);
    $code = trim($code);
    if ($email === '' || !preg_match('/^\d{6}$/', $code)) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT id, reset_expires FROM users WHERE email = ? AND reset_code = ? LIMIT 1'
    );
    $stmt->execute([$email, $code]);
    $row = $stmt->fetch();
    if (!$row || empty($row['reset_expires'])) {
        return null;
    }
    if (strtotime((string) $row['reset_expires']) < time()) {
        return null;
    }
    return $row;
}

function clear_user_reset_credentials(int $userId): void
{
    $stmt = db()->prepare(
        'UPDATE users SET reset_token = NULL, reset_expires = NULL, reset_code = NULL WHERE id = ?'
    );
    $stmt->execute([$userId]);
}

function app_mail_from_name(): string
{
    $cfg = function_exists('mail_config') ? mail_config() : [];
    $from = trim((string) ($cfg['from_name'] ?? ''));

    return $from !== '' ? $from : t('app_name_full');
}

function try_send_reset_code_email(string $email, string $code): bool
{
    $subject = t('mail_reset_subject');
    $body = "您的验证码是：{$code}\n\n验证码 10 分钟内有效，请勿泄露给他人。\n如非本人操作请忽略此邮件。";
    if (!is_mail_configured()) {
        mail_set_last_error('password_empty');
        return false;
    }
    return send_mail($email, $subject, $body);
}

/** 是否已有任意点货记录 */
function inbound_has_count(array $row): bool
{
    return (int) ($row['count_qty'] ?? 0) > 0;
}

/** 入库数量比对结果：match | mismatch | null（无法比对时） */
function inbound_quantity_status(array $row): ?string
{
    if (!inbound_has_count($row)) {
        return null;
    }
    $inboundQty = (int) ($row['total_quantity'] ?? 0);
    if ($inboundQty < 1) {
        return null;
    }
    if ((int) ($row['mismatch_qty'] ?? 0) > 0) {
        return 'mismatch';
    }

    return 'match';
}

/** 入库记录综合状态: none | counted | match | mismatch */
function inbound_status(array $row): string
{
    if (!inbound_has_count($row)) {
        return 'none';
    }
    $qtyStatus = inbound_quantity_status($row);
    if ($qtyStatus === 'mismatch') {
        return 'mismatch';
    }
    if ($qtyStatus === 'match') {
        return 'match';
    }

    return 'counted';
}

function status_label(string $status): string
{
    return match ($status) {
        'none' => t('status_none'),
        'counted' => t('status_counted'),
        'match' => t('status_match'),
        'mismatch' => t('status_mismatch'),
        default => '',
    };
}

/** @return array<string, string> */
function client_i18n_keys(): array
{
    $keys = [
        'show_password', 'hide_password', 'edit_inbound', 'new_inbound', 'edit_user',
        'edit_count', 'new_count', 'confirm_delete_inbound', 'confirm_delete_count', 'confirm_cancel_count', 'confirm_delete_user',
        'theme_light', 'theme_dark', 'fullscreen_enter', 'fullscreen_exit',
        'ac_no_results', 'entry_order_no', 'product_name', 'box_quantity',
        'start_count_title', 'start_count_hint', 'start_count_hint_manual', 'start_count_btn', 'save_count',
        'count_time_required', 'start_time', 'finish_time',
        'barcode_not_found', 'barcode_already_counted', 'barcode_empty', 'inbound_already_counted',
        'timer_start', 'timer_end', 'timer_elapsed', 'timer_not_started', 'timer_not_finished',
        'timer_running_hint', 'timer_done_hint', 'scan_barcode', 'scan_start_camera', 'scan_stop_camera',
        'scan_manual_ph', 'scan_lookup', 'search_inbound_ph', 'search_query_empty',
        'counting', 'count_started', 'finish_count', 'count_start_failed',
        'count_pause_qty_required', 'count_pause_modal_hint',
        'csrf_invalid', 'scan_library_failed', 'scan_camera_denied',
        'confirm_import_all_requests', 'confirm_ignore_request', 'request_remove_item', 'request_item_label',
        'settings_on', 'settings_off',
    ];
    $out = [];
    foreach ($keys as $key) {
        $out[$key] = t($key);
    }
    return $out;
}

function status_dot_class(string $status): string
{
    return match ($status) {
        'none' => 'dot-red',
        'counted' => 'dot-green',
        'match' => 'dot-blue',
        'mismatch' => 'dot-orange',
        default => '',
    };
}

/** 管理端入库状态图例 */
function render_inbound_legend(): string
{
    $items = [
        ['dot-red', 'legend_not_counted'],
        ['dot-green', 'legend_counted'],
        ['dot-blue', 'legend_match'],
        ['dot-orange', 'legend_mismatch'],
    ];
    $html = '<div class="legend">';
    foreach ($items as [$dotClass, $labelKey]) {
        $html .= '<span><i class="status-dot ' . e($dotClass) . '"></i>' . e(t($labelKey)) . '</span>';
    }
    $html .= '</div>';

    return $html;
}

function inbound_barcode_for_id(int $id): string
{
    return 'PI' . str_pad((string) $id, 8, '0', STR_PAD_LEFT);
}

/** 条码预览图（不依赖本地 JsBarcode，线上列表可直接显示） */
function barcode_preview_image_url(string $code, bool $large = false): string
{
    $code = trim($code);
    if ($code === '') {
        return '';
    }
    $width = $large ? 4 : 2;
    $height = $large ? 80 : 50;

    return 'https://quickchart.io/barcode?type=code128&text=' . rawurlencode($code)
        . '&width=' . $width . '&height=' . $height;
}

/** 列表内条码块：图片保底 + JsBarcode 增强 */
function render_barcode_inline(string $code, string $productName, string $orderNo): string
{
    if (!is_barcode_enabled()) {
        return '';
    }
    $code = trim($code);
    if ($code === '') {
        return e(t('none_dash'));
    }
    $imgUrl = barcode_preview_image_url($code);

    return '<div class="barcode-inline" role="button" tabindex="0"'
        . ' data-barcode="' . e($code) . '"'
        . ' data-product="' . e($productName) . '"'
        . ' data-order="' . e($orderNo) . '"'
        . ' data-barcode-img="' . e($imgUrl) . '"'
        . ' title="' . e(t('barcode_click_enlarge')) . '">'
        . '<img class="barcode-inline-img" src="' . e($imgUrl) . '" alt="' . e($code) . '" width="140" height="48" loading="lazy"'
        . ' data-barcode-img="' . e($imgUrl) . '">'
        . '<svg class="barcode-inline-svg" aria-hidden="true"></svg>'
        . '<span class="barcode-inline-text">' . e($code) . '</span>'
        . '</div>';
}

/** 是否已选择待上传的入库照片 */
function inbound_photo_file_present(array $file): bool
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    return $err !== UPLOAD_ERR_NO_FILE && !empty($file['tmp_name']);
}

/**
 * 校验管理员入库表单（必填：日期、单号）
 *
 * @return string|null 错误文案 i18n 键名
 */
function validate_admin_inbound_form(
    string $action,
    string $entryDate,
    string $productName,
    string $orderNo,
    int $totalQty,
    array $photoFile,
    ?string $existingPhotoPath = null
): ?string {
    if ($entryDate === '' || $orderNo === '') {
        return 'inbound_fill_required';
    }
    if ($totalQty < 0) {
        return 'inbound_fill_required';
    }

    return null;
}

/** 入库记录是否已填齐（照片除外，用于列表/卡片红色提示） */
function is_inbound_record_complete(array $row): bool
{
    $date = $row['entry_date'] ?? '';
    $order = trim((string) ($row['entry_order_no'] ?? ''));
    $product = trim((string) ($row['product_name'] ?? ''));

    return $date !== '' && $date !== null
        && $order !== ''
        && $product !== ''
        && (int) ($row['total_quantity'] ?? 0) >= 1;
}

function assign_inbound_barcode(int $inboundId): string
{
    $barcode = inbound_barcode_for_id($inboundId);
    $stmt = db()->prepare('UPDATE inbound_records SET barcode = ? WHERE id = ?');
    $stmt->execute([$barcode, $inboundId]);
    return $barcode;
}

/** 为缺少条码的入库记录补全条码（兼容未迁移或旧数据） */
function is_count_in_progress(array $row): bool
{
    return !isset($row['finish_time']) || $row['finish_time'] === null || $row['finish_time'] === '';
}

/** 点货当前时段开始时刻（毫秒时间戳） */
function count_started_timestamp_ms(array $row): int
{
    if (!is_count_active($row)) {
        return server_now_ms();
    }
    $segments = count_normalize_segments($row);
    if ($segments !== []) {
        $last = $segments[count($segments) - 1];
        if (empty($last['end'])) {
            return count_segment_datetime($row, $last['start']) * 1000;
        }
    }

    return count_segment_datetime($row, (string) ($row['start_time'] ?? '')) * 1000;
}

function count_elapsed_seconds(array $row): int
{
    $segments = count_normalize_segments($row);
    if ($segments === []) {
        return 0;
    }
    $total = 0;
    $now = time();
    foreach ($segments as $seg) {
        $startTs = count_segment_datetime($row, $seg['start']);
        if (!empty($seg['end'])) {
            $total += max(0, count_segment_datetime($row, $seg['end']) - $startTs);
        } elseif (is_count_active($row)) {
            $total += max(0, $now - $startTs);
        }
    }

    return $total;
}

function format_elapsed_display(int $totalSeconds): string
{
    $totalSeconds = max(0, $totalSeconds);
    $h = intdiv($totalSeconds, 3600);
    $m = intdiv($totalSeconds % 3600, 60);
    $s = $totalSeconds % 60;
    if ($h > 0) {
        return sprintf('%d:%02d:%02d', $h, $m, $s);
    }

    return sprintf('%02d:%02d', $m, $s);
}

function format_count_start_clock(array $row): string
{
    if (is_count_active($row)) {
        $segments = count_normalize_segments($row);
        if ($segments !== []) {
            $last = $segments[count($segments) - 1];
            if (empty($last['end'])) {
                return substr($last['start'], 0, 5);
            }
        }
    }
    $time = substr((string) ($row['start_time'] ?? ''), 0, 5);
    if ($time !== '') {
        return $time;
    }

    return date('H:i');
}

function server_now_ms(): int
{
    return (int) floor(microtime(true) * 1000);
}

function ensure_inbound_barcodes(): void
{
    try {
        db()->exec(
            "UPDATE inbound_records SET barcode = CONCAT('PI', LPAD(id, 8, '0'))
             WHERE barcode IS NULL OR barcode = ''"
        );
    } catch (PDOException $e) {
        // barcode 列不存在时需先执行 migrate_barcode
    }
}

function ensure_inbound_box_quantity(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        db()->query('SELECT box_quantity FROM inbound_records LIMIT 1');
    } catch (PDOException $e) {
        try {
            db()->exec(
                'ALTER TABLE inbound_records ADD COLUMN box_quantity INT UNSIGNED NOT NULL DEFAULT 1 AFTER total_quantity'
            );
        } catch (PDOException $e2) {
            // 列已存在等
        }
    }
    $ready = true;
}

function ensure_inbound_single_counter(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        $idx = db()->query("SHOW INDEX FROM count_records WHERE Key_name = 'uk_inbound'")->fetch();
        if ($idx) {
            $ready = true;

            return;
        }
        db()->exec(
            'DELETE c1 FROM count_records c1
             INNER JOIN count_records c2 ON c1.inbound_id = c2.inbound_id AND c1.id > c2.id'
        );
        try {
            db()->exec('ALTER TABLE count_records ADD UNIQUE KEY uk_inbound (inbound_id)');
        } catch (PDOException $e) {
            // 已存在
        }
        try {
            db()->exec('ALTER TABLE count_records DROP INDEX uk_inbound_user');
        } catch (PDOException $e) {
            // 索引名不同或已删除
        }
    } catch (PDOException $e) {
        // 已迁移或无法 ALTER 时忽略
    }
    $ready = true;
}

function inbound_pending_sql(): string
{
    return 'SELECT i.* FROM inbound_records i
            WHERE NOT EXISTS (SELECT 1 FROM count_records c WHERE c.inbound_id = i.id)';
}

/** @return array<int, array<string, mixed>> */
function fetch_pending_inbound_list(int $limit = 50): array
{
    $sql = inbound_pending_sql() . ' ORDER BY i.entry_date DESC, i.id DESC LIMIT ' . max(1, $limit);
    $stmt = db()->query($sql);

    return $stmt->fetchAll() ?: [];
}

function is_pdo_duplicate_key(PDOException $e): bool
{
    return $e->getCode() === '23000'
        || str_contains($e->getMessage(), 'Duplicate')
        || str_contains($e->getMessage(), '1062');
}

/** @return array<string, mixed>|null */
function resolve_pending_inbound_by_barcode(int $userId, string $barcode): ?array
{
    $barcode = strtoupper(trim($barcode));
    if ($barcode === '') {
        return null;
    }
    $stmt = db()->prepare(
        inbound_pending_sql() . ' AND UPPER(TRIM(i.barcode)) = ? LIMIT 1'
    );
    $stmt->execute([$barcode]);

    return $stmt->fetch() ?: null;
}

/** 解析待点货的入库记录（支持模糊匹配，唯一结果才返回） */
function resolve_pending_inbound(int $userId, int $inboundId, string $orderNo, string $productName): ?array
{
    $base = inbound_pending_sql();

    if ($inboundId > 0) {
        $stmt = db()->prepare($base . ' AND i.id = ? LIMIT 1');
        $stmt->execute([$inboundId]);

        return $stmt->fetch() ?: null;
    }

    if ($orderNo !== '') {
        $stmt = db()->prepare($base . ' AND i.entry_order_no = ? LIMIT 2');
        $stmt->execute([$orderNo]);
        $rows = $stmt->fetchAll();
        if (count($rows) === 1) {
            return $rows[0];
        }
        if (count($rows) === 0) {
            $stmt = db()->prepare($base . ' AND i.entry_order_no LIKE ? LIMIT 2');
            $stmt->execute(['%' . $orderNo . '%']);
            $rows = $stmt->fetchAll();
            if (count($rows) === 1) {
                return $rows[0];
            }
        }

        return null;
    }

    if ($productName !== '') {
        $stmt = db()->prepare($base . ' AND i.product_name = ? LIMIT 2');
        $stmt->execute([$productName]);
        $rows = $stmt->fetchAll();
        if (count($rows) === 1) {
            return $rows[0];
        }
        if (count($rows) === 0) {
            $stmt = db()->prepare($base . ' AND i.product_name LIKE ? LIMIT 2');
            $stmt->execute(['%' . $productName . '%']);
            $rows = $stmt->fetchAll();
            if (count($rows) === 1) {
                return $rows[0];
            }
        }
    }

    return null;
}

const RECENT_RECORDS_LIMIT = 10;
const LIST_PAGE_SIZE = 20;

function list_page_from_request(string $param = 'page'): int
{
    return max(1, (int) ($_GET[$param] ?? 1));
}

/** @return array{0: string, 1: array<int, mixed>} */
function admin_inbound_list_filters(string $search, string $filterType, string $filterDate): array
{
    [, $dateFrom, $dateTo] = build_date_filter($filterType, $filterDate);
    $where = '';
    $params = [];
    if ($search !== '') {
        $where .= ' AND (i.product_name LIKE ? OR i.entry_order_no LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($dateFrom && $dateTo) {
        $where .= ' AND i.entry_date BETWEEN ? AND ?';
        $params[] = $dateFrom;
        $params[] = $dateTo;
    }

    return [$where, $params];
}

/** @return array{0: string, 1: array<int, mixed>} */
function admin_count_monitor_filters(string $search, string $filterType, string $filterDate): array
{
    [, $dateFrom, $dateTo] = build_date_filter($filterType, $filterDate);
    $where = '';
    $params = [];
    if ($search !== '') {
        $where .= ' AND (i.product_name LIKE ? OR i.entry_order_no LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($dateFrom && $dateTo) {
        $where .= ' AND c.count_date BETWEEN ? AND ?';
        $params[] = $dateFrom;
        $params[] = $dateTo;
    }

    return [$where, $params];
}

function count_admin_inbound_list(string $search, string $filterType, string $filterDate): int
{
    [$where, $params] = admin_inbound_list_filters($search, $filterType, $filterDate);
    $sql = 'SELECT COUNT(DISTINCT i.id) FROM inbound_records i WHERE 1=1' . $where;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function count_admin_count_monitor_list(string $search, string $filterType, string $filterDate): int
{
    [$where, $params] = admin_count_monitor_filters($search, $filterType, $filterDate);
    $sql = 'SELECT COUNT(*)
            FROM count_records c
            INNER JOIN inbound_records i ON i.id = c.inbound_id
            INNER JOIN users u ON u.id = c.user_id
            WHERE 1=1' . $where;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function count_user_count_list(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM count_records c WHERE c.user_id = ?');
    $stmt->execute([$userId]);

    return (int) $stmt->fetchColumn();
}

/**
 * @param array<string, scalar|null> $preserveParams
 */
function render_list_pagination(int $total, int $page, int $perPage, string $pageParam, array $preserveParams = []): string
{
    if ($total <= 0) {
        return '';
    }
    $totalPages = max(1, (int) ceil($total / max(1, $perPage)));
    if ($totalPages <= 1) {
        return '';
    }
    $page = min(max(1, $page), $totalPages);

    $query = [];
    foreach (['q', 'filter', 'filter_date', 'page_inbound', 'page_count', 'page'] as $key) {
        if (array_key_exists($key, $preserveParams)) {
            if ($preserveParams[$key] !== null && $preserveParams[$key] !== '') {
                $query[$key] = $preserveParams[$key];
            }
            continue;
        }
        if ($key === $pageParam) {
            continue;
        }
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $query[$key] = $_GET[$key];
        }
    }

    $href = static function (int $p) use ($query, $pageParam): string {
        $query[$pageParam] = $p;

        return '?' . http_build_query($query);
    };

    $html = '<nav class="list-pagination" aria-label="' . e(t('pagination')) . '">';
    $html .= '<span class="list-pagination-info">' . e(t('page_info', [
        'page' => $page,
        'total' => $totalPages,
        'count' => $total,
    ])) . '</span>';
    $html .= '<div class="list-pagination-links">';
    if ($page > 1) {
        $html .= '<a class="btn btn-sm btn-outline" href="' . e($href($page - 1)) . '">' . e(t('page_prev')) . '</a>';
    }
    if ($page < $totalPages) {
        $html .= '<a class="btn btn-sm btn-outline" href="' . e($href($page + 1)) . '">' . e(t('page_next')) . '</a>';
    }
    $html .= '</div></nav>';

    return $html;
}

/** @return array<int, array<string, mixed>> */
function fetch_admin_inbound_list(string $search, string $filterType, string $filterDate, ?int $limit = null, int $offset = 0): array
{
    [$where, $params] = admin_inbound_list_filters($search, $filterType, $filterDate);

    $sql = 'SELECT i.*,
            COUNT(c.id) AS count_qty,
            SUM(CASE WHEN c.total_counted <> i.total_quantity THEN 1 ELSE 0 END) AS mismatch_qty,
            MAX(c.counter_name) AS counter_name,
            MAX(c.count_date) AS count_date,
            MAX(c.start_time) AS start_time,
            MAX(c.finish_time) AS finish_time,
            COALESCE(SUM(c.total_counted), 0) AS counted_total
            FROM inbound_records i
            LEFT JOIN count_records c ON c.inbound_id = i.id
            WHERE 1=1' . $where;

    $sql .= ' GROUP BY i.id ORDER BY i.entry_date DESC, i.id DESC';
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . max(0, $offset);
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** @return array<int, array<string, mixed>> */
function fetch_admin_count_monitor_list(string $search, string $filterType, string $filterDate, ?int $limit = null, int $offset = 0): array
{
    [$where, $params] = admin_count_monitor_filters($search, $filterType, $filterDate);

    $sql = 'SELECT c.id AS count_id, i.entry_order_no, i.product_name, i.total_quantity, i.entry_date,
            c.counter_name, c.count_date, c.start_time, c.finish_time, c.total_counted,
            c.remarks, i.photo_path, u.username
            FROM count_records c
            INNER JOIN inbound_records i ON i.id = c.inbound_id
            INNER JOIN users u ON u.id = c.user_id
            WHERE 1=1' . $where;

    $sql .= ' ORDER BY c.count_date DESC, c.id DESC';
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . max(0, $offset);
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** 管理端用户列表（按用户名、邮箱模糊搜索） @return array<int, array<string, mixed>> */
function fetch_admin_users_list(string $search = ''): array
{
    $sql = 'SELECT id, username, email, role, created_at FROM users';
    $params = [];
    $search = trim($search);
    if ($search !== '') {
        $sql .= ' WHERE username LIKE ? OR email LIKE ?';
        $like = '%' . $search . '%';
        $params = [$like, $like];
    }
    $sql .= ' ORDER BY created_at DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function fetch_user_count_list(int $userId, ?int $limit = null, int $offset = 0): array
{
    $sql = 'SELECT c.*, i.entry_order_no, i.product_name AS inbound_product, i.entry_date, i.barcode, i.photo_path, i.box_quantity
            FROM count_records c
            INNER JOIN inbound_records i ON i.id = c.inbound_id
            WHERE c.user_id = ?
            ORDER BY (c.finish_time IS NULL) DESC, c.count_date DESC, c.id DESC';
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . max(0, $offset);
    }
    $stmt = db()->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function user_count_redirect_url(): string
{
    $return = $_POST['return'] ?? $_GET['return'] ?? '';

    return $return === 'history'
        ? app_url('user/history.php')
        : app_url('user/');
}

/** 管理端全部记录页：保留筛选与分页的跳转 URL */
function admin_history_redirect_url(): string
{
    $query = [];
    $keys = ['q', 'filter', 'filter_date', 'page_inbound', 'page_count'];
    foreach ($keys as $key) {
        $fromGet = $_GET[$key] ?? '';
        $fromPost = $_POST['return_' . $key] ?? '';
        $val = $fromPost !== '' ? $fromPost : $fromGet;
        if ($val !== '') {
            $query[$key] = $val;
        }
    }
    $url = app_url('admin/history.php');
    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }

    return $url;
}

/** @return array<string, string> */
function admin_history_return_hidden(string $search, string $filterType, string $filterDate, int $inboundPage, int $countPage): array
{
    $h = [
        'return_q' => $search,
        'return_filter' => $filterType,
        'return_filter_date' => $filterDate,
        'return_page_inbound' => (string) max(1, $inboundPage),
        'return_page_count' => (string) max(1, $countPage),
    ];

    return $h;
}

function build_date_filter(string $filter, ?string $specificDate): array
{
    $today = date('Y-m-d');
    switch ($filter) {
        case 'today':
            return ['today', $today, $today];
        case '7days':
            return ['7days', date('Y-m-d', strtotime('-6 days')), $today];
        case 'date':
            if ($specificDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $specificDate)) {
                return ['date', $specificDate, $specificDate];
            }
            return ['all', null, null];
        default:
            return ['all', null, null];
    }
}
