<?php
/**
 * Free vs Pro tab: what the free plugin does and what the Pro add-on adds.
 *
 * Information only. Nothing here is locked, checked against a licence or
 * loaded from another site; the only thing that leaves the screen is a plain
 * link. The tab is not shown once the Pro add-on is active.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Free vs Pro tab renderer.
 */
final class BTCS_Admin_Compare {

	/** Where Pro is sold. */
	const BUY_URL = 'https://beardo.tools/';

	/** Shown until the Pro add-on is active. A site can also switch it off. */
	public static function is_shown(): bool {
		return (bool) apply_filters( 'btcs_show_compare_tab', ! defined( 'BTCSP_VERSION' ) );
	}

	/**
	 * Render the Free vs Pro tab content.
	 */
	public static function render(): void {
		echo '<div class="btcs-card btcs-upsell"><p class="btcs-eyebrow">' . esc_html__( 'Close My Store Pro', 'beardo-close-my-store' ) . '</p>';
		echo '<h2>' . esc_html__( 'Free handles the closure. Pro handles the run-up and the return.', 'beardo-close-my-store' ) . '</h2>';
		echo '<p class="btcs-lead">' . esc_html__( 'Everything in the free plugin stays free, with nothing locked or time-limited. Pro is a separate add-on that tells visitors before you close and when you are back. It also suits stores that close often, sell some products all year round, or run several stores on one network.', 'beardo-close-my-store' ) . '</p>';
		echo '<div class="btcs-form-foot">';
		self::buy_button();
		echo '</div></div>';

		self::table();

		echo '<div class="btcs-card"><h2>' . esc_html__( 'Ready for Pro?', 'beardo-close-my-store' ) . '</h2>';
		echo '<p class="btcs-lead">' . esc_html__( 'Install the Pro add-on next to this plugin. Your closures and settings stay as they are, and this tab goes away.', 'beardo-close-my-store' ) . '</p>';
		echo '<div class="btcs-form-foot">';
		self::buy_button();
		echo '</div></div>';
	}

	/**
	 * Render the external link button to beardo.tools.
	 */
	private static function buy_button(): void {
		printf(
			'<a class="button button-primary btcs-buy" href="%s" target="_blank" rel="noopener noreferrer">%s<span class="screen-reader-text"> %s</span></a>',
			esc_url( self::BUY_URL ),
			esc_html__( 'Get Pro at beardo.tools', 'beardo-close-my-store' ),
			esc_html__( '(opens in a new tab)', 'beardo-close-my-store' )
		);
	}

	/**
	 * Render the feature comparison table card.
	 */
	private static function table(): void {
		echo '<div class="btcs-card"><h2>' . esc_html__( 'Compare Free and Pro', 'beardo-close-my-store' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Select a feature to read more about it.', 'beardo-close-my-store' ) . '</p>';
		printf(
			'<div class="btcs-table-wrap"><table class="widefat btcs-table btcs-compare"><caption class="screen-reader-text">%s</caption><thead><tr><th scope="col">%s</th><th scope="col" class="btcs-compare-col">%s</th><th scope="col" class="btcs-compare-col btcs-compare-pro">%s</th></tr></thead>',
			esc_html__( 'Features of the free plugin and of the Pro add-on', 'beardo-close-my-store' ),
			esc_html__( 'Feature', 'beardo-close-my-store' ),
			esc_html__( 'Free', 'beardo-close-my-store' ),
			esc_html__( 'Pro', 'beardo-close-my-store' )
		);
		foreach ( self::groups() as $group ) {
			echo '<tbody><tr class="btcs-compare-group"><th colspan="3" scope="rowgroup">' . esc_html( $group[0] ) . '</th></tr>';
			foreach ( $group[1] as $row ) {
				self::row( $row );
			}
			echo '</tbody>';
		}
		echo '</table></div></div>';
	}

	/**
	 * One feature. Its name opens the longer description.
	 *
	 * @param array{0:string,1:string,2:bool,3:bool} $row Name, description, Free, Pro.
	 */
	private static function row( array $row ): void {
		printf(
			'<tr><th scope="row"><details><summary>%s</summary><p>%s</p></details></th>',
			esc_html( $row[0] ),
			esc_html( $row[1] )
		);
		self::cell( $row[2], 'btcs-compare-col' );
		self::cell( $row[3], 'btcs-compare-col btcs-compare-pro' );
		echo '</tr>';
	}

	/**
	 * One Free or Pro cell: a tick or a dash.
	 *
	 * @param bool   $value     Included or not.
	 * @param string $css_class Cell CSS class attribute.
	 */
	private static function cell( bool $value, string $css_class ): void {
		echo '<td class="' . esc_attr( $css_class ) . '">';
		if ( $value ) {
			self::mark( 'yes-alt', 'yes', __( 'Included', 'beardo-close-my-store' ) );
		} else {
			self::mark( 'minus', 'no', __( 'Not included', 'beardo-close-my-store' ) );
		}
		echo '</td>';
	}

	/**
	 * An icon with its meaning in text for screen readers.
	 *
	 * @param string $icon     Dashicons icon suffix.
	 * @param string $modifier CSS modifier suffix ("yes" or "no").
	 * @param string $label    Accessible text label.
	 */
	private static function mark( string $icon, string $modifier, string $label ): void {
		printf(
			'<span class="dashicons dashicons-%s btcs-mark btcs-mark--%s" aria-hidden="true"></span><span class="screen-reader-text">%s</span>',
			esc_attr( $icon ),
			esc_attr( $modifier ),
			esc_html( $label )
		);
	}

	/**
	 * The comparison: [ group title, rows ], each row [ name, description, Free, Pro ].
	 * Free and Pro are true (included) or false (not included). A feature of the
	 * free plugin is never limited, so there is no "partly included" value.
	 *
	 * @return array<int,array{0:string,1:array<int,array{0:string,1:string,2:bool,3:bool}>}>
	 */
	public static function groups(): array {
		return array(
			array( __( 'Closing your store', 'beardo-close-my-store' ), self::closing_rows() ),
			array( __( 'Scheduling', 'beardo-close-my-store' ), self::schedule_rows() ),
			array( __( 'Notices and design', 'beardo-close-my-store' ), self::notice_rows() ),
			array( __( 'Your team', 'beardo-close-my-store' ), self::team_rows() ),
			array( __( 'Multisite networks', 'beardo-close-my-store' ), self::network_rows() ),
		);
	}

	/**
	 * Comparison rows for the "Closing your store" group.
	 */
	private static function closing_rows(): array {
		return array(
			array(
				__( 'Close now button', 'beardo-close-my-store' ),
				__( 'One button closes the store straight away. It stays closed until you reopen it.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Browse-only mode', 'beardo-close-my-store' ),
				__( 'Products stay visible but cannot be added to the cart or ordered, on the classic checkout and on the Cart and Checkout blocks. Orders are refused by the server, not just hidden from view.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Carts are kept', 'beardo-close-my-store' ),
				__( 'Nothing is removed from a visitor\'s cart, so they can check out as soon as you reopen.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Processor-billed subscriptions keep renewing', 'beardo-close-my-store' ),
				__( 'Subscriptions that your payment processor bills by itself keep renewing. Only new purchases are paused.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Works with page caches', 'beardo-close-my-store' ),
				__( 'Whether the store is open is worked out from the clock on every page load. Cached pages are corrected live and the page cache is cleared at each change.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Keep some products on sale', 'beardo-close-my-store' ),
				__( 'Choose products and categories that can still be bought during a closure, such as gift cards or downloads.', 'beardo-close-my-store' ),
				false,
				true,
			),
		);
	}

	/**
	 * Comparison rows for the "Scheduling" group.
	 */
	private static function schedule_rows(): array {
		return array(
			array(
				__( 'Scheduled closures', 'beardo-close-my-store' ),
				__( 'Set a start and an end, and the store closes and reopens by itself. Add as many closures as you like, so you can plan the whole year.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Closures that repeat every year', 'beardo-close-my-store' ),
				__( 'Set a closure once, for example Christmas, and it comes back on the same dates each year.', 'beardo-close-my-store' ),
				false,
				true,
			),
			array(
				__( 'Preview a future date', 'beardo-close-my-store' ),
				__( 'Open the store as it will look at a date and time you pick, to check a closure before it starts. Only you see the preview; the real store does not change.', 'beardo-close-my-store' ),
				false,
				true,
			),
		);
	}

	/**
	 * Comparison rows for the "Notices and design" group.
	 */
	private static function notice_rows(): array {
		return array(
			array(
				__( 'Banner and pop-up notice while closed', 'beardo-close-my-store' ),
				__( 'A banner on every page and a notice shown once per visit tell visitors you are closed and when you reopen. Each can be switched on or off, and you write the message.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Shortcodes', 'beardo-close-my-store' ),
				__( 'Place the notice or an Open or Closed label anywhere on your site.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Closing soon notice', 'beardo-close-my-store' ),
				__( 'Tell visitors about a closure before it starts, so they can order in time. You choose how many days ahead, and it has its own message, banner and pop-up notice.', 'beardo-close-my-store' ),
				false,
				true,
			),
			array(
				__( 'We are back notice', 'beardo-close-my-store' ),
				__( 'Tell visitors you have reopened, for as many days after a closure as you choose.', 'beardo-close-my-store' ),
				false,
				true,
			),
			array(
				__( 'Countdown to reopening', 'beardo-close-my-store' ),
				__( 'Show the time left until you reopen inside any notice, or anywhere on your site with a shortcode. It keeps itself up to date.', 'beardo-close-my-store' ),
				false,
				true,
			),
			array(
				__( 'Your own colours', 'beardo-close-my-store' ),
				__( 'Notices follow your theme. You can also set the background, text and button colours yourself.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Ready-made colour sets', 'beardo-close-my-store' ),
				__( 'Apply a finished colour set in one click, then fine-tune it.', 'beardo-close-my-store' ),
				false,
				true,
			),
			array(
				__( 'A different message for each closure', 'beardo-close-my-store' ),
				__( 'Give one closure its own wording, for example a Christmas message, instead of the store-wide notice.', 'beardo-close-my-store' ),
				false,
				true,
			),
		);
	}

	/**
	 * Comparison rows for the "Your team" group.
	 */
	private static function team_rows(): array {
		return array(
			array(
				__( 'Choose who can manage closures', 'beardo-close-my-store' ),
				__( 'Pick the roles that can open this screen and close the store. Shop managers can by default.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Admin bar badge and dashboard widget', 'beardo-close-my-store' ),
				__( 'See at a glance whether the store is open or closed, and close or reopen it from the dashboard.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Change log', 'beardo-close-my-store' ),
				__( 'A record of who closed, reopened or changed what, and when.', 'beardo-close-my-store' ),
				false,
				true,
			),
		);
	}

	/**
	 * Comparison rows for the "Multisite networks" group.
	 */
	private static function network_rows(): array {
		return array(
			array(
				__( 'Separate settings for every store', 'beardo-close-my-store' ),
				__( 'Activate the plugin across a network and each store keeps its own closures, notices and access.', 'beardo-close-my-store' ),
				true,
				true,
			),
			array(
				__( 'Overview of all stores', 'beardo-close-my-store' ),
				__( 'One network screen that lists every store, whether it is open, and when it next changes.', 'beardo-close-my-store' ),
				false,
				true,
			),
			array(
				__( 'Close or reopen every store at once', 'beardo-close-my-store' ),
				__( 'An emergency switch for the whole network. Each store\'s own schedule is left untouched.', 'beardo-close-my-store' ),
				false,
				true,
			),
			array(
				__( 'Network default roles and starter settings', 'beardo-close-my-store' ),
				__( 'Set the allowed roles once for all stores, and give new stores a ready-made set of notices.', 'beardo-close-my-store' ),
				false,
				true,
			),
		);
	}
}
