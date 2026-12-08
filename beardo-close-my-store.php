<?php
/**
 * Plugin Name:       Beardo Close My Store: vacation and holiday mode for WooCommerce
 * Description:       Close your WooCommerce store for a vacation or holiday without hiding it. Visitors can still browse, checkout is paused, and a banner and a notice tell them when you reopen.
 * Version:           0.3.0
 * Author:            Beardo.Tools
 * Author URI:        https://beardo.tools
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       beardo-close-my-store
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * WC requires at least: 9.0
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

define( 'BTCS_VERSION', '0.3.0' );
define( 'BTCS_DIR', __DIR__ );
define( 'BTCS_FILE', __FILE__ );

require_once BTCS_DIR . '/includes/class-btcs-plugin.php';
require_once BTCS_DIR . '/includes/class-btcs-installer.php';
require_once BTCS_DIR . '/includes/class-btcs-settings.php';
require_once BTCS_DIR . '/includes/class-btcs-closures.php';
require_once BTCS_DIR . '/includes/class-btcs-status.php';
require_once BTCS_DIR . '/includes/class-btcs-access.php';
require_once BTCS_DIR . '/includes/class-btcs-messages.php';
require_once BTCS_DIR . '/includes/class-btcs-enforcer.php';
require_once BTCS_DIR . '/includes/class-btcs-checkout-page.php';
require_once BTCS_DIR . '/includes/class-btcs-cache.php';
require_once BTCS_DIR . '/includes/class-btcs-rest.php';
require_once BTCS_DIR . '/includes/class-btcs-frontend.php';
require_once BTCS_DIR . '/includes/class-btcs-shortcodes.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-bar.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-forms.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-actions.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-status.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-schedule.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-notices.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-access.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-compare.php';
require_once BTCS_DIR . '/includes/class-btcs-admin-page.php';
require_once BTCS_DIR . '/includes/class-btcs-dashboard.php';

register_activation_hook( BTCS_FILE, array( 'BTCS_Installer', 'activate' ) );

// Works with High-Performance Order Storage and the Cart and Checkout blocks.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', BTCS_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', BTCS_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( 'BTCS_Plugin', 'boot' ) );
