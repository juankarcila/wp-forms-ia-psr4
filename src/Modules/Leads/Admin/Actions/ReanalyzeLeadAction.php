<?php

namespace FormsIA\Modules\Leads\Admin\Actions;

use FormsIA\Modules\Enrichment\BackgroundQueue;

defined('ABSPATH') || exit;

final class ReanalyzeLeadAction {

    public function register(): void {
        add_action(
            'admin_post_forms_ia_reanalyze_lead',
            [$this, 'handle']
        );
    }

    public function handle(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Acceso no autorizado');
        }

        $lead_id = absint(
            $_GET['lead_id'] ?? 0
        );

        check_admin_referer(
            'forms_ia_reanalyze_' . $lead_id
        );

        if ($lead_id > 0) {
            BackgroundQueue::process_lead(
                $lead_id,
                true
            );

            wp_safe_redirect(
                add_query_arg(
                    [
                        'page' => 'forms-ia-leads',
                        'forms_ia_notice' => 'reanalyzed',
                    ],
                    admin_url('admin.php')
                )
            );

            exit;
        }

        wp_safe_redirect(
            admin_url(
                'admin.php?page=forms-ia-leads'
            )
        );

        exit;
    }
}