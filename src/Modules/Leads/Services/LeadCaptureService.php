<?php

namespace FormsIA\Modules\Leads\Services;

use FormsIA\Modules\Enrichment\BackgroundQueue;
use FormsIA\Modules\Enrichment\Scraping\DomainInspector;
use FormsIA\Modules\Leads\Repositories\LeadRepository;

defined('ABSPATH') || exit;

final class LeadCaptureService {

    private $repository;
    private $domain_inspector;

    public function __construct(?LeadRepository $repository = null, ?DomainInspector $domain_inspector = null) {
        $this->repository = $repository ?: new LeadRepository();
        $this->domain_inspector = $domain_inspector ?: new DomainInspector();
    }

    public function capture(array $data) {
        $name = sanitize_text_field($data['contact_name'] ?? '');
        $email = sanitize_email($data['contact_email'] ?? '');
        $phone = sanitize_text_field($data['contact_phone'] ?? '');

        if ($email === '' && $name === '' && $phone === '') {
            return false;
        }

        $domain = sanitize_text_field($data['company_domain'] ?? '');

        if ($domain === '' && $email !== '') {
            $domain = $this->domain_inspector->extract_from_email($email);
        }

        $lead_id = $this->repository->insert([
            'form_id' => sanitize_text_field($data['form_id'] ?? 'custom_form'),
            'form_name' => sanitize_text_field($data['form_name'] ?? 'Formulario Bespoke'),
            'contact_name' => $name,
            'contact_email' => $email,
            'contact_phone' => $phone,
            'company_name' => sanitize_text_field($data['company_name'] ?? ''),
            'company_domain' => $domain,
            'raw_message' => sanitize_textarea_field($data['raw_message'] ?? ''),
            'raw_payload' => $data['raw_payload'] ?? [],
        ]);

        if (!$lead_id) {
            return false;
        }

        BackgroundQueue::enqueue($lead_id);

        return $lead_id;
    }
}