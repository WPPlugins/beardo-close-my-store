<?php
/**
 * Notices tab: which notices show in each phase, their wording and colours.
 * The free plugin has one phase, closed; an add-on's phases get the same rows.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Notices tab renderer for phase visibility, wording, and colour settings.
 */
final class BTCS_Admin_Notices {

	/** The paragraph that explains the message codes and the length limit; every message box points to it. */
	const MESSAGE_NOTE_ID = 'btcs-message-note';

	/** The paragraph that explains the colour format; every colour field points to it. */
	const COLOR_NOTE_ID = 'btcs-color-note';

	/**
	 * Render the Notices tab form.
	 */
	public static function render(): void {
		BTCS_Admin_Forms::open( 'notices_save', 'btcs-form btcs-form--page' );
		self::grid_card();
		self::messages_card();
		self::appearance_card();
		echo '<div class="btcs-form-foot">';
		BTCS_Admin_Forms::submit( __( 'Save notices', 'beardo-close-my-store' ), '', 'button button-primary' );
		echo '</div></form>';
	}

	/**
	 * Phase => row label.
	 *
	 * @return array<string,string>
	 */
	private static function phase_rows(): array {
		return array( BTCS_Status::CLOSED => __( 'Closed', 'beardo-close-my-store' ) ) + BTCS_Messages::extra( 'label' );
	}

	/**
	 * Render the notice visibility grid card.
	 */
	private static function grid_card(): void {
		$grid     = (array) BTCS_Settings::get( 'grid' );
		$readonly = BTCS_Settings::readonly_phases();
		echo '<div class="btcs-card"><h2>' . esc_html__( 'Where notices show', 'beardo-close-my-store' ) . '</h2>';
		printf(
			'<div class="btcs-table-wrap"><table class="widefat btcs-table btcs-grid"><thead><tr><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th></tr></thead><tbody>',
			esc_html__( 'Phase', 'beardo-close-my-store' ),
			esc_html__( 'Banner', 'beardo-close-my-store' ),
			esc_html__( 'Pop-up notice', 'beardo-close-my-store' )
		);
		$surfaces = array(
			'banner' => __( 'banner', 'beardo-close-my-store' ),
			'dialog' => __( 'pop-up notice', 'beardo-close-my-store' ),
		);
		foreach ( self::phase_rows() as $phase => $label ) {
			printf( '<tr><th scope="row">%s</th>', esc_html( $label ) );
			foreach ( $surfaces as $surface => $surface_label ) {
				printf(
					'<td><input type="checkbox" name="%s" value="1" aria-label="%s"%s%s></td>',
					esc_attr( 'btcs_grid_' . $phase . '_' . $surface ),
					/* translators: 1: phase name, 2: "banner" or "pop-up notice". */
					esc_attr( sprintf( __( '%1$s: show the %2$s', 'beardo-close-my-store' ), $label, $surface_label ) ),
					checked( ! empty( $grid[ $phase ][ $surface ] ), true, false ),
					disabled( in_array( $phase, $readonly, true ), true, false )
				);
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
		// An add-on's own fields for this form. They are saved on `btcs_notices_save`.
		do_action( 'btcs_notices_form_fields' );
		echo '<p class="btcs-muted">' . esc_html__( 'The pop-up notice appears once per visit; the banner stays on every page.', 'beardo-close-my-store' );
			BTCS_Admin_Forms::end_note_card();
	}

	/**
	 * Render the notice messages card.
	 */
	private static function messages_card(): void {
		$messages = (array) BTCS_Settings::get( 'messages' );
		$labels   = array( BTCS_Messages::MANUAL => __( 'Closed by hand (no reopening date)', 'beardo-close-my-store' ) ) + self::phase_rows();
		$readonly = BTCS_Settings::readonly_phases();
		echo '<div class="btcs-card"><h2>' . esc_html__( 'Messages', 'beardo-close-my-store' ) . '</h2>';
		printf(
			'<p class="description" id="%s">%s %s</p>',
			esc_attr( self::MESSAGE_NOTE_ID ),
			esc_html__( 'These codes are replaced when the message is shown: {start_date}, {end_date} and {reopen_date}. Links, bold and italics are allowed.', 'beardo-close-my-store' ),
			esc_html( BTCS_Messages::limit_note() )
		);
		foreach ( array_keys( BTCS_Messages::defaults() ) as $key ) {
			printf(
				'<label class="btcs-field"><span>%s</span><textarea name="%s" rows="2" maxlength="%d" aria-describedby="%s"%s>%s</textarea></label>',
				esc_html( $labels[ $key ] ),
				esc_attr( 'btcs_message_' . $key ),
				(int) BTCS_Messages::MAX_LENGTH,
				esc_attr( self::MESSAGE_NOTE_ID ),
				disabled( in_array( $key, $readonly, true ), true, false ),
				esc_textarea( (string) ( $messages[ $key ] ?? '' ) )
			);
		}
		echo '<p class="btcs-muted">' . esc_html__( 'Leave a message empty to go back to the standard wording.', 'beardo-close-my-store' );
			BTCS_Admin_Forms::end_note_card();
	}

	/**
	 * Render the banner and colour appearance card.
	 */
	private static function appearance_card(): void {
		$colors = (array) BTCS_Settings::get( 'colors' );
		$labels = array(
			'banner_bg'   => __( 'Banner background', 'beardo-close-my-store' ),
			'banner_text' => __( 'Banner text', 'beardo-close-my-store' ),
			'button_bg'   => __( 'Pop-up button and icon', 'beardo-close-my-store' ),
			'button_text' => __( 'Pop-up button text', 'beardo-close-my-store' ),
		);
		echo '<div class="btcs-card"><h2>' . esc_html__( 'Appearance', 'beardo-close-my-store' ) . '</h2>';
		BTCS_Admin_Forms::check( 'btcs_auto_banner', (bool) BTCS_Settings::get( 'auto_banner' ), __( 'Show the banner automatically at the top of every page', 'beardo-close-my-store' ) );
		echo '<p class="btcs-muted btcs-indent">' . esc_html__( 'Turn this off to place the notice yourself with the [close_my_store_notice] shortcode.', 'beardo-close-my-store' ) . '</p>';
		BTCS_Admin_Forms::check( 'btcs_sticky_banner', (bool) BTCS_Settings::get( 'sticky_banner' ), __( 'Keep the banner in view while the page scrolls', 'beardo-close-my-store' ) );
		// The format comes before the fields it describes, and each field points to it.
		printf(
			'<p class="btcs-muted btcs-colors-note" id="%s">%s</p><div class="btcs-colors">',
			esc_attr( self::COLOR_NOTE_ID ),
			esc_html__( 'Colours are hex codes such as #1d2327. Leave one empty to follow the theme. Check that text stays easy to read against its background.', 'beardo-close-my-store' )
		);
		foreach ( $labels as $key => $label ) {
			printf(
				'<label class="btcs-field"><span>%s</span><input type="text" name="%s" value="%s" maxlength="7" pattern="#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" title="%s" placeholder="%s" aria-describedby="%s"></label>',
				esc_html( $label ),
				esc_attr( 'btcs_color_' . $key ),
				esc_attr( (string) ( $colors[ $key ] ?? '' ) ),
				esc_attr__( 'A hex colour such as #1d2327, or empty to follow the theme', 'beardo-close-my-store' ),
				esc_attr__( 'Theme colour', 'beardo-close-my-store' ),
				esc_attr( self::COLOR_NOTE_ID )
			);
		}
		echo '</div></div>';
	}
}
