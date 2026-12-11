<?php

namespace FormsIA\Modules\Leads\Services;

defined('ABSPATH') || exit;

final class LeadFieldMapper {

    private const GENERIC_EXCLUDED = [
        'action', 'nonce', '_wpnonce', 'forms_ia_nonce', '_wp_http_referer',
        'forms_ia_hp_verification', 'forms_ia_tt_stamp', 'cf-turnstile-response',
    ];

    private const GENERIC_MESSAGE_FIELDS = [
        'mensaje', 'message', 'comment', 'comentario', 'comments',
        'consulta', 'notas', 'detalles', 'body', 'texto',
    ];

    private const JETENGINE_EXCLUDED = [
        'action', 'jet_engine_form_id', '_wpnonce', '_wp_http_referer',
        'forms_ia_hp_verification', 'forms_ia_tt_stamp', 'cf-turnstile-response',
        '_jet_engine_booking_form', 'values', 'post_id', 'post_url', 'date', 'time',
        '_jet_form_is_ajax', '_jet_form_nonce', 'status',
    ];

    private const JETENGINE_MESSAGE_FIELDS = [
        'mensaje', 'message', 'comment', 'comentario', 'comments', 'consulta',
        'notas', 'detalles', 'body', 'texto', 'field_message', 'field_mensaje',
        'field_comment', 'field_comentario',
    ];

    public function from_generic(array $form_data): array {
        return $this->map_flat_fields(
            $form_data,
            self::GENERIC_EXCLUDED,
            self::GENERIC_MESSAGE_FIELDS,
            false
        );
    }

    public function from_elementor(array $raw_fields): array {
        $mapped = $this->empty_result();

        foreach ($raw_fields as $id => $field) {
            $value = sanitize_text_field($field['value'] ?? '');
            $low_id = strtolower((string) $id);

            if (strpos($low_id, 'name') !== false || strpos($low_id, 'nombre') !== false) {
                $mapped['contact_name'] = $value;
            } elseif (strpos($low_id, 'email') !== false || strpos($low_id, 'correo') !== false) {
                $mapped['contact_email'] = sanitize_email($value);
            } elseif (strpos($low_id, 'phone') !== false || strpos($low_id, 'tel') !== false || strpos($low_id, 'whatsapp') !== false) {
                $mapped['contact_phone'] = $value;
            } elseif (strpos($low_id, 'message') !== false || strpos($low_id, 'mensaje') !== false || strpos($low_id, 'consulta') !== false) {
                $mapped['raw_message'] = sanitize_textarea_field($value);
            } elseif (strpos($low_id, 'company') !== false || strpos($low_id, 'empresa') !== false) {
                $mapped['company_name'] = $value;
            }
        }

        return $mapped;
    }

    public function from_jetengine(array $form_data): array {
        return $this->map_flat_fields(
            $form_data,
            self::JETENGINE_EXCLUDED,
            self::JETENGINE_MESSAGE_FIELDS,
            true
        );
    }

    private function map_flat_fields(
        array $form_data,
        array $excluded,
        array $message_fields,
        bool $include_mobile
    ): array {
        $mapped = $this->empty_result();

        foreach ($form_data as $key => $value) {
            $value = $this->scalar_value($value);
            $low_key = strtolower(trim((string) $key));

            if (in_array($low_key, $excluded, true)) {
                continue;
            }

            if (strpos($low_key, 'email') !== false || strpos($low_key, 'correo') !== false) {
                if ($mapped['contact_email'] === '') {
                    $mapped['contact_email'] = sanitize_email($value);
                }
            } elseif (strpos($low_key, 'nombre') !== false || in_array($low_key, ['name', 'field_name', 'first_name', 'firstname'], true)) {
                $mapped['contact_name'] = trim($mapped['contact_name'] . ' ' . $value);
            } elseif (strpos($low_key, 'apellido') !== false || in_array($low_key, ['lastname', 'field_lastname', 'last_name', 'apellidos'], true)) {
                $mapped['contact_name'] = trim($mapped['contact_name'] . ' ' . $value);
            } elseif ($this->is_phone_field($low_key, $include_mobile)) {
                if ($mapped['contact_phone'] === '') {
                    $mapped['contact_phone'] = $value;
                }
            } elseif (strpos($low_key, 'empresa') !== false || strpos($low_key, 'company') !== false) {
                if ($mapped['company_name'] === '') {
                    $mapped['company_name'] = $value;
                }
            } elseif (in_array($low_key, $message_fields, true) && $mapped['raw_message'] === '') {
                $mapped['raw_message'] = $value;
            }
        }

        return $mapped;
    }

    private function is_phone_field(string $key, bool $include_mobile): bool {
        return strpos($key, 'phone') !== false
            || strpos($key, 'tel') !== false
            || strpos($key, 'whatsapp') !== false
            || ($include_mobile && strpos($key, 'movil') !== false);
    }

    private function empty_result(): array {
        return [
            'contact_name' => '',
            'contact_email' => '',
            'contact_phone' => '',
            'company_name' => '',
            'raw_message' => '',
        ];
    }

    private function scalar_value($value): string {
        if (is_array($value)) {
            $value = implode(', ', $value);
        }

        return sanitize_text_field((string) $value);
    }
}