<?php

namespace FormsIA\Modules\Enrichment\Scraping;

defined('ABSPATH') || exit;

final class PublicHostValidator {

    public function is_safe(string $domain): bool {
        $clean_host = (string) preg_replace('#^https?://#', '', trim($domain));
        $clean_host = explode('/', $clean_host)[0];
        $clean_host = explode(':', $clean_host)[0];

        if ($clean_host === '') {
            return false;
        }

        $blocked_hosts = [
            'localhost',
            '127.0.0.1',
            '0.0.0.0',
            '::1',
            'kubernetes.default',
            'metadata.google.internal',
        ];

        if (in_array(strtolower($clean_host), $blocked_hosts, true)) {
            return false;
        }

        $resolved_ip = filter_var($clean_host, FILTER_VALIDATE_IP)
            ? $clean_host
            : gethostbyname($clean_host);

        if (!$resolved_ip || ($resolved_ip === $clean_host && !filter_var($resolved_ip, FILTER_VALIDATE_IP))) {
            return false;
        }

        $public_ip = filter_var(
            $resolved_ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($public_ip === false) {
            return false;
        }

        if (
            strpos($resolved_ip, '169.254.') === 0
            || strpos($resolved_ip, '127.') === 0
            || strpos($resolved_ip, '10.') === 0
        ) {
            return false;
        }

        return true;
    }
}