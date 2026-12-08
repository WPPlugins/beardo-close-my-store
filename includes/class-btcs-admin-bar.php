<?php
/**
 * Open/Closed badge in the admin bar for people who can manage closures.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin bar status badge for users who can manage closures.
 */
final class BTCS_Admin_Bar {

	/**
	 * Register admin bar menu and style hooks.
	 */
	public static function init(): void {
		add_action( 'admin_bar_menu', array( __CLASS__, 'badge' ), 90 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'style' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'style' ) );
	}

	/**
	 * Add the store status badge node to the admin bar.
	 *
	 * @param WP_Admin_Bar $bar Admin bar.
	 */
	public static function badge( $bar ): void {
		if ( ! BTCS_Access::can_manage() ) {
			return;
		}
		$closed = BTCS_Status::is_closed();
		$bar->add_node(
			array(
				'id'    => 'btcs-badge',
				'title' => $closed ? esc_html__( 'Store: Closed', 'beardo-close-my-store' ) : esc_html__( 'Store: Open', 'beardo-close-my-store' ),
				'href'  => BTCS_Plugin::page_url(),
				'meta'  => array( 'class' => $closed ? 'btcs-badge btcs-badge--closed' : 'btcs-badge' ),
			)
		);
	}

	/** Colour the badge when closed. Text carries the meaning; colour only reinforces it. */
	public static function style(): void {
		if ( is_admin_bar_showing() && BTCS_Access::can_manage() ) {
			wp_add_inline_style( 'admin-bar', '#wpadminbar .btcs-badge--closed>.ab-item{background:#b32d2e;color:#fff}' );
		}
	}
}
