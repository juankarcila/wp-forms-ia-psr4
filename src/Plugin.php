<?php

namespace FormsIA;

use FormsIA\Admin\AdminManager;
use FormsIA\Core\Database\Schema;
use FormsIA\Integrations\Elementor\ElementorIntegration;
use FormsIA\Integrations\Generic\GenericIntegration;
use FormsIA\Integrations\JetEngine\JetEngineIntegration;
use FormsIA\Modules\Enrichment\BackgroundQueue;
use FormsIA\Modules\Shield\TurnstileAssets;

defined('ABSPATH') || exit;

final class Plugin {

    private $booted = false;

    public function boot(): void {
        if ($this->booted) {
            return;
        }

        BackgroundQueue::register();

        (new GenericIntegration())->register();
        (new ElementorIntegration())->register();
        (new JetEngineIntegration())->register();
        (new TurnstileAssets())->register();

        if (is_admin()) {
            Schema::register();

            (new AdminManager())->register();
        }

        $this->booted = true;
    }
}