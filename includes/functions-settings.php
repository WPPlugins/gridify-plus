<?php
/**
 * Sanitize widget settings for safe AJAX replay (whitelist only).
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
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$cats = isset( $settings['posts_categories'] ) && is_array( $settings['posts_categories'] )
			? array_values( array_filter( array_map( 'sanitize_title', $settings['posts_categories'] ) ) )
			: array();

		$tags = isset( $settings['product_tags'] ) && is_array( $settings['product_tags'] )
			? array_values( array_filter( array_map( 'sanitize_title', $settings['product_tags'] ) ) )
			: array();

		$allowed_show_types = array( 'all', 'featured', 'onsale', 'best_selling', 'top_rated', 'recent' );
		$show_type          = isset( $settings['show_product_type'] ) ? sanitize_key( (string) $settings['show_product_type'] ) : 'all';
		if ( ! in_array( $show_type, $allowed_show_types, true ) ) {
			$show_type = 'all';
		}

		$allowed_orderby = array( 'date', 'title', 'price', 'sales', 'rand' );
		$orderby         = isset( $settings['orderby'] ) ? sanitize_key( (string) $settings['orderby'] ) : 'date';
		if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
			$orderby = 'date';
		}

		$order = isset( $settings['order'] ) && 'ASC' === strtoupper( (string) $settings['order'] ) ? 'ASC' : 'DESC';

		$source = isset( $settings['source'] ) && 'by_name' === $settings['source'] ? 'by_name' : '';

		return array(
			'post_type'           => 'product',
			'posts_per_page'      => isset( $settings['posts_per_page'] ) ? max( 1, absint( $settings['posts_per_page'] ) ) : 6,
			'source'              => $source,
			'posts_categories'    => $cats,
			'product_tags'        => $tags,
			'posts_excludes'      => isset( $settings['posts_excludes'] ) ? sanitize_text_field( wp_unslash( (string) $settings['posts_excludes'] ) ) : '',
			'show_product_type'   => $show_type,
			'orderby'             => $orderby,
			'order'               => $order,
			'hide_free'           => ! empty( $settings['hide_free'] ) && 'yes' === $settings['hide_free'] ? 'yes' : '',
			'hide_out_stock'      => ! empty( $settings['hide_out_stock'] ) && 'yes' === $settings['hide_out_stock'] ? 'yes' : '',
			'pagination_type'     => '', // Not used for inner query.
			'show_image'          => gridifyplus_flag_yesno( $settings, 'show_image', true ),
			'show_title'          => gridifyplus_flag_yesno( $settings, 'show_title', true ),
			'show_price'          => gridifyplus_flag_yesno( $settings, 'show_price', true ),
			'show_rating'         => gridifyplus_flag_yesno( $settings, 'show_rating', true ),
			'show_sale_badge'     => gridifyplus_flag_yesno( $settings, 'show_sale_badge', true ),
			'show_category'       => gridifyplus_flag_yesno( $settings, 'show_category', true ),
			'show_add_to_cart'    => gridifyplus_flag_yesno( $settings, 'show_add_to_cart', true ),
			'show_vendor_block'   => gridifyplus_flag_yesno( $settings, 'show_vendor_block', true ),
			'secondary_image'     => gridifyplus_flag_yesno( $settings, 'secondary_image', false ),
		);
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
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$cats = isset( $settings['posts_categories'] ) && is_array( $settings['posts_categories'] )
			? array_values( array_filter( array_map( 'sanitize_title', $settings['posts_categories'] ) ) )
			: array();

		$allowed_orderby = array( 'date', 'title', 'ID', 'rand' );
		$orderby         = isset( $settings['orderby'] ) ? sanitize_key( (string) $settings['orderby'] ) : 'date';
		if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
			$orderby = 'date';
		}

		$order = isset( $settings['order'] ) && 'ASC' === strtoupper( (string) $settings['order'] ) ? 'ASC' : 'DESC';

		$source = isset( $settings['source'] ) && 'by_name' === $settings['source'] ? 'by_name' : '';

		return array(
			'post_type'          => 'post',
			'posts_per_page'     => isset( $settings['posts_per_page'] ) ? max( 1, absint( $settings['posts_per_page'] ) ) : 6,
			'source'             => $source,
			'posts_categories'   => $cats,
			'posts_excludes'     => isset( $settings['posts_excludes'] ) ? sanitize_text_field( wp_unslash( (string) $settings['posts_excludes'] ) ) : '',
			'orderby'            => $orderby,
			'order'              => $order,
			'pagination_type'    => '',
			'show_image'         => gridifyplus_flag_yesno( $settings, 'show_image', true ),
			'show_title'         => gridifyplus_flag_yesno( $settings, 'show_title', true ),
			'show_author_block'  => gridifyplus_flag_yesno( $settings, 'show_author_block', true ),
			'show_category'      => gridifyplus_flag_yesno( $settings, 'show_category', true ),
			'show_excerpt'       => gridifyplus_flag_yesno( $settings, 'show_excerpt', false ),
			'excerpt_length'     => isset( $settings['excerpt_length'] ) ? max( 5, min( 80, absint( $settings['excerpt_length'] ) ) ) : 20,
			'show_post_date'     => gridifyplus_flag_yesno( $settings, 'show_post_date', false ),
			'ignore_sticky_posts'=> gridifyplus_flag_yesno( $settings, 'ignore_sticky_posts', true ),
		);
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
