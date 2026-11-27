<?php
/**
 * Frontend sticky add-to-cart bar engine for ForgeHub Sticky Cart.
 *
 * @package ForgeHub_Sticky_Cart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SC_Engine
 */
class WPFH_SC_Engine {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_SC_Engine|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_SC_Engine
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_sticky_bar' ), 20 );
		add_action( 'wp_ajax_wpfh_sc_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_wpfh_sc_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
	}

	/**
	 * Check whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}

	/**
	 * Check whether the sticky bar should render on the current request.
	 *
	 * @return bool
	 */
	public function should_render() {
		if ( ! self::is_woocommerce_active() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return false;
		}
		$settings = WPFH_SC_Settings::get_all();
		if ( empty( $settings['enabled'] ) ) {
			return false;
		}
		$current_product = wc_get_product( get_the_ID() );
		if ( ! $current_product || ! is_a( $current_product, 'WC_Product' ) ) {
			return false;
		}
		if ( ! empty( $settings['hide_outofstock'] ) && ! $current_product->is_in_stock() ) {
			return false;
		}
		return true;
	}

	/**
	 * Enqueue frontend CSS and JS on single product pages.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_render() ) {
			return;
		}

		$settings = WPFH_SC_Settings::get_all();

		$css_file = WPFH_SC_PATH . 'assets/css/frontend.css';
		$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_SC_VERSION;
		wp_enqueue_style( 'wpfh-sc-frontend', WPFH_SC_URL . 'assets/css/frontend.css', array(), $css_ver );

		$js_file = WPFH_SC_PATH . 'assets/js/frontend.js';
		$js_ver  = file_exists( $js_file ) ? (string) filemtime( $js_file ) : WPFH_SC_VERSION;
		wp_enqueue_script( 'wpfh-sc-frontend', WPFH_SC_URL . 'assets/js/frontend.js', array(), $js_ver, true );

		wp_localize_script(
			'wpfh-sc-frontend',
			'wpfhScConfig',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'wpfh_sc_atc_nonce' ),
				'scrollOffset' => absint( $settings['scroll_offset'] ),
				'addingText'   => __( 'Adding...', 'forgehub-sticky-cart' ),
				'addedText'    => __( 'Added!', 'forgehub-sticky-cart' ),
				'selectOption' => __( 'Select options', 'forgehub-sticky-cart' ),
			)
		);
	}

	/**
	 * Render the sticky add-to-cart bar in wp_footer on single product pages.
	 *
	 * @return void
	 */
	public function render_sticky_bar() {
		if ( ! $this->should_render() ) {
			return;
		}

		$current_product = wc_get_product( get_the_ID() );
		if ( ! $current_product || ! is_a( $current_product, 'WC_Product' ) ) {
			return;
		}

		$settings = WPFH_SC_Settings::get_all();

		/**
		 * Filter device & position configuration (Pro overrides for desktop + top/bottom).
		 *
		 * @param array      $layout   Default Free layout (mobile-only, bottom).
		 * @param WC_Product $product  Current product.
		 * @param array      $settings Free settings.
		 */
		$layout = apply_filters(
			'wpfh_sc_bar_layout',
			array(
				'devices'  => 'mobile',
				'position' => 'bottom',
			),
			$current_product,
			$settings
		);

		$classes = array(
			'wpfh-sc-bar',
			'wpfh-sc-device-' . sanitize_html_class( $layout['devices'] ),
			'wpfh-sc-pos-' . sanitize_html_class( $layout['position'] ),
		);

		$style_vars = sprintf(
			'--wpfh-sc-bg:%1$s;--wpfh-sc-text:%2$s;--wpfh-sc-btn-bg:%3$s;--wpfh-sc-btn-text:%4$s;',
			esc_attr( $settings['bg_color'] ),
			esc_attr( $settings['text_color'] ),
			esc_attr( $settings['button_bg_color'] ),
			esc_attr( $settings['button_txt_color'] )
		);

		$is_variable = $current_product->is_type( 'variable' );
		$thumb_url   = ! empty( $settings['show_thumbnail'] ) ? get_the_post_thumbnail_url( $current_product->get_id(), 'thumbnail' ) : '';

		/**
		 * Allow Pro module to inject stock badge & sale countdown into meta area.
		 *
		 * @param string     $meta_html Extra HTML.
		 * @param WC_Product $product   Current product.
		 */
		$pro_meta_html = (string) apply_filters( 'wpfh_sc_bar_meta_html', '', $current_product );

		/**
		 * Allow Pro module to inject inline AJAX variation selectors.
		 *
		 * @param string     $var_html Extra HTML.
		 * @param WC_Product $product  Current product.
		 */
		$pro_var_html = (string) apply_filters( 'wpfh_sc_bar_variations_html', '', $current_product );
		?>
		<div id="wpfh-sticky-cart-bar"
			class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			style="<?php echo esc_attr( $style_vars ); ?>"
			role="region"
			aria-label="<?php esc_attr_e( 'Quick Add to Cart Bar', 'forgehub-sticky-cart' ); ?>"
			data-product-id="<?php echo esc_attr( (string) $current_product->get_id() ); ?>"
			data-product-type="<?php echo esc_attr( $current_product->get_type() ); ?>"
			data-has-inline-variations="<?php echo '' !== $pro_var_html ? '1' : '0'; ?>">
			<div class="wpfh-sc-inner">
				<div class="wpfh-sc-product">
					<?php if ( $thumb_url ) : ?>
						<img class="wpfh-sc-thumb" src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $current_product->get_name() ); ?>" width="44" height="44" loading="lazy" />
					<?php endif; ?>
					<div class="wpfh-sc-info">
						<span class="wpfh-sc-title"><?php echo esc_html( $current_product->get_name() ); ?></span>
						<span class="wpfh-sc-price"><?php echo wp_kses_post( $current_product->get_price_html() ); ?></span>
						<?php
						if ( '' !== $pro_meta_html ) {
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Pro filter.
							echo $pro_meta_html;
						}
						?>
					</div>
				</div>

				<?php
				if ( '' !== $pro_var_html ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Pro filter.
					echo $pro_var_html;
				}
				?>

				<div class="wpfh-sc-actions">
					<button type="button"
						class="wpfh-sc-atc-btn"
						data-product-id="<?php echo esc_attr( (string) $current_product->get_id() ); ?>"
						data-variation-id="0"
						data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>">
						<?php echo esc_html( $settings['button_text'] ); ?>
					</button>
					<span class="wpfh-sc-status" aria-live="polite"></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle AJAX Add to Cart from the sticky bar (simple or Pro variation).
	 *
	 * @return void
	 */
	public function ajax_add_to_cart() {
		check_ajax_referer( 'wpfh_sc_atc_nonce', 'nonce' );

		if ( ! self::is_woocommerce_active() || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce cart is unavailable.', 'forgehub-sticky-cart' ) ), 400 );
		}

		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$quantity     = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;

		$attributes = array();
		if ( isset( $_POST['attributes'] ) && is_array( $_POST['attributes'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			foreach ( wp_unslash( $_POST['attributes'] ) as $k => $v ) {
				$attributes[ sanitize_key( $k ) ] = sanitize_text_field( (string) $v );
			}
		}

		if ( $product_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'forgehub-sticky-cart' ) ), 400 );
		}

		$added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $attributes );
		if ( ! $added ) {
			wp_send_json_error( array( 'message' => __( 'Could not add product to cart.', 'forgehub-sticky-cart' ) ), 400 );
		}

		wp_send_json_success(
			array(
				'cart_count' => WC()->cart->get_cart_contents_count(),
				'cart_url'   => wc_get_cart_url(),
				'message'    => __( 'Added to cart!', 'forgehub-sticky-cart' ),
			)
		);
	}
}
