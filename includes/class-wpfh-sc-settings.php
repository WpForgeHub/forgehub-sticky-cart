<?php
/**
 * Settings handler for ForgeHub Sticky Cart.
 *
 * @package ForgeHub_Sticky_Cart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SC_Settings
 */
class WPFH_SC_Settings {

	/**
	 * Main settings option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'wpfh_sc_settings';

	/**
	 * Pro settings option name.
	 *
	 * @var string
	 */
	const PRO_OPTION_NAME = 'wpfh_sc_pro_settings';

	/**
	 * Default Free settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enabled'          => 1,
			'scroll_offset'    => 280,
			'show_thumbnail'   => 1,
			'hide_outofstock'  => 1,
			'button_text'      => __( 'Add to Cart', 'forgehub-sticky-cart' ),
			'bg_color'         => '#0f172a',
			'text_color'       => '#ffffff',
			'button_bg_color'  => '#c2410c',
			'button_txt_color' => '#ffffff',
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Sanitize Free settings.
	 *
	 * @param array $input Raw POST input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::get_defaults();
		$input    = is_array( $input ) ? $input : array();

		$offset = isset( $input['scroll_offset'] ) ? absint( $input['scroll_offset'] ) : $defaults['scroll_offset'];
		if ( $offset > 2000 ) {
			$offset = 2000;
		}

		$btn_text = isset( $input['button_text'] ) ? sanitize_text_field( wp_unslash( $input['button_text'] ) ) : $defaults['button_text'];
		if ( '' === $btn_text ) {
			$btn_text = $defaults['button_text'];
		}

		return array(
			'enabled'          => ! empty( $input['enabled'] ) ? 1 : 0,
			'scroll_offset'    => $offset,
			'show_thumbnail'   => ! empty( $input['show_thumbnail'] ) ? 1 : 0,
			'hide_outofstock'  => ! empty( $input['hide_outofstock'] ) ? 1 : 0,
			'button_text'      => $btn_text,
			'bg_color'         => self::sanitize_hex( isset( $input['bg_color'] ) ? $input['bg_color'] : '', $defaults['bg_color'] ),
			'text_color'       => self::sanitize_hex( isset( $input['text_color'] ) ? $input['text_color'] : '', $defaults['text_color'] ),
			'button_bg_color'  => self::sanitize_hex( isset( $input['button_bg_color'] ) ? $input['button_bg_color'] : '', $defaults['button_bg_color'] ),
			'button_txt_color' => self::sanitize_hex( isset( $input['button_txt_color'] ) ? $input['button_txt_color'] : '', $defaults['button_txt_color'] ),
		);
	}

	/**
	 * Sanitize hex color with fallback.
	 *
	 * @param string $color   Raw hex.
	 * @param string $default Fallback hex.
	 * @return string
	 */
	public static function sanitize_hex( $color, $default ) {
		$clean = sanitize_hex_color( wp_unslash( (string) $color ) );
		return $clean ? $clean : $default;
	}
}
