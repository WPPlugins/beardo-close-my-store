<?php
/**
 * Keeps shoppers out of a checkout they cannot finish while the store is
 * closed. BTCS_Enforcer refuses the order itself; this only changes which
 * page the shopper sees.
 *
 * - Nothing in the cart can be bought: the checkout page shows a message and
 *   a link back to the cart instead of the address and payment form.
 * - Part of the cart can be bought: the checkout page sends the shopper to
 *   the cart, which names the items to remove.
 * - Everything can be bought: the checkout is left alone.
 *
 * Checkout endpoints (paying for an existing order, the order received page)
 * are never touched.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Controls the checkout and cart pages while the store is closed.
 */
final class BTCS_Checkout_Page {

	/** Shortcode of the classic checkout. */
	const SHORTCODE = 'woocommerce_checkout';

	/**
	 * Register cart and checkout page hooks.
	 */
	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'redirect_mixed_cart' ), 20 );
		add_filter( 'pre_do_shortcode_tag', array( __CLASS__, 'replace_shortcode' ), 100, 2 );
		add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'replace_block' ), 100 );
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'cart_notice' ) );
		add_action( 'woocommerce_proceed_to_checkout', array( __CLASS__, 'hide_checkout_button' ), 1 );
	}

	/** Whether this request is the checkout form itself, not one of its endpoints. */
	private static function on_checkout_form(): bool {
		return is_checkout() && ! is_wc_endpoint_url();
	}

	/** A checkout that can only be partly bought goes back to the cart. */
	public static function redirect_mixed_cart(): void {
		if ( self::on_checkout_form() && BTCS_Enforcer::CART_SOME === BTCS_Enforcer::cart_share() ) {
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}
	}

	/**
	 * Classic checkout: show the message instead of the form.
	 *
	 * @param false|string $output What the shortcode would print; false to run it.
	 * @param string       $tag    Shortcode name.
	 * @return false|string
	 */
	public static function replace_shortcode( $output, $tag ) {
		if ( self::SHORTCODE === $tag && self::nothing_to_buy() ) {
			$output = self::closed_checkout();
		}
		return $output;
	}

	/**
	 * Checkout block: show the message instead of the form.
	 *
	 * @param string $content Rendered block.
	 */
	public static function replace_block( $content ): string {
		return self::nothing_to_buy() ? self::closed_checkout() : (string) $content;
	}

	/** Classic cart: say why the cart cannot be checked out, and what to do. */
	public static function cart_notice(): void {
		if ( '' !== BTCS_Enforcer::cart_share() ) {
			wc_print_notice( esc_html( BTCS_Enforcer::checkout_message() ), 'notice' );
		}
	}

	/** Classic cart: no checkout button while the cart cannot be checked out. */
	public static function hide_checkout_button(): void {
		if ( '' !== BTCS_Enforcer::cart_share() ) {
			remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
		}
	}

	/** Whether this is the checkout form and nothing in the cart can be bought. */
	private static function nothing_to_buy(): bool {
		return self::on_checkout_form() && BTCS_Enforcer::CART_ALL === BTCS_Enforcer::cart_share();
	}

	/** What the checkout page shows when nothing in the cart can be bought. */
	public static function closed_checkout(): string {
		$heading = __( 'Nothing in your cart can be checked out right now', 'beardo-close-my-store' );
		$back    = __( 'Return to cart', 'beardo-close-my-store' );
		return '<div class="woocommerce btcs-checkout-closed">'
			. '<h2>' . esc_html( $heading ) . '</h2>'
			. '<p>' . esc_html( BTCS_Enforcer::message() ) . '</p>'
			. '<p><a class="button wc-backward" href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html( $back ) . '</a></p>'
			. '</div>';
	}
}
