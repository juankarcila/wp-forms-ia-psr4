<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__) . '/');
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

$GLOBALS['__forms_ia_test_options'] = [];
$GLOBALS['__forms_ia_test_transients'] = [];

if (!function_exists('wp_salt')) {
    function wp_salt(string $scheme = 'auth'): string
    {
        return 'test-salt-' . $scheme . '-deterministic-key-material';
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field(mixed $str): string
    {
        $clean = strip_tags((string) $str);
        return trim((string) preg_replace('/[\r\n\t ]+/', ' ', $clean));
    }
}

if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field(mixed $str): string
    {
        return trim(strip_tags((string) $str));
    }
}

if (!function_exists('sanitize_email')) {
    function sanitize_email(mixed $email): string
    {
        $filtered = filter_var(trim((string) $email), FILTER_SANITIZE_EMAIL);
        return is_string($filtered) ? $filtered : '';
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr(mixed $text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_url')) {
    function esc_url(mixed $url): string
    {
        return filter_var((string) $url, FILTER_SANITIZE_URL) ?: '';
    }
}

if (!function_exists('get_option')) {
    function get_option(string $option, mixed $default = false): mixed
    {
        return $GLOBALS['__forms_ia_test_options'][$option] ?? $default;
    }
}

if (!function_exists('get_bloginfo')) {
    function get_bloginfo(string $show = ''): string
    {
        return match ($show) {
            'name' => 'Example Engineering Corp',
            'description' => 'B2B Cloud Platform',
            default => '',
        };
    }
}

if (!function_exists('get_transient')) {
    function get_transient(string $transient): mixed
    {
        return $GLOBALS['__forms_ia_test_transients'][$transient] ?? false;
    }
}

if (!function_exists('set_transient')) {
    function set_transient(string $transient, mixed $value, int $expiration = 0): bool
    {
        $GLOBALS['__forms_ia_test_transients'][$transient] = $value;
        return true;
    }
}

if (!function_exists('wp_json_encode')) {
    function wp_json_encode(mixed $data, int $flags = 0, int $depth = 512): string|false
    {
        return json_encode($data, $flags, $depth);
    }
}
