<?php

namespace FormsIA\Modules\Settings;

use FormsIA\Core\Security\Encryption;

defined('ABSPATH') || exit;

final class Settings {

    private $encryption;

    public function __construct(?Encryption $encryption = null) {
        $this->encryption = $encryption ?: new Encryption();
    }

    public function turnstile_site_key(): string {
        if (defined('FORMS_IA_TURNSTILE_SITE_KEY') && FORMS_IA_TURNSTILE_SITE_KEY !== '') {
            return trim((string) FORMS_IA_TURNSTILE_SITE_KEY);
        }

        return trim((string) get_option('forms_ia_turnstile_site_key', ''));
    }

    public function turnstile_secret_key(): string {
        return $this->secret('FORMS_IA_TURNSTILE_SECRET', 'forms_ia_turnstile_secret_key');
    }

    public function openai_api_key(): string {
        return $this->secret('FORMS_IA_OPENAI_KEY', 'forms_ia_openai_api_key');
    }

    public function openai_model(): string {
        $model = trim((string) get_option('forms_ia_openai_model', 'gpt-4o-mini'));
        return in_array($model, ['gpt-4o-mini', 'gpt-4o'], true) ? $model : 'gpt-4o-mini';
    }

    public function spam_threshold(): int {
        return (int) get_option('forms_ia_spam_threshold', 30);
    }

    public function custom_system_prompt(): string {
        return trim((string) get_option('forms_ia_custom_system_prompt', ''));
    }

    public function ai_daily_limit(): int {
        $limit = defined('FORMS_IA_AI_DAILY_LIMIT')
            ? (int) FORMS_IA_AI_DAILY_LIMIT
            : (int) get_option('forms_ia_ai_daily_limit', 200);

        return $limit > 0 ? $limit : 200;
    }

    public function resend_api_key(): string {
        return $this->secret('FORMS_IA_RESEND_KEY', 'forms_ia_resend_api_key');
    }

    public function resend_from_email(): string {
        $email = sanitize_email((string) get_option('forms_ia_resend_from_email', 'onboarding@resend.dev'));
        return $email !== '' ? $email : 'onboarding@resend.dev';
    }

    public function configured_resend_from_email(): string {
        return sanitize_email((string) get_option('forms_ia_resend_from_email', ''));
    }

    public function resend_from_name(): string {
        $default = get_bloginfo('name') . ' Intelligence';
        return trim((string) get_option('forms_ia_resend_from_name', $default));
    }

    public function notification_emails(): array {
        return $this->email_list('forms_ia_notification_emails');
    }

    public function alert_emails(): array {
        return $this->email_list('forms_ia_alert_emails');
    }

    public function webhook_url(): string {
        return trim((string) get_option('forms_ia_webhook_url', ''));
    }

    public function email_logo_url(): string {
        return trim((string) get_option('forms_ia_email_logo_url', ''));
    }

    public function email_subject(): string {
        return trim((string) get_option('forms_ia_email_subject', ''));
    }

    public function custom_email_template(): string {
        return (string) get_option('forms_ia_custom_email_template', '');
    }

    public function test_mode_send_all(): bool {
        return (string) get_option('forms_ia_test_mode_send_all', '0') === '1';
    }

    private function secret(string $constant, string $option): string {
        if (defined($constant) && constant($constant) !== '') {
            return trim((string) constant($constant));
        }

        return trim($this->encryption->decrypt((string) get_option($option, '')));
    }

    private function email_list(string $option): array {
        $raw = (string) get_option($option, '');
        $emails = array_values(array_filter(array_map('trim', explode(',', $raw)), 'is_email'));

        if (!empty($emails)) {
            return $emails;
        }

        $admin_email = sanitize_email((string) get_option('admin_email', ''));
        return $admin_email !== '' ? [$admin_email] : [];
    }
}