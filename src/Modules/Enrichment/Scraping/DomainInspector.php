<?php

namespace FormsIA\Modules\Enrichment\Scraping;

defined('ABSPATH') || exit;

final class DomainInspector {

    private const FREEMAIL_DOMAINS = [
        'gmail.com', 'googlemail.com', 'hotmail.com', 'hotmail.es', 'outlook.com', 'outlook.es',
        'live.com', 'msn.com', 'yahoo.com', 'yahoo.es', 'icloud.com', 'me.com', 'mac.com',
        'aol.com', 'zoho.com', 'protonmail.com', 'proton.me', 'mail.com', 'gmx.com', 'yandex.com',
        'telefonica.net', 'orange.es', 'wanadoo.es', 'movistar.es', 'ono.com', 'vodafone.es',
    ];

    private $host_validator;

    public function __construct(?PublicHostValidator $host_validator = null) {
        $this->host_validator = $host_validator ?: new PublicHostValidator();
    }

    public function extract_from_email(string $email): string {
        $parts = explode('@', strtolower(trim($email)));
        return isset($parts[1]) ? trim($parts[1]) : '';
    }

    public function is_corporate(string $domain): bool {
        if ($domain === '' || strpos($domain, '.') === false) {
            return false;
        }

        if (!$this->host_validator->is_safe($domain)) {
            return false;
        }

        return !in_array($domain, self::FREEMAIL_DOMAINS, true);
    }
}