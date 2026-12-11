<?php

namespace FormsIA\Modules\Leads\Admin;

use FormsIA\Modules\Leads\Repositories\LeadRepository;

defined('ABSPATH') || exit;

final class LeadsPage {

    private const PER_PAGE = 20;

    private $repository;

    public function __construct(?LeadRepository $repository = null) {
        $this->repository = $repository ?: new LeadRepository();
    }

    public function render(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Acceso no autorizado.');
        }

        $filter = $this->filter(
            sanitize_text_field(
                wp_unslash($_GET['filter'] ?? 'all')
            )
        );

        $search = sanitize_text_field(
            wp_unslash($_GET['s'] ?? '')
        );

        $page = max(
            1,
            absint($_GET['paged'] ?? 1)
        );

        $metrics = $this->repository->admin_metrics();

        $result = $this->repository->admin_page(
            $filter,
            $search,
            $page,
            self::PER_PAGE
        );

        $items = array_map(
            [$this, 'prepare_item'],
            $result['items']
        );

        $export_url = wp_nonce_url(
            add_query_arg(
                [
                    'action' => 'forms_ia_export_leads_csv',
                    'filter' => $filter,
                ],
                admin_url('admin-post.php')
            ),
            'forms_ia_export_leads_nonce'
        );

        $notice = sanitize_text_field(
            wp_unslash($_GET['forms_ia_notice'] ?? '')
        );

        require __DIR__ . '/Views/leads.php';
    }

    private function prepare_item(array $item): array {
        $ai_data = $this->ai_data(
            $item['ai_summary'] ?? ''
        );

        $lead_id = (int) ($item['id'] ?? 0);

        $item['ai_data'] = $ai_data;
        $item['score'] = (int) ($item['lead_score'] ?? 50);

        $item['reanalyze_url'] = wp_nonce_url(
            add_query_arg(
                [
                    'action' => 'forms_ia_reanalyze_lead',
                    'lead_id' => $lead_id,
                ],
                admin_url('admin-post.php')
            ),
            'forms_ia_reanalyze_' . $lead_id
        );

        return $item;
    }

    private function ai_data($value): array {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value) || $value === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded)
            ? $decoded
            : [];
    }

    private function filter(string $filter): string {
        return in_array(
            $filter,
            ['all', 'leads', 'spam'],
            true
        )
            ? $filter
            : 'all';
    }
}