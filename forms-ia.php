<?php
/**
 * Plugin Name:       Forms IA — Anti-Spam Shield & Lead Intelligence
 * Plugin URI:        https://github.com/juankarcila/wp-forms-ia-psr4
 * Description:       Frictionless zero-CAPTCHA WordPress anti-spam shield with HMAC time-traps, AES-256-GCM secret encryption, SSRF-hardened B2B enrichment, asynchronous background queues, AI lead classification, and dedicated SQL telemetry.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.2
 * Author:            Juan Camilo Arcila
 * Author URI:        https://studiodigital.co
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forms-ia
 */

defined('ABSPATH') || exit;

define('FORMS_IA_VERSION', '1.0.0');
define('FORMS_IA_FILE', __FILE__);
define('FORMS_IA_PATH', plugin_dir_path(__FILE__));
define('FORMS_IA_URL', plugin_dir_url(__FILE__));

if (is_file(FORMS_IA_PATH . 'vendor/autoload.php')) {
    require_once FORMS_IA_PATH . 'vendor/autoload.php';
} else {
    require_once FORMS_IA_PATH . 'src/Autoloader.php';
    FormsIA\Autoloader::register();
}

require_once FORMS_IA_PATH . 'src/PublicApi/functions.php';

register_activation_hook(FORMS_IA_FILE, [FormsIA\Core\Activation\Activator::class, 'activate']);
register_deactivation_hook(FORMS_IA_FILE, [FormsIA\Core\Activation\Deactivator::class, 'deactivate']);

add_action('plugins_loaded', static function (): void {
    $plugin = new FormsIA\Plugin();
    $plugin->boot();
});
