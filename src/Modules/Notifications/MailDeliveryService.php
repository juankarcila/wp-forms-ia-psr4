<?php

namespace FormsIA\Modules\Notifications;

use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class MailDeliveryService {

    private $settings;
    private $resend;
    private $wp_mail;

    public function __construct(
        ?Settings $settings = null,
        ?ResendClient $resend = null,
        ?WpMailClient $wp_mail = null
    ) {
        $this->settings = $settings ?: new Settings();
        $this->resend = $resend ?: new ResendClient($this->settings);
        $this->wp_mail = $wp_mail ?: new WpMailClient();
    }

    public function send(array $recipients, string $subject, string $html, array $lead): array {
        $reply_to = !empty($lead['contact_email']) && is_email($lead['contact_email'])
            ? (string) $lead['contact_email']
            : '';

        $resend_error = '';

        if ($this->settings->resend_api_key() !== '') {
            $resend_result = $this->resend->send(
                $recipients,
                $subject,
                $html,
                $reply_to
            );

            if (!empty($resend_result['success'])) {
                return [
                    'success' => true,
                    'channel' => 'resend_api',
                    'message' => '',
                ];
            }

            $resend_error = (string) ($resend_result['message'] ?? 'Error desconocido');

            error_log(
                '[Forms IA Notification] Resend falló: '
                . $resend_error
                . '. Ejecutando fallback con wp_mail().'
            );
        }

        $fallback = $this->wp_mail->send(
            $recipients,
            $subject,
            $html,
            $this->settings->resend_from_name(),
            $this->settings->configured_resend_from_email(),
            $reply_to,
            (string) ($lead['contact_name'] ?? '')
        );

        if ($resend_error !== '') {
            $this->send_resend_failure_alert(
                $resend_error,
                $subject,
                $fallback
            );
        }

        return [
            'success' => !empty($fallback['success']),
            'channel' => 'wp_mail_fallback',
            'message' => (string) ($fallback['message'] ?? ''),
        ];
    }

    private function send_resend_failure_alert(
        string $resend_error,
        string $original_subject,
        array $fallback
    ): void {
        $recipients = $this->settings->alert_emails();

        if (empty($recipients)) {
            return;
        }

        $subject = sprintf(
            '[ALERTA FORMS IA] Fallo en despacho Resend — %s',
            get_bloginfo('name')
        );

        $status_text = !empty($fallback['success'])
            ? 'El correo fue despachado exitosamente a través del fallback nativo wp_mail().'
            : 'ATENCIÓN: El fallback wp_mail() también falló ('
                . esc_html((string) ($fallback['message'] ?? ''))
                . ').';

        $html = '<div style="font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif; line-height: 1.5; color: #1e293b; max-width: 580px; margin: 20px auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">'
            . '<div style="background: #090d16; padding: 18px 24px; color: #ffffff;">'
            . '<h2 style="margin: 0; font-size: 16px; color: #ef4444;">Fallo de Envío en Resend API</h2>'
            . '<p style="margin: 4px 0 0 0; font-size: 12px; color: #94a3b8;">Notificación técnica del sistema Forms IA</p>'
            . '</div>'
            . '<div style="padding: 24px;">'
            . '<p><strong>Asunto del Lead:</strong> ' . esc_html($original_subject) . '</p>'
            . '<p><strong>Estado del Fallback:</strong> ' . esc_html($status_text) . '</p>'
            . '<div style="background: #fff1f2; border: 1px solid #fecdd3; border-left: 4px solid #e11d48; padding: 12px 16px; border-radius: 4px; margin-top: 14px;">'
            . '<strong style="color: #9f1239; font-size: 12px;">Error reportado por Resend:</strong>'
            . '<pre style="margin: 6px 0 0 0; font-size: 12px; color: #881337; white-space: pre-wrap;">' . esc_html($resend_error) . '</pre>'
            . '</div>'
            . '<p style="font-size: 12px; color: #64748b; margin-top: 16px;">Revise su API Key y la verificación de dominio remitente en la consola de Resend.</p>'
            . '</div>'
            . '</div>';

        $this->wp_mail->send_system(
            $recipients,
            $subject,
            $html
        );
    }
}