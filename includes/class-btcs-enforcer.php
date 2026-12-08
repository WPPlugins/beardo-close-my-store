<?php
/**
 * Stops purchases while the store is closed. Everything here runs on the
 * server; hiding buttons in the browser is only cosmetic.
 *
 * Carts are left alone: products are not reported as unpurchasable while
 * WooCommerce is loading a saved cart, because it would empty the cart.
 * Paying for an existing order and subscription renewals are not touched.
 *
 * @package BeardoCloseMyStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Server-side enforcement blocking purchases while the store is closed.
 */
final class BTCS_Enforcer {

	const ERROR_CODE = 'btcs_store_closed';

	/** Nothing in the cart can be bought right now. */
	const CART_ALL = 'all';

	/** Part of the cart can be bought right now. */
	const CART_SOME = 'some';

	/**
	 * True while WooCommerce restores a cart from the session.
	 *
	 * @var bool
	 */
	private static $loading_cart = false;

	/**
	 * Register WooCommerce purchasability, cart, and checkout enforcement hooks.
	 */
	public static function init(): void {
		add_action( 'woocommerce_load_cart_from_session', array( __CLASS__, 'cart_loading' ), 1 );
		add_action( 'woocommerce_cart_loaded_from_session', array( __CLASS__, 'cart_loaded' ), 1 );
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'purchasable' ), 100, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( __CLASS__, 'purchasable' ), 100, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 100, 4 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate_checkout' ), 100, 2 );
		add_action( 'woocommerce_store_api_cart_errors', array( __CLASS__, 'store_api_cart_errors' ), 100 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'store_api_checkout' ), 1 );
	}

	/**
	 * Mark the cart as restoring from session so items are not dropped.
	 */
	public static function cart_loading(): void {
		self::$loading_cart = true;
	}

	/**
	 * Mark the session cart restore as finished.
	 */
	public static function cart_loaded(): void {
		self::$loading_cart = false;
	}

	/**
	 * Whether a product cannot be bought right now. An add-on can keep
	 * chosen products on sale through the filter.
	 *
	 * @param WC_Product|null $product Product, when known.
	 */
	public static function is_blocked( $product = null ): bool {
		$status  = BTCS_Status::current();
		$blocked = $status['is_closed'];
		if ( $blocked && $product instanceof WC_Product ) {
			$blocked = (bool) apply_filters( 'btcs_product_is_blocked', true, $product, $status );
		}
		return $blocked;
	}

	/** The reason shown to a shopper whose purchase is refused. */
	public static function message(): string {
		return BTCS_Messages::text( BTCS_Status::current() );
	}

	/**
	 * Report products as not purchasable, which removes add-to-cart buttons.
	 *
	 * @param bool       $purchasable Current value.
	 * @param WC_Product $product     Product.
	 */
	public static function purchasable( $purchasable, $product ): bool {
		return $purchasable && ( self::$loading_cart || ! self::is_blocked( $product ) );
	}

	/**
	 * Refuse add to cart.
	 *
	 * @param bool  $passed     Current value.
	 * @param int   $product_id Product being added.
	 * @param mixed ...$args    Quantity, then the variation ID when present.
	 */
	public static function validate_add_to_cart( $passed, $product_id, ...$args ): bool {
		if ( $passed ) {
			$variation_id = absint( $args[1] ?? 0 );
			$product      = $variation_id > 0 ? wc_get_product( $variation_id ) : null;
			if ( ! $product ) {
				$product = wc_get_product( $product_id );
			}
			if ( self::is_blocked( $product ) ) {
				wc_add_notice( self::message(), 'error' );
				$passed = false;
			}
		}
		return (bool) $passed;
	}

	/**
	 * Names of the cart items that cannot be bought right now.
	 *
	 * @return string[]
	 */
	private static function blocked_items(): array {
		$names = array();
		$cart  = WC()->cart;
		if ( BTCS_Status::is_closed() && $cart ) {
			foreach ( $cart->get_cart() as $item ) {
				$product = $item['data'] ?? null;
				if ( self::is_blocked( $product ) ) {
					$names[] = $product instanceof WC_Product ? $product->get_name() : '';
				}
			}
		}
		return $names;
	}

	/** Whether the cart holds anything that cannot be bought right now. */
	private static function cart_is_blocked(): bool {
		return (bool) self::blocked_items();
	}

	/**
	 * How much of the cart is held back: CART_ALL when nothing in it can be
	 * bought right now, CART_SOME when only part of it, '' when none of it.
	 */
	public static function cart_share(): string {
		$blocked = count( self::blocked_items() );
		$share   = '';
		if ( $blocked > 0 ) {
			$share = $blocked < count( WC()->cart->get_cart() ) ? self::CART_SOME : self::CART_ALL;
		}
		return $share;
	}

	/**
	 * The reason a checkout is refused. When only some of the cart is held
	 * back (an add-on keeps chosen products on sale), the items are named.
	 */
	public static function checkout_message(): string {
		$blocked = array_filter( self::blocked_items() );
		$message = self::message();
		if ( $blocked && count( $blocked ) < count( WC()->cart->get_cart() ) ) {
			/* translators: %s: comma-separated product names. */
			$message .= ' ' . sprintf( __( 'Remove these items to check out the rest now, and add them again once we reopen: %s.', 'beardo-close-my-store' ), implode( ', ', $blocked ) );
		}
		return $message;
	}

	/**
	 * Add the reason to a list of errors when the cart cannot be bought.
	 *
	 * @param mixed $errors The list WooCommerce passed; anything else is left alone.
	 */
	private static function add_closed_error( $errors ): void {
		if ( $errors instanceof WP_Error && self::cart_is_blocked() ) {
			$errors->add( self::ERROR_CODE, self::checkout_message() );
		}
	}

	/**
	 * Classic checkout: refuse the order.
	 *
	 * @param array    $_data  Unused: posted checkout data.
	 * @param WP_Error $errors Validation errors.
	 */
	public static function validate_checkout( $_data, $errors ): void {
		self::add_closed_error( $errors );
	}

	/**
	 * Cart and Checkout blocks: show the reason on the cart.
	 *
	 * @param WP_Error $errors Cart errors.
	 */
	public static function store_api_cart_errors( $errors ): void {
		self::add_closed_error( $errors );
	}

	/**
	 * Checkout block and headless checkouts: refuse the order. The hook is
	 * fired from inside the Store API, so its exception class is always loaded.
	 *
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When the store is closed.
	 */
	public static function store_api_checkout(): void {
		if ( self::cart_is_blocked() ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( esc_html( self::ERROR_CODE ), esc_html( self::checkout_message() ), 403 );
		}
	}
}
