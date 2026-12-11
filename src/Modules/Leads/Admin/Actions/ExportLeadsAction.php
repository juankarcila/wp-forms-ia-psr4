<?php

namespace FormsIA\Modules\Leads\Admin\Actions;

use FormsIA\Modules\Leads\Repositories\LeadRepository;

defined('ABSPATH') || exit;

final class ExportLeadsAction {

    private $repository;

    public function __construct(?LeadRepository $repository = null) {
        $this->repository = $repository ?: new LeadRepository();
    }

    public function register(): void {
        add_action(
            'admin_post_forms_ia_export_leads_csv',
            [$this, 'handle']
        );
    }

    public function handle(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Acceso no autorizado');
        }

        check_admin_referer(
            'forms_ia_export_leads_nonce'
        );

        $filter = $this->filter(
            sanitize_text_field(
                wp_unslash($_GET['filter'] ?? 'all')
            )
        );

        $items = $this->repository->find_for_export(
            $filter
        );

        $filename = 'forms-ia-leads-export-'
            . date('Y-m-d-His')
            . '.csv';

        header(
            'Content-Type: text/csv; charset=UTF-8'
        );

        header(
            'Content-Disposition: attachment; filename="'
            . $filename
            . '"'
        );

        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen(
            'php://output',
            'w'
        );

        if ($output === false) {
            wp_die('No fue posible generar el archivo CSV.');
        }

        fputs(
            $output,
            "\xEF\xBB\xBF"
        );

        fputcsv(
            $output,
            [
                'ID',
                'Fecha',
                'Formulario',
                'Nombre',
                'Email',
                'Telefono',
                'Empresa',
                'Dominio',
                'Lead Score',
                'Es Spam',
                'Motivo Spam',
                'Estado Enriquecimiento',
                'Actividad Empresa (IA)',
                'Sector / Industria (IA)',
                'Escala Estimada (IA)',
                'Oportunidad Comercial (IA)',
                'Consulta Original',
            ]
        );

        foreach ($items as $item) {
            $ai_data = $this->ai_data(
                $item['ai_summary'] ?? ''
            );

            $row = [
                $item['id'] ?? '',
                $item['created_at'] ?? '',
                $item['form_name'] ?? '',
                $item['contact_name'] ?? '',
                $item['contact_email'] ?? '',
                $item['contact_phone'] ?? '',
                $item['company_name'] ?? '',
                $item['company_domain'] ?? '',
                $item['lead_score'] ?? '',
                !empty($item['is_spam']) ? 'Si' : 'No',
                $item['spam_reason'] ?? '',
                $item['enrichment_status'] ?? '',
                $ai_data['company_profile'] ?? '',
                $ai_data['industry'] ?? '',
                $ai_data['estimated_scale'] ?? '',
                $ai_data['business_opportunity'] ?? '',
                $item['raw_message'] ?? '',
            ];

            fputcsv(
                $output,
                array_map(
                    [$this, 'sanitize_csv_cell'],
                    $row
                )
            );
        }

        fclose($output);
        exit;
    }

    public function sanitize_csv_cell($value) {
        if ($value === null || is_numeric($value)) {
            return $value;
        }

        $value = (string) $value;

        if (preg_match('/^[=\+\-@\t\r]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    private function ai_data($value): array {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value) || $value === '') {
            return [];
        }

        $decoded = json_decode(
            $value,
            true
        );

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