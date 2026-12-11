<?php

namespace FormsIA\Modules\Shield;

use FormsIA\Modules\Settings\Settings;

defined('ABSPATH') || exit;

final class TurnstileAssets {

    private $settings;

    public function register(): void {
        add_action('wp_enqueue_scripts', [$this, 'enqueue']);
        add_action('wp_ajax_forms_ia_get_public_nonce', [$this, 'public_nonce']);
        add_action('wp_ajax_nopriv_forms_ia_get_public_nonce', [$this, 'public_nonce']);
    }

    public function enqueue(): void {
        $site_key = $this->settings()->turnstile_site_key();

        if ($site_key === '') {
            return;
        }

        wp_enqueue_script(
            'cloudflare-turnstile',
            'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit',
            [],
            null,
            true
        );

        wp_enqueue_script(
            'forms-ia-turnstile-loader',
            FORMS_IA_URL . 'assets/public/js/turnstile-loader.js',
            ['cloudflare-turnstile'],
            FORMS_IA_VERSION,
            true
        );

        wp_localize_script(
            'forms-ia-turnstile-loader',
            'formsIATurnstileData',
            [
                'siteKey' => $site_key,
                'nonce' => wp_create_nonce('forms_ia_turnstile_render'),
            ]
        );
    }

    public function public_nonce(): void {
        nocache_headers();

        wp_send_json_success([
            'nonce' => wp_create_nonce('forms_ia_turnstile_render'),
        ]);
    }

    private function settings(): Settings {
        if (!$this->settings instanceof Settings) {
            $this->settings = new Settings();
        }

        return $this->settings;
    }
}