<?php

namespace FormsIA\Modules\Shield;

defined('ABSPATH') || exit;

final class RateLimiter {

    private const MAX_REQUESTS = 10;
    private const WINDOW_SECONDS = 300;
    private const TRANSIENT_PREFIX = 'forms_ia_rate_';

    public function allow_request(): bool {
        $key = self::TRANSIENT_PREFIX . md5($this->client_ip());
        $attempts = (int) get_transient($key);

        if ($attempts >= self::MAX_REQUESTS) {
            return false;
        }

        set_transient($key, $attempts + 1, self::WINDOW_SECONDS);
        return true;
    }

    private function client_ip(): string {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $forwarded = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($forwarded[0]);
        }

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }
}