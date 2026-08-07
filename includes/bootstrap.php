<?php

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

session_start();

require_once __DIR__ . '/../config/database.php';

if (!defined('APP_DEBUG') || !APP_DEBUG) {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}
require_once __DIR__ . '/i18n.php';
init_locale();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/count_segments.php';
ensure_count_time_segments();
require_once __DIR__ . '/app_settings.php';
ensure_app_settings_table();
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/inbound_requests.php';
ensure_inbound_requests_table();
ensure_inbound_box_quantity();
ensure_inbound_single_counter();
