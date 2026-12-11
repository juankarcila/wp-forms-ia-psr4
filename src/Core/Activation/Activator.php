<?php

namespace FormsIA\Core\Activation;

use FormsIA\Core\Database\Schema;
use FormsIA\Modules\Enrichment\BackgroundQueue;

defined('ABSPATH') || exit;

final class Activator {

    public static function activate(): void {
        Schema::create();
        BackgroundQueue::schedule_recurring();
    }
}