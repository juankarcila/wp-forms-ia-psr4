<?php

namespace FormsIA\Core\Activation;

use FormsIA\Modules\Enrichment\BackgroundQueue;

defined('ABSPATH') || exit;

final class Deactivator {

    public static function deactivate(): void {
        BackgroundQueue::clear_recurring();
    }
}