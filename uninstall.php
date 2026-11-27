<?php
/**
 * Uninstall cleanup for ForgeHub Sticky Cart (Free build).
 *
 * @package ForgeHub_Sticky_Cart
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_sc_settings' );
delete_option( 'wpfh_sc_pro_settings' );
delete_option( 'wpfh_sc_review_nudge' );
