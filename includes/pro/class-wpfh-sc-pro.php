<?php
/**
 * Pro module for ForgeHub Sticky Cart.
 *
 * Adds Desktop + Mobile placement (Top / Bottom), in-bar AJAX variation
 * selector, live low-stock counter badge, and live sale countdown timer.
 *
 * @package ForgeHub_Sticky_Cart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SC_Pro
 */
class WPFH_SC_Pro {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_SC_Pro|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_SC_Pro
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
		add_filter( 'wpfh_sc_bar_layout', array( $this, 'filter_layout' ), 10, 3 );
		add_filter( 'wpfh_sc_bar_meta_html', array( $this, 'render_stock_and_countdown' ), 10, 2 );
		add_filter( 'wpfh_sc_bar_variations_html', array( $this, 'render_inline_variations' ), 10, 2 );

		add_action( 'wpfh_sc_render_pro_settings', array( $this, 'render_pro_settings_card' ) );
		add_action( 'wpfh_sc_save_pro_settings', array( $this, 'save_pro_settings' ) );
	}

	/**
	 * Default Pro settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'devices'              => 'both',
			'position'             => 'bottom',
			'enable_variations'    => 1,
			'enable_stock_badge'   => 1,
			'low_stock_threshold'  => 10,
			'enable_countdown'     => 1,
			'countdown_label'      => __( 'Sale ends in', 'forgehub-sticky-cart' ),
		);
	}

	/**
	 * Get merged Pro settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( WPFH_SC_Settings::PRO_OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Override bar device visibility and top/bottom position.
	 *
	 * @param array      $layout   Default Free layout.
	 * @param WC_Product $product  Current product.
	 * @param array      $settings Free settings.
	 * @return array
	 */
	public function filter_layout( $layout, $product, $settings ) {
		$pro = self::get_settings();
		return array(
			'devices'  => in_array( $pro['devices'], array( 'mobile', 'desktop', 'both' ), true ) ? $pro['devices'] : 'both',
			'position' => in_array( $pro['position'], array( 'top', 'bottom' ), true ) ? $pro['position'] : 'bottom',
		);
	}

	/**
	 * Render live stock badge and sale countdown timer inside the sticky bar.
	 *
	 * @param string     $html    Existing meta HTML.
	 * @param WC_Product $product Current product.
	 * @return string
	 */
	public function render_stock_and_countdown( $html, $product ) {
		$pro   = self::get_settings();
		$parts = array();

		if ( ! empty( $pro['enable_stock_badge'] ) && $product->managing_stock() ) {
			$qty = $product->get_stock_quantity();
			if ( null !== $qty && $qty > 0 && $qty <= absint( $pro['low_stock_threshold'] ) ) {
				// translators: %d is the remaining stock quantity.
				$stock_text = sprintf( __( 'Only %d left in stock', 'forgehub-sticky-cart' ), (int) $qty );
				$parts[]    = '<span class="wpfh-sc-stock-badge">' . esc_html( $stock_text ) . '</span>';
			}
		}

		if ( ! empty( $pro['enable_countdown'] ) && $product->is_on_sale() ) {
			$sale_end = $product->get_date_on_sale_to();
			if ( $sale_end ) {
				$end_ts = (int) $sale_end->getTimestamp();
				if ( $end_ts > time() ) {
					$parts[] = '<span class="wpfh-sc-countdown" data-end-ts="' . esc_attr( (string) $end_ts ) . '">'
						. esc_html( $pro['countdown_label'] ) . ' <strong class="wpfh-sc-countdown-time">--:--:--</strong>'
						. '</span>';
				}
			}
		}

		if ( ! empty( $parts ) ) {
			$html .= '<div class="wpfh-sc-meta-badges">' . implode( '', $parts ) . '</div>';
		}

		return $html;
	}

	/**
	 * Render compact in-bar AJAX variation dropdowns for variable products.
	 *
	 * @param string     $html    Existing variation HTML.
	 * @param WC_Product $product Current product.
	 * @return string
	 */
	public function render_inline_variations( $html, $product ) {
		$pro = self::get_settings();
		if ( empty( $pro['enable_variations'] ) || ! $product->is_type( 'variable' ) ) {
			return $html;
		}

		$attributes = $product->get_variation_attributes();
		if ( empty( $attributes ) ) {
			return $html;
		}

		$available = $product->get_available_variations();
		$map       = array();
		foreach ( $available as $var ) {
			$map[] = array(
				'variation_id' => (int) $var['variation_id'],
				'attributes'   => $var['attributes'],
				'price_html'   => wp_strip_all_tags( isset( $var['price_html'] ) ? $var['price_html'] : '' ),
				'is_in_stock'  => ! empty( $var['is_in_stock'] ),
			);
		}

		$out = '<div class="wpfh-sc-variations" data-variations="' . esc_attr( wp_json_encode( $map ) ) . '">';
		foreach ( $attributes as $attr_name => $options ) {
			$field_name = 'attribute_' . sanitize_title( $attr_name );
			$label      = wc_attribute_label( $attr_name );
			$out       .= '<select class="wpfh-sc-var-select" data-attr-name="' . esc_attr( $field_name ) . '" aria-label="' . esc_attr( $label ) . '">';
			// translators: %s is the product variation attribute label (e.g. Size, Color).
			$out .= '<option value="">' . esc_html( sprintf( __( 'Choose %s', 'forgehub-sticky-cart' ), $label ) ) . '</option>';
			foreach ( $options as $opt ) {
				$out .= '<option value="' . esc_attr( $opt ) . '">' . esc_html( $opt ) . '</option>';
			}
			$out .= '</select>';
		}
		$out .= '</div>';

		return $html . $out;
	}

	/**
	 * Render Pro settings card in admin.
	 *
	 * @return void
	 */
	public function render_pro_settings_card() {
		$pro = self::get_settings();
		?>
		<div class="wpfh-sc-card wpfh-sc-pro-card">
			<h2><?php esc_html_e( 'Pro Placement, AJAX Variations & Urgency', 'forgehub-sticky-cart' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wpfh-sc-devices"><?php esc_html_e( 'Device Visibility', 'forgehub-sticky-cart' ); ?></label></th>
					<td>
						<select id="wpfh-sc-devices" name="wpfh_sc_pro[devices]">
							<option value="both" <?php selected( 'both', $pro['devices'] ); ?>><?php esc_html_e( 'Desktop & Mobile', 'forgehub-sticky-cart' ); ?></option>
							<option value="mobile" <?php selected( 'mobile', $pro['devices'] ); ?>><?php esc_html_e( 'Mobile Only (<= 768px)', 'forgehub-sticky-cart' ); ?></option>
							<option value="desktop" <?php selected( 'desktop', $pro['devices'] ); ?>><?php esc_html_e( 'Desktop Only (> 768px)', 'forgehub-sticky-cart' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpfh-sc-position"><?php esc_html_e( 'Bar Position', 'forgehub-sticky-cart' ); ?></label></th>
					<td>
						<select id="wpfh-sc-position" name="wpfh_sc_pro[position]">
							<option value="bottom" <?php selected( 'bottom', $pro['position'] ); ?>><?php esc_html_e( 'Bottom Fixed', 'forgehub-sticky-cart' ); ?></option>
							<option value="top" <?php selected( 'top', $pro['position'] ); ?>><?php esc_html_e( 'Top Fixed', 'forgehub-sticky-cart' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'In-Bar AJAX Variations', 'forgehub-sticky-cart' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wpfh_sc_pro[enable_variations]" value="1" <?php checked( 1, (int) $pro['enable_variations'] ); ?> />
							<?php esc_html_e( 'Render variation dropdowns inside the sticky bar for one-click AJAX add-to-cart', 'forgehub-sticky-cart' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Live Stock Counter', 'forgehub-sticky-cart' ); ?></th>
					<td>
						<label style="display:block;margin-bottom:6px;">
							<input type="checkbox" name="wpfh_sc_pro[enable_stock_badge]" value="1" <?php checked( 1, (int) $pro['enable_stock_badge'] ); ?> />
							<?php esc_html_e( 'Show live remaining stock badge when inventory is low', 'forgehub-sticky-cart' ); ?>
						</label>
						<label for="wpfh-sc-low-stock"><?php esc_html_e( 'Low stock threshold:', 'forgehub-sticky-cart' ); ?></label>
						<input type="number" min="1" max="500" id="wpfh-sc-low-stock" name="wpfh_sc_pro[low_stock_threshold]" value="<?php echo esc_attr( (string) $pro['low_stock_threshold'] ); ?>" class="small-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sale Countdown Timer', 'forgehub-sticky-cart' ); ?></th>
					<td>
						<label style="display:block;margin-bottom:6px;">
							<input type="checkbox" name="wpfh_sc_pro[enable_countdown]" value="1" <?php checked( 1, (int) $pro['enable_countdown'] ); ?> />
							<?php esc_html_e( 'Display live countdown timer for scheduled WooCommerce sales', 'forgehub-sticky-cart' ); ?>
						</label>
						<input type="text" name="wpfh_sc_pro[countdown_label]" value="<?php echo esc_attr( $pro['countdown_label'] ); ?>" class="regular-text" />
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Sanitize and save Pro settings.
	 *
	 * @param array $post_data Full POST payload.
	 * @return void
	 */
	public function save_pro_settings( $post_data ) {
		$raw      = isset( $post_data['wpfh_sc_pro'] ) && is_array( $post_data['wpfh_sc_pro'] ) ? $post_data['wpfh_sc_pro'] : array();
		$defaults = self::get_defaults();

		$devices  = isset( $raw['devices'] ) ? sanitize_key( wp_unslash( $raw['devices'] ) ) : $defaults['devices'];
		$position = isset( $raw['position'] ) ? sanitize_key( wp_unslash( $raw['position'] ) ) : $defaults['position'];
		$low      = isset( $raw['low_stock_threshold'] ) ? max( 1, absint( $raw['low_stock_threshold'] ) ) : $defaults['low_stock_threshold'];

		$clean = array(
			'devices'             => in_array( $devices, array( 'mobile', 'desktop', 'both' ), true ) ? $devices : 'both',
			'position'            => in_array( $position, array( 'top', 'bottom' ), true ) ? $position : 'bottom',
			'enable_variations'   => ! empty( $raw['enable_variations'] ) ? 1 : 0,
			'enable_stock_badge'  => ! empty( $raw['enable_stock_badge'] ) ? 1 : 0,
			'low_stock_threshold' => min( 500, $low ),
			'enable_countdown'    => ! empty( $raw['enable_countdown'] ) ? 1 : 0,
			'countdown_label'     => isset( $raw['countdown_label'] ) ? sanitize_text_field( wp_unslash( $raw['countdown_label'] ) ) : $defaults['countdown_label'],
		);

		update_option( WPFH_SC_Settings::PRO_OPTION_NAME, $clean );
	}
}
