<?php
/**
 * The Close My Store screen under WooCommerce: page shell, tabs and result
 * notices. Each tab is printed by its own class.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin page shell, navigation tabs, and result notices.
 */
final class BTCS_Admin_Page {

	const TAB_STATUS   = 'status';
	const TAB_SCHEDULE = 'schedule';
	const TAB_NOTICES  = 'notices';
	const TAB_SETTINGS = 'settings';
	const TAB_COMPARE  = 'compare';

	const SUCCESS = 'success';
	const ERROR   = 'error';

	/**
	 * Hook suffix of the screen, set when the menu is added.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Register admin menu, asset, and title hooks.
	 */
	public static function init(): void {
		// After WooCommerce has added its own menu.
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_title', array( __CLASS__, 'admin_title' ) );
	}

	/**
	 * Browser title of the screen: the open tab first, so each tab has its own.
	 * Display only, so no nonce is needed.
	 *
	 * @param mixed $admin_title Title WordPress built for the screen.
	 * @return mixed
	 */
	public static function admin_title( $admin_title ) {
		$page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( BTCS_Plugin::SLUG !== $page || ! is_string( $admin_title ) ) {
			return $admin_title;
		}
		/* translators: 1: name of the open tab, 2: the rest of the browser title, which starts with "Close My Store". */
		return sprintf( __( '%1$s ‹ %2$s', 'beardo-close-my-store' ), self::tabs()[ self::current_tab() ], $admin_title );
	}

	/**
	 * Admin screen and menu title.
	 */
	public static function title(): string {
		return __( 'Close My Store', 'beardo-close-my-store' );
	}

	/**
	 * Register the WooCommerce submenu item.
	 */
	public static function menu(): void {
		self::$hook = (string) add_submenu_page(
			'woocommerce',
			self::title(),
			self::title(),
			BTCS_Access::CAP,
			BTCS_Plugin::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Enqueue assets only when viewing the plugin's admin screen.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public static function assets( string $hook ): void {
		if ( '' !== self::$hook && self::$hook === $hook ) {
			self::enqueue();
		}
	}

	/** Stylesheet and confirm script, shared with the dashboard widget. */
	public static function enqueue(): void {
		wp_enqueue_style( 'btcs-admin', plugins_url( 'assets/css/admin.css', BTCS_FILE ), array(), BTCS_VERSION );
		wp_enqueue_script( 'btcs-admin', plugins_url( 'assets/js/admin.js', BTCS_FILE ), array(), BTCS_VERSION, array( 'in_footer' => true ) );
	}

	/**
	 * Tab => label, in display order. An add-on can add its own tabs.
	 *
	 * @return array<string,string>
	 */
	public static function tabs(): array {
		$tabs = array(
			self::TAB_STATUS   => __( 'Status', 'beardo-close-my-store' ),
			self::TAB_SCHEDULE => __( 'Schedule', 'beardo-close-my-store' ),
			self::TAB_NOTICES  => __( 'Notices', 'beardo-close-my-store' ),
			self::TAB_SETTINGS => __( 'Settings', 'beardo-close-my-store' ),
		);
		$more = apply_filters( 'btcs_admin_tabs', array() );
		foreach ( is_array( $more ) ? $more : array() as $tab => $label ) {
			$tabs[ sanitize_key( $tab ) ] = sanitize_text_field( (string) $label );
		}
		// Last, and only until the Pro add-on is active.
		if ( BTCS_Admin_Compare::is_shown() ) {
			$tabs[ self::TAB_COMPARE ] = __( 'Free vs Pro', 'beardo-close-my-store' );
		}
		return $tabs;
	}

	/** Tab named in the URL. Display only, so no nonce is needed. */
	public static function current_tab(): string {
		$tab = sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( self::tabs()[ $tab ] ) ? $tab : self::TAB_STATUS;
	}

	/**
	 * Render the admin screen shell and active tab.
	 */
	public static function render(): void {
		if ( ! BTCS_Access::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage store closures.', 'beardo-close-my-store' ) );
		}
		$tab = self::current_tab();
		echo '<div class="wrap" id="btcs-app"><h1>' . esc_html( self::title() ) . '</h1>';
		self::notice();
		echo '<div class="btcs-layout">';
		self::nav( $tab );
		echo '<div class="btcs-content">';
		switch ( $tab ) {
			case self::TAB_STATUS:
				BTCS_Admin_Status::render();
				break;
			case self::TAB_SCHEDULE:
				BTCS_Admin_Schedule::render();
				break;
			case self::TAB_NOTICES:
				BTCS_Admin_Notices::render();
				break;
			case self::TAB_SETTINGS:
				BTCS_Admin_Access::render();
				break;
			case self::TAB_COMPARE:
				BTCS_Admin_Compare::render();
				break;
			default:
				do_action( 'btcs_admin_tab_' . $tab );
				break;
		}
		echo '</div></div></div>';
	}

	/**
	 * Tabs down the left. Plain links, so the screen works without JavaScript.
	 *
	 * @param string $current Currently active tab slug.
	 */
	private static function nav( string $current ): void {
		printf( '<nav class="btcs-tabs" aria-label="%s">', esc_attr__( 'Close My Store sections', 'beardo-close-my-store' ) );
		foreach ( self::tabs() as $tab => $label ) {
			printf(
				'<a class="btcs-tab" href="%s"%s>%s</a>',
				esc_url( BTCS_Plugin::page_url( self::TAB_STATUS === $tab ? '' : $tab ) ),
				$tab === $current ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';
	}

	/** Result message after an action. Display only, so no nonce is needed. */
	private static function notice(): void {
		$code    = sanitize_key( wp_unslash( $_GET[ BTCS_Admin_Actions::NOTICE_ARG ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$message = self::messages()[ $code ] ?? null;
		if ( is_array( $message ) && isset( $message[0], $message[1] ) ) {
			// An error interrupts; a confirmation waits its turn.
			printf(
				'<div class="notice notice-%s" role="%s"><p>%s</p></div>',
				esc_attr( $message[0] ),
				self::ERROR === $message[0] ? 'alert' : 'status',
				esc_html( $message[1] )
			);
		}
	}

	/**
	 * Notice code => [ type, text ].
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function messages(): array {
		$messages = array(
			'closed_now'       => array( self::SUCCESS, __( 'The store is now closed. It stays closed until you reopen it.', 'beardo-close-my-store' ) ),
			'reopened_now'     => array( self::SUCCESS, __( 'The store is open again.', 'beardo-close-my-store' ) ),
			'reopened_early'   => array( self::SUCCESS, __( 'The store is open again. The rest of the closure that was running is skipped; later closures still apply.', 'beardo-close-my-store' ) ),
			'schedule_resumed' => array( self::SUCCESS, __( 'The schedule applies again.', 'beardo-close-my-store' ) ),
			'closure_saved'    => array( self::SUCCESS, __( 'Closure saved.', 'beardo-close-my-store' ) ),
			'closure_enabled'  => array( self::SUCCESS, __( 'Closure switched on.', 'beardo-close-my-store' ) ),
			'closure_disabled' => array( self::SUCCESS, __( 'Closure switched off. It will not close the store.', 'beardo-close-my-store' ) ),
			'closure_deleted'  => array( self::SUCCESS, __( 'Closure deleted.', 'beardo-close-my-store' ) ),
			'notices_saved'    => array( self::SUCCESS, __( 'Notices saved.', 'beardo-close-my-store' ) ),
			'access_saved'     => array( self::SUCCESS, __( 'Access saved.', 'beardo-close-my-store' ) ),
			'data_saved'       => array( self::SUCCESS, __( 'Setting saved.', 'beardo-close-my-store' ) ),
			/* translators: "Closes at" and "Reopens at" are the labels of the two date fields; use the same words as those labels. */
			'bad_dates'        => array( self::ERROR, __( 'Enter a date and time in both Closes at and Reopens at. Reopens at must be later than Closes at.', 'beardo-close-my-store' ) ),
			'not_found'        => array( self::ERROR, __( 'That closure was not found.', 'beardo-close-my-store' ) ),
			'save_failed'      => array( self::ERROR, __( 'The closure could not be saved.', 'beardo-close-my-store' ) ),
		);
		$more = apply_filters( 'btcs_admin_messages', array() );
		return array_merge( is_array( $more ) ? $more : array(), $messages );
	}
}
