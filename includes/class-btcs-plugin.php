<?php
/**
 * Start-up and plugin-wide helpers.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Core plugin bootstrap and shared formatting helpers.
 */
final class BTCS_Plugin {

	/** Admin screen slug. */
	const SLUG = 'beardo-close-my-store';

	/** Runs on plugins_loaded. Nothing is hooked unless WooCommerce is active. */
	public static function boot(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		BTCS_Installer::init();
		BTCS_Access::init();
		BTCS_Enforcer::init();
		BTCS_Checkout_Page::init();
		BTCS_Cache::init();
		BTCS_Rest::init();
		BTCS_Frontend::init();
		BTCS_Shortcodes::init();
		BTCS_Admin_Bar::init();
		if ( is_admin() ) {
			BTCS_Admin_Page::init();
			BTCS_Admin_Actions::init();
			BTCS_Dashboard::init();
		}
	}

	/**
	 * URL of the admin screen, optionally on one tab.
	 *
	 * @param string $tab Optional tab slug.
	 */
	public static function page_url( string $tab = '' ): string {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		return '' === $tab ? $url : add_query_arg( 'tab', $tab, $url );
	}

	/** Current time as a Unix timestamp. Filterable so tests can move the clock. */
	public static function now(): int {
		return (int) apply_filters( 'btcs_now', time() );
	}

	/**
	 * A UTC timestamp shown in the site's timezone and date/time formats.
	 *
	 * @param int $timestamp UTC Unix timestamp.
	 */
	public static function format_time( int $timestamp ): string {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * A UTC timestamp shown as a date only, for visitor-facing messages.
	 *
	 * @param int $timestamp UTC Unix timestamp.
	 */
	public static function format_date( int $timestamp ): string {
		return wp_date( get_option( 'date_format' ), $timestamp );
	}
}
