<?php

namespace FormsIA\Modules\Notifications;

use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class NotificationBranding {

    private $settings;

    public function __construct(?Settings $settings = null) {
        $this->settings = $settings ?: new Settings();
    }

    public function site_name(): string {
        return (string) (get_bloginfo('name') ?: 'Forms IA');
    }

    public function logo_url(): string {
        $custom_logo = $this->settings->email_logo_url();

        if ($custom_logo !== '' && filter_var($custom_logo, FILTER_VALIDATE_URL)) {
            return esc_url($custom_logo);
        }

        $custom_logo_id = get_theme_mod('custom_logo');

        if (!$custom_logo_id) {
            return '';
        }

        $logo_data = wp_get_attachment_image_src($custom_logo_id, 'full');
        return !empty($logo_data[0]) ? esc_url($logo_data[0]) : '';
    }
}