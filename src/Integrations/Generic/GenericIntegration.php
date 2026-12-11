<?php

namespace FormsIA\Integrations\Generic;

use FormsIA\Modules\Leads\Services\LeadCaptureService;
use FormsIA\Modules\Leads\Services\LeadFieldMapper;
use FormsIA\Modules\Shield\ShieldService;

defined('ABSPATH') || exit;

final class GenericIntegration {

    private $capture_service;
    private $field_mapper;
    private $shield;

    public function register(): void {
        add_action('forms_ia_capture_lead', [$this, 'handle_action_capture'], 10, 1);

        add_action('wp_ajax_forms_ia_submit_form', [$this, 'handle_ajax_submission']);
        add_action('wp_ajax_nopriv_forms_ia_submit_form', [$this, 'handle_ajax_submission']);
    }

    public function handle_action_capture($data) {
        return is_array($data) ? $this->capture($data) : false;
    }

    public function handle_ajax_submission(): void {
        $validation = $this->shield()->validate($_POST);

        if (!$validation['valid']) {
            wp_send_json_error([
                'message' => $validation['reason'],
            ], 400);

            return;
        }

        if (!empty($_POST['forms_ia_nonce']) && !wp_verify_nonce($_POST['forms_ia_nonce'], 'forms_ia_turnstile_render')) {
            wp_send_json_error([
                'message' => 'Token de seguridad inválido o expirado.',
            ], 403);

            return;
        }

        $form_data = $_POST;
        $mapped = $this->field_mapper()->from_generic($form_data);

        $lead_id = $this->capture([
            'form_id' => sanitize_text_field($_POST['form_id'] ?? 'generic_form'),
            'form_name' => sanitize_text_field($_POST['form_name'] ?? 'Formulario Web'),
            'contact_name' => $mapped['contact_name'],
            'contact_email' => $mapped['contact_email'],
            'contact_phone' => $mapped['contact_phone'],
            'company_name' => $mapped['company_name'],
            'raw_message' => $mapped['raw_message'],
            'raw_payload' => $form_data,
        ]);

        if ($lead_id) {
            wp_send_json_success([
                'message' => 'Solicitud procesada exitosamente.',
                'lead_id' => $lead_id,
            ]);

            return;
        }

        wp_send_json_error([
            'message' => 'No fue posible almacenar la solicitud.',
        ], 500);
    }

    public function capture(array $data) {
        $name = sanitize_text_field($data['contact_name'] ?? '');
        $email = sanitize_email($data['contact_email'] ?? '');
        $phone = sanitize_text_field($data['contact_phone'] ?? '');

        if ($email === '' && $name === '' && $phone === '') {
            return false;
        }

        $data['form_id'] = sanitize_text_field($data['form_id'] ?? 'custom_form');
        $data['form_name'] = sanitize_text_field($data['form_name'] ?? 'Formulario Bespoke');
        $data['contact_name'] = $name !== '' ? $name : 'Contacto Web';
        $data['contact_email'] = $email;
        $data['contact_phone'] = $phone;

        return $this->capture_service()->capture($data);
    }

    private function capture_service(): LeadCaptureService {
        if (!$this->capture_service instanceof LeadCaptureService) {
            $this->capture_service = new LeadCaptureService();
        }

        return $this->capture_service;
    }

    private function field_mapper(): LeadFieldMapper {
        if (!$this->field_mapper instanceof LeadFieldMapper) {
            $this->field_mapper = new LeadFieldMapper();
        }

        return $this->field_mapper;
    }

    private function shield(): ShieldService {
        if (!$this->shield instanceof ShieldService) {
            $this->shield = new ShieldService();
        }

        return $this->shield;
    }
}