<?php

namespace FormsIA\Modules\Enrichment;

use FormsIA\Modules\Leads\Repositories\LeadRepository;

defined('ABSPATH') || exit;

final class BackgroundQueue {

    public const HOOK_SINGLE_LEAD = 'forms_ia_process_single_lead';
    public const HOOK_SWEEP_CRON = 'forms_ia_sweep_pending_leads_cron';

    private static $registered = false;
    private static $shutdown_leads = [];
    private static $processing_service;

    public static function register(): void {
        if (self::$registered) {
            return;
        }

        add_action(
            self::HOOK_SINGLE_LEAD,
            [self::class, 'handle_single_lead'],
            10,
            1
        );

        add_action(
            self::HOOK_SWEEP_CRON,
            [self::class, 'handle_sweep_cron']
        );

        self::$registered = true;
    }

    public static function schedule_recurring(): void {
        if (!wp_next_scheduled(self::HOOK_SWEEP_CRON)) {
            wp_schedule_event(
                time() + 300,
                'hourly',
                self::HOOK_SWEEP_CRON
            );
        }
    }

    public static function clear_recurring(): void {
        $timestamp = wp_next_scheduled(
            self::HOOK_SWEEP_CRON
        );

        if ($timestamp) {
            wp_unschedule_event(
                $timestamp,
                self::HOOK_SWEEP_CRON
            );
        }
    }

    public static function enqueue(int $lead_id): void {
        wp_schedule_single_event(
            time() + 60,
            self::HOOK_SINGLE_LEAD,
            [$lead_id]
        );

        self::queue_for_shutdown($lead_id);
    }

    public static function queue_for_shutdown(int $lead_id): void {
        self::$shutdown_leads[] = $lead_id;

        add_action(
            'shutdown',
            [self::class, 'process_shutdown_leads'],
            20
        );
    }

    public static function process_shutdown_leads(): void {
        if (empty(self::$shutdown_leads)) {
            return;
        }

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        $lead_ids = array_unique(self::$shutdown_leads);
        self::$shutdown_leads = [];

        foreach ($lead_ids as $lead_id) {
            $int_id = (int) $lead_id;
            wp_clear_scheduled_hook(self::HOOK_SINGLE_LEAD, [$int_id]);
            self::process_lead($int_id);
        }
    }

    public static function handle_single_lead($lead_id): void {
        self::process_lead(
            (int) $lead_id
        );
    }

    public static function handle_sweep_cron(): void {
        $repository = new LeadRepository();

        $pending = $repository->find_pending(5);

        foreach ($pending as $lead) {
            self::process_lead(
                (int) $lead['id']
            );
        }
    }

    public static function process_lead(
        int $lead_id,
        bool $force = false
    ): ?array {
        return self::processing_service()->process(
            $lead_id,
            $force
        );
    }

    private static function processing_service(): LeadProcessingService {
        if (!self::$processing_service instanceof LeadProcessingService) {
            self::$processing_service = new LeadProcessingService();
        }

        return self::$processing_service;
    }
}