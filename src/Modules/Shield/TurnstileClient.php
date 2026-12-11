<?php

namespace FormsIA\Modules\Shield;

use FormsIA\Core\Http\CurlClient;
use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class TurnstileClient {

    private const ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private $settings;
    private $http;

    public function __construct(?Settings $settings = null, ?CurlClient $http = null) {
        $this->settings = $settings ?: new Settings();
        $this->http = $http ?: new CurlClient();
    }

    public function is_enabled(): bool {
        return $this->settings->turnstile_secret_key() !== '';
    }

    public function verify(string $token): array {
        $secret = $this->settings->turnstile_secret_key();

        if ($secret === '') {
            return ['success' => false, 'error' => 'Secret key ausente'];
        }

        $response = $this->http->post_form(
            self::ENDPOINT,
            [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ],
            [],
            5.0
        );

        if (empty($response['success'])) {
            return [
                'success' => false,
                'error' => $response['error'] ?? 'Error de conexión con Turnstile',
            ];
        }

        $data = json_decode((string) $response['body'], true);

        if (empty($data['success'])) {
            $errors = isset($data['error-codes']) && is_array($data['error-codes'])
                ? implode(', ', $data['error-codes'])
                : 'desconocido';

            return ['success' => false, 'error' => $errors];
        }

        return ['success' => true];
    }
}