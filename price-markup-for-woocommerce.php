<?php
/**
 * Plugin Name: Price Markup for WooCommerce
 * Description: Apply a customer-facing percentage markup to WooCommerce product prices without changing your saved catalogue prices.
 * Version: 1.0.0
 * Author: Peter Stavrou
 * Author Email: peter@peterstavrou.com
 * Author URI: https://peterstavrou.com/
 * Requires Plugins: woocommerce
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Text Domain: price-markup-for-woocommerce
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

final class WooCommerce_Price_Markup {

	const DEFAULT_MARKUP_PERCENTAGE = 0;
	const MARKUP_META_KEY = '_woocommerce_price_markup_applied';
	const MARKUP_PERCENTAGE_OPTION = 'woocommerce_price_markup_percentage';

	/** @var WooCommerce_Price_Markup|null */
	private static $instance = null;

	/**
	 * Gets the plugin instance.
	 *
	 * @return WooCommerce_Price_Markup
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers pricing filters after WooCommerce has loaded.
	 *
	 * @return void
	 */
	public function register_hooks() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}

		$price_filters = array(
			'woocommerce_product_get_price',
			'woocommerce_product_get_regular_price',
			'woocommerce_product_get_sale_price',
			'woocommerce_product_variation_get_price',
			'woocommerce_product_variation_get_regular_price',
			'woocommerce_product_variation_get_sale_price',
			'woocommerce_variation_prices_price',
			'woocommerce_variation_prices_regular_price',
			'woocommerce_variation_prices_sale_price',
		);

		foreach ( $price_filters as $price_filter ) {
			add_filter( $price_filter, array( $this, 'mark_up_price' ), 10, 2 );
		}

		add_filter( 'woocommerce_get_variation_prices_hash', array( $this, 'add_variation_price_hash' ) );
		add_filter( 'sync_square_modifiers_modifier_price', array( $this, 'mark_up_modifier_price' ), 10, 2 );
		add_filter( 'sync_square_modifiers_prices_are_marked_up', '__return_true' );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_plugin_settings_link' ) );
	}

	/**
	 * Applies the customer-facing markup and rounding rule.
	 *
	 * @param string|float $price Product price.
	 * @param WC_Product|null $product Product object.
	 * @return string|float
	 */
	public function mark_up_price( $price, $product = null ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $price;
		}

		if ( defined( 'DOING_SQUARE_SYNC' ) && DOING_SQUARE_SYNC ) {
			return $price;
		}

		if ( $product instanceof WC_Product && 'yes' === $product->get_meta( self::MARKUP_META_KEY, true ) ) {
			return $price;
		}

		if ( '' === $price || null === $price ) {
			return $price;
		}

		if ( 0 >= $this->get_markup_percentage() ) {
			return $price;
		}

		$marked_up_price = (float) $price * $this->get_markup_factor();
		$price_rounded_up_to_five_cents = ceil( round( $marked_up_price * 20, 8 ) ) / 20;

		return wc_format_decimal(
			$price_rounded_up_to_five_cents,
			wc_get_price_decimals()
		);
	}

	/**
	 * Applies the same markup to a Square modifier option.
	 *
	 * @param string|float $price Modifier price.
	 * @param array $modifier_option Modifier option data.
	 * @return string|float
	 */
	public function mark_up_modifier_price( $price, $modifier_option ) {
		return $this->mark_up_price( $price );
	}

	/**
	 * Invalidates cached variation prices when the markup rule changes.
	 *
	 * @param array $variation_price_hash Variation price hash.
	 * @return array
	 */
	public function add_variation_price_hash( $variation_price_hash ) {
		$variation_price_hash['woocommerce_price_markup'] = $this->get_markup_percentage() . '%-rounded-up-to-5c';
		$variation_price_hash['woocommerce_price_markup_bypassed'] = ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'DOING_SQUARE_SYNC' ) && DOING_SQUARE_SYNC );

		return $variation_price_hash;
	}

	/**
	 * Adds the WooCommerce submenu page.
	 *
	 * @return void
	 */
	public function add_settings_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Price Markup for WooCommerce', 'price-markup-for-woocommerce' ),
			__( 'Price Markup for WooCommerce', 'price-markup-for-woocommerce' ),
			'manage_woocommerce',
			'price-markup-for-woocommerce',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Adds a direct link to the settings screen on the Plugins page.
	 *
	 * @param string[] $plugin_action_links Plugin action links.
	 * @return string[]
	 */
	public function add_plugin_settings_link( $plugin_action_links ) {
		array_unshift( $plugin_action_links, '<a href="' . esc_url( admin_url( 'admin.php?page=price-markup-for-woocommerce' ) ) . '">' . esc_html__( 'Settings', 'price-markup-for-woocommerce' ) . '</a>' );

		return $plugin_action_links;
	}

	/**
	 * Registers the markup percentage setting.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'woocommerce_price_markup_settings',
			self::MARKUP_PERCENTAGE_OPTION,
			array(
				'sanitize_callback' => array( $this, 'sanitize_markup_percentage' ),
				'default'           => self::DEFAULT_MARKUP_PERCENTAGE,
			)
		);

		add_settings_section(
			'woocommerce_price_markup_settings_section',
			__( 'Markup settings', 'price-markup-for-woocommerce' ),
			array( $this, 'render_settings_section' ),
			'price-markup-for-woocommerce'
		);

		add_settings_field(
			'woocommerce_price_markup_percentage',
			__( 'Markup percentage', 'price-markup-for-woocommerce' ),
			array( $this, 'render_markup_percentage_field' ),
			'price-markup-for-woocommerce',
			'woocommerce_price_markup_settings_section'
		);
	}

	/**
	 * Ensures the markup percentage remains within a sensible range.
	 *
	 * @param mixed $markup_percentage Submitted percentage.
	 * @return float
	 */
	public function sanitize_markup_percentage( $markup_percentage ) {
		if ( ! is_numeric( $markup_percentage ) || (float) $markup_percentage < 0 || (float) $markup_percentage > 100 ) {
			add_settings_error(
				'woocommerce_price_markup_settings',
				'invalid_markup_percentage',
				__( 'Enter a markup percentage from 0 to 100.', 'price-markup-for-woocommerce' )
			);

			return $this->get_markup_percentage();
		}

		return round( (float) $markup_percentage, 2 );
	}

	/**
	 * Renders the settings section description.
	 *
	 * @return void
	 */
	public function render_settings_section() {
		echo '<p>' . esc_html__( 'The markup applies to customer-facing product, variation, sale and Square modifier prices.', 'price-markup-for-woocommerce' ) . '</p>';
		echo '<p>' . esc_html__( 'Prices are rounded up to the nearest 5 cents.', 'price-markup-for-woocommerce' ) . '</p>';
	}

	/**
	 * Renders the markup percentage field.
	 *
	 * @return void
	 */
	public function render_markup_percentage_field() {
		?>
		<input name="<?php echo esc_attr( self::MARKUP_PERCENTAGE_OPTION ); ?>" type="number" min="0" max="100" step="0.01" value="<?php echo esc_attr( $this->get_markup_percentage() ); ?>" class="small-text">%
		<?php
	}

	/**
	 * Renders the plugin settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Price Markup for WooCommerce', 'price-markup-for-woocommerce' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'woocommerce_price_markup_settings' );
				do_settings_sections( 'price-markup-for-woocommerce' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Gets the configured markup percentage.
	 *
	 * @return float
	 */
	private function get_markup_percentage() {
		$markup_percentage = get_option( self::MARKUP_PERCENTAGE_OPTION, self::DEFAULT_MARKUP_PERCENTAGE );

		if ( ! is_numeric( $markup_percentage ) ) {
			return self::DEFAULT_MARKUP_PERCENTAGE;
		}

		return (float) $markup_percentage;
	}

	/**
	 * Gets the percentage as a multiplier.
	 *
	 * @return float
	 */
	private function get_markup_factor() {
		return 1 + ( $this->get_markup_percentage() / 100 );
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'register_hooks' ), 20 );
	}
}

WooCommerce_Price_Markup::instance();
