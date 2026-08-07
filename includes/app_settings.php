<?php

const APP_SETTING_ENABLE_PHOTO = 'enable_photo';
const APP_SETTING_ENABLE_BARCODE = 'enable_barcode';
const APP_SETTING_ENABLE_AUTO_TIMER = 'enable_auto_timer';
const APP_SETTING_ENABLE_REMARKS = 'enable_remarks';

function ensure_app_settings_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        db()->query('SELECT setting_key FROM app_settings LIMIT 1');
    } catch (PDOException $e) {
        db()->exec(
            'CREATE TABLE IF NOT EXISTS app_settings (
              setting_key VARCHAR(50) NOT NULL PRIMARY KEY,
              setting_value VARCHAR(255) NOT NULL DEFAULT \'\',
              updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
    $defaults = [
        APP_SETTING_ENABLE_PHOTO => '1',
        APP_SETTING_ENABLE_BARCODE => '1',
        APP_SETTING_ENABLE_AUTO_TIMER => '1',
        APP_SETTING_ENABLE_REMARKS => '1',
    ];
    $ins = db()->prepare(
        'INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES (?, ?)'
    );
    foreach ($defaults as $key => $value) {
        $ins->execute([$key, $value]);
    }
    $ready = true;
}

function app_setting(string $key, string $default = ''): string
{
    ensure_app_settings_table();
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = db()->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    $cache[$key] = $row ? (string) $row['setting_value'] : $default;

    return $cache[$key];
}

function app_setting_bool(string $key, bool $default = true): bool
{
    $raw = app_setting($key, $default ? '1' : '0');

    return in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);
}

function is_photo_enabled(): bool
{
    return app_setting_bool(APP_SETTING_ENABLE_PHOTO, true);
}

function is_barcode_enabled(): bool
{
    return app_setting_bool(APP_SETTING_ENABLE_BARCODE, true);
}

function is_auto_timer_enabled(): bool
{
    return app_setting_bool(APP_SETTING_ENABLE_AUTO_TIMER, true);
}

function is_remarks_enabled(): bool
{
    return app_setting_bool(APP_SETTING_ENABLE_REMARKS, true);
}

/** 用户提交备注：关闭功能时不写入/不改已有备注 */
function user_count_remarks_for_write(int $countId, int $userId, string $rawRemarks): ?string
{
    if (!is_remarks_enabled()) {
        if ($countId > 0) {
            $stmt = db()->prepare('SELECT remarks FROM count_records WHERE id = ? AND user_id = ? LIMIT 1');
            $stmt->execute([$countId, $userId]);
            $row = $stmt->fetch();
            if ($row) {
                $existing = trim((string) ($row['remarks'] ?? ''));

                return $existing !== '' ? $existing : null;
            }
        }

        return null;
    }
    $remarks = trim($rawRemarks);

    return $remarks !== '' ? $remarks : null;
}

/** @return array{photo: bool, barcode: bool, autoTimer: bool, remarks: bool} */
function app_feature_flags(): array
{
    return [
        'photo' => is_photo_enabled(),
        'barcode' => is_barcode_enabled(),
        'autoTimer' => is_auto_timer_enabled(),
        'remarks' => is_remarks_enabled(),
    ];
}

function save_app_settings(bool $enablePhoto, bool $enableBarcode, bool $enableAutoTimer, bool $enableRemarks): void
{
    ensure_app_settings_table();
    $stmt = db()->prepare(
        'INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([APP_SETTING_ENABLE_PHOTO, $enablePhoto ? '1' : '0']);
    $stmt->execute([APP_SETTING_ENABLE_BARCODE, $enableBarcode ? '1' : '0']);
    $stmt->execute([APP_SETTING_ENABLE_AUTO_TIMER, $enableAutoTimer ? '1' : '0']);
    $stmt->execute([APP_SETTING_ENABLE_REMARKS, $enableRemarks ? '1' : '0']);
}
