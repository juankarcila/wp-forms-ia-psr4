<?php

namespace FormsIA\Modules\Notifications\Templates;

use FormsIA\Modules\Enrichment\Scraping\DomainInspector;
use FormsIA\Modules\Notifications\NotificationBranding;

defined('ABSPATH') || exit;

final class LeadNotification {

    private const EXCLUDED_FIELDS = [
        'action', '_wpnonce', '_wp_http_referer', 'cf-turnstile-response',
        'forms_ia_hp_verification', 'forms_ia_tt_stamp', 'forms_ia_form_id',
        '_jet_engine_booking_form', '_jet_form_is_ajax', '_jet_form_nonce',
        'status', 'values', 'post_id', 'post_url', 'date', 'time',

        'name', 'nombre', 'lastname', 'apellido', 'first_name',
        'last_name', 'firstname', 'apellidos',

        'email', 'correo', 'mail',

        'phone', 'telefono', 'tel', 'whatsapp', 'movil', 'celular',

        'company', 'empresa',

        'message', 'mensaje', 'comment', 'comentario',
        'comments', 'consulta', 'body', 'texto',
    ];

    private const LABELS = [
        'search' => 'Servicio / Búsqueda',
        'positions' => 'Posiciones / Vacantes',
        'service' => 'Servicio Solicitado',
        'services' => 'Servicios Requeridos',
        'city' => 'Ciudad',
        'country' => 'País',
        'subject' => 'Asunto',
        'budget' => 'Presupuesto Estimado',
    ];

    private $branding;
    private $domain_inspector;

    public function __construct(
        ?NotificationBranding $branding = null,
        ?DomainInspector $domain_inspector = null
    ) {
        $this->branding = $branding ?: new NotificationBranding();
        $this->domain_inspector = $domain_inspector ?: new DomainInspector();
    }

    public function render(array $lead, array $ai_result): string {
        $score = (int) ($lead['lead_score'] ?? 50);
        $raw_payload = $this->raw_payload($lead['raw_payload'] ?? '');

        $domain = !empty($lead['company_domain'])
            ? (string) $lead['company_domain']
            : $this->domain_inspector->extract_from_email(
                (string) ($lead['contact_email'] ?? '')
            );

        $data = [
            'lead' => $lead,
            'ai_result' => $ai_result,
            'score' => $score,

            'badge_bg' => $score >= 70
                ? '#059669'
                : ($score >= 40 ? '#2563eb' : '#64748b'),

            'badge_text' => $score >= 70
                ? 'Lead de Alta Prioridad'
                : ($score >= 40 ? 'Lead Cualificado' : 'En Revisión'),

            'logo_url' => $this->branding->logo_url(),
            'site_name' => $this->branding->site_name(),

            'origin_url' => $raw_payload['post_url']
                ?? ($raw_payload['_wp_http_referer'] ?? site_url()),

            'domain' => $domain,

            'is_corporate' => $domain !== ''
                && $this->domain_inspector->is_corporate($domain),

            'raw_phone' => (string) ($lead['contact_phone'] ?? ''),

            'extra_fields' => $this->extra_fields(
                $raw_payload,
                $lead
            ),

            'raw_message' => trim(
                (string) ($lead['raw_message'] ?? '')
            ),
        ];

        $data['clean_phone'] = preg_replace(
            '/[^0-9]/',
            '',
            $data['raw_phone']
        );

        $data['has_genuine_message'] = $this->has_genuine_message(
            $data['raw_message']
        );

        $data['has_valid_ai'] = !empty($ai_result)
            && !empty($ai_result['company_profile'])
            && false === stripos($ai_result['company_profile'], 'Error en formato')
            && false === stripos($ai_result['company_profile'], 'No disponible')
            && false === stripos($ai_result['company_profile'], 'no configurada')
            && false === stripos($ai_result['company_profile'], 'Perfil no disponible')
            && ($data['is_corporate'] || !empty($lead['company_name']));

        extract($data, EXTR_SKIP);

        ob_start();

        require __DIR__ . '/Views/lead-notification.php';

        return (string) ob_get_clean();
    }

    private function extra_fields(array $raw_payload, array $lead): array {
        $fields = [];

        foreach ($raw_payload as $key => $value) {
            $low_key = strtolower(trim((string) $key));

            $normalized = (string) preg_replace(
                '/^(field_|form_|jet_|input_)/i',
                '',
                $low_key
            );

            if (
                in_array($normalized, self::EXCLUDED_FIELDS, true)
                || in_array($low_key, self::EXCLUDED_FIELDS, true)
            ) {
                continue;
            }

            if (is_array($value)) {
                $value = isset($value['value'])
                    ? (
                        is_array($value['value'])
                            ? implode(', ', $value['value'])
                            : $value['value']
                    )
                    : implode(', ', $value);
            }

            $value = trim((string) $value);

            if ($value === '' || $this->duplicates_contact_value($value, $lead)) {
                continue;
            }

            $fields[] = [
                'label' => self::LABELS[$normalized]
                    ?? ucwords(str_replace(['_', '-'], ' ', $normalized)),

                'value' => $value,
            ];
        }

        return $fields;
    }

    private function duplicates_contact_value(string $value, array $lead): bool {
        foreach (['contact_name', 'contact_email', 'contact_phone'] as $field) {
            if (!empty($lead[$field]) && $value === trim((string) $lead[$field])) {
                return true;
            }
        }

        return false;
    }

    private function has_genuine_message(string $message): bool {
        return $message !== ''
            && stripos($message, 'Field_') === false
            && stripos($message, 'field_') === false
            && stripos($message, 'Consulta recibida sin mensaje') === false;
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
}