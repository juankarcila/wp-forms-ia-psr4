<?php

namespace FormsIA\Modules\Notifications;

defined('ABSPATH') || exit;

final class MacroResolver {

    private const EXCLUDED_FIELDS = [
        'action', '_wpnonce', '_wp_http_referer', 'cf-turnstile-response',
        'forms_ia_hp_verification', 'forms_ia_tt_stamp', 'forms_ia_form_id',
        '_jet_engine_booking_form', '_jet_form_is_ajax', '_jet_form_nonce',
    ];

    private $branding;

    public function __construct(?NotificationBranding $branding = null) {
        $this->branding = $branding ?: new NotificationBranding();
    }

    public function replace(string $template, array $lead, array $ai_result): string {
        $macros = $this->dictionary($lead, $ai_result);

        return str_ireplace(
            array_keys($macros),
            array_values($macros),
            $template
        );
    }

    public function dictionary(array $lead, array $ai_result): array {
        $score = (int) ($lead['lead_score'] ?? 50);
        $raw_payload = $this->raw_payload($lead['raw_payload'] ?? '');
        $logo_url = $this->branding->logo_url();

        $macros = [
            '%field_name%' => esc_html($lead['contact_name'] ?? ''),
            '%field_email%' => esc_html($lead['contact_email'] ?? ''),
            '%field_phone%' => esc_html($lead['contact_phone'] ?? ''),
            '%field_company%' => esc_html($lead['company_name'] ?? ''),
            '%field_domain%' => esc_html($lead['company_domain'] ?? ''),
            '%field_comment%' => nl2br(esc_html($lead['raw_message'] ?? '')),
            '%field_message%' => nl2br(esc_html($lead['raw_message'] ?? '')),

            '%date%' => current_time('d/m/Y'),
            '%time%' => current_time('H:i'),
            '%datetime%' => current_time('d/m/Y H:i'),

            '%post_url%' => esc_url(
                $raw_payload['post_url']
                ?? ($raw_payload['_wp_http_referer'] ?? (wp_get_referer() ?: site_url()))
            ),

            '%post_id%' => esc_html(
                $raw_payload['post_id']
                ?? ($raw_payload['_jet_engine_booking_form'] ?? '')
            ),

            '%form_name%' => esc_html($lead['form_name'] ?? 'Formulario Web'),
            '%form_id%' => esc_html($lead['form_id'] ?? ''),

            '%score%' => $score,
            '%site_name%' => esc_html($this->branding->site_name()),

            '%logo_url%' => $logo_url,
            '%logo%' => $logo_url,
            '%logo_img%' => $logo_url !== ''
                ? '<img src="' . esc_url($logo_url) . '" alt="' . esc_attr($this->branding->site_name()) . '" style="max-height: 72px; max-width: 220px; height: auto; display: block; margin: 0 auto 12px auto;">'
                : '',

            '%ai_score%' => $score,
            '%ai_profile%' => esc_html($ai_result['company_profile'] ?? ''),
            '%ai_company_profile%' => esc_html($ai_result['company_profile'] ?? ''),
            '%ai_opportunity%' => esc_html($ai_result['business_opportunity'] ?? ''),
            '%ai_industry%' => esc_html($ai_result['industry'] ?? ''),
        ];

        foreach ($raw_payload as $key => $value) {
            $clean_key = strtolower(trim((string) $key));

            if (in_array($clean_key, self::EXCLUDED_FIELDS, true)) {
                continue;
            }

            if (is_array($value)) {
                $value = isset($value['value'])
                    ? (is_array($value['value']) ? implode(', ', $value['value']) : $value['value'])
                    : implode(', ', $value);
            }

            $clean_value = esc_html((string) $value);

            $macros['%field_' . $clean_key . '%'] = $clean_value;
            $macros['%' . $clean_key . '%'] = $clean_value;
        }

        return $macros;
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