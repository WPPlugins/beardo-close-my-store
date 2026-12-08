<?php
/**
 * Scheduled closures: one row per closure, in a table of this site's own.
 * Times are stored in UTC.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Scheduled closure data access and caching.
 */
final class BTCS_Closures {

	const CACHE_GROUP = 'btcs';
	const DATE_FORMAT = 'Y-m-d H:i:s';
	const TITLE_MAX   = 190;

	/** This site's table name. */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'btcs_closures';
	}

	/** Cache key, scoped to the site the rows came from. */
	private static function cache_key(): string {
		return 'closures_' . get_current_blog_id();
	}

	/**
	 * Every closure, newest start first. Each row has integer start and end
	 * timestamps next to the stored strings.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all(): array {
		global $wpdb;
		$rows = wp_cache_get( self::cache_key(), self::CACHE_GROUP );
		if ( ! is_array( $rows ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table; result cached below.
			$found = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY starts_at DESC', self::table() ), ARRAY_A );
			$rows  = array_map( array( __CLASS__, 'hydrate' ), is_array( $found ) ? $found : array() );
			wp_cache_set( self::cache_key(), $rows, self::CACHE_GROUP );
		}
		return $rows;
	}

	/**
	 * One closure, or null.
	 *
	 * @param int $id Closure ID.
	 * @return array<string,mixed>|null
	 */
	public static function get( int $id ): ?array {
		foreach ( self::all() as $row ) {
			if ( $row['id'] === $id ) {
				return $row;
			}
		}
		return null;
	}

	/**
	 * Enabled closures as start/end intervals for the status engine, without
	 * the time the store was reopened early.
	 *
	 * @param int $now Current Unix timestamp.
	 * @return array<int,array{id:int,starts:int,ends:int}>
	 */
	public static function intervals( int $now ): array {
		return BTCS_Status::subtract( self::scheduled( $now ), (int) BTCS_Settings::get( 'open_from' ), (int) BTCS_Settings::get( 'open_until' ) );
	}

	/**
	 * When the scheduled closure that is closing the store right now ends; 0
	 * when no scheduled closure is closing it.
	 *
	 * @param int $now Current Unix timestamp.
	 */
	public static function running_until( int $now ): int {
		return (int) BTCS_Status::compute( self::intervals( $now ), array(), $now )['ends_at'];
	}

	/**
	 * When the schedule takes over again after the store was reopened early; 0
	 * when the store is not being kept open through a scheduled closure.
	 *
	 * @param int $now Current Unix timestamp.
	 */
	public static function skipped_until( int $now ): int {
		$from  = (int) BTCS_Settings::get( 'open_from' );
		$until = (int) BTCS_Settings::get( 'open_until' );
		if ( $now < $from || $now >= $until ) {
			return 0;
		}
		return BTCS_Status::compute( self::scheduled( $now ), array(), $now )['is_closed'] ? $until : 0;
	}

	/**
	 * Enabled closures exactly as scheduled.
	 *
	 * The filter lets an add-on expand repeating closures into the occurrence
	 * nearest to now; whatever comes back is re-checked before it is trusted.
	 *
	 * @param int $now Current Unix timestamp.
	 * @return array<int,array{id:int,starts:int,ends:int}>
	 */
	private static function scheduled( int $now ): array {
		$intervals = array();
		foreach ( self::all() as $row ) {
			if ( $row['enabled'] ) {
				$intervals[] = array(
					'id'     => $row['id'],
					'starts' => $row['starts'],
					'ends'   => $row['ends'],
				);
			}
		}
		$filtered = apply_filters( 'btcs_closure_intervals', $intervals, self::all(), $now );
		return self::valid_intervals( is_array( $filtered ) ? $filtered : $intervals );
	}

	/**
	 * Keep only well-formed intervals.
	 *
	 * @param array<int,mixed> $intervals Candidate intervals.
	 * @return array<int,array{id:int,starts:int,ends:int}>
	 */
	private static function valid_intervals( array $intervals ): array {
		$valid = array();
		foreach ( $intervals as $interval ) {
			if ( isset( $interval['id'], $interval['starts'], $interval['ends'] ) && (int) $interval['ends'] > (int) $interval['starts'] ) {
				$valid[] = array(
					'id'     => (int) $interval['id'],
					'starts' => (int) $interval['starts'],
					'ends'   => (int) $interval['ends'],
				);
			}
		}
		return $valid;
	}

	/**
	 * Add a closure, or update it when $id is given.
	 *
	 * @param string $title  Admin label for the closure.
	 * @param int    $starts UTC start timestamp.
	 * @param int    $ends   UTC end timestamp.
	 * @param int    $id     Closure ID to update, or 0 to insert a new row.
	 * @return int Closure ID, or 0 when nothing was saved.
	 */
	public static function save( string $title, int $starts, int $ends, int $id = 0 ): int {
		global $wpdb;
		if ( $ends <= $starts ) {
			return 0;
		}
		$now  = gmdate( self::DATE_FORMAT );
		$data = array(
			'title'      => mb_substr( sanitize_text_field( $title ), 0, self::TITLE_MAX ),
			'starts_at'  => gmdate( self::DATE_FORMAT, $starts ),
			'ends_at'    => gmdate( self::DATE_FORMAT, $ends ),
			'updated_at' => $now,
		);
		if ( $id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table; cache cleared below.
			$saved = false !== $wpdb->update( self::table(), $data, array( 'id' => $id ) );
		} else {
			$data['created_at'] = $now;
			$data['created_by'] = get_current_user_id();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table.
			$saved = (bool) $wpdb->insert( self::table(), $data );
			$id    = (int) $wpdb->insert_id;
		}
		self::changed();
		return $saved ? $id : 0;
	}

	/**
	 * Enable or disable a closure.
	 *
	 * @param int  $id      Closure ID.
	 * @param bool $enabled Whether the closure is enabled.
	 */
	public static function set_enabled( int $id, bool $enabled ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table; cache cleared below.
		$wpdb->update(
			self::table(),
			array(
				'enabled'    => $enabled ? 1 : 0,
				'updated_at' => gmdate( self::DATE_FORMAT ),
			),
			array( 'id' => $id )
		);
		self::changed();
	}

	/**
	 * Set the columns an add-on owns: how the closure repeats and its
	 * per-closure overrides. The core only ever stores 'none' and null.
	 *
	 * @param int                      $id         Closure ID.
	 * @param string                   $recurrence Recurrence rule slug.
	 * @param array<string,mixed>|null $overrides  Overrides, stored as JSON.
	 */
	public static function set_extras( int $id, string $recurrence, ?array $overrides ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table; cache cleared below.
		$wpdb->update(
			self::table(),
			array(
				'recurrence' => mb_substr( sanitize_key( $recurrence ), 0, 20 ),
				'overrides'  => $overrides ? wp_json_encode( $overrides ) : null,
			),
			array( 'id' => $id )
		);
		self::changed();
	}

	/**
	 * Delete a closure row.
	 *
	 * @param int $id Closure ID.
	 */
	public static function delete( int $id ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table; cache cleared below.
		$wpdb->delete( self::table(), array( 'id' => $id ) );
		self::changed();
	}

	/** After any write: drop the cached rows and let listeners react. */
	private static function changed(): void {
		wp_cache_delete( self::cache_key(), self::CACHE_GROUP );
		BTCS_Status::flush();
		do_action( 'btcs_closures_changed' );
	}

	/**
	 * Cast a database row to its types and add start/end timestamps.
	 *
	 * @param array<string,mixed> $row Database row.
	 * @return array<string,mixed>
	 */
	private static function hydrate( array $row ): array {
		$row['id']         = (int) $row['id'];
		$row['enabled']    = (bool) $row['enabled'];
		$row['created_by'] = (int) $row['created_by'];
		$row['starts']     = (int) strtotime( $row['starts_at'] . ' UTC' );
		$row['ends']       = (int) strtotime( $row['ends_at'] . ' UTC' );
		$overrides         = json_decode( (string) ( $row['overrides'] ?? '' ), true );
		$row['overrides']  = is_array( $overrides ) ? $overrides : array();
		return $row;
	}
}
