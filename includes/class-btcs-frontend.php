<?php
/**
 * The banner and the dialog notice on the public site.
 *
 * Both are printed by the server for the state at the time the page was
 * built. The script then asks the status route for the live state and
 * corrects the page if a cache served an older copy.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end assets, body classes, banner, and dialog notice output.
 */
final class BTCS_Frontend {

	const HANDLE = 'btcs-frontend';

	/** Colour settings that are read together: background => the text shown on it. */
	const COLOR_PAIRS = array(
		'banner_bg' => 'banner_text',
		'button_bg' => 'button_text',
	);

	/**
	 * Whether the banner has been printed on this page.
	 *
	 * @var bool
	 */
	private static $banner_printed = false;

	/**
	 * Register front-end asset, body class, banner, and footer hooks.
	 */
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_body_open', array( __CLASS__, 'banner' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 5 );
	}

	/** Notice data for this page. */
	private static function data(): array {
		return BTCS_Messages::notice_data( BTCS_Status::current() );
	}

	/**
	 * Enqueue front-end styles, script, and localized configuration.
	 */
	public static function assets(): void {
		wp_enqueue_style( self::HANDLE, plugins_url( 'assets/css/frontend.css', BTCS_FILE ), array(), BTCS_VERSION );
		wp_add_inline_style( self::HANDLE, self::color_css() );
		wp_enqueue_script( self::HANDLE, plugins_url( 'assets/js/frontend.js', BTCS_FILE ), array(), BTCS_VERSION, array( 'in_footer' => true ) );
		$config = array(
			'statusUrl' => esc_url_raw( BTCS_Rest::url() ),
			'notice'    => self::data(),
			'sticky'    => (bool) BTCS_Settings::get( 'sticky_banner' ),
			'text'      => array(
				'region'   => __( 'Store notice', 'beardo-close-my-store' ),
				'dismiss'  => __( 'Dismiss notice', 'beardo-close-my-store' ),
				'ok'       => __( 'OK', 'beardo-close-my-store' ),
				'reopened' => __( 'The store is open again.', 'beardo-close-my-store' ),
			),
		);
		// A date preview turns the live check off so the previewed state stays on screen.
		if ( apply_filters( 'btcs_is_preview', false ) ) {
			$config['statusUrl'] = '';
		}
		wp_localize_script( self::HANDLE, 'btcsData', $config );
	}

	/**
	 * Colour overrides as CSS custom properties. A background and its text are
	 * always set together: when only one of a pair was chosen, the other is
	 * black or white, whichever is easier to read, and never a theme colour
	 * that might not go with it. A pair with nothing chosen is left to the
	 * stylesheet.
	 */
	public static function color_css(): string {
		$colors = array();
		foreach ( (array) BTCS_Settings::get( 'colors' ) as $key => $color ) {
			$color = sanitize_hex_color( (string) $color );
			if ( $color && in_array( $key, BTCS_Settings::COLOR_KEYS, true ) ) {
				$colors[ $key ] = $color;
			}
		}
		foreach ( self::COLOR_PAIRS as $background => $text ) {
			$chosen = array_intersect_key( $colors, array_flip( array( $background, $text ) ) );
			if ( 1 === count( $chosen ) ) {
				$colors[ isset( $colors[ $background ] ) ? $text : $background ] = self::readable_on( (string) reset( $chosen ) );
			}
		}
		$rules = '';
		foreach ( $colors as $key => $color ) {
			$rules .= '--btcs-' . str_replace( '_', '-', $key ) . ':' . $color . ';';
		}
		return '' === $rules ? '' : ':root{' . $rules . '}';
	}

	/**
	 * Black or white, whichever has the higher contrast with a colour (the
	 * WCAG contrast ratio, worked out from the colour's relative luminance).
	 *
	 * @param string $hex A hex colour that sanitize_hex_color() accepted: # and 3 or 6 digits.
	 */
	private static function readable_on( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$luminance = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $index => $weight ) {
			$channel    = hexdec( substr( $hex, 2 * $index, 2 ) ) / 255;
			$luminance += $weight * ( $channel <= 0.04045 ? $channel / 12.92 : ( ( $channel + 0.055 ) / 1.055 ) ** 2.4 );
		}
		// Black's ratio is (L + 0.05) / 0.05 and white's is 1.05 / (L + 0.05); they are equal at L = 0.179.
		return $luminance > 0.179 ? '#000' : '#fff';
	}

	/**
	 * Mark the page with the phase, for a theme's own styles: `btcs-phase-open`,
	 * `btcs-phase-closed` or `btcs-phase-{name}` for an add-on's phase, plus
	 * `btcs-closed` while orders are refused. The script keeps both in step
	 * when it corrects a cached page.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function body_class( $classes ): array {
		$classes   = (array) $classes;
		$classes[] = 'btcs-phase-' . BTCS_Status::phase_slug( BTCS_Status::phase() );
		if ( BTCS_Status::is_closed() ) {
			$classes[] = 'btcs-closed';
		}
		return $classes;
	}

	/** Print the banner at the top of the page. */
	public static function banner(): void {
		$data = self::data();
		if ( self::$banner_printed || ! $data['banner'] || '' === $data['message'] ) {
			return;
		}
		self::$banner_printed = true;
		echo self::banner_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in banner_html().
	}

	/** Themes without wp_body_open get the banner here; the dialog always prints here. */
	public static function footer(): void {
		self::banner();
		$data = self::data();
		if ( $data['dialog'] && '' !== $data['message'] ) {
			echo self::dialog_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in dialog_html().
		}
	}

	/**
	 * Banner markup.
	 *
	 * @param array<string,mixed> $data Notice data.
	 */
	public static function banner_html( array $data ): string {
		$classes = 'btcs-bar btcs-bar--' . BTCS_Status::phase_slug( (string) $data['phase'] );
		if ( BTCS_Settings::get( 'sticky_banner' ) ) {
			$classes .= ' btcs-bar--sticky';
		}
		$dismiss = '';
		if ( $data['dismissible'] ) {
			$dismiss = sprintf(
				'<button type="button" class="btcs-bar__close" data-btcs-dismiss aria-label="%s"><span aria-hidden="true">&times;</span></button>',
				esc_attr__( 'Dismiss notice', 'beardo-close-my-store' )
			);
		}
		return sprintf(
			'<div class="%s" id="btcs-bar" role="region" aria-label="%s" data-btcs-key="%s"><p class="btcs-bar__text">%s</p>%s</div>',
			esc_attr( $classes ),
			esc_attr__( 'Store notice', 'beardo-close-my-store' ),
			esc_attr( $data['key'] ),
			wp_kses( $data['message'], self::notice_html() ),
			$dismiss
		);
	}

	/**
	 * Dialog markup. It stays closed until the script opens it, once per visit.
	 *
	 * @param array<string,mixed> $data Notice data.
	 */
	public static function dialog_html( array $data ): string {
		return sprintf(
			'<dialog class="btcs-box" id="btcs-box" aria-labelledby="btcs-box-title" data-btcs-key="%s"><div class="btcs-box__icon" aria-hidden="true"></div><h2 class="btcs-box__title" id="btcs-box-title">%s</h2><p class="btcs-box__text">%s</p><form method="dialog"><button class="btcs-box__button">%s</button></form></dialog>',
			esc_attr( $data['key'] ),
			esc_html( $data['title'] ),
			wp_kses( $data['message'], self::notice_html() ),
			esc_html__( 'OK', 'beardo-close-my-store' )
		);
	}

	/** Message tags, plus a classed span so an add-on's placeholder can mark up its text. */
	public static function notice_html(): array {
		$allowed         = BTCS_Messages::allowed_html();
		$allowed['span'] = array( 'class' => true );
		return $allowed;
	}
}
