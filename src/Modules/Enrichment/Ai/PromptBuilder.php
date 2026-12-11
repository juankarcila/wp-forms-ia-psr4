<?php

namespace FormsIA\Modules\Enrichment\Ai;

use FormsIA\Modules\Enrichment\Scraping\DomainInspector;
use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class PromptBuilder {

    private const MAX_MESSAGE_CHARS = 3000;
    private const MAX_CONTEXT_CHARS = 3000;
    private const MAX_CUSTOM_PROMPT_CHARS = 1500;

    private $settings;
    private $domain_inspector;

    public function __construct(?Settings $settings = null, ?DomainInspector $domain_inspector = null) {
        $this->settings = $settings ?: new Settings();
        $this->domain_inspector = $domain_inspector ?: new DomainInspector();
    }

    public function build(string $message, string $scraped_context, array $lead_data): array {
        return [
            'system_prompt' => $this->build_system_prompt(),
            'user_payload' => $this->build_user_payload($message, $scraped_context, $lead_data),
        ];
    }

    private function build_system_prompt(): string {
        $site_name = get_bloginfo('name') ?: 'Empresa Receptora';
        $site_description = get_bloginfo('description');
        $custom_prompt = $this->settings->custom_system_prompt();

        $prompt = "Eres un analista de inteligencia de negocios y cualificación de leads comerciales para la empresa receptora: {$site_name}.";

        if ($site_description !== '') {
            $prompt .= " ({$site_description})";
        }

        $prompt .= "\nTu tarea es evaluar el mensaje recibido a través de su formulario web y generar una radiografía comercial ejecutiva adaptada al negocio de {$site_name}.";

        if ($custom_prompt !== '') {
            $prompt .= "\n\nCONTEXTO DE NEGOCIO Y CATÁLOGO COMERCIAL DEL CLIENTE RECEPTOR:\n" . substr($custom_prompt, 0, self::MAX_CUSTOM_PROMPT_CHARS);
            $prompt .= "\nEvalúa el mensaje del contacto y las oportunidades comerciales teniendo en cuenta esta actividad y catálogo.";
        } else {
            $prompt .= "\n\nAnaliza la necesidad expresada por el contacto de forma abierta y objetiva según lo que solicita en su mensaje o formulario.";
        }

        $prompt .= "\n\nDebes responder ÚNICAMENTE un objeto JSON válido con la siguiente estructura exacta:
{
  \"is_spam\": boolean,
  \"spam_reason\": string (explicar si es spam o vacío si es legítimo),
  \"lead_score\": integer (0 a 100),
  \"company_profile\": string (resumen de 2 a 3 líneas de a qué se dedica la empresa emisora según su web o contexto),
  \"industry\": string (sector o industria de la empresa emisora),
  \"estimated_scale\": string (local, regional, nacional, multinacional o no determinado),
  \"business_opportunity\": string (análisis de la necesidad expresada por el contacto y oportunidad o ángulo comercial de atención)
}

CRITERIOS ESTRICTOS DE EVALUACIÓN:
1. is_spam = true ÚNICAMENTE si:
   - Es un bot automatizado o script malicioso.
   - Es publicidad/prospección agresiva no solicitada (ej. venta masiva de bases de datos, ofertas automáticas de backlinks/SEO externo no solicitadas, spam de criptomonedas, préstamos fraudulentos o fármacos).
   - Es texto incoherente, caracteres aleatorios sin sentido o pruebas vacías sin datos.
2. IMPORTANTE: NO clasificar como spam:
   - Consultas breves o directas de usuarios o empresas reales.
   - Solicitudes de presupuesto, cotización, contacto o servicios.
   - Consultas sobre contratación de personal, empleo, vacantes o reclutamiento.
   Si el mensaje es breve pero legítimo, NO es spam (is_spam = false) y asígnale un score entre 40 y 60 (evaluación inicial).
3. lead_score (0 a 100):
   - 0-29: Spam malicioso confirmado, bots o texto ininteligible.
   - 30-59: Consulta genérica o lead en fase inicial (mensaje conciso o pocos datos).
   - 60-79: Consulta legítima con interés claro o necesidad definida.
   - 80-100: Lead corporativo de alto valor con empresa verificada y requerimiento detallado.";

        return $prompt;
    }

    private function build_user_payload(string $message, string $scraped_context, array $lead_data): string {
        $safe_message = substr($message, 0, self::MAX_MESSAGE_CHARS);
        $safe_context = substr($scraped_context, 0, self::MAX_CONTEXT_CHARS);
        $raw_payload = $this->raw_payload($lead_data['raw_payload'] ?? '');

        $payload = "DATOS DEL FORMULARIO:\n";
        $payload .= '- Nombre: ' . sanitize_text_field($lead_data['contact_name'] ?? 'No especificado') . "\n";
        $payload .= '- Email: ' . sanitize_email($lead_data['contact_email'] ?? 'No especificado') . "\n";

        if (!empty($lead_data['company_name'])) {
            $payload .= '- Empresa declarada: ' . sanitize_text_field($lead_data['company_name']) . "\n";
        }

        if (!empty($lead_data['company_domain'])) {
            $payload .= '- Dominio web: ' . sanitize_text_field($lead_data['company_domain']) . "\n";
        }

        $payload .= '- Teléfono: ' . sanitize_text_field($lead_data['contact_phone'] ?? 'No especificado') . "\n";
        $payload .= '- Mensaje: ' . sanitize_textarea_field($safe_message) . "\n";
        $payload .= $this->extra_fields($raw_payload);

        $email = $lead_data['contact_email'] ?? '';
        $domain = $this->domain_inspector->extract_from_email($email);
        $is_corporate = $this->domain_inspector->is_corporate($domain);

        if ($safe_context !== '') {
            $payload .= "INFORMACIÓN EXTRAÍDA DE LA WEB CORPORATIVA ({$domain}):\n{$safe_context}\n";
        } elseif ($is_corporate && $domain !== '') {
            $payload .= "INFORMACIÓN CORPORATIVA: El lead utiliza un correo con dominio empresarial propio (@{$domain}). No se pudo scrapear la web externa, pero el dominio es corporativo legítimo (NO es freemail público).\n";
        } else {
            $domain_text = $domain !== '' ? " (@{$domain})" : '';
            $payload .= "INFORMACIÓN CORPORATIVA: El remitente utilizó un proveedor de correo general/público{$domain_text}.\n";
        }

        return $payload;
    }

    private function raw_payload($payload): array {
        if (is_array($payload)) {
            return $payload;
        }

        if (!is_string($payload) || $payload === '') {
            return [];
        }

        $decoded = json_decode($payload, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function extra_fields(array $raw_payload): string {
        if (empty($raw_payload)) {
            return "\n";
        }

        $excluded = [
            'action',
            '_wpnonce',
            '_wp_http_referer',
            'cf-turnstile-response',
            'forms_ia_hp_verification',
            'forms_ia_tt_stamp',
            'forms_ia_form_id',
            '_jet_engine_booking_form',
            '_jet_form_is_ajax',
            '_jet_form_nonce',
            'status',
            'values',
        ];

        $fields = [];

        foreach ($raw_payload as $key => $value) {
            if (in_array(strtolower((string) $key), $excluded, true)) {
                continue;
            }

            if (is_array($value)) {
                $value = isset($value['value'])
                    ? (is_array($value['value']) ? implode(', ', $value['value']) : $value['value'])
                    : implode(', ', $value);
            }

            if (trim((string) $value) === '') {
                continue;
            }

            $label = ucwords(str_replace(['_', '-'], ' ', (string) $key));
            $fields[] = '- ' . $label . ': ' . sanitize_text_field($value);
        }

        if (empty($fields)) {
            return "\n";
        }

        return "CAMPOS ESPECÍFICOS:\n" . implode("\n", $fields) . "\n\n";
    }
}