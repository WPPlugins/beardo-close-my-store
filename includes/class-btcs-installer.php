<?php
/**
 * Creates the closures table and keeps it in step with the plugin version.
 *
 * The table is created on activation and again, lazily, on any site whose
 * stored schema version is behind. That covers sites added to a network after
 * the plugin was network-activated.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Database table creation and multisite site-deletion cleanup.
 */
final class BTCS_Installer {

	const DB_VERSION        = '1';
	const DB_VERSION_OPTION = 'btcs_db_version';

	/**
	 * Register lazy schema check and multisite table-drop hooks.
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'maybe_install' ), 1 );
		add_filter( 'wpmu_drop_tables', array( __CLASS__, 'drop_with_site' ) );
	}

	/**
	 * Create or update the database schema on plugin activation.
	 */
	public static function activate(): void {
		self::install();
	}

	/**
	 * Ensure the closures table exists for the current site.
	 */
	public static function maybe_install(): void {
		if ( self::DB_VERSION !== get_option( self::DB_VERSION_OPTION ) ) {
			self::install();
		}
	}

	/**
	 * Run dbDelta for the closures table and record the schema version.
	 */
	private static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = BTCS_Closures::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(190) NOT NULL DEFAULT '',
			starts_at datetime NOT NULL,
			ends_at datetime NOT NULL,
			recurrence varchar(20) NOT NULL DEFAULT 'none',
			overrides longtext NULL,
			enabled tinyint(1) NOT NULL DEFAULT 1,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY enabled_window (enabled, starts_at, ends_at)
			) {$charset};"
		);
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Have WordPress drop this site's closures table when the site is deleted.
	 *
	 * @param string[] $tables Tables about to be dropped.
	 * @return string[]
	 */
	public static function drop_with_site( $tables ): array {
		$tables   = (array) $tables;
		$tables[] = BTCS_Closures::table();
		return $tables;
	}
}
