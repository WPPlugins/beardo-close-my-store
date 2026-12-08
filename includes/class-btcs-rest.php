<?php
/**
 * Public, read-only status route.
 *
 * A cached page can be out of date, so the front-end script asks this route
 * what the store's state is and corrects the page. The response holds only
 * what is already shown to every visitor.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Public REST route returning the live store notice payload.
 */
final class BTCS_Rest {

	const ROUTE_NAMESPACE = 'btcs/v1';
	const ROUTE           = '/status';

	/**
	 * Register the REST API initialization hook.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the public read-only status route.
	 */
	public static function register(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'status' ),
				// Public on purpose: the same notice is printed on every page.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Return the current notice data with no-cache headers.
	 */
	public static function status(): WP_REST_Response {
		$response = new WP_REST_Response( BTCS_Messages::notice_data( BTCS_Status::current() ) );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		return $response;
	}

	/**
	 * Full URL of the public status route.
	 */
	public static function url(): string {
		return rest_url( self::ROUTE_NAMESPACE . self::ROUTE );
	}
}
