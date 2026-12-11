<?php

namespace FormsIA\Admin;

use FormsIA\Modules\Leads\Admin\Actions\ExportLeadsAction;
use FormsIA\Modules\Leads\Admin\Actions\ReanalyzeLeadAction;
use FormsIA\Modules\Settings\Admin\Actions\TestResendAction;
use FormsIA\Modules\Settings\Admin\SettingsRegistry;

defined('ABSPATH') || exit;

final class AdminManager {

    private $registered = false;

    public function register(): void {
        if ($this->registered) {
            return;
        }

        (new SettingsRegistry())->register();
        (new AdminMenu())->register();
        (new AdminAssets())->register();
        (new TestResendAction())->register();
        (new ExportLeadsAction())->register();
        (new ReanalyzeLeadAction())->register();

        $this->registered = true;
    }
}