<?php

namespace FormsIA\Integrations\Elementor;

use FormsIA\Modules\Leads\Services\LeadCaptureService;
use FormsIA\Modules\Leads\Services\LeadFieldMapper;
use FormsIA\Modules\Shield\ShieldFields;
use FormsIA\Modules\Shield\ShieldService;

defined('ABSPATH') || exit;

final class ElementorIntegration {

    private $capture_service;
    private $field_mapper;
    private $shield_fields;
    private $shield;

    public function register(): void {
        add_action('elementor_pro/forms/render_form', [$this, 'inject_shield_fields'], 10, 1);
        add_action('elementor_pro/forms/validation', [$this, 'validate_submission'], 10, 2);
        add_action('elementor_pro/forms/new_record', [$this, 'capture_record'], 10, 2);
    }

    public function inject_shield_fields($form): void {
        echo $this->shield_fields()->honeypot_html();
        echo $this->shield_fields()->timetrap_html();
    }

    public function validate_submission($record, $ajax_handler): void {
        $validation = $this->shield()->validate($_POST);

        if (!$validation['valid']) {
            $ajax_handler->add_error(
                'forms_ia_shield_error',
                $validation['reason']
            );
        }
    }

    public function capture_record($record, $ajax_handler): void {
        $raw_fields = (array) $record->get('fields');

        $mapped = $this->field_mapper()->from_elementor(
            $raw_fields
        );

        if (
            $mapped['contact_email'] === ''
            && $mapped['contact_name'] === ''
        ) {
            return;
        }

        $form_name = (string) $record->get_form_settings(
            'form_name'
        );

        $form_id = (string) $record->get_form_settings(
            'id'
        );

        $this->capture_service()->capture([
            'form_id' => 'elementor_' . $form_id,

            'form_name' => $form_name !== ''
                ? $form_name
                : 'Elementor Form',

            'contact_name' => $mapped['contact_name'],
            'contact_email' => $mapped['contact_email'],
            'contact_phone' => $mapped['contact_phone'],
            'company_name' => $mapped['company_name'],
            'raw_message' => $mapped['raw_message'],
            'raw_payload' => $raw_fields,
        ]);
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

    private function shield_fields(): ShieldFields {
        if (!$this->shield_fields instanceof ShieldFields) {
            $this->shield_fields = new ShieldFields();
        }

        return $this->shield_fields;
    }

    private function shield(): ShieldService {
        if (!$this->shield instanceof ShieldService) {
            $this->shield = new ShieldService();
        }

        return $this->shield;
    }
}