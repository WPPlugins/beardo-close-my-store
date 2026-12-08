<?php
/**
 * Handles every form on the admin screen.
 *
 * One entry point: the action name is checked against a fixed list, then the
 * nonce, then the capability, and only then does the handler run.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Central admin-post handler for every form on the plugin's admin screens.
 */
final class BTCS_Admin_Actions {

	const POST_ACTION = 'btcs_action';
	const FIELD_DO    = 'btcs_do';
	const FIELD_NONCE = 'btcs_nonce';
	const FIELD_ID    = 'btcs_id';
	const NOTICE_ARG  = 'btcs_notice';
	const NOT_FOUND   = 'not_found';
	const BAD_DATES   = 'bad_dates';
	const FIELD_TITLE = 'btcs_title';
	const FIELD_START = 'btcs_starts';
	const FIELD_END   = 'btcs_ends';
	const FORM_ANCHOR = 'btcs-closure-form';

	/** Results of a closure save after which the form comes back with what was typed. */
	const KEPT = array( self::BAD_DATES, 'save_failed' );

	/** Transient that holds one user's rejected closure form; the user ID is added. */
	const REJECTED = 'btcs_rejected_closure_';

	/** How long a rejected form is kept, in seconds. It is read once, on the page that follows. */
	const REJECTED_TTL = 300;

	/** Action => tab to return to. Actions in ADMIN_ONLY need the admin capability. */
	const ACTIONS = array(
		'close_now'       => BTCS_Admin_Page::TAB_STATUS,
		'reopen_now'      => BTCS_Admin_Page::TAB_STATUS,
		'resume_schedule' => BTCS_Admin_Page::TAB_STATUS,
		'closure_save'    => BTCS_Admin_Page::TAB_SCHEDULE,
		'closure_toggle'  => BTCS_Admin_Page::TAB_SCHEDULE,
		'closure_delete'  => BTCS_Admin_Page::TAB_SCHEDULE,
		'notices_save'    => BTCS_Admin_Page::TAB_NOTICES,
		'access_save'     => BTCS_Admin_Page::TAB_SETTINGS,
		'data_save'       => BTCS_Admin_Page::TAB_SETTINGS,
	);

	const ADMIN_ONLY = array( 'access_save', 'data_save' );

	/**
	 * Register the admin-post action hook.
	 */
	public static function init(): void {
		add_action( 'admin_post_' . self::POST_ACTION, array( __CLASS__, 'handle' ) );
	}

	/**
	 * Build the nonce action name for a given admin action.
	 *
	 * @param string $action Action key from self::ACTIONS.
	 */
	public static function nonce_action( string $action ): string {
		return 'btcs_' . $action;
	}

	/**
	 * Verify the action, nonce, and capability, then run the handler and redirect.
	 */
	public static function handle(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the action name selects which nonce is verified on the next line.
		$action = sanitize_key( wp_unslash( $_POST[ self::FIELD_DO ] ?? '' ) );
		if ( ! isset( self::ACTIONS[ $action ] ) ) {
			wp_die( esc_html__( 'Unknown action.', 'beardo-close-my-store' ), '', array( 'response' => 400 ) );
		}
		check_admin_referer( self::nonce_action( $action ), self::FIELD_NONCE );
		$allowed = in_array( $action, self::ADMIN_ONLY, true ) ? BTCS_Access::can_administer() : BTCS_Access::can_manage();
		if ( ! $allowed ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'beardo-close-my-store' ), '', array( 'response' => 403 ) );
		}
		$notice = call_user_func( array( __CLASS__, $action ) );
		do_action( 'btcs_admin_action_done', $action, $notice );
		BTCS_Cache::check();
		BTCS_Cache::purge();
		wp_safe_redirect( self::return_url( $action, (string) $notice ) );
		exit;
	}

	/**
	 * Where a finished action goes back to. A rejected closure returns to its form, still editing the same closure.
	 *
	 * @param string $action Action key that was handled.
	 * @param string $notice Notice code returned by the action handler.
	 */
	private static function return_url( string $action, string $notice ): string {
		$url = add_query_arg( self::NOTICE_ARG, $notice, BTCS_Plugin::page_url( self::ACTIONS[ $action ] ) );
		if ( 'closure_save' !== $action || ! in_array( $notice, self::KEPT, true ) ) {
			return $url;
		}
		$id = absint( self::text( self::FIELD_ID ) );
		if ( $id > 0 ) {
			$url = add_query_arg( 'edit', $id, $url );
		}
		return $url . '#' . self::FORM_ANCHOR;
	}

	/**
	 * A posted text value. The nonce was verified in handle().
	 *
	 * @param string $field POST field name.
	 */
	private static function text( string $field ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return sanitize_text_field( wp_unslash( $_POST[ $field ] ?? '' ) );
	}

	/**
	 * Whether a posted tick box was ticked. The nonce was verified in handle().
	 *
	 * @param string $field POST field name.
	 */
	private static function ticked( string $field ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return ! empty( $_POST[ $field ] );
	}

	/**
	 * A date and time typed in the site's timezone, as a timestamp; 0 when invalid.
	 *
	 * @param string $field POST field name.
	 */
	private static function local_time( string $field ): int {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', self::text( $field ), wp_timezone() );
		return $date ? $date->getTimestamp() : 0;
	}

	/**
	 * A date and time as typed, kept only when it has the shape the date field sends; otherwise empty.
	 *
	 * @param string $value Raw datetime-local string.
	 */
	private static function local_text( string $value ): string {
		return 1 === preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ? $value : '';
	}

	/**
	 * The parts of a rejected closure form that are kept, cleaned. Used when
	 * storing and again when reading, so nothing else can come back out.
	 *
	 * @param array<string,mixed> $raw Form values.
	 * @return array{id:int,title:string,starts:string,ends:string,code:string}
	 */
	private static function rejected_shape( array $raw ): array {
		$code = sanitize_key( (string) ( $raw['code'] ?? '' ) );
		return array(
			'id'     => absint( $raw['id'] ?? 0 ),
			'title'  => mb_substr( sanitize_text_field( (string) ( $raw['title'] ?? '' ) ), 0, BTCS_Closures::TITLE_MAX ),
			'starts' => self::local_text( (string) ( $raw['starts'] ?? '' ) ),
			'ends'   => self::local_text( (string) ( $raw['ends'] ?? '' ) ),
			'code'   => in_array( $code, self::KEPT, true ) ? $code : '',
		);
	}

	/**
	 * Keep what was typed in a rejected closure form for the page that follows. The nonce was verified in handle().
	 *
	 * @param int    $id   Closure ID being edited, or 0 for a new closure.
	 * @param string $code Rejection notice code.
	 */
	private static function keep_rejected( int $id, string $code ): void {
		$kept = self::rejected_shape(
			array(
				'id'     => $id,
				'title'  => self::text( self::FIELD_TITLE ),
				'starts' => self::text( self::FIELD_START ),
				'ends'   => self::text( self::FIELD_END ),
				'code'   => $code,
			)
		);
		set_transient( self::REJECTED . get_current_user_id(), $kept, self::REJECTED_TTL );
	}

	/**
	 * The current user's rejected closure form, once: it is deleted as it is
	 * read. Null when there is none or it belongs to a different result.
	 *
	 * @param string $code Result code the page is showing.
	 * @return array{id:int,title:string,starts:string,ends:string,code:string}|null
	 */
	public static function take_rejected( string $code ): ?array {
		$name = self::REJECTED . get_current_user_id();
		$kept = get_transient( $name );
		if ( false === $kept ) {
			return null;
		}
		delete_transient( $name );
		$kept = is_array( $kept ) ? self::rejected_shape( $kept ) : null;
		return $kept && '' !== $kept['code'] && $kept['code'] === $code ? $kept : null;
	}

	/**
	 * Manually close the store now.
	 */
	private static function close_now(): string {
		BTCS_Settings::update(
			array(
				'manual_closed' => true,
				'manual_by'     => get_current_user_id(),
				'manual_at'     => time(),
			)
		);
		return 'closed_now';
	}

	/**
	 * Reopen the store, whether it was closed by hand, by the schedule, or both.
	 *
	 * A scheduled closure that is running is not edited: the rest of it is
	 * skipped, from now until the moment it would have ended.
	 */
	private static function reopen_now(): string {
		$now   = BTCS_Plugin::now();
		$until = BTCS_Closures::running_until( $now );
		// Who closed the store and when is only shown while it is closed; the next close writes both again.
		$changes = array( 'manual_closed' => false );
		if ( $until > $now ) {
			$changes['open_from']  = $now;
			$changes['open_until'] = $until;
		}
		BTCS_Settings::update( $changes );
		return $until > $now ? 'reopened_early' : 'reopened_now';
	}

	/**
	 * Undo an early reopening: the schedule applies again from now.
	 */
	private static function resume_schedule(): string {
		BTCS_Settings::update(
			array(
				'open_from'  => 0,
				'open_until' => 0,
			)
		);
		return 'schedule_resumed';
	}

	/**
	 * Validate and save a scheduled closure.
	 */
	private static function closure_save(): string {
		$id       = absint( self::text( self::FIELD_ID ) );
		$starts   = self::local_time( self::FIELD_START );
		$ends     = self::local_time( self::FIELD_END );
		$existing = $id > 0 ? BTCS_Closures::get( $id ) : null;
		if ( $id > 0 && ! $existing ) {
			$notice = self::NOT_FOUND;
		} elseif ( 0 === $starts || $ends <= $starts ) {
			$notice = self::BAD_DATES;
		} else {
			$saved  = BTCS_Closures::save( self::text( self::FIELD_TITLE ), $starts, $ends, $id );
			$notice = $saved ? 'closure_saved' : 'save_failed';
			if ( $saved ) {
				// The nonce and capability were checked in handle(); add-ons read their own fields here.
				do_action( 'btcs_closure_saved', $saved );
			}
		}
		if ( in_array( $notice, self::KEPT, true ) ) {
			self::keep_rejected( $id, $notice );
		}
		return $notice;
	}

	/**
	 * Switch a closure on or off.
	 */
	private static function closure_toggle(): string {
		$closure = BTCS_Closures::get( absint( self::text( self::FIELD_ID ) ) );
		if ( ! $closure ) {
			return self::NOT_FOUND;
		}
		BTCS_Closures::set_enabled( $closure['id'], ! $closure['enabled'] );
		return $closure['enabled'] ? 'closure_disabled' : 'closure_enabled';
	}

	/**
	 * Delete a scheduled closure.
	 */
	private static function closure_delete(): string {
		$closure = BTCS_Closures::get( absint( self::text( self::FIELD_ID ) ) );
		if ( ! $closure ) {
			return self::NOT_FOUND;
		}
		BTCS_Closures::delete( $closure['id'] );
		return 'closure_deleted';
	}

	/**
	 * Save notice visibility, messages, and appearance settings.
	 */
	private static function notices_save(): string {
		$grid     = array();
		$messages = array();
		$colors   = array();
		foreach ( BTCS_Settings::notice_phases() as $phase ) {
			foreach ( BTCS_Settings::SURFACES as $surface ) {
				$grid[ $phase ][ $surface ] = self::ticked( 'btcs_grid_' . $phase . '_' . $surface );
			}
		}
		foreach ( array_keys( BTCS_Messages::defaults() ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle(); cleaned by BTCS_Messages::sanitize_all().
			$messages[ $key ] = wp_kses( wp_unslash( $_POST[ 'btcs_message_' . $key ] ?? '' ), BTCS_Messages::allowed_html() );
		}
		foreach ( BTCS_Settings::COLOR_KEYS as $key ) {
			$colors[ $key ] = self::text( 'btcs_color_' . $key );
		}
		// A phase its add-on has made read-only keeps what is stored, whatever was posted.
		$stored = BTCS_Settings::all();
		foreach ( BTCS_Settings::readonly_phases() as $phase ) {
			$grid[ $phase ]     = $stored['grid'][ $phase ];
			$messages[ $phase ] = $stored['messages'][ $phase ];
		}
		// The nonce and capability were checked in handle(). Add-ons save their own fields here,
		// before the core's, so the cache checks rescheduled by the update below use the new values.
		do_action( 'btcs_notices_save' );
		BTCS_Settings::update(
			array(
				'grid'          => $grid,
				'messages'      => $messages,
				'colors'        => $colors,
				'auto_banner'   => self::ticked( 'btcs_auto_banner' ),
				'sticky_banner' => self::ticked( 'btcs_sticky_banner' ),
			)
		);
		return 'notices_saved';
	}

	/** Save the allowed roles: only roles this site actually offers are kept. */
	private static function access_save(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle().
		$posted = array_map( 'sanitize_key', (array) wp_unslash( $_POST['btcs_roles'] ?? array() ) );
		$roles  = array_values( array_intersect( $posted, array_keys( BTCS_Access::eligible_roles() ) ) );
		BTCS_Settings::update( array( 'roles' => $roles ) );
		return 'access_saved';
	}

	/**
	 * Save the uninstall data-retention preference.
	 */
	private static function data_save(): string {
		BTCS_Settings::update( array( 'keep_data' => self::ticked( 'btcs_keep_data' ) ) );
		return 'data_saved';
	}
}
