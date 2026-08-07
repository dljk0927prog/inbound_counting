<?php

const SUPPORTED_LOCALES = ['zh-CN', 'en'];

function init_locale(): void
{
    if (isset($_GET['lang']) && in_array($_GET['lang'], SUPPORTED_LOCALES, true)) {
        $_SESSION['locale'] = $_GET['lang'];
        setcookie('locale', $_GET['lang'], [
            'expires' => time() + 86400 * 365,
            'path' => '/inbound_counting/',
            'samesite' => 'Lax',
        ]);
    }

    if (!empty($_SESSION['locale']) && in_array($_SESSION['locale'], SUPPORTED_LOCALES, true)) {
        return;
    }

    if (!empty($_COOKIE['locale']) && in_array($_COOKIE['locale'], SUPPORTED_LOCALES, true)) {
        $_SESSION['locale'] = $_COOKIE['locale'];
        return;
    }

    $_SESSION['locale'] = 'zh-CN';
}

function current_locale(): string
{
    return $_SESSION['locale'] ?? 'zh-CN';
}

function locale_html_lang(): string
{
    return current_locale() === 'en' ? 'en' : 'zh-CN';
}

/** @return array<string, string> */
function load_translations(): array
{
    static $cache = [];
    $locale = current_locale();
    if (!isset($cache[$locale])) {
        $file = __DIR__ . '/../lang/' . $locale . '.php';
        $cache[$locale] = file_exists($file) ? require $file : require __DIR__ . '/../lang/zh-CN.php';
    }
    return $cache[$locale];
}

function t(string $key, array $replace = []): string
{
    $strings = load_translations();
    $text = $strings[$key] ?? $key;
    foreach ($replace as $k => $v) {
        $text = str_replace(':' . $k, (string) $v, $text);
    }
    return $text;
}

function flash(string $key, ?string $messageKey = null, array $replace = []): ?string
{
    if ($messageKey !== null) {
        $_SESSION['flash'][$key] = $replace === []
            ? $messageKey
            : ['k' => $messageKey, 'r' => $replace];
        return null;
    }
    $stored = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    if ($stored === null) {
        return null;
    }
    if (is_array($stored)) {
        return t($stored['k'], $stored['r'] ?? []);
    }

    return t($stored);
}
