<?php

namespace FormsIA\Core\Http;

defined('ABSPATH') || exit;

final class CurlClient {

    public function get(
        string $url,
        array $headers = [],
        float $timeout = 5.0,
        int $max_bytes = 0,
        bool $verify_ssl = true
    ): array {
        return $this->request(
            'GET',
            $url,
            $headers,
            '',
            $timeout,
            $max_bytes,
            $verify_ssl
        );
    }

    public function post_json(
        string $url,
        array $payload,
        array $headers = [],
        float $timeout = 10.0,
        bool $verify_ssl = true
    ): array {
        $headers['Content-Type'] = 'application/json';

        return $this->request(
            'POST',
            $url,
            $headers,
            wp_json_encode($payload),
            $timeout,
            0,
            $verify_ssl
        );
    }

    public function post_form(
        string $url,
        array $payload,
        array $headers = [],
        float $timeout = 10.0,
        bool $verify_ssl = true
    ): array {
        $headers['Content-Type'] = 'application/x-www-form-urlencoded';

        return $this->request(
            'POST',
            $url,
            $headers,
            http_build_query($payload, '', '&', PHP_QUERY_RFC3986),
            $timeout,
            0,
            $verify_ssl
        );
    }

    private function request(
        string $method,
        string $url,
        array $headers,
        string $body,
        float $timeout,
        int $max_bytes,
        bool $verify_ssl
    ): array {
        if (!function_exists('curl_init')) {
            return $this->error('La extensión cURL de PHP no está disponible.');
        }

        $response_body = '';
        $response_headers = [];
        $truncated = false;
        $curl = curl_init($url);

        if ($curl === false) {
            return $this->error('No fue posible inicializar cURL.');
        }

        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => max(1, (int) round($timeout * 1000)),
            CURLOPT_CONNECTTIMEOUT_MS => max(1, (int) round(min($timeout, 3.0) * 1000)),
            CURLOPT_NOSIGNAL => true,
            CURLOPT_SSL_VERIFYPEER => $verify_ssl,
            CURLOPT_SSL_VERIFYHOST => $verify_ssl ? 2 : 0,
            CURLOPT_HTTPHEADER => $this->format_headers($headers),
            CURLOPT_HEADERFUNCTION => static function ($curl_handle, string $line) use (&$response_headers): int {
                $length = strlen($line);
                $line = trim($line);

                if ($line === '' || strpos($line, ':') === false) {
                    return $length;
                }

                [$name, $value] = explode(':', $line, 2);
                $response_headers[strtolower(trim($name))] = trim($value);

                return $length;
            },
            CURLOPT_WRITEFUNCTION => static function ($curl_handle, string $chunk) use (
                &$response_body,
                &$truncated,
                $max_bytes
            ): int {
                $length = strlen($chunk);

                if ($max_bytes <= 0) {
                    $response_body .= $chunk;
                    return $length;
                }

                $remaining = $max_bytes - strlen($response_body);

                if ($remaining <= 0) {
                    $truncated = true;
                    return 0;
                }

                if ($length > $remaining) {
                    $response_body .= substr($chunk, 0, $remaining);
                    $truncated = true;
                    return 0;
                }

                $response_body .= $chunk;
                return $length;
            },
        ];

        if ($body !== '') {
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        curl_setopt_array($curl, $options);
        curl_exec($curl);

        $error_number = curl_errno($curl);
        $error_message = curl_error($curl);
        $status_code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        curl_close($curl);

        $write_limit_reached = $truncated && defined('CURLE_WRITE_ERROR') && $error_number === CURLE_WRITE_ERROR;

        if ($error_number !== 0 && !$write_limit_reached) {
            return $this->error($error_message, $status_code);
        }

        return [
            'success' => true,
            'status' => $status_code,
            'body' => $response_body,
            'headers' => $response_headers,
            'truncated' => $truncated,
            'error' => '',
        ];
    }

    private function format_headers(array $headers): array {
        $formatted = [];

        foreach ($headers as $name => $value) {
            $formatted[] = is_int($name)
                ? (string) $value
                : $name . ': ' . $value;
        }

        return $formatted;
    }

    private function error(string $message, int $status = 0): array {
        return [
            'success' => false,
            'status' => $status,
            'body' => '',
            'headers' => [],
            'truncated' => false,
            'error' => $message,
        ];
    }
}