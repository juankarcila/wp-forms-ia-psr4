<?php

namespace FormsIA\Modules\Enrichment;

use FormsIA\Modules\Enrichment\Ai\AiEnricher;
use FormsIA\Modules\Enrichment\Scraping\DomainInspector;
use FormsIA\Modules\Enrichment\Scraping\WebScraper;
use FormsIA\Modules\Leads\Repositories\LeadRepository;
use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class EnrichmentService {

    private $repository;
    private $domain_inspector;
    private $scraper;
    private $ai_enricher;
    private $settings;

    public function __construct(
        ?LeadRepository $repository = null,
        ?DomainInspector $domain_inspector = null,
        ?WebScraper $scraper = null,
        ?AiEnricher $ai_enricher = null,
        ?Settings $settings = null
    ) {
        $this->repository = $repository ?: new LeadRepository();
        $this->domain_inspector = $domain_inspector ?: new DomainInspector();
        $this->scraper = $scraper ?: new WebScraper();
        $this->settings = $settings ?: new Settings();
        $this->ai_enricher = $ai_enricher ?: new AiEnricher($this->settings);
    }

    public function process(int $lead_id, bool $force = false): ?array {
        $lead = $this->repository->find($lead_id);

        if (!$lead) {
            return null;
        }

        if (!$force && ($lead['enrichment_status'] !== 'pending' || (int) $lead['is_spam'] === 1)) {
            return null;
        }

        $domain = $this->domain_inspector->extract_from_email((string) ($lead['contact_email'] ?? ''));
        $scraped_context = '';
        $enrichment_status = 'enriched';

        if ($this->domain_inspector->is_corporate($domain)) {
            $scraped_context = $this->scraper->fetch($domain);
        } else {
            $enrichment_status = 'skipped_freemail';
        }

        $ai_result = $this->ai_enricher->analyze(
            (string) ($lead['raw_message'] ?? ''),
            $scraped_context,
            $lead
        );

        $is_spam = !empty($ai_result['is_spam']) ? 1 : 0;
        $spam_reason = (string) ($ai_result['spam_reason'] ?? '');
        $lead_score = (int) ($ai_result['lead_score'] ?? 50);

        $this->repository->update_enrichment($lead_id, [
            'is_spam' => $is_spam,
            'spam_reason' => $spam_reason,
            'lead_score' => $lead_score,
            'enrichment_status' => $enrichment_status,
            'ai_summary' => $ai_result,
        ]);

        $lead['is_spam'] = $is_spam;
        $lead['spam_reason'] = $spam_reason;
        $lead['lead_score'] = $lead_score;
        $lead['enrichment_status'] = $enrichment_status;
        $lead['ai_summary'] = wp_json_encode($ai_result);

        return [
            'lead' => $lead,
            'ai_result' => $ai_result,
            'should_notify' => !$is_spam || $this->settings->test_mode_send_all(),
        ];
    }
}