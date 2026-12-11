<?php

namespace FormsIA\Core\Database;

defined('ABSPATH') || exit;

final class Schema {

    private const VERSION = '1.0.0';
    private const VERSION_OPTION = 'forms_ia_db_version';
    private const LEADS_TABLE = 'forms_ia_leads';

    public static function register(): void {
        add_action('admin_init', [self::class, 'maybe_update']);
    }

    public static function maybe_update(): void {
        if (get_option(self::VERSION_OPTION) === self::VERSION) {
            return;
        }

        self::create();
    }

    public static function create(): void {
        global $wpdb;

        $table_name = self::leads_table();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            form_id varchar(100) NOT NULL DEFAULT '',
            form_name varchar(150) NOT NULL DEFAULT '',
            contact_name varchar(150) NOT NULL DEFAULT '',
            contact_email varchar(150) NOT NULL DEFAULT '',
            contact_phone varchar(50) NOT NULL DEFAULT '',
            company_name varchar(150) NOT NULL DEFAULT '',
            company_domain varchar(150) NOT NULL DEFAULT '',
            raw_message text,
            is_spam tinyint(1) NOT NULL DEFAULT 0,
            spam_reason varchar(255) NOT NULL DEFAULT '',
            lead_score int(3) NOT NULL DEFAULT 50,
            enrichment_status varchar(50) NOT NULL DEFAULT 'pending',
            ai_summary longtext,
            raw_payload longtext,
            PRIMARY KEY  (id),
            KEY contact_email (contact_email),
            KEY is_spam (is_spam),
            KEY enrichment_status (enrichment_status)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        update_option(self::VERSION_OPTION, self::VERSION);
    }

    public static function leads_table(): string {
        global $wpdb;
        return $wpdb->prefix . self::LEADS_TABLE;
    }
}