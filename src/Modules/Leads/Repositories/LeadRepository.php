<?php

namespace FormsIA\Modules\Leads\Repositories;

use FormsIA\Core\Database\Schema;

defined('ABSPATH') || exit;

final class LeadRepository {

    public function insert(array $data) {
        global $wpdb;

        $inserted = $wpdb->insert(
            Schema::leads_table(),
            $this->prepare_insert_data($data)
        );

        return $inserted ? (int) $wpdb->insert_id : false;
    }

    public function update_enrichment(int $lead_id, array $data) {
        global $wpdb;

        $fields = $this->prepare_enrichment_data($data);

        if (empty($fields)) {
            return false;
        }

        return $wpdb->update(
            Schema::leads_table(),
            $fields,
            ['id' => $lead_id]
        );
    }

    public function find(int $lead_id): ?array {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . Schema::leads_table() . ' WHERE id = %d',
                $lead_id
            ),
            ARRAY_A
        );
    }

    public function find_pending(int $limit = 5): array {
        global $wpdb;

        $limit = max(1, $limit);

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM "
                . Schema::leads_table()
                . " WHERE enrichment_status = 'pending'"
                . " AND is_spam = 0"
                . " ORDER BY id ASC"
                . " LIMIT %d",
                $limit
            ),
            ARRAY_A
        );
    }

    public function admin_metrics(): array {
        global $wpdb;

        $table = Schema::leads_table();

        $total = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table}"
        );

        $qualified = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE is_spam = 0"
        );

        $spam = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE is_spam = 1"
        );

        return [
            'total' => $total,
            'qualified' => $qualified,
            'spam' => $spam,
            'qualified_ratio' => $total > 0
                ? (int) round(($qualified / $total) * 100)
                : 0,
        ];
    }

    public function admin_page(
        string $filter = 'all',
        string $search = '',
        int $page = 1,
        int $per_page = 20
    ): array {
        global $wpdb;

        $page = max(1, $page);
        $per_page = max(1, $per_page);

        $where = $this->admin_where(
            $filter,
            $search
        );

        $table = Schema::leads_table();

        $filtered_total = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE {$where}"
        );

        $total_pages = max(
            1,
            (int) ceil($filtered_total / $per_page)
        );

        if ($page > $total_pages) {
            $page = $total_pages;
        }

        $offset = ($page - 1) * $per_page;

        $items = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table}"
                . " WHERE {$where}"
                . " ORDER BY id DESC"
                . " LIMIT %d OFFSET %d",
                $per_page,
                $offset
            ),
            ARRAY_A
        );

        return [
            'items' => is_array($items) ? $items : [],
            'filtered_total' => $filtered_total,
            'total_pages' => $total_pages,
            'page' => $page,
            'per_page' => $per_page,
            'offset' => $offset,
        ];
    }

    public function find_for_export(string $filter = 'all'): array {
        global $wpdb;

        $where = $this->admin_where(
            $filter
        );

        $table = Schema::leads_table();

        $items = $wpdb->get_results(
            "SELECT * FROM {$table}"
            . " WHERE {$where}"
            . " ORDER BY id DESC",
            ARRAY_A
        );

        return is_array($items) ? $items : [];
    }

    private function admin_where(
        string $filter,
        string $search = ''
    ): string {
        global $wpdb;

        $filter = $this->normalize_filter(
            $filter
        );

        $clauses = ['1=1'];

        if ($filter === 'leads') {
            $clauses[] = 'is_spam = 0';
        } elseif ($filter === 'spam') {
            $clauses[] = 'is_spam = 1';
        }

        $search = trim($search);

        if ($search !== '') {
            $wildcard = '%' . $wpdb->esc_like($search) . '%';

            $clauses[] = $wpdb->prepare(
                '('
                . 'contact_name LIKE %s'
                . ' OR contact_email LIKE %s'
                . ' OR company_name LIKE %s'
                . ' OR company_domain LIKE %s'
                . ' OR raw_message LIKE %s'
                . ')',
                $wildcard,
                $wildcard,
                $wildcard,
                $wildcard,
                $wildcard
            );
        }

        return implode(
            ' AND ',
            $clauses
        );
    }

    private function normalize_filter(string $filter): string {
        return in_array(
            $filter,
            ['all', 'leads', 'spam'],
            true
        )
            ? $filter
            : 'all';
    }

    private function prepare_insert_data(array $data): array {
        return [
            'created_at' => current_time('mysql'),
            'form_id' => sanitize_text_field($data['form_id'] ?? ''),
            'form_name' => sanitize_text_field($data['form_name'] ?? ''),
            'contact_name' => sanitize_text_field($data['contact_name'] ?? ''),
            'contact_email' => sanitize_email($data['contact_email'] ?? ''),
            'contact_phone' => sanitize_text_field($data['contact_phone'] ?? ''),
            'company_name' => sanitize_text_field($data['company_name'] ?? ''),
            'company_domain' => sanitize_text_field($data['company_domain'] ?? ''),
            'raw_message' => sanitize_textarea_field($data['raw_message'] ?? ''),
            'is_spam' => (int) ($data['is_spam'] ?? 0),
            'spam_reason' => sanitize_text_field($data['spam_reason'] ?? ''),
            'lead_score' => (int) ($data['lead_score'] ?? 50),
            'enrichment_status' => sanitize_text_field(
                $data['enrichment_status'] ?? 'pending'
            ),
            'ai_summary' => $this->encode_array(
                $data['ai_summary'] ?? ''
            ),
            'raw_payload' => $this->encode_array(
                $data['raw_payload'] ?? ''
            ),
        ];
    }

    private function prepare_enrichment_data(array $data): array {
        $fields = [];

        if (array_key_exists('is_spam', $data)) {
            $fields['is_spam'] = (int) $data['is_spam'];
        }

        if (array_key_exists('spam_reason', $data)) {
            $fields['spam_reason'] = sanitize_text_field(
                $data['spam_reason']
            );
        }

        if (array_key_exists('lead_score', $data)) {
            $fields['lead_score'] = (int) $data['lead_score'];
        }

        if (array_key_exists('enrichment_status', $data)) {
            $fields['enrichment_status'] = sanitize_text_field(
                $data['enrichment_status']
            );
        }

        if (array_key_exists('ai_summary', $data)) {
            $fields['ai_summary'] = $this->encode_array(
                $data['ai_summary']
            );
        }

        return $fields;
    }

    private function encode_array($value) {
        return is_array($value)
            ? wp_json_encode($value)
            : $value;
    }
}