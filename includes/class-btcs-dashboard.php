<?php
/**
 * Store status widget on the site dashboard, for people who can manage
 * closures. Shows the same summary and close/reopen button as the Status tab.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site dashboard widget showing the current store status and manual switch.
 */
final class BTCS_Dashboard {

	const WIDGET = 'btcs_dashboard_status';

	/**
	 * Register dashboard widget and asset hooks.
	 */
	public static function init(): void {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Register the dashboard widget for users who can manage closures.
	 */
	public static function register(): void {
		if ( BTCS_Access::can_manage() ) {
			wp_add_dashboard_widget( self::WIDGET, BTCS_Admin_Page::title(), array( __CLASS__, 'render' ) );
		}
	}

	/**
	 * The widget reuses the admin screen's stylesheet and confirm script.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public static function assets( string $hook ): void {
		if ( 'index.php' === $hook && ! is_network_admin() && BTCS_Access::can_manage() ) {
			BTCS_Admin_Page::enqueue();
		}
	}

	/**
	 * Render the dashboard widget body.
	 */
	public static function render(): void {
		if ( ! BTCS_Access::can_manage() ) {
			return;
		}
		echo '<div class="btcs-widget">';
		BTCS_Admin_Status::summary( BTCS_Status::current() );
		echo '<div class="btcs-card-foot">';
		BTCS_Admin_Status::manual_button();
		echo '</div>';
		printf(
			'<p class="btcs-widget-links"><a href="%s">%s</a></p></div>',
			esc_url( BTCS_Plugin::page_url( BTCS_Admin_Page::TAB_SCHEDULE ) ),
			esc_html__( 'Schedule a closure', 'beardo-close-my-store' )
		);
	}
}
