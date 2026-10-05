<?php
/**
 * Sanitize widget settings for safe AJAX replay (whitelist only).
 *
 * The whitelists live in includes/schema/; add new replayed settings there.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_sanitize_product_grid_settings_ajax' ) ) {
	/**
	 * Sanitize Product Grid settings array from AJAX JSON.
	 *
	 * @param mixed $settings Raw decoded settings.
	 * @return array<string, mixed>
	 */
	function gridifyplus_sanitize_product_grid_settings_ajax( $settings ) {
		return gridifyplus_sanitize_by_schema( $settings, gridifyplus_get_schema( 'product-grid' ) );
	}
}

if ( ! function_exists( 'gridifyplus_sanitize_post_grid_settings_ajax' ) ) {
	/**
	 * Sanitize Post Grid settings array from AJAX JSON.
	 *
	 * @param mixed $settings Raw decoded settings.
	 * @return array<string, mixed>
	 */
	function gridifyplus_sanitize_post_grid_settings_ajax( $settings ) {
		return gridifyplus_sanitize_by_schema( $settings, gridifyplus_get_schema( 'post-grid' ) );
	}
}

if ( ! function_exists( 'gridifyplus_flag_yesno' ) ) {
	/**
	 * Normalize Elementor switcher-like flags.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @param string               $key      Key.
	 * @param bool                 $default  Default when unset.
	 * @return string '' or 'yes'
	 */
	function gridifyplus_flag_yesno( array $settings, $key, $default ) {
		if ( ! array_key_exists( $key, $settings ) ) {
			return $default ? 'yes' : '';
		}
		return ! empty( $settings[ $key ] ) && 'yes' === $settings[ $key ] ? 'yes' : '';
	}
}
