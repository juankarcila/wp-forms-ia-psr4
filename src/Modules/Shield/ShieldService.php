<?php

namespace FormsIA\Modules\Shield;

defined('ABSPATH') || exit;

final class ShieldService {

    private const MAX_PAYLOAD_KB = 64;

    private $fields;
    private $rate_limiter;
    private $turnstile;

    public function __construct(
        ?ShieldFields $fields = null,
        ?RateLimiter $rate_limiter = null,
        ?TurnstileClient $turnstile = null
    ) {
        $this->fields = $fields ?: new ShieldFields();
        $this->rate_limiter = $rate_limiter ?: new RateLimiter();
        $this->turnstile = $turnstile ?: new TurnstileClient();
    }

    public function validate(array $post_data): array {
        if (strlen(serialize($post_data)) > self::MAX_PAYLOAD_KB * 1024) {
            return $this->invalid('Carga de datos excede el límite permitido de seguridad.');
        }

        if (!$this->rate_limiter->allow_request()) {
            return $this->invalid('Límite de solicitudes excedido temporalmente para esta IP. Por favor espere unos minutos.');
        }

        if ($this->fields->honeypot_triggered($post_data)) {
            return $this->invalid('Bot detectado por campo trampa (Honeypot).');
        }

        $elapsed = $this->fields->elapsed_seconds($post_data);

        if ($elapsed !== null && $elapsed < ShieldFields::MIN_SECONDS) {
            return $this->invalid("Envío descartado por velocidad no humana ({$elapsed}s transcurridos).");
        }

        if ($this->turnstile->is_enabled()) {
            $token = (string) ($post_data['cf-turnstile-response'] ?? '');

            if ($token === '') {
                return $this->invalid('Token de Cloudflare Turnstile ausente.');
            }

            $result = $this->turnstile->verify($token);

            if (empty($result['success'])) {
                return $this->invalid('Verificación de Turnstile fallida: ' . ($result['error'] ?? 'Token inválido'));
            }
        }

        return ['valid' => true, 'reason' => ''];
    }

    private function invalid(string $reason): array {
        return ['valid' => false, 'reason' => $reason];
    }
}