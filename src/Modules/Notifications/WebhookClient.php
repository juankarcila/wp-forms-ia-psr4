<?php

namespace FormsIA\Modules\Notifications;

use FormsIA\Core\Http\CurlClient;
use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class WebhookClient {

    private $settings;
    private $http;

    public function __construct(?Settings $settings = null, ?CurlClient $http = null) {
        $this->settings = $settings ?: new Settings();
        $this->http = $http ?: new CurlClient();
    }

    public function send(array $lead, array $ai_result, string $delivery_channel): void {
        $url = $this->settings->webhook_url();

        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return;
        }

        $response = $this->http->post_json(
            $url,
            [
                'event' => 'forms_ia_lead_enriched',
                'lead' => $lead,
                'ai_result' => $ai_result,
                'delivery_channel' => $delivery_channel,
            ],
            [],
            5.0
        );

        if (empty($response['success'])) {
            error_log(
                '[Forms IA Webhook Error] '
                . (string) ($response['error'] ?? 'Error desconocido')
            );
        }
    }
}