<?php
/**
 * Schedule tab: the list of closures and the form to add or edit one.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Schedule tab renderer for listing, adding, and editing closures.
 */
final class BTCS_Admin_Schedule {

	/** The note under the time fields that names the timezone; both fields point to it. */
	const TIME_NOTE_ID = 'btcs-time-note';

	/** The error printed under the time fields when the dates were rejected; both fields point to it. */
	const DATES_ERROR_ID = 'btcs-dates-error';

	/** The hint under the Name field. */
	const TITLE_NOTE_ID = 'btcs-title-note';

	/**
	 * Render the Schedule tab.
	 */
	public static function render(): void {
		$now = BTCS_Plugin::now();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		$editing  = BTCS_Closures::get( absint( wp_unslash( $_GET['edit'] ?? 0 ) ) );
		$rejected = BTCS_Admin_Actions::take_rejected( sanitize_key( wp_unslash( $_GET[ BTCS_Admin_Actions::NOTICE_ARG ] ?? '' ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		self::list_card( $now );
		self::form_card( $editing, $now, $rejected );
	}

	/**
	 * Render the scheduled closures list card.
	 *
	 * @param int $now Current Unix timestamp.
	 */
	private static function list_card( int $now ): void {
		$closures = BTCS_Closures::all();
		echo '<div class="btcs-card"><h2>' . esc_html__( 'Scheduled closures', 'beardo-close-my-store' ) . '</h2>';
		if ( ! $closures ) {
			echo '<p class="btcs-muted">' . esc_html__( 'Nothing is scheduled. Add a closure below and the store will close and reopen by itself.', 'beardo-close-my-store' );
			BTCS_Admin_Forms::end_note_card();
			return;
		}
		printf(
			'<div class="btcs-table-wrap"><table class="widefat btcs-table"><thead><tr><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th></tr></thead><tbody>',
			esc_html__( 'Closure', 'beardo-close-my-store' ),
			esc_html__( 'Closes', 'beardo-close-my-store' ),
			esc_html__( 'Reopens', 'beardo-close-my-store' ),
			esc_html__( 'State', 'beardo-close-my-store' ),
			esc_html__( 'Actions', 'beardo-close-my-store' )
		);
		foreach ( $closures as $closure ) {
			self::row( $closure, $now );
		}
		echo '</tbody></table></div><p class="btcs-muted btcs-table-note">';
		/* translators: %s: timezone name. */
		echo esc_html( sprintf( __( 'Times are in the site timezone (%s).', 'beardo-close-my-store' ), self::timezone_label() ) );
		BTCS_Admin_Forms::end_note_card();
	}

	/** The site's timezone by name; a plain offset such as "+00:00" is shown as "UTC+00:00". */
	private static function timezone_label(): string {
		$timezone = wp_timezone_string();
		return 1 === preg_match( '/^[+-]/', $timezone ) ? 'UTC' . $timezone : $timezone;
	}

	/**
	 * State of a closure: [ css modifier, label ].
	 *
	 * @param array<string,mixed> $closure Closure row.
	 * @param int                 $now     Current Unix timestamp.
	 * @return array{0:string,1:string}
	 */
	private static function state( array $closure, int $now ): array {
		if ( ! $closure['enabled'] ) {
			$state = array( 'off', __( 'Switched off', 'beardo-close-my-store' ) );
		} elseif ( $closure['ends'] <= $now ) {
			$state = array( 'off', __( 'Ended', 'beardo-close-my-store' ) );
		} elseif ( $closure['starts'] <= $now ) {
			$state = BTCS_Closures::skipped_until( $now ) > 0
				? array( 'off', __( 'Reopened early', 'beardo-close-my-store' ) )
				: array( 'closed', __( 'Running now', 'beardo-close-my-store' ) );
		} else {
			$state = array( 'open', __( 'Upcoming', 'beardo-close-my-store' ) );
		}
		return $state;
	}

	/**
	 * A table cell's time: the date, then the time on its own line. Returns escaped HTML.
	 *
	 * @param int $timestamp UTC Unix timestamp.
	 */
	private static function when( int $timestamp ): string {
		return sprintf(
			'<time datetime="%s">%s<br><span class="btcs-muted">%s</span></time>',
			esc_attr( wp_date( 'c', $timestamp ) ),
			esc_html( BTCS_Plugin::format_date( $timestamp ) ),
			esc_html( wp_date( get_option( 'time_format' ), $timestamp ) )
		);
	}

	/**
	 * Render a single closure table row.
	 *
	 * @param array<string,mixed> $closure Closure row.
	 * @param int                 $now     Current Unix timestamp.
	 */
	private static function row( array $closure, int $now ): void {
		// An add-on can show a repeating closure by its next occurrence.
		$shown = apply_filters( 'btcs_closure_display', $closure, $now );
		if ( is_array( $shown ) && isset( $shown['starts'], $shown['ends'], $shown['title'] ) ) {
			$closure['starts'] = (int) $shown['starts'];
			$closure['ends']   = (int) $shown['ends'];
			$closure['title']  = sanitize_text_field( (string) $shown['title'] );
		}
		$state  = self::state( $closure, $now );
		$title  = '' === $closure['title'] ? __( '(no name)', 'beardo-close-my-store' ) : $closure['title'];
		$hidden = array( BTCS_Admin_Actions::FIELD_ID => (string) $closure['id'] );
		$small  = 'button button-small';
		printf(
			'<tr><th scope="row" class="btcs-name">%s</th><td>%s</td><td>%s</td><td><span class="btcs-pill btcs-pill--%s">%s</span></td><td class="btcs-actions">',
			esc_html( $title ),
			self::when( $closure['starts'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in when().
			self::when( $closure['ends'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in when().
			esc_attr( $state[0] ),
			esc_html( $state[1] )
		);
		printf(
			'<a class="%s" href="%s">%s<span class="screen-reader-text"> %s</span></a>',
			esc_attr( $small ),
			esc_url( add_query_arg( 'edit', $closure['id'], BTCS_Plugin::page_url( BTCS_Admin_Page::TAB_SCHEDULE ) ) . '#' . BTCS_Admin_Actions::FORM_ANCHOR ),
			esc_html__( 'Edit', 'beardo-close-my-store' ),
			esc_html( $title )
		);
		BTCS_Admin_Forms::button(
			'closure_toggle',
			$hidden,
			$closure['enabled'] ? __( 'Switch off', 'beardo-close-my-store' ) : __( 'Switch on', 'beardo-close-my-store' ),
			'',
			$small,
			$title
		);
		BTCS_Admin_Forms::button(
			'closure_delete',
			$hidden,
			__( 'Delete', 'beardo-close-my-store' ),
			/* translators: %s: name of the closure. */
			sprintf( __( 'Delete the closure "%s"? This cannot be undone.', 'beardo-close-my-store' ), $title ),
			$small,
			$title
		);
		echo '</td></tr>';
	}

	/**
	 * What the form starts with: the stored closure, or what was typed when
	 * the last save of this same form was rejected.
	 *
	 * @param array<string,mixed>|null $editing  Closure being edited, if any.
	 * @param array<string,mixed>|null $rejected Rejected form values, if any.
	 * @return array{title:string,starts:string,ends:string,code:string}
	 */
	private static function form_values( ?array $editing, ?array $rejected ): array {
		$values  = array(
			'title'  => (string) ( $editing['title'] ?? '' ),
			'starts' => BTCS_Admin_Forms::local_value( (int) ( $editing['starts'] ?? 0 ) ),
			'ends'   => BTCS_Admin_Forms::local_value( (int) ( $editing['ends'] ?? 0 ) ),
			'code'   => '',
		);
		$form_id = (int) ( $editing['id'] ?? 0 );
		if ( $rejected && $form_id === (int) $rejected['id'] ) {
			$values = array_merge( $values, array_intersect_key( $rejected, $values ) );
		}
		return $values;
	}

	/**
	 * Add or edit form.
	 *
	 * @param array<string,mixed>|null $editing  Closure being edited, if any.
	 * @param int                      $now      Current Unix timestamp.
	 * @param array<string,mixed>|null $rejected What was typed in a save that was just rejected, if any.
	 */
	private static function form_card( ?array $editing, int $now, ?array $rejected = null ): void {
		printf( '<div class="btcs-card" id="%s"><h2>', esc_attr( BTCS_Admin_Actions::FORM_ANCHOR ) );
		echo esc_html( $editing ? __( 'Edit closure', 'beardo-close-my-store' ) : __( 'Add a closure', 'beardo-close-my-store' ) );
		echo '</h2>';
		$values  = self::form_values( $editing, $rejected );
		$invalid = BTCS_Admin_Actions::BAD_DATES === $values['code'];
		BTCS_Admin_Forms::open( 'closure_save', 'btcs-form btcs-form--stack' );
		printf( '<input type="hidden" name="%s" value="%d">', esc_attr( BTCS_Admin_Actions::FIELD_ID ), (int) ( $editing['id'] ?? 0 ) );
		self::title_field( $values['title'] );
		self::time_field( BTCS_Admin_Actions::FIELD_START, __( 'Closes at', 'beardo-close-my-store' ), $values['starts'], $invalid );
		self::time_field( BTCS_Admin_Actions::FIELD_END, __( 'Reopens at', 'beardo-close-my-store' ), $values['ends'], $invalid, BTCS_Admin_Actions::FIELD_START );
		if ( $invalid ) {
			printf(
				'<p class="btcs-field-error" id="%s"><strong>%s</strong> %s</p>',
				esc_attr( self::DATES_ERROR_ID ),
				esc_html__( 'Error:', 'beardo-close-my-store' ),
				esc_html( BTCS_Admin_Page::messages()[ BTCS_Admin_Actions::BAD_DATES ][1] )
			);
		}
		printf(
			'<p class="btcs-muted" id="%s">%s</p>',
			esc_attr( self::TIME_NOTE_ID ),
			/* translators: 1: timezone name, 2: current date and time in that timezone. */
			esc_html( sprintf( __( 'Enter both times in this site\'s timezone (%1$s), where it is now %2$s.', 'beardo-close-my-store' ), self::timezone_label(), BTCS_Plugin::format_time( $now ) ) )
		);
		do_action( 'btcs_closure_form_fields', $editing );
		echo '<div class="btcs-form-foot">';
		BTCS_Admin_Forms::submit( $editing ? __( 'Save closure', 'beardo-close-my-store' ) : __( 'Add closure', 'beardo-close-my-store' ), '', 'button button-primary' );
		if ( $editing ) {
			printf( '<a class="button" href="%s">%s</a>', esc_url( BTCS_Plugin::page_url( BTCS_Admin_Page::TAB_SCHEDULE ) ), esc_html__( 'Cancel', 'beardo-close-my-store' ) );
		}
		echo '</div></form></div>';
	}

	/**
	 * The Name field. Its hint is a description of the field, not part of its name.
	 *
	 * @param string $value Initial title field value.
	 */
	private static function title_field( string $value ): void {
		printf(
			'<div class="btcs-field"><label for="btcs-title">%1$s</label><input type="text" id="btcs-title" name="%2$s" value="%3$s" maxlength="%4$d" aria-describedby="%5$s"><span class="btcs-muted" id="%5$s">%6$s</span></div>',
			esc_html__( 'Name', 'beardo-close-my-store' ),
			esc_attr( BTCS_Admin_Actions::FIELD_TITLE ),
			esc_attr( $value ),
			(int) BTCS_Closures::TITLE_MAX,
			esc_attr( self::TITLE_NOTE_ID ),
			/* translators: %d: the largest number of characters a name may have. */
			esc_html( sprintf( __( 'For your own reference, for example "Christmas". Visitors do not see it. Up to %d characters.', 'beardo-close-my-store' ), BTCS_Closures::TITLE_MAX ) )
		);
	}

	/**
	 * A date and time field.
	 *
	 * @param string $name    Field input name.
	 * @param string $label   Visible field label.
	 * @param string $value   Value in the form the field itself sends.
	 * @param bool   $invalid Whether the dates were just rejected.
	 * @param string $after   Name of the field this one must be later than, checked in the browser before the form is sent.
	 */
	private static function time_field( string $name, string $label, string $value, bool $invalid, string $after = '' ): void {
		$extra = $invalid ? ' aria-invalid="true"' : '';
		if ( '' !== $after ) {
			$extra .= sprintf(
				' data-btcs-after="%s" data-btcs-after-message="%s"',
				esc_attr( $after ),
				/* translators: "Reopens at" and "Closes at" are the labels of the two date fields; use the same words as those labels. */
				esc_attr__( 'Reopens at must be later than Closes at.', 'beardo-close-my-store' )
			);
		}
		printf(
			'<label class="btcs-field"><span>%s</span><input type="datetime-local" name="%s" value="%s" aria-describedby="%s" required%s></label>',
			esc_html( $label ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $invalid ? self::DATES_ERROR_ID . ' ' . self::TIME_NOTE_ID : self::TIME_NOTE_ID ),
			$extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute names; each value is escaped above.
		);
	}
}
