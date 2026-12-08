<?php
/**
 * Who may manage the store's closures.
 *
 * No capability is saved to any role. WordPress menus and current_user_can()
 * need a capability name, so a virtual one is granted at run time from the
 * list of allowed roles. Every screen, form handler and REST route checks
 * that one capability, so "can see it" and "can save it" never disagree.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runtime virtual capability grant and eligible-role checks.
 */
final class BTCS_Access {

	/** Virtual capability checked everywhere. */
	const CAP = 'btcs_manage';

	/** Capability needed to change who has access. */
	const ADMIN_CAP = 'manage_options';

	const DEFAULT_ROLES = array( 'administrator', 'shop_manager' );

	/** A role is offered when it has any of these, i.e. it can reach wp-admin. */
	const ADMIN_AREA_CAPS = array( 'manage_woocommerce', 'edit_posts', 'view_admin_dashboard' );

	/**
	 * Register the runtime capability filter.
	 */
	public static function init(): void {
		add_filter( 'user_has_cap', array( __CLASS__, 'grant' ), 10, 4 );
	}

	/**
	 * Grant the virtual capability to administrators and to allowed roles.
	 *
	 * @param array<string,bool> $allcaps Capabilities the user has.
	 * @param string[]           $caps    Primitive capabilities being checked.
	 * @param array              $_args   Unused: requested capability and context.
	 * @param WP_User            $user    User being checked.
	 * @return array<string,bool>
	 */
	public static function grant( $allcaps, $caps, $_args, $user ) {
		if ( in_array( self::CAP, (array) $caps, true ) && $user instanceof WP_User ) {
			$is_admin = ! empty( $allcaps[ self::ADMIN_CAP ] );
			if ( $is_admin || array_intersect( (array) $user->roles, self::allowed_roles() ) ) {
				$allcaps[ self::CAP ] = true;
			}
		}
		return $allcaps;
	}

	/** Whether the current user may manage closures. */
	public static function can_manage(): bool {
		return current_user_can( self::CAP );
	}

	/** Whether the current user may change the allowed roles. */
	public static function can_administer(): bool {
		return current_user_can( self::ADMIN_CAP );
	}

	/**
	 * Roles that can reach wp-admin on this site: slug => name.
	 *
	 * @return array<string,string>
	 */
	public static function eligible_roles(): array {
		$eligible = array();
		foreach ( wp_roles()->roles as $slug => $role ) {
			if ( array_filter( array_intersect_key( (array) $role['capabilities'], array_flip( self::ADMIN_AREA_CAPS ) ) ) ) {
				$eligible[ (string) $slug ] = translate_user_role( $role['name'] );
			}
		}
		return $eligible;
	}

	/**
	 * Roles allowed to manage closures. Checked against the eligible roles
	 * again here, at the point of use, not only when the setting was saved.
	 *
	 * @return string[]
	 */
	public static function allowed_roles(): array {
		$roles = apply_filters( 'btcs_allowed_roles', (array) BTCS_Settings::get( 'roles' ) );
		return array_values( array_intersect( array_map( 'strval', (array) $roles ), array_keys( self::eligible_roles() ) ) );
	}
}
