<?php

namespace FormsIA\Modules\Settings\Admin;

use FormsIA\Core\Security\Encryption;

defined('ABSPATH') || exit;

final class SettingsRegistry {

    public const GROUP = 'forms_ia_settings_group';

    private $encryption;

    public function __construct(?Encryption $encryption = null) {
        $this->encryption = $encryption ?: new Encryption();
    }

    public function register(): void {
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function register_settings(): void {
        register_setting(self::GROUP, 'forms_ia_turnstile_site_key', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]);

        $this->register_secret('forms_ia_turnstile_secret_key');
        $this->register_secret('forms_ia_openai_api_key');

        register_setting(self::GROUP, 'forms_ia_openai_model', [
            'type' => 'string',
            'sanitize_callback' => static function ($value): string {
                return in_array($value, ['gpt-4o-mini', 'gpt-4o'], true)
                    ? $value
                    : 'gpt-4o-mini';
            },
        ]);

        register_setting(self::GROUP, 'forms_ia_spam_threshold', [
            'type' => 'integer',
            'sanitize_callback' => static function ($value): int {
                $threshold = (int) $value;

                return ($threshold >= 1 && $threshold <= 90)
                    ? $threshold
                    : 30;
            },
        ]);

        register_setting(self::GROUP, 'forms_ia_custom_system_prompt', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
        ]);

        $this->register_secret('forms_ia_resend_api_key');

        register_setting(self::GROUP, 'forms_ia_resend_from_email', [
            'type' => 'string',
            'sanitize_callback' => static function ($value): string {
                $email = sanitize_email($value);

                return $email !== ''
                    ? $email
                    : 'onboarding@resend.dev';
            },
        ]);

        register_setting(self::GROUP, 'forms_ia_resend_from_name', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]);

        register_setting(self::GROUP, 'forms_ia_notification_emails', [
            'type' => 'string',
            'sanitize_callback' => [$this, 'sanitize_email_list'],
        ]);

        register_setting(self::GROUP, 'forms_ia_alert_emails', [
            'type' => 'string',
            'sanitize_callback' => [$this, 'sanitize_email_list'],
        ]);

        register_setting(self::GROUP, 'forms_ia_webhook_url', [
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw',
        ]);

        register_setting(self::GROUP, 'forms_ia_email_logo_url', [
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw',
        ]);

        register_setting(self::GROUP, 'forms_ia_email_subject', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]);

        register_setting(self::GROUP, 'forms_ia_test_mode_send_all', [
            'type' => 'string',
            'sanitize_callback' => static function ($value): string {
                return (string) $value === '1' ? '1' : '0';
            },
            'default' => '0',
        ]);

        register_setting(self::GROUP, 'forms_ia_custom_email_template', [
            'type' => 'string',
            'sanitize_callback' => static function ($value): string {
                return $value !== ''
                    ? wp_unslash((string) $value)
                    : '';
            },
        ]);
    }

    public function sanitize_email_list($value): string {
        $emails = array_map(
            'trim',
            explode(',', (string) $value)
        );

        return implode(
            ', ',
            array_values(array_filter($emails, 'is_email'))
        );
    }

    private function register_secret(string $option): void {
        register_setting(self::GROUP, $option, [
            'type' => 'string',
            'sanitize_callback' => function ($value): string {
                $clean = sanitize_text_field($value);

                return $clean !== ''
                    ? $this->encryption->encrypt($clean)
                    : '';
            },
        ]);
    }
}