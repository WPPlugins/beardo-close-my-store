<?php
/**
 * Visitor-facing wording: default messages, placeholders and the notice data
 * the banner, dialog and REST route all share.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Visitor-facing notice messages, HTML cleaning, and placeholder replacement.
 */
final class BTCS_Messages {

	/** Message shown for a manual close, which has no reopening date. */
	const MANUAL = 'closed_manual';

	const MAX_LENGTH = 600;

	/**
	 * Default message per key: the two closed messages, then one for each
	 * phase an add-on has registered.
	 *
	 * @return array<string,string>
	 */
	public static function defaults(): array {
		$defaults = array(
			BTCS_Status::CLOSED => __( 'We are closed and will reopen on {reopen_date}. You are welcome to browse, and ordering will be back then.', 'beardo-close-my-store' ),
			self::MANUAL        => __( 'We are temporarily closed. You are welcome to browse, and ordering will be back soon.', 'beardo-close-my-store' ),
		);
		return $defaults + self::extra( 'message' );
	}

	/**
	 * Heading shown in the dialog for each phase.
	 *
	 * @return array<string,string>
	 */
	public static function titles(): array {
		return array( BTCS_Status::CLOSED => __( 'We are closed', 'beardo-close-my-store' ) ) + self::extra( 'title' );
	}

	/**
	 * One text of every registered extra phase: phase => text.
	 *
	 * @param string $field label, title or message.
	 * @return array<string,string>
	 */
	public static function extra( string $field ): array {
		$texts = array();
		foreach ( BTCS_Status::extra_phases() as $phase => $info ) {
			$texts[ $phase ] = $info[ $field ];
		}
		return $texts;
	}

	/** Tags allowed in a message. */
	public static function allowed_html(): array {
		return array(
			'a'      => array( 'href' => true ),
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
		);
	}

	/**
	 * One message as safe, well-formed HTML: cut to length, limited to the
	 * allowed tags, and with every tag closed. A tag left open (typed that
	 * way, or cut off at the length limit) would otherwise carry on into the
	 * buttons and the page that follow the notice.
	 *
	 * @param string $text Raw message HTML or text.
	 */
	public static function clean( string $text ): string {
		// A line break counts once, as it does in the browser's own limit on the field.
		$text = mb_substr( str_replace( "\r\n", "\n", $text ), 0, self::MAX_LENGTH );
		return trim( force_balance_tags( wp_kses( $text, self::allowed_html() ) ) );
	}

	/** The length limit in words, for the screens where a message is typed. */
	public static function limit_note(): string {
		/* translators: %d: the largest number of characters a message may have. */
		return sprintf( __( 'Up to %d characters, including any link code.', 'beardo-close-my-store' ), self::MAX_LENGTH );
	}

	/**
	 * Clean every message; an empty one falls back to its default.
	 *
	 * @param array<string,mixed> $messages Raw messages.
	 * @return array<string,string>
	 */
	public static function sanitize_all( array $messages ): array {
		$clean = array();
		foreach ( self::defaults() as $key => $default ) {
			$text          = is_string( $messages[ $key ] ?? null ) ? self::clean( $messages[ $key ] ) : '';
			$clean[ $key ] = '' === $text ? $default : $text;
		}
		return $clean;
	}

	/**
	 * Which stored message a status uses.
	 *
	 * @param array<string,mixed> $status Store status array.
	 */
	private static function key_for( array $status ): string {
		$manual = BTCS_Status::CLOSED === $status['phase'] && null === $status['ends_at'];
		return $manual ? self::MANUAL : $status['phase'];
	}

	/**
	 * The message for a status as safe HTML, placeholders filled in.
	 * Empty when the store is simply open.
	 *
	 * @param array<string,mixed> $status Store status array.
	 */
	public static function html( array $status ): string {
		$messages = (array) BTCS_Settings::get( 'messages' );
		$key      = self::key_for( $status );
		$message  = (string) ( $messages[ $key ] ?? '' );
		$filtered = apply_filters( 'btcs_message', $message, $key, $status );
		// An add-on's wording is cut to length and cleaned like the stored wording.
		$message = self::clean( is_string( $filtered ) ? $filtered : $message );
		if ( '' === $message || BTCS_Status::OPEN === $status['phase'] ) {
			return '';
		}
		$html = strtr( $message, self::placeholders( $status ) );
		// A code nothing fills in (its add-on is no longer active) is removed, not shown.
		return (string) preg_replace( '/\{[a-z_]+\}/', '', $html );
	}

	/**
	 * The codes a message may hold and what each becomes, as safe HTML.
	 *
	 * @param array<string,mixed> $status Store status array.
	 * @return array<string,string>
	 */
	private static function placeholders( array $status ): array {
		$start = $status['starts_at'] ? BTCS_Plugin::format_date( $status['starts_at'] ) : '';
		$end   = $status['ends_at'] ? BTCS_Plugin::format_date( $status['ends_at'] ) : '';
		$pairs = array(
			'{start_date}'  => esc_html( $start ),
			'{end_date}'    => esc_html( $end ),
			'{reopen_date}' => esc_html( $end ),
		);
		$more  = apply_filters( 'btcs_message_placeholders', array(), $status );
		foreach ( is_array( $more ) ? $more : array() as $code => $value ) {
			// An add-on's code is used only if it is well-formed and new; its HTML is cut down to what a notice may hold, with every tag closed.
			if ( is_string( $code ) && is_string( $value ) && 1 === preg_match( '/^\{[a-z_]+\}$/', $code ) && ! isset( $pairs[ $code ] ) ) {
				$pairs[ $code ] = force_balance_tags( wp_kses( $value, BTCS_Frontend::notice_html() ) );
			}
		}
		return $pairs;
	}

	/**
	 * The message as plain text, for WooCommerce error notices.
	 *
	 * @param array<string,mixed> $status Store status array.
	 */
	public static function text( array $status ): string {
		return trim( wp_strip_all_tags( self::html( $status ) ) );
	}

	/**
	 * Everything the front end needs to show the current notices. Used for the
	 * server-rendered page and returned by the REST route, so a cached page
	 * can be corrected to match.
	 *
	 * @param array<string,mixed> $status Store status array.
	 * @return array<string,mixed>
	 */
	public static function notice_data( array $status ): array {
		$phase = $status['phase'];
		$grid  = (array) BTCS_Settings::get( 'grid' );
		$shown = BTCS_Status::OPEN !== $phase;
		return array(
			'phase'       => $phase,
			'closed'      => $status['is_closed'],
			// Whether a stale cached page should hide its add-to-cart buttons.
			'stale_hide'  => $status['is_closed'] && ! apply_filters( 'btcs_some_products_stay_on_sale', false ),
			'key'         => $phase . '-' . $status['closure_id'] . '-' . (int) $status['ends_at'],
			'ends'        => $status['ends_at'],
			// When the state next changes by itself, so an open page can ask again then.
			'next'        => $status['next_change_at'],
			'message'     => self::html( $status ),
			'title'       => self::titles()[ $phase ] ?? '',
			'banner'      => $shown && ! empty( $grid[ $phase ]['banner'] ) && BTCS_Settings::get( 'auto_banner' ),
			'dialog'      => $shown && ! empty( $grid[ $phase ]['dialog'] ),
			'dismissible' => ! $status['is_closed'],
		);
	}
}
