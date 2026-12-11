<?php

namespace FormsIA\Modules\Notifications;

use FormsIA\Core\Http\CurlClient;
use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class ResendClient {

    private const ENDPOINT = 'https://api.resend.com/emails';

    private $settings;
    private $http;

    public function __construct(?Settings $settings = null, ?CurlClient $http = null) {
        $this->settings = $settings ?: new Settings();
        $this->http = $http ?: new CurlClient();
    }

    public function send(array $recipients, string $subject, string $html, string $reply_to = ''): array {
        $api_key = $this->settings->resend_api_key();

        if ($api_key === '') {
            return ['success' => false, 'message' => 'API Key de Resend no configurada.'];
        }

        $recipients = array_values(array_filter($recipients, 'is_email'));

        if (empty($recipients)) {
            return ['success' => false, 'message' => 'No se especificaron destinatarios validos.'];
        }

        $payload = [
            'from' => sprintf(
                '%s <%s>',
                $this->settings->resend_from_name(),
                $this->settings->resend_from_email()
            ),
            'to' => $recipients,
            'subject' => $subject,
            'html' => $html,
        ];

        if ($reply_to !== '' && is_email($reply_to)) {
            $payload['reply_to'] = $reply_to;
        }

        $response = $this->http->post_json(
            self::ENDPOINT,
            $payload,
            [
                'Authorization' => 'Bearer ' . trim($api_key),
            ],
            15.0
        );

        if (empty($response['success'])) {
            $message = (string) ($response['error'] ?? 'Error de conexión');

            error_log('[Forms IA Resend Error] ' . $message);

            return [
                'success' => false,
                'message' => $message,
            ];
        }

        $status_code = (int) ($response['status'] ?? 0);
        $data = json_decode((string) ($response['body'] ?? ''), true);

        if ($status_code >= 200 && $status_code < 300) {
            return [
                'success' => true,
                'id' => $data['id'] ?? '',
                'response' => $data,
            ];
        }

        $error_message = is_array($data) && !empty($data['message'])
            ? (string) $data['message']
            : 'Error HTTP ' . $status_code;

        error_log(
            '[Forms IA Resend API Rejection] Code: '
            . $status_code
            . ' — '
            . $error_message
        );

        return [
            'success' => false,
            'code' => $status_code,
            'message' => $error_message,
        ];
    }
}