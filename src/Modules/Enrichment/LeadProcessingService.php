<?php

namespace FormsIA\Modules\Enrichment;

use FormsIA\Modules\Notifications\NotificationService;

defined('ABSPATH') || exit;

final class LeadProcessingService {

    private $enrichment;
    private $notifications;

    public function __construct(
        ?EnrichmentService $enrichment = null,
        ?NotificationService $notifications = null
    ) {
        $this->enrichment = $enrichment ?: new EnrichmentService();
        $this->notifications = $notifications;
    }

    public function process(int $lead_id, bool $force = false): ?array {
        $result = $this->enrichment->process(
            $lead_id,
            $force
        );

        if (!$result) {
            return null;
        }

        if (!empty($result['should_notify'])) {
            $result['delivery'] = $this->notifications()->send(
                $result['lead'],
                $result['ai_result']
            );
        }

        return $result;
    }

    private function notifications(): NotificationService {
        if (!$this->notifications instanceof NotificationService) {
            $this->notifications = new NotificationService();
        }

        return $this->notifications;
    }
}