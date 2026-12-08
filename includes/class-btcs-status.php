<?php
/**
 * Decides whether the store is open or closed right now.
 *
 * The answer is worked out from the clock on every request. Nothing here
 * depends on WP-Cron or on a cached result, so a closure starts and ends on
 * time even on a site with no visitors and no scheduled events.
 *
 * compute() is pure (no WordPress calls) so it can be unit tested on its own.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pure clock-based store status engine.
 */
final class BTCS_Status {

	const OPEN   = 'open';
	const CLOSED = 'closed';

	/** The two phases the plugin knows by itself. An add-on can register more open phases. */
	const CORE_PHASES = array( self::OPEN, self::CLOSED );

	/** Names an add-on's phase may not take: the core phases and the manual-close message key. */
	const RESERVED = array( self::OPEN, self::CLOSED, BTCS_Messages::MANUAL );

	const SOURCE_MANUAL   = 'manual';
	const SOURCE_SCHEDULE = 'schedule';

	const DAY = 86400;

	/**
	 * Per-site result for the request.
	 *
	 * @var array<int,array>|null
	 */
	private static $current = null;

	/**
	 * The store's state for this request.
	 *
	 * @return array{phase:string,is_closed:bool,source:string,closure_id:int,starts_at:?int,ends_at:?int,next_change_at:?int}
	 */
	public static function current(): array {
		$blog = get_current_blog_id();
		if ( ! isset( self::$current[ $blog ] ) ) {
			$now      = BTCS_Plugin::now();
			$settings = BTCS_Settings::all();
			$status   = self::compute( BTCS_Closures::intervals( $now ), $settings, $now );
			$filtered = apply_filters( 'btcs_status', $status, $now );
			// A filtered result is used only if it is still a well-formed status.
			self::$current[ $blog ] = self::is_valid( $filtered ) ? $filtered : $status;
		}
		return self::$current[ $blog ];
	}

	/**
	 * Whether the store is currently closed.
	 */
	public static function is_closed(): bool {
		return self::current()['is_closed'];
	}

	/**
	 * Current store phase slug.
	 */
	public static function phase(): string {
		return self::current()['phase'];
	}

	/**
	 * A phase name as it appears in a CSS class: `closing_soon` becomes `closing-soon`.
	 *
	 * @param string $phase Phase slug.
	 */
	public static function phase_slug( string $phase ): string {
		return str_replace( '_', '-', $phase );
	}

	/** Forget the per-request result after settings or closures change. */
	public static function flush(): void {
		self::$current = null;
	}

	/**
	 * Work out the state at $now.
	 *
	 * Order of precedence: manual close, a closure in progress, open.
	 *
	 * @param array<int,array{id:int,starts:int,ends:int}> $intervals Enabled closures.
	 * @param array<string,mixed>                          $options   manual_closed.
	 * @param int                                          $now       Unix timestamp.
	 * @return array{phase:string,is_closed:bool,source:string,closure_id:int,starts_at:?int,ends_at:?int,next_change_at:?int}
	 */
	public static function compute( array $intervals, array $options, int $now ): array {
		if ( ! empty( $options['manual_closed'] ) ) {
			return self::result( self::CLOSED, self::SOURCE_MANUAL );
		}
		$merged = self::merge( $intervals );
		$active = self::find_active( $merged, $now );
		if ( $active ) {
			return self::result( self::CLOSED, self::SOURCE_SCHEDULE, $active, $active['ends'] );
		}
		$next = self::find_next( $merged, $now );
		return self::result( self::OPEN, '', null, $next ? $next['starts'] : null );
	}

	/**
	 * Extra phases an add-on has registered, for example a notice before a
	 * closure starts. They are always open phases: only `closed` blocks orders.
	 *
	 * Each entry is re-checked here: the name must be a plain key that is not
	 * already taken, and the texts are cleaned like any other notice wording.
	 *
	 * @return array<string,array{label:string,title:string,message:string}> Phase => row label, dialog heading, default message.
	 */
	public static function extra_phases(): array {
		$found = apply_filters( 'btcs_extra_phases', array() );
		$clean = array();
		foreach ( is_array( $found ) ? $found : array() as $phase => $info ) {
			$phase = is_string( $phase ) ? sanitize_key( $phase ) : '';
			if ( '' === $phase || ! is_array( $info ) || in_array( $phase, self::RESERVED, true ) ) {
				continue;
			}
			$clean[ $phase ] = array(
				'label'   => sanitize_text_field( (string) ( $info['label'] ?? $phase ) ),
				'title'   => sanitize_text_field( (string) ( $info['title'] ?? '' ) ),
				'message' => BTCS_Messages::clean( (string) ( $info['message'] ?? '' ) ),
			);
		}
		return $clean;
	}

	/**
	 * Join closures that overlap or touch into single intervals, earliest first.
	 *
	 * @param array<int,array{id:int,starts:int,ends:int}> $intervals Closures.
	 * @return array<int,array{id:int,starts:int,ends:int}>
	 */
	public static function merge( array $intervals ): array {
		usort(
			$intervals,
			static function ( array $a, array $b ): int {
				return $a['starts'] <=> $b['starts'];
			}
		);
		$merged = array();
		foreach ( $intervals as $interval ) {
			$last = count( $merged ) - 1;
			if ( $last >= 0 && $interval['starts'] <= $merged[ $last ]['ends'] ) {
				$merged[ $last ]['ends'] = max( $merged[ $last ]['ends'], $interval['ends'] );
			} else {
				$merged[] = $interval;
			}
		}
		return $merged;
	}

	/**
	 * Take a span of time out of the closures: the part of each closure inside
	 * the span is dropped, and what is left before and after it is kept. This
	 * is how a store reopened early stays open without the schedule being edited.
	 *
	 * @param array<int,array{id:int,starts:int,ends:int}> $intervals Closures.
	 * @param int                                          $from      Start of the span; 0 with $until for none.
	 * @param int                                          $until     End of the span.
	 * @return array<int,array{id:int,starts:int,ends:int}>
	 */
	public static function subtract( array $intervals, int $from, int $until ): array {
		if ( $until <= $from ) {
			return $intervals;
		}
		$kept = array();
		foreach ( $intervals as $interval ) {
			if ( $interval['starts'] < $from ) {
				$kept[] = array_merge( $interval, array( 'ends' => min( $interval['ends'], $from ) ) );
			}
			if ( $interval['ends'] > $until ) {
				$kept[] = array_merge( $interval, array( 'starts' => max( $interval['starts'], $until ) ) );
			}
		}
		return $kept;
	}

	/**
	 * The interval containing $now, if any.
	 *
	 * @param array<int,array{id:int,starts:int,ends:int}> $merged Merged intervals.
	 * @param int                                          $now    Current Unix timestamp.
	 * @return array{id:int,starts:int,ends:int}|null
	 */
	private static function find_active( array $merged, int $now ): ?array {
		foreach ( $merged as $interval ) {
			if ( $interval['starts'] <= $now && $now < $interval['ends'] ) {
				return $interval;
			}
		}
		return null;
	}

	/**
	 * The first interval that starts after $now, if any.
	 *
	 * @param array<int,array{id:int,starts:int,ends:int}> $merged Merged intervals, earliest first.
	 * @param int                                          $now    Current Unix timestamp.
	 * @return array{id:int,starts:int,ends:int}|null
	 */
	private static function find_next( array $merged, int $now ): ?array {
		foreach ( $merged as $interval ) {
			if ( $interval['starts'] > $now ) {
				return $interval;
			}
		}
		return null;
	}

	/**
	 * Build a status array.
	 *
	 * @param string                                 $phase       Active phase slug.
	 * @param string                                 $source      Status source ("manual", "schedule", or '').
	 * @param array{id:int,starts:int,ends:int}|null $interval    Closure the phase relates to.
	 * @param int|null                               $next_change Next transition timestamp, if any.
	 * @return array{phase:string,is_closed:bool,source:string,closure_id:int,starts_at:?int,ends_at:?int,next_change_at:?int}
	 */
	private static function result( string $phase, string $source, ?array $interval = null, ?int $next_change = null ): array {
		return array(
			'phase'          => $phase,
			'is_closed'      => self::CLOSED === $phase,
			'source'         => $source,
			'closure_id'     => $interval ? $interval['id'] : 0,
			'starts_at'      => $interval ? $interval['starts'] : null,
			'ends_at'        => $interval ? $interval['ends'] : null,
			'next_change_at' => $next_change,
		);
	}

	/**
	 * Whether a (possibly filtered) value is a usable status.
	 *
	 * @param mixed $status Candidate.
	 */
	private static function is_valid( $status ): bool {
		$keys = array( 'phase', 'is_closed', 'source', 'closure_id', 'starts_at', 'ends_at', 'next_change_at' );
		return is_array( $status )
			&& ! array_diff( $keys, array_keys( $status ) )
			&& in_array( $status['phase'], array_merge( self::CORE_PHASES, array_keys( self::extra_phases() ) ), true )
			&& ( self::CLOSED === $status['phase'] ) === $status['is_closed'];
	}
}
