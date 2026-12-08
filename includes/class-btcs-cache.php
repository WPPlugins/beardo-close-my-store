<?php
/**
 * Keeps page caches in step with the store's state.
 *
 * Whether the store is open never depends on anything here. This class only
 * notices that the phase has changed since the last request and clears the
 * page cache, so cached pages are rebuilt with the right notices. A few
 * background events are scheduled at each closure's boundaries purely to
 * trigger that check on a fully cached site; if one runs late, the store's
 * state is still right and only the cache clear is delayed.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page-cache transition detection, purging, and Action Scheduler checks.
 */
final class BTCS_Cache {

	const PHASE_OPTION = 'btcs_last_phase';
	const CHECK_HOOK   = 'btcs_transition_check';
	const AS_GROUP     = 'btcs';
	const MAX_EVENTS   = 40;

	/**
	 * Register cache-check and rescheduling hooks.
	 */
	public static function init(): void {
		add_action( 'wp_loaded', array( __CLASS__, 'check' ) );
		add_action( self::CHECK_HOOK, array( __CLASS__, 'check' ) );
		add_action( 'btcs_closures_changed', array( __CLASS__, 'reschedule' ) );
		add_action( 'btcs_settings_changed', array( __CLASS__, 'reschedule' ) );
	}

	/**
	 * Compare the phase with the last one seen and react to a change.
	 *
	 * @return bool Whether the page cache was cleared, so a caller that clears it anyway need not do it twice.
	 */
	public static function check(): bool {
		if ( apply_filters( 'btcs_is_preview', false ) ) {
			return false;
		}
		$phase   = BTCS_Status::phase();
		$last    = get_option( self::PHASE_OPTION );
		$changed = $phase !== $last;
		if ( $changed ) {
			update_option( self::PHASE_OPTION, $phase, true );
			self::purge();
			do_action( 'btcs_phase_changed', $phase, (string) $last );
		}
		return $changed;
	}

	/**
	 * Clear this site's page cache in whichever supported cache plugin is active.
	 * Each call is guarded, so an absent plugin costs nothing.
	 */
	public static function purge(): void {
		if ( function_exists( '\PoweredCache\Utils\clean_site_cache_dir' ) ) {
			\PoweredCache\Utils\clean_site_cache_dir();
		} elseif ( function_exists( 'powered_cache_flush' ) ) {
			powered_cache_flush();
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_posts' ) ) {
			w3tc_flush_posts();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache( get_current_blog_id() );
		}
		// LiteSpeed Cache listens for this action; it does nothing when the plugin is absent.
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		do_action( 'btcs_purge_cache' );
	}

	/**
	 * The moments at which the phase will change, soonest first.
	 *
	 * @param int $now Current Unix timestamp.
	 * @return int[]
	 */
	public static function boundaries( int $now ): array {
		$intervals = BTCS_Closures::intervals( $now );
		$times     = array();
		foreach ( $intervals as $interval ) {
			array_push( $times, $interval['starts'], $interval['ends'] );
		}
		// An add-on with its own phases adds the moments they start and end. Only future whole numbers are kept.
		$more  = apply_filters( 'btcs_phase_boundaries', $times, $now, $intervals );
		$times = array_filter(
			is_array( $more ) ? $more : $times,
			static function ( $time ) use ( $now ): bool {
				return is_int( $time ) && $time > $now;
			}
		);
		$times = array_unique( $times );
		sort( $times );
		return array_slice( $times, 0, self::MAX_EVENTS );
	}

	/** Replace the background checks with ones for the current closures. */
	public static function reschedule(): void {
		// Not while another site's data is switched in: the scheduler belongs to the site being served.
		$unavailable = ! function_exists( 'as_schedule_single_action' ) || ! function_exists( 'as_unschedule_all_actions' );
		if ( $unavailable || ( is_multisite() && ms_is_switched() ) ) {
			return;
		}
		as_unschedule_all_actions( self::CHECK_HOOK, array(), self::AS_GROUP );
		foreach ( self::boundaries( BTCS_Plugin::now() ) as $time ) {
			// One minute late, so the check lands safely after the boundary.
			as_schedule_single_action( $time + MINUTE_IN_SECONDS, self::CHECK_HOOK, array(), self::AS_GROUP );
		}
	}
}
