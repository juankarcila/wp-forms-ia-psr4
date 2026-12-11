<?php

namespace FormsIA\Modules\Settings\Admin;

use FormsIA\Core\Security\Encryption;

defined('ABSPATH') || exit;

final class SettingsPage {

    private $encryption;

    public function __construct(?Encryption $encryption = null) {
        $this->encryption = $encryption ?: new Encryption();
    }

    public function render(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Acceso no autorizado.');
        }

        $values = $this->values();

        $message = sanitize_text_field(
            wp_unslash($_GET['forms_ia_msg'] ?? '')
        );

        $error = sanitize_text_field(
            wp_unslash($_GET['forms_ia_err'] ?? '')
        );

        $test_resend_url = wp_nonce_url(
            admin_url(
                'admin-post.php?action=forms_ia_test_resend'
            ),
            'forms_ia_test_resend_nonce'
        );

        require __DIR__ . '/Views/settings.php';
    }

    private function values(): array {
        return [
            'turnstile_site_key' => (string) get_option(
                'forms_ia_turnstile_site_key',
                ''
            ),

            'turnstile_secret_key' => $this->secret(
                'forms_ia_turnstile_secret_key'
            ),

            'openai_api_key' => $this->secret(
                'forms_ia_openai_api_key'
            ),

            'openai_model' => (string) get_option(
                'forms_ia_openai_model',
                'gpt-4o-mini'
            ),

            'spam_threshold' => (int) get_option(
                'forms_ia_spam_threshold',
                30
            ),

            'test_mode_send_all' => (string) get_option(
                'forms_ia_test_mode_send_all',
                '0'
            ),

            'custom_system_prompt' => (string) get_option(
                'forms_ia_custom_system_prompt',
                ''
            ),

            'resend_api_key' => $this->secret(
                'forms_ia_resend_api_key'
            ),

            'resend_from_email' => (string) get_option(
                'forms_ia_resend_from_email',
                'onboarding@resend.dev'
            ),

            'resend_from_name' => (string) get_option(
                'forms_ia_resend_from_name',
                get_bloginfo('name') . ' Intelligence'
            ),

            'notification_emails' => (string) get_option(
                'forms_ia_notification_emails',
                get_option('admin_email', '')
            ),

            'alert_emails' => (string) get_option(
                'forms_ia_alert_emails',
                ''
            ),

            'webhook_url' => (string) get_option(
                'forms_ia_webhook_url',
                ''
            ),

            'email_logo_url' => (string) get_option(
                'forms_ia_email_logo_url',
                ''
            ),

            'email_subject' => (string) get_option(
                'forms_ia_email_subject',
                ''
            ),

            'custom_email_template' => (string) get_option(
                'forms_ia_custom_email_template',
                ''
            ),
        ];
    }

    private function secret(string $option): string {
        return $this->encryption->decrypt(
            (string) get_option(
                $option,
                ''
            )
        );
    }
}