<?php
/**
 * Shortcodes for placing the notice by hand, for themes where the automatic
 * banner does not fit.
 *
 * [close_my_store_notice]     The current notice; nothing while simply open.
 * [close_my_store_status]     "Open" or "Closed"; wording via open="" closed="".
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes for manual placement of the store notice and status badge.
 */
final class BTCS_Shortcodes {

	/**
	 * Register plugin shortcodes.
	 */
	public static function init(): void {
		add_shortcode( 'close_my_store_notice', array( __CLASS__, 'notice' ) );
		add_shortcode( 'close_my_store_status', array( __CLASS__, 'status' ) );
	}

	/**
	 * Render the inline store notice shortcode.
	 */
	public static function notice(): string {
		$status  = BTCS_Status::current();
		$message = BTCS_Messages::html( $status );
		if ( '' === $message ) {
			return '';
		}
		return sprintf(
			'<div class="btcs-inline btcs-inline--%s">%s</div>',
			esc_attr( BTCS_Status::phase_slug( $status['phase'] ) ),
			wp_kses( $message, BTCS_Frontend::notice_html() )
		);
	}

	/**
	 * Render the open/closed status text shortcode.
	 *
	 * @param array<string,string>|string $atts Shortcode attributes.
	 */
	public static function status( $atts ): string {
		$atts = shortcode_atts(
			array(
				'open'   => __( 'Open', 'beardo-close-my-store' ),
				'closed' => __( 'Closed', 'beardo-close-my-store' ),
			),
			$atts,
			'close_my_store_status'
		);
		$text = BTCS_Status::is_closed() ? $atts['closed'] : $atts['open'];
		return '<span class="btcs-status">' . esc_html( $text ) . '</span>';
	}
}
