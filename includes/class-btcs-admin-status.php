<?php
/**
 * Status tab: whether the store is open, why, what happens next, and the
 * button to close or reopen it by hand.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Status tab renderer showing store state, timing facts, and manual override.
 */
final class BTCS_Admin_Status {

	/**
	 * Render the Status tab cards.
	 */
	public static function render(): void {
		$status = BTCS_Status::current();
		self::state_card( $status );
		self::visitor_card( $status );
	}

	/**
	 * Label for each phase, including any an add-on has registered.
	 *
	 * @return array<string,string>
	 */
	public static function phase_labels(): array {
		$labels = array(
			BTCS_Status::OPEN   => __( 'Open', 'beardo-close-my-store' ),
			BTCS_Status::CLOSED => __( 'Closed', 'beardo-close-my-store' ),
		);
		return $labels + BTCS_Messages::extra( 'label' );
	}

	/**
	 * Render the current store status card.
	 *
	 * @param array<string,mixed> $status Current store status array.
	 */
	private static function state_card( array $status ): void {
		echo '<div class="btcs-card"><h2>' . esc_html__( 'Store status', 'beardo-close-my-store' ) . '</h2>';
		self::summary( $status );
		echo '<div class="btcs-card-foot">';
		self::manual_button();
		echo '</div></div>';
	}

	/**
	 * Open or closed, why, and what happens next. Also used by the dashboard widget.
	 *
	 * @param array<string,mixed> $status Current store status array.
	 */
	public static function summary( array $status ): void {
		printf(
			'<p class="btcs-state"><span class="btcs-pill btcs-pill--%s">%s</span></p>',
			$status['is_closed'] ? 'closed' : 'open',
			esc_html( self::phase_labels()[ $status['phase'] ] ?? self::phase_labels()[ BTCS_Status::OPEN ] )
		);
		echo '<p class="btcs-lead">' . esc_html( self::reason( $status ) ) . '</p>';
		echo '<dl class="btcs-facts">';
		self::fact( __( 'Next change', 'beardo-close-my-store' ), self::next_change( $status ) );
		self::fact(
			__( 'Site time now', 'beardo-close-my-store' ),
			/* translators: 1: current date and time, 2: timezone name. */
			sprintf( __( '%1$s (%2$s)', 'beardo-close-my-store' ), BTCS_Plugin::format_time( BTCS_Plugin::now() ), wp_timezone_string() )
		);
		echo '</dl>';
	}

	/**
	 * Render one definition-list row for a status fact.
	 *
	 * @param string $label Fact label.
	 * @param string $value Fact value.
	 */
	private static function fact( string $label, string $value ): void {
		printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $label ), esc_html( $value ) );
	}

	/**
	 * One sentence saying why the store is in this state.
	 *
	 * @param array<string,mixed> $status Current store status array.
	 */
	private static function reason( array $status ): string {
		$end     = $status['ends_at'] ? BTCS_Plugin::format_time( $status['ends_at'] ) : '';
		$skipped = BTCS_Closures::skipped_until( BTCS_Plugin::now() );
		if ( BTCS_Status::SOURCE_MANUAL === $status['source'] ) {
			$reason = self::manual_reason();
		} elseif ( $status['is_closed'] ) {
			/* translators: %s: date and time. */
			$reason = sprintf( __( 'A scheduled closure is running. The store reopens by itself on %s.', 'beardo-close-my-store' ), $end );
		} elseif ( $skipped > 0 ) {
			/* translators: %s: date and time. */
			$reason = sprintf( __( 'Reopened early by hand. Customers can order as usual, and the schedule is skipped until %s.', 'beardo-close-my-store' ), BTCS_Plugin::format_time( $skipped ) );
		} else {
			$reason = __( 'Customers can order as usual.', 'beardo-close-my-store' );
		}
		$filtered = apply_filters( 'btcs_status_reason', $reason, $status );
		return is_string( $filtered ) ? $filtered : $reason;
	}

	/**
	 * Describe who manually closed the store and when.
	 */
	private static function manual_reason(): string {
		$user = get_userdata( (int) BTCS_Settings::get( 'manual_by' ) );
		$when = (int) BTCS_Settings::get( 'manual_at' );
		if ( ! $user || 0 === $when ) {
			return __( 'Closed by hand. It stays closed until someone reopens it.', 'beardo-close-my-store' );
		}
		/* translators: 1: user name, 2: date and time. */
		return sprintf( __( 'Closed by hand by %1$s on %2$s. It stays closed until someone reopens it.', 'beardo-close-my-store' ), $user->display_name, BTCS_Plugin::format_time( $when ) );
	}

	/**
	 * Describe when the store state next changes.
	 *
	 * @param array<string,mixed> $status Current store status array.
	 */
	private static function next_change( array $status ): string {
		if ( BTCS_Status::SOURCE_MANUAL === $status['source'] ) {
			return __( 'None until the store is reopened by hand', 'beardo-close-my-store' );
		}
		return $status['next_change_at'] ? BTCS_Plugin::format_time( $status['next_change_at'] ) : __( 'Nothing scheduled', 'beardo-close-my-store' );
	}

	/** The close or reopen form. It posts to BTCS_Admin_Actions::handle() like every other form. */
	public static function manual_button(): void {
		$now     = BTCS_Plugin::now();
		$running = BTCS_Closures::running_until( $now ) > 0;
		if ( $running || BTCS_Settings::get( 'manual_closed' ) ) {
			BTCS_Admin_Forms::button( 'reopen_now', array(), __( 'Reopen the store now', 'beardo-close-my-store' ), '', 'button button-primary' );
			$note = $running
				? __( 'Opens straight away and skips the rest of the closure that is running. Later closures still apply.', 'beardo-close-my-store' )
				: __( 'Scheduled closures still apply after reopening.', 'beardo-close-my-store' );
			echo '<span class="btcs-muted">' . esc_html( $note ) . '</span>';
			return;
		}
		BTCS_Admin_Forms::button(
			'close_now',
			array(),
			__( 'Close the store now', 'beardo-close-my-store' ),
			__( 'Close the store now? Customers will not be able to order until you reopen it.', 'beardo-close-my-store' ),
			'button button-primary'
		);
		if ( BTCS_Closures::skipped_until( $now ) > 0 ) {
			BTCS_Admin_Forms::button(
				'resume_schedule',
				array(),
				__( 'Go back to the schedule', 'beardo-close-my-store' ),
				__( 'Go back to the schedule? The store closes again straight away, until the scheduled closure ends.', 'beardo-close-my-store' )
			);
		}
		echo '<span class="btcs-muted">' . esc_html__( 'Closes straight away, with no end date, until you reopen it here.', 'beardo-close-my-store' ) . '</span>';
	}

	/**
	 * What a visitor is being told right now.
	 *
	 * @param array<string,mixed> $status Current store status array.
	 */
	private static function visitor_card( array $status ): void {
		$data = BTCS_Messages::notice_data( $status );
		echo '<div class="btcs-card"><h2>' . esc_html__( 'What visitors see now', 'beardo-close-my-store' ) . '</h2>';
		if ( '' === $data['message'] || ( ! $data['banner'] && ! $data['dialog'] ) ) {
			echo '<p class="btcs-muted">' . esc_html__( 'No notice is showing.', 'beardo-close-my-store' );
			BTCS_Admin_Forms::end_note_card();
			return;
		}
		echo '<p class="btcs-preview">' . esc_html( BTCS_Messages::text( $status ) ) . '</p><p class="btcs-muted">';
		echo esc_html( $data['banner'] ? __( 'Banner: on.', 'beardo-close-my-store' ) : __( 'Banner: off.', 'beardo-close-my-store' ) ) . ' ';
		echo esc_html( $data['dialog'] ? __( 'Pop-up notice: on.', 'beardo-close-my-store' ) : __( 'Pop-up notice: off.', 'beardo-close-my-store' ) );
		printf( ' <a href="%s">%s</a></p></div>', esc_url( BTCS_Plugin::page_url( BTCS_Admin_Page::TAB_NOTICES ) ), esc_html__( 'Change notices', 'beardo-close-my-store' ) );
	}
}
