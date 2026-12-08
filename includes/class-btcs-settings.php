<?php
/**
 * Per-site settings: one option, read through defaults and written through
 * a sanitizer so nothing unexpected is ever stored.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Per-site settings storage, defaults, and sanitization.
 */
final class BTCS_Settings {

	const OPTION = 'btcs_settings';

	/** Colour settings: key => label is built in the admin screen. */
	const COLOR_KEYS = array( 'banner_bg', 'banner_text', 'button_bg', 'button_text' );

	const SURFACES = array( 'banner', 'dialog' );

	/**
	 * Per-site cache for the request.
	 *
	 * @var array<int,array>|null
	 */
	private static $cache = null;

	/**
	 * Phases that can show a notice, in display order: closed, then any an
	 * add-on has registered.
	 *
	 * @return string[]
	 */
	public static function notice_phases(): array {
		return array_merge( array( BTCS_Status::CLOSED ), array_keys( BTCS_Status::extra_phases() ) );
	}

	/**
	 * An add-on's phases whose notice row and wording cannot be changed on the
	 * Notices tab right now. Only a phase an add-on registered can be listed:
	 * the core's own row and messages are always editable.
	 *
	 * @return string[]
	 */
	public static function readonly_phases(): array {
		$found = apply_filters( 'btcs_readonly_notice_phases', array() );
		$names = array_filter( is_array( $found ) ? $found : array(), 'is_string' );
		return array_values( array_intersect( array_keys( BTCS_Status::extra_phases() ), $names ) );
	}

	/**
	 * Where each phase's notice shows until the store owner chooses. Closed
	 * uses both surfaces; an add-on's phase starts with the banner only.
	 *
	 * @return array<string,array<string,bool>>
	 */
	private static function default_grid(): array {
		$grid = array();
		foreach ( self::notice_phases() as $phase ) {
			$grid[ $phase ] = array(
				'banner' => true,
				'dialog' => BTCS_Status::CLOSED === $phase,
			);
		}
		return $grid;
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'manual_closed' => false,
			'manual_by'     => 0,
			'manual_at'     => 0,
			'open_from'     => 0,
			'open_until'    => 0,
			'grid'          => self::default_grid(),
			'messages'      => BTCS_Messages::defaults(),
			'auto_banner'   => true,
			'sticky_banner' => true,
			'colors'        => array_fill_keys( self::COLOR_KEYS, '' ),
			'roles'         => BTCS_Access::DEFAULT_ROLES,
			'keep_data'     => false,
		);
	}

	/**
	 * Stored settings merged over the defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		$blog = get_current_blog_id();
		if ( ! isset( self::$cache[ $blog ] ) ) {
			$stored = get_option( self::OPTION, null );
			if ( ! is_array( $stored ) ) {
				// Nothing saved yet: an add-on may supply starting values. Sanitized like anything else.
				$starter = apply_filters( 'btcs_starter_settings', array() );
				$stored  = is_array( $starter ) ? array_diff_key( $starter, array_flip( array( 'manual_closed', 'manual_by', 'manual_at', 'open_from', 'open_until', 'roles' ) ) ) : array();
			}
			self::$cache[ $blog ] = self::sanitize( $stored );
		}
		return self::$cache[ $blog ];
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( string $key ) {
		return self::all()[ $key ] ?? null;
	}

	/**
	 * Merge changes into the stored settings and save.
	 *
	 * @param array<string,mixed> $changes Keys to change.
	 */
	public static function update( array $changes ): void {
		$settings = self::sanitize( array_merge( self::all(), $changes ) );
		update_option( self::OPTION, $settings, true );
		self::$cache[ get_current_blog_id() ] = $settings;
		BTCS_Status::flush();
		do_action( 'btcs_settings_changed' );
	}

	/** Forget the per-request cache (tests, and after switching sites). */
	public static function flush(): void {
		self::$cache = null;
	}

	/**
	 * Force every value into its expected type and range.
	 *
	 * @param array<string,mixed> $raw Unsanitized settings.
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $raw ): array {
		$defaults = self::defaults();
		$raw      = array_merge( $defaults, $raw );
		// The time a store was reopened early is kept only as a real span: an end that is after its start.
		$from  = absint( $raw['open_from'] );
		$until = absint( $raw['open_until'] );
		$span  = $until > $from;
		return array(
			'manual_closed' => ! empty( $raw['manual_closed'] ),
			'manual_by'     => absint( $raw['manual_by'] ),
			'manual_at'     => absint( $raw['manual_at'] ),
			'open_from'     => $span ? $from : 0,
			'open_until'    => $span ? $until : 0,
			'auto_banner'   => ! empty( $raw['auto_banner'] ),
			'sticky_banner' => ! empty( $raw['sticky_banner'] ),
			'keep_data'     => ! empty( $raw['keep_data'] ),
			'grid'          => self::sanitize_grid( (array) $raw['grid'] ),
			'messages'      => BTCS_Messages::sanitize_all( (array) $raw['messages'] ),
			'colors'        => self::sanitize_colors( (array) $raw['colors'] ),
			'roles'         => array_values( array_unique( array_map( 'sanitize_key', (array) $raw['roles'] ) ) ),
		);
	}

	/**
	 * Sanitize the notice visibility grid per phase and surface.
	 *
	 * @param array<string,mixed> $grid Raw grid.
	 * @return array<string,array<string,bool>>
	 */
	private static function sanitize_grid( array $grid ): array {
		$clean = array();
		// A phase with nothing stored yet (an add-on just switched on) starts from the default.
		foreach ( self::default_grid() as $phase => $default ) {
			foreach ( self::SURFACES as $surface ) {
				$clean[ $phase ][ $surface ] = isset( $grid[ $phase ] ) ? ! empty( $grid[ $phase ][ $surface ] ) : $default[ $surface ];
			}
		}
		return $clean;
	}

	/**
	 * Sanitize the configured hex colour overrides.
	 *
	 * @param array<string,mixed> $colors Raw colours.
	 * @return array<string,string> Hex colours, or '' to inherit from the theme.
	 */
	private static function sanitize_colors( array $colors ): array {
		$clean = array();
		foreach ( self::COLOR_KEYS as $key ) {
			$clean[ $key ] = (string) sanitize_hex_color( (string) ( $colors[ $key ] ?? '' ) );
		}
		return $clean;
	}
}
