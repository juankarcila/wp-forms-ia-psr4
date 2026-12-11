<?php

namespace FormsIA\Modules\Enrichment\Ai;

use FormsIA\Core\Http\CurlClient;

defined('ABSPATH') || exit;

final class OpenAiClient {

    private const ENDPOINT = 'https://api.openai.com/v1/chat/completions';

    private $http;

    public function __construct(?CurlClient $http = null) {
        $this->http = $http ?: new CurlClient();
    }

    public function request(string $api_key, string $model, string $system_prompt, string $user_payload): array {
        $response = $this->http->post_json(
            self::ENDPOINT,
            [
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $system_prompt],
                    ['role' => 'user', 'content' => $user_payload],
                ],
                'temperature' => 0.2,
                'max_tokens' => 800,
            ],
            [
                'Authorization' => 'Bearer ' . $api_key,
            ],
            8.0
        );

        if (empty($response['success'])) {
            return [
                'success' => false,
                'type' => 'connection',
                'error' => $response['error'] ?? '',
            ];
        }

        $decoded = json_decode((string) $response['body'], true);

        if (!isset($decoded['choices'][0]['message']['content'])) {
            return [
                'success' => false,
                'type' => 'unexpected_response',
                'error' => '',
            ];
        }

        return [
            'success' => true,
            'content' => (string) $decoded['choices'][0]['message']['content'],
        ];
    }
}