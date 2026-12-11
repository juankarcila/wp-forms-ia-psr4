<?php

namespace FormsIA\Modules\Enrichment\Ai;

use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class AiUsageLimiter {

    private const TRANSIENT_PREFIX = 'forms_ia_ai_daily_';

    private $settings;

    public function __construct(?Settings $settings = null) {
        $this->settings = $settings ?: new Settings();
    }

    public function is_exceeded(): bool {
        return (int) get_transient($this->key()) >= $this->settings->ai_daily_limit();
    }

    public function increment(): void {
        $key = $this->key();
        $current_usage = (int) get_transient($key);

        set_transient($key, $current_usage + 1, DAY_IN_SECONDS);
    }

    private function key(): string {
        return self::TRANSIENT_PREFIX . gmdate('Ymd');
    }
}