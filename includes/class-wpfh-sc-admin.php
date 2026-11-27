<?php
/**
 * Admin settings page for ForgeHub Sticky Cart.
 *
 * @package ForgeHub_Sticky_Cart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SC_Admin
 */
class WPFH_SC_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_SC_Admin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_SC_Admin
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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Register Settings > Sticky Cart menu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'ForgeHub Sticky Cart', 'forgehub-sticky-cart' ),
			__( 'Sticky Cart', 'forgehub-sticky-cart' ),
			'manage_options',
			'forgehub-sticky-cart',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin CSS & JS on our settings screen only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'settings_page_forgehub-sticky-cart' !== $hook_suffix ) {
			return;
		}

		$css_file = WPFH_SC_PATH . 'assets/css/admin.css';
		$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_SC_VERSION;
		wp_enqueue_style( 'wpfh-sc-admin', WPFH_SC_URL . 'assets/css/admin.css', array(), $css_ver );

		$js_file = WPFH_SC_PATH . 'assets/js/admin.js';
		$js_ver  = file_exists( $js_file ) ? (string) filemtime( $js_file ) : WPFH_SC_VERSION;
		wp_enqueue_script( 'wpfh-sc-admin', WPFH_SC_URL . 'assets/js/admin.js', array(), $js_ver, true );
	}

	/**
	 * Handle settings save with nonce & capability checks.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! isset( $_POST['wpfh_sc_save_settings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'wpfh_sc_settings_nonce', 'wpfh_sc_nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw   = isset( $_POST['wpfh_sc'] ) && is_array( $_POST['wpfh_sc'] ) ? wp_unslash( $_POST['wpfh_sc'] ) : array();
		$clean = WPFH_SC_Settings::sanitize( $raw );
		update_option( WPFH_SC_Settings::OPTION_NAME, $clean );

		/**
		 * Allow Pro module to persist its settings.
		 *
		 * @param array $post_data Full POST payload.
		 */
		do_action( 'wpfh_sc_save_pro_settings', $_POST );

		$nudge = WPFH_Sticky_Cart::get_instance()->get_review_nudge();
		if ( $nudge ) {
			$nudge->record_success();
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'forgehub-sticky-cart',
					'updated' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render admin settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s          = WPFH_SC_Settings::get_all();
		$is_pro     = wpfh_sc_is_pro();
		$woo_active = WPFH_SC_Engine::is_woocommerce_active();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved_flag = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		?>
		<div class="wrap wpfh-sc-wrap">
			<div class="wpfh-sc-topbar">
				<div>
					<h1><?php esc_html_e( 'ForgeHub Sticky Cart', 'forgehub-sticky-cart' ); ?></h1>
					<p class="wpfh-sc-subtitle"><?php esc_html_e( 'Keep the Add to Cart button within thumb reach as shoppers scroll WooCommerce product pages.', 'forgehub-sticky-cart' ); ?></p>
				</div>
				<div class="wpfh-sc-badges">
					<span class="wpfh-sc-badge"><?php echo esc_html( 'v' . WPFH_SC_VERSION ); ?></span>
					<span class="wpfh-sc-badge wpfh-sc-badge-mode"><?php echo $is_pro ? esc_html__( 'Pro Active', 'forgehub-sticky-cart' ) : esc_html__( 'Free Edition', 'forgehub-sticky-cart' ); ?></span>
				</div>
			</div>

			<?php if ( ! $woo_active ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'WooCommerce is not currently active. Activate WooCommerce to display the sticky add-to-cart bar on product pages.', 'forgehub-sticky-cart' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $saved_flag ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Sticky Cart settings saved.', 'forgehub-sticky-cart' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="wpfh-sc-card">
				<h2><?php esc_html_e( 'Live Bar Preview', 'forgehub-sticky-cart' ); ?></h2>
				<div id="wpfh-sc-preview-bar"
					class="wpfh-sc-preview-bar"
					style="background:<?php echo esc_attr( $s['bg_color'] ); ?>;color:<?php echo esc_attr( $s['text_color'] ); ?>;">
					<div class="wpfh-sc-preview-left">
						<span class="wpfh-sc-preview-title"><?php esc_html_e( 'Sample Ceramic Coffee Mug', 'forgehub-sticky-cart' ); ?></span>
						<span class="wpfh-sc-preview-price">$29.00</span>
					</div>
					<button type="button"
						id="wpfh-sc-preview-btn"
						class="wpfh-sc-preview-btn"
						style="background:<?php echo esc_attr( $s['button_bg_color'] ); ?>;color:<?php echo esc_attr( $s['button_txt_color'] ); ?>;">
						<?php echo esc_html( $s['button_text'] ); ?>
					</button>
				</div>
			</div>

			<form method="post" action="">
				<?php wp_nonce_field( 'wpfh_sc_settings_nonce', 'wpfh_sc_nonce' ); ?>
				<input type="hidden" name="wpfh_sc_save_settings" value="1" />

				<div class="wpfh-sc-grid">
					<div class="wpfh-sc-card">
						<h2><?php esc_html_e( 'Behavior & Trigger', 'forgehub-sticky-cart' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Enable Sticky Bar', 'forgehub-sticky-cart' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="wpfh_sc[enabled]" value="1" <?php checked( 1, (int) $s['enabled'] ); ?> />
										<?php esc_html_e( 'Show sticky Add-to-Cart bar on WooCommerce product pages', 'forgehub-sticky-cart' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-sc-offset"><?php esc_html_e( 'Scroll Trigger Offset (px)', 'forgehub-sticky-cart' ); ?></label></th>
								<td>
									<input type="number" min="0" max="2000" id="wpfh-sc-offset" name="wpfh_sc[scroll_offset]" value="<?php echo esc_attr( (string) $s['scroll_offset'] ); ?>" class="small-text" />
									<p class="description"><?php esc_html_e( 'Pixels scrolled down before the sticky bar slides into view.', 'forgehub-sticky-cart' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-sc-btn-text"><?php esc_html_e( 'Button Label', 'forgehub-sticky-cart' ); ?></label></th>
								<td>
									<input type="text" id="wpfh-sc-btn-text" name="wpfh_sc[button_text]" value="<?php echo esc_attr( $s['button_text'] ); ?>" class="regular-text" />
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Product Display Options', 'forgehub-sticky-cart' ); ?></th>
								<td>
									<label style="display:block;margin-bottom:6px;">
										<input type="checkbox" name="wpfh_sc[show_thumbnail]" value="1" <?php checked( 1, (int) $s['show_thumbnail'] ); ?> />
										<?php esc_html_e( 'Show product thumbnail image in sticky bar', 'forgehub-sticky-cart' ); ?>
									</label>
									<label style="display:block;">
										<input type="checkbox" name="wpfh_sc[hide_outofstock]" value="1" <?php checked( 1, (int) $s['hide_outofstock'] ); ?> />
										<?php esc_html_e( 'Hide sticky bar on out-of-stock products', 'forgehub-sticky-cart' ); ?>
									</label>
								</td>
							</tr>
						</table>
					</div>

					<div class="wpfh-sc-card">
						<h2><?php esc_html_e( 'Colors & Accessibility', 'forgehub-sticky-cart' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="wpfh-sc-bg"><?php esc_html_e( 'Bar Background', 'forgehub-sticky-cart' ); ?></label></th>
								<td><input type="color" id="wpfh-sc-bg" name="wpfh_sc[bg_color]" value="<?php echo esc_attr( $s['bg_color'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-sc-text"><?php esc_html_e( 'Bar Text Color', 'forgehub-sticky-cart' ); ?></label></th>
								<td><input type="color" id="wpfh-sc-text" name="wpfh_sc[text_color]" value="<?php echo esc_attr( $s['text_color'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-sc-btn-bg"><?php esc_html_e( 'Button Background', 'forgehub-sticky-cart' ); ?></label></th>
								<td><input type="color" id="wpfh-sc-btn-bg" name="wpfh_sc[button_bg_color]" value="<?php echo esc_attr( $s['button_bg_color'] ); ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh-sc-btn-txt"><?php esc_html_e( 'Button Text Color', 'forgehub-sticky-cart' ); ?></label></th>
								<td><input type="color" id="wpfh-sc-btn-txt" name="wpfh_sc[button_txt_color]" value="<?php echo esc_attr( $s['button_txt_color'] ); ?>" /></td>
							</tr>
						</table>
					</div>
				</div>

				<?php
				/**
				 * Render Pro settings card when Pro module is active.
				 */
				do_action( 'wpfh_sc_render_pro_settings' );
				?>

				<p class="submit">
					<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save Changes', 'forgehub-sticky-cart' ); ?></button>
				</p>
			</form>

			<div class="wpfh-sc-footer">
				<span><?php esc_html_e( 'ForgeHub Sticky Cart — 100% local, zero external APIs.', 'forgehub-sticky-cart' ); ?></span>
				<?php if ( ! $is_pro ) : ?>
					<a href="<?php echo esc_url( wpfh_sc_get_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Priority Support & Pro', 'forgehub-sticky-cart' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
