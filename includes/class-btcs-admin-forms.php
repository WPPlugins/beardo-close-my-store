<?php
/**
 * Small helpers for the admin screen's forms. Every form posts to one
 * admin-post handler with its own nonce.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared form markup helpers for the admin screens.
 */
final class BTCS_Admin_Forms {

	/** Close a paragraph and the card around it. */
	public static function end_note_card(): void {
		echo '</p></div>';
	}

	/**
	 * Open a form for one action.
	 *
	 * @param string $action    Action key handled by BTCS_Admin_Actions.
	 * @param string $css_class Form CSS class attribute.
	 */
	public static function open( string $action, string $css_class = 'btcs-form' ): void {
		printf( '<form method="post" action="%s" class="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $css_class ) );
		printf( '<input type="hidden" name="action" value="%s">', esc_attr( BTCS_Admin_Actions::POST_ACTION ) );
		printf( '<input type="hidden" name="%s" value="%s">', esc_attr( BTCS_Admin_Actions::FIELD_DO ), esc_attr( $action ) );
		wp_nonce_field( BTCS_Admin_Actions::nonce_action( $action ), BTCS_Admin_Actions::FIELD_NONCE );
	}

	/**
	 * A submit button; $confirm asks before the form is sent. $subject is
	 * added for screen readers only, to say what the button acts on when the
	 * same label is repeated down a list.
	 *
	 * @param string $label     Visible button label.
	 * @param string $confirm   Optional confirmation prompt before submitting.
	 * @param string $css_class Button CSS class attribute.
	 * @param string $subject   Optional screen-reader subject appended to the label.
	 */
	public static function submit( string $label, string $confirm = '', string $css_class = 'button', string $subject = '' ): void {
		printf(
			'<button type="submit" class="%s"%s>%s%s</button>',
			esc_attr( $css_class ),
			'' === $confirm ? '' : ' data-btcs-confirm="' . esc_attr( $confirm ) . '"',
			esc_html( $label ),
			'' === $subject ? '' : '<span class="screen-reader-text"> ' . esc_html( $subject ) . '</span>'
		);
	}

	/**
	 * A whole one-button form.
	 *
	 * @param string               $action    Action key handled by BTCS_Admin_Actions.
	 * @param array<string,string> $hidden    Extra hidden fields.
	 * @param string               $label     Visible button label.
	 * @param string               $confirm   Optional confirmation prompt before submitting.
	 * @param string               $css_class Button CSS class attribute.
	 * @param string               $subject   What the button acts on, for screen readers only.
	 */
	public static function button( string $action, array $hidden, string $label, string $confirm = '', string $css_class = 'button', string $subject = '' ): void {
		self::open( $action );
		foreach ( $hidden as $name => $value ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
		}
		self::submit( $label, $confirm, $css_class, $subject );
		echo '</form>';
	}

	/**
	 * A labelled tick box.
	 *
	 * @param string $name    Checkbox input name.
	 * @param bool   $checked Whether the checkbox is checked.
	 * @param string $label   Visible checkbox label.
	 */
	public static function check( string $name, bool $checked, string $label ): void {
		printf(
			'<label class="btcs-check"><input type="checkbox" name="%s" value="1"%s> %s</label>',
			esc_attr( $name ),
			checked( $checked, true, false ),
			esc_html( $label )
		);
	}

	/**
	 * A date and time as the value of a datetime-local input, in the site's timezone.
	 *
	 * @param int $timestamp UTC Unix timestamp.
	 */
	public static function local_value( int $timestamp ): string {
		return $timestamp > 0 ? wp_date( 'Y-m-d\TH:i', $timestamp ) : '';
	}
}
