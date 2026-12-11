<?php

namespace FormsIA\Modules\Settings\Admin\Actions;

use FormsIA\Modules\Notifications\NotificationBranding;
use FormsIA\Modules\Notifications\ResendClient;
use FormsIA\Modules\Notifications\Templates\LeadNotification;

defined('ABSPATH') || exit;

final class TestResendAction {

    private $resend;
    private $template;

    public function __construct(
        ?ResendClient $resend = null,
        ?LeadNotification $template = null
    ) {
        $this->resend = $resend ?: new ResendClient();

        $this->template = $template
            ?: new LeadNotification(new NotificationBranding());
    }

    public function register(): void {
        add_action(
            'admin_post_forms_ia_test_resend',
            [$this, 'handle']
        );
    }

    public function handle(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Acceso no autorizado.');
        }

        check_admin_referer(
            'forms_ia_test_resend_nonce'
        );

        $target_email = $this->target_email();

        if ($target_email === '') {
            $this->redirect_error(
                'No se encontró un correo válido para realizar la prueba.'
            );
        }

        $test_lead = [
            'form_name' => 'Test Resend API (Forms IA Shield)',
            'contact_name' => 'Lead de Prueba Resend',
            'contact_email' => $target_email,
            'contact_phone' => '+34 600 000 000',
            'company_domain' => 'example.com',

            'raw_message' =>
                'Mensaje de validación de entrega de correo a través del pipeline de Resend REST API.',

            'lead_score' => 95,

            'raw_payload' => wp_json_encode([
                'Servicio_Interes' => 'Desarrollo Web Bespoke & IA',
                'Presupuesto' => 'Enterprise',
                'Entorno' => 'WordPress Headless / REST',
            ]),
        ];

        $test_ai = [
            'company_profile' =>
                'Agencia especializada en desarrollo tecnológico, ingeniería de software y soluciones de IA.',

            'industry' =>
                'Software & Consultoría Tecnológica',

            'business_opportunity' =>
                'Validación de conexión exitosa entre Forms IA y la infraestructura de envío de Resend.',
        ];

        $html = $this->template->render(
            $test_lead,
            $test_ai
        );

        $result = $this->resend->send(
            [$target_email],
            '[TEST RESEND] Verificación de Envío — Forms IA',
            $html
        );

        if (!empty($result['success'])) {
            $this->redirect_success();
        }

        $this->redirect_error(
            (string) ($result['message'] ?? 'Error desconocido')
        );
    }

    private function target_email(): string {
        $configured = (string) get_option(
            'forms_ia_notification_emails',
            ''
        );

        if ($configured !== '') {
            $emails = array_values(
                array_filter(
                    array_map(
                        'trim',
                        explode(',', $configured)
                    ),
                    'is_email'
                )
            );

            if (!empty($emails)) {
                return (string) $emails[0];
            }
        }

        $current_user = wp_get_current_user();

        $user_email = sanitize_email(
            (string) ($current_user->user_email ?? '')
        );

        if ($user_email !== '') {
            return $user_email;
        }

        return sanitize_email(
            (string) get_option('admin_email', '')
        );
    }

    private function redirect_success(): void {
        $url = add_query_arg(
            'forms_ia_msg',
            'resend_success',
            $this->settings_url()
        );

        wp_safe_redirect($url);
        exit;
    }

    private function redirect_error(string $message): void {
        $url = add_query_arg(
            [
                'forms_ia_msg' => 'resend_error',
                'forms_ia_err' => $message,
            ],
            $this->settings_url()
        );

        wp_safe_redirect($url);
        exit;
    }

    private function settings_url(): string {
        return admin_url(
            'admin.php?page=forms-ia-settings'
        );
    }
}