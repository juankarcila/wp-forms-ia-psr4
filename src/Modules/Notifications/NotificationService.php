<?php

namespace FormsIA\Modules\Notifications;

use FormsIA\Modules\Notifications\Templates\LeadNotification;
use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class NotificationService {

    private $settings;
    private $macros;
    private $template;
    private $delivery;
    private $webhook;

    public function __construct(
        ?Settings $settings = null,
        ?MacroResolver $macros = null,
        ?LeadNotification $template = null,
        ?MailDeliveryService $delivery = null,
        ?WebhookClient $webhook = null
    ) {
        $this->settings = $settings ?: new Settings();

        $branding = new NotificationBranding($this->settings);

        $this->macros = $macros ?: new MacroResolver($branding);
        $this->template = $template ?: new LeadNotification($branding);
        $this->delivery = $delivery ?: new MailDeliveryService($this->settings);
        $this->webhook = $webhook ?: new WebhookClient($this->settings);
    }

    public function send(array $lead, array $ai_result): array {
        $recipients = $this->settings->notification_emails();

        $subject = $this->subject(
            $lead,
            $ai_result
        );

        $html = $this->html(
            $lead,
            $ai_result
        );

        $delivery = $this->delivery->send(
            $recipients,
            $subject,
            $html,
            $lead
        );

        $this->webhook->send(
            $lead,
            $ai_result,
            (string) ($delivery['channel'] ?? 'wp_mail_fallback')
        );

        return $delivery;
    }

    private function subject(array $lead, array $ai_result): string {
        $custom_subject = $this->settings->email_subject();

        if ($custom_subject !== '') {
            return $this->macros->replace(
                $custom_subject,
                $lead,
                $ai_result
            );
        }

        $score = (int) ($lead['lead_score'] ?? 50);

        $has_valid_ai = !empty($ai_result)
            && !empty($ai_result['company_profile'])
            && false === stripos($ai_result['company_profile'], 'Error en formato')
            && false === stripos($ai_result['company_profile'], 'No disponible')
            && false === stripos($ai_result['company_profile'], 'no configurada')
            && false === stripos($ai_result['company_profile'], 'Perfil no disponible')
            && (!empty($lead['company_name']) || !empty($lead['company_domain']));

        $company = !empty($lead['company_name'])
            ? '— ' . esc_html($lead['company_name'])
            : (
                !empty($lead['company_domain'])
                    ? '— ' . esc_html($lead['company_domain'])
                    : ''
            );

        $score_suffix = $has_valid_ai ? sprintf(' (Score: %d/100)', $score) : '';

        return sprintf(
            '[%s] Lead: %s %s%s',
            $score >= 75 ? 'ALTA PRIORIDAD' : 'NUEVO LEAD',
            esc_html($lead['contact_name'] ?: 'Sin Nombre'),
            $company,
            $score_suffix
        );
    }

    private function html(array $lead, array $ai_result): string {
        $custom_template = $this->settings->custom_email_template();

        if ($this->has_html_structure($custom_template)) {
            return $this->macros->replace(
                $custom_template,
                $lead,
                $ai_result
            );
        }

        return $this->template->render(
            $lead,
            $ai_result
        );
    }

    private function has_html_structure(string $template): bool {
        if (trim($template) === '') {
            return false;
        }

        foreach (['<table', '<html', '<div', '<body'] as $tag) {
            if (stripos($template, $tag) !== false) {
                return true;
            }
        }

        return false;
    }
}