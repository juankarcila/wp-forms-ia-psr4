<?php

namespace FormsIA\Modules\Enrichment\Ai;

use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class AiEnricher {

    private $settings;
    private $prompt_builder;
    private $client;
    private $usage_limiter;

    public function __construct(
        ?Settings $settings = null,
        ?PromptBuilder $prompt_builder = null,
        ?OpenAiClient $client = null,
        ?AiUsageLimiter $usage_limiter = null
    ) {
        $this->settings = $settings ?: new Settings();
        $this->prompt_builder = $prompt_builder ?: new PromptBuilder($this->settings);
        $this->client = $client ?: new OpenAiClient();
        $this->usage_limiter = $usage_limiter ?: new AiUsageLimiter($this->settings);
    }

    public function analyze(string $message, string $scraped_context, array $lead_data): array {
        $api_key = $this->settings->openai_api_key();

        if ($api_key === '') {
            return $this->fallback(
                'OpenAI API key no configurada.',
                50,
                'Configuración de API pendiente en WordPress.',
                'No especificado',
                'Consulta recibida sin enriquecimiento automático.'
            );
        }

        if ($this->usage_limiter->is_exceeded()) {
            return $this->fallback(
                'Límite diario de seguridad de IA alcanzado (Circuit Breaker activo).',
                60,
                'Pausa preventiva de IA activa para control de costos.',
                'Pendiente de revisión manual',
                'Lead recibido correctamente. Verificar detalles de forma directa.'
            );
        }

        $prompts = $this->prompt_builder->build($message, $scraped_context, $lead_data);

        $response = $this->client->request(
            $api_key,
            $this->settings->openai_model(),
            $prompts['system_prompt'],
            $prompts['user_payload']
        );

        if (empty($response['success'])) {
            if (($response['type'] ?? '') === 'connection') {
                return $this->fallback(
                    'Error de conexión con OpenAI: ' . ($response['error'] ?? ''),
                    50,
                    'No disponible por timeout de API.',
                    'No disponible',
                    'Revisar solicitud manualmente.'
                );
            }

            return $this->fallback(
                'Respuesta inesperada de OpenAI.',
                50,
                'Error en formato de respuesta.',
                'No disponible',
                'Revisar solicitud manualmente.'
            );
        }

        $result = json_decode((string) $response['content'], true);

        if (!is_array($result)) {
            return $this->fallback(
                'No fue posible decodificar JSON.',
                50,
                'Formato JSON inválido.',
                'No disponible',
                'Revisar solicitud manualmente.'
            );
        }

        $this->usage_limiter->increment();
        $this->apply_spam_threshold($result);

        return $result;
    }

    private function apply_spam_threshold(array &$result): void {
        if (!isset($result['lead_score'])) {
            return;
        }

        $score = (int) $result['lead_score'];
        $threshold = $this->settings->spam_threshold();

        if ($score >= $threshold) {
            return;
        }

        $result['is_spam'] = true;

        if (empty($result['spam_reason'])) {
            $result['spam_reason'] = "Puntuación de relevancia inferior al umbral mínimo ({$score} < {$threshold}).";
        }
    }

    private function fallback(
        string $spam_reason,
        int $lead_score,
        string $company_profile,
        string $industry,
        string $business_opportunity
    ): array {
        return [
            'is_spam' => false,
            'spam_reason' => $spam_reason,
            'lead_score' => $lead_score,
            'company_profile' => $company_profile,
            'industry' => $industry,
            'business_opportunity' => $business_opportunity,
        ];
    }
}