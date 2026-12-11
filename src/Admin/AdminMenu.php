<?php

namespace FormsIA\Admin;

use FormsIA\Modules\Leads\Admin\LeadsPage;
use FormsIA\Modules\Settings\Admin\SettingsPage;

defined('ABSPATH') || exit;

final class AdminMenu {

    private $leads_page;
    private $settings_page;

    public function __construct(
        ?LeadsPage $leads_page = null,
        ?SettingsPage $settings_page = null
    ) {
        $this->leads_page = $leads_page ?: new LeadsPage();
        $this->settings_page = $settings_page ?: new SettingsPage();
    }

    public function register(): void {
        add_action(
            'admin_menu',
            [$this, 'add_menu']
        );
    }

    public function add_menu(): void {
        add_menu_page(
            'Forms IA',
            'Forms IA',
            'manage_options',
            'forms-ia-leads',
            [$this->leads_page, 'render'],
            'dashicons-shield-alt',
            30
        );

        add_submenu_page(
            'forms-ia-leads',
            'Bandeja de Leads',
            'Bandeja de Leads',
            'manage_options',
            'forms-ia-leads',
            [$this->leads_page, 'render']
        );

        add_submenu_page(
            'forms-ia-leads',
            'Configuración',
            'Configuración',
            'manage_options',
            'forms-ia-settings',
            [$this->settings_page, 'render']
        );
    }
}