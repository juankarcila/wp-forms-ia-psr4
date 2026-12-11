<?php

namespace FormsIA\Integrations\JetEngine;

use FormsIA\Modules\Leads\Services\LeadCaptureService;
use FormsIA\Modules\Leads\Services\LeadFieldMapper;
use FormsIA\Modules\Shield\ShieldFields;
use FormsIA\Modules\Shield\ShieldService;

defined('ABSPATH') || exit;

final class JetEngineIntegration {

    private $capture_service;
    private $field_mapper;
    private $shield_fields;
    private $shield;

    public function register(): void {
        add_action('jet-engine/forms/render/before-fields', [$this, 'inject_shield_fields']);
        add_action('jet-engine/forms/handler/before-send', [$this, 'validate_and_capture'], 10, 2);
    }

    public function inject_shield_fields($form_id): void {
        echo $this->shield_fields()->honeypot_html();
        echo $this->shield_fields()->timetrap_html();
    }

    public function validate_and_capture($handler, $is_ajax = false): void {
        $validation = $this->shield()->validate($_POST);

        if (!$validation['valid']) {
            error_log('[Forms IA Shield] JetEngine submission bloqueada: ' . $validation['reason']);

            if (is_object($handler) && method_exists($handler, 'redirect')) {
                $handler->redirect([
                    'status' => 'captcha_failed',
                    'errors' => ['forms_ia_spam_shield' => $validation['reason']],
                ]);
            }

            if (wp_doing_ajax()) {
                wp_send_json_error([
                    'status' => 'error',
                    'message' => $validation['reason'],
                ], 400);
            }

            return;
        }

        $form_data = $this->form_data($handler);
        $mapped = $this->field_mapper()->from_jetengine($form_data);

        if ($mapped['contact_email'] === '' && $mapped['contact_name'] === '') {
            return;
        }

        $form_id = $form_data['jet_engine_form_id']
            ?? ($_POST['jet_engine_form_id'] ?? 'default');

        $lead_id = $this->capture_service()->capture([
            'form_id' => 'jetengine_' . sanitize_text_field((string) $form_id),
            'form_name' => 'JetEngine Form',
            'contact_name' => $mapped['contact_name'] !== '' ? $mapped['contact_name'] : 'Contacto Web',
            'contact_email' => $mapped['contact_email'],
            'contact_phone' => $mapped['contact_phone'],
            'company_name' => $mapped['company_name'],
            'raw_message' => $mapped['raw_message'],
            'raw_payload' => $form_data,
        ]);

        if (!$lead_id) {
            return;
        }

        $this->disable_native_email($handler);
    }

    public function mark_email_notification_success($notification, $notifications_manager): void {
        if (is_object($notifications_manager) && isset($notifications_manager->log) && is_array($notifications_manager->log)) {
            $notifications_manager->log[] = true;
        }
    }

    private function form_data($handler): array {
        if (is_object($handler) && method_exists($handler, 'get_form_data')) {
            $data = $handler->get_form_data();

            if (is_array($data) && !empty($data)) {
                return $data;
            }
        }

        if (is_object($handler) && isset($handler->form_data) && is_array($handler->form_data) && !empty($handler->form_data)) {
            return $handler->form_data;
        }

        return $_POST;
    }

    private function disable_native_email($handler): void {
        if (!isset($handler->notifcations) || !is_object($handler->notifcations)) {
            return;
        }

        if (method_exists($handler->notifcations, 'unregister_notification_type')) {
            $handler->notifcations->unregister_notification_type('email');
        }

        add_action(
            'jet-engine/forms/booking/notification/email',
            [$this, 'mark_email_notification_success'],
            10,
            2
        );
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