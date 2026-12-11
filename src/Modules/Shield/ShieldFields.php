<?php

namespace FormsIA\Modules\Shield;

defined('ABSPATH') || exit;

final class ShieldFields {

    public const HONEYPOT_FIELD = 'forms_ia_hp_verification';
    public const TIMETRAP_FIELD = 'forms_ia_tt_stamp';
    public const MIN_SECONDS = 3;

    public function honeypot_html(): string {
        $field = self::HONEYPOT_FIELD;

        return sprintf(
            '<div style="position: absolute !important; left: -9999px !important; opacity: 0 !important; pointer-events: none !important;" aria-hidden="true">
                <label for="%1$s">No rellenar este campo si eres humano:</label>
                <input type="text" name="%1$s" id="%1$s" tabindex="-1" autocomplete="off" value="">
            </div>',
            esc_attr($field)
        );
    }

    public function timetrap_html(): string {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            esc_attr(self::TIMETRAP_FIELD),
            esc_attr($this->encode_timestamp(time()))
        );
    }

    public function honeypot_triggered(array $post_data): bool {
        return !empty($post_data[self::HONEYPOT_FIELD]);
    }

    public function elapsed_seconds(array $post_data): ?int {
        if (!isset($post_data[self::TIMETRAP_FIELD])) {
            return null;
        }

        $timestamp = $this->decode_timestamp(sanitize_text_field($post_data[self::TIMETRAP_FIELD]));
        return $timestamp > 0 ? time() - $timestamp : null;
    }

    private function encode_timestamp(int $time): string {
        $hash = hash_hmac('sha256', (string) $time, wp_salt('nonce'));
        return base64_encode($time . '|' . substr($hash, 0, 16));
    }

    private function decode_timestamp(string $encoded): int {
        $decoded = base64_decode($encoded, true);

        if ($decoded === false || strpos($decoded, '|') === false) {
            return 0;
        }

        [$time, $hash] = explode('|', $decoded, 2);

        if (!ctype_digit($time)) {
            return 0;
        }

        $expected = substr(hash_hmac('sha256', $time, wp_salt('nonce')), 0, 16);
        return hash_equals($expected, $hash) ? (int) $time : 0;
    }
}