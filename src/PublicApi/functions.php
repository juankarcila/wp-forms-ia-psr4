<?php

use FormsIA\Integrations\Generic\GenericIntegration;
use FormsIA\Modules\Shield\ShieldFields;
use FormsIA\Modules\Shield\ShieldService;

defined('ABSPATH') || exit;

if (!function_exists('forms_ia_capture_lead')) {
    function forms_ia_capture_lead(array $lead_data) {
        return (new GenericIntegration())->capture($lead_data);
    }
}

if (!function_exists('forms_ia_shield_fields')) {
    function forms_ia_shield_fields(): void {
        $fields = new ShieldFields();

        echo $fields->honeypot_html();
        echo $fields->timetrap_html();
    }
}

if (!function_exists('forms_ia_shield_validate')) {
    function forms_ia_shield_validate(array $post_data): array {
        return (new ShieldService())->validate($post_data);
    }
}