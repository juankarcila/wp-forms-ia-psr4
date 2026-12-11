<?php

namespace FormsIA\Admin;

defined('ABSPATH') || exit;

final class AdminAssets {

    public function register(): void {
        add_action(
            'admin_enqueue_scripts',
            [$this, 'enqueue']
        );
    }

    public function enqueue(string $hook_suffix): void {
        $is_leads_page = $hook_suffix === 'toplevel_page_forms-ia-leads';

        $is_settings_page = $hook_suffix === 'forms-ia_page_forms-ia-settings';

        if (!$is_leads_page && !$is_settings_page) {
            return;
        }

        wp_enqueue_style(
            'forms-ia-admin',
            FORMS_IA_URL . 'assets/admin/shared/admin.css',
            [],
            FORMS_IA_VERSION
        );

        if ($is_leads_page) {
            wp_enqueue_style(
                'forms-ia-leads',
                FORMS_IA_URL . 'assets/admin/leads/leads.css',
                ['forms-ia-admin'],
                FORMS_IA_VERSION
            );
        }

        if ($is_settings_page) {
            wp_enqueue_style(
                'forms-ia-settings',
                FORMS_IA_URL . 'assets/admin/settings/settings.css',
                ['forms-ia-admin'],
                FORMS_IA_VERSION
            );
        }
    }
}