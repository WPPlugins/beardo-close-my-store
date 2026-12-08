<?php
/**
 * Settings tab: who may manage closures, and what uninstalling removes.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab renderer for access roles and uninstall data retention.
 */
final class BTCS_Admin_Access {

	/**
	 * Render the Settings tab cards.
	 */
	public static function render(): void {
		$can_edit = BTCS_Access::can_administer();
		self::roles_card( $can_edit );
		do_action( 'btcs_admin_settings_cards', $can_edit );
		if ( $can_edit ) {
			self::data_card();
		}
	}

	/**
	 * Render the allowed-roles card.
	 *
	 * @param bool $can_edit Whether the current user can change allowed roles.
	 */
	private static function roles_card( bool $can_edit ): void {
		$allowed = BTCS_Access::allowed_roles();
		echo '<div class="btcs-card"><h2>' . esc_html__( 'Who can manage closures', 'beardo-close-my-store' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'People with a ticked role can open this screen, close and reopen the store, and change the schedule and notices. Administrators always can. Only administrators can change this list.', 'beardo-close-my-store' ) . '</p>';
		if ( $can_edit ) {
			BTCS_Admin_Forms::open( 'access_save', 'btcs-form btcs-form--stack' );
		}
		echo '<fieldset class="btcs-roles"><legend class="screen-reader-text">' . esc_html__( 'Roles allowed to manage closures', 'beardo-close-my-store' ) . '</legend>';
		foreach ( BTCS_Access::eligible_roles() as $slug => $name ) {
			$role     = get_role( $slug );
			$is_admin = $role && ! empty( $role->capabilities[ BTCS_Access::ADMIN_CAP ] );
			printf(
				'<label class="btcs-check"><input type="checkbox" name="btcs_roles[]" value="%s"%s%s> %s</label>',
				esc_attr( $slug ),
				checked( $is_admin || in_array( $slug, $allowed, true ), true, false ),
				disabled( $is_admin || ! $can_edit, true, false ),
				esc_html( $name )
			);
		}
		echo '</fieldset>';
		if ( $can_edit ) {
			echo '<div class="btcs-form-foot">';
			BTCS_Admin_Forms::submit( __( 'Save access', 'beardo-close-my-store' ), '', 'button button-primary' );
			echo '</div></form>';
		}
		echo '</div>';
	}

	/**
	 * Render the uninstall data retention card.
	 */
	private static function data_card(): void {
		echo '<div class="btcs-card"><h2>' . esc_html__( 'When this plugin is deleted', 'beardo-close-my-store' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Deleting the plugin removes this store\'s closures and settings. Tick the box to keep them, for example if you plan to install it again.', 'beardo-close-my-store' ) . '</p>';
		BTCS_Admin_Forms::open( 'data_save', 'btcs-form btcs-form--stack' );
		BTCS_Admin_Forms::check( 'btcs_keep_data', (bool) BTCS_Settings::get( 'keep_data' ), __( 'Keep this store\'s closures and settings when the plugin is deleted', 'beardo-close-my-store' ) );
		echo '<div class="btcs-form-foot">';
		BTCS_Admin_Forms::submit( __( 'Save setting', 'beardo-close-my-store' ) );
		echo '</div></form></div>';
	}
}
