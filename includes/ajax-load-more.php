<?php
/**
 * AJAX handlers for Load More parity with premium Elementor Woo grids.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register AJAX actions early.
 */
function gridifyplus_register_ajax_handlers() {
	add_action( 'wp_ajax_gridifyplus_more', 'gridifyplus_ajax_grid_more' );
	add_action( 'wp_ajax_nopriv_gridifyplus_more', 'gridifyplus_ajax_grid_more' );
}
gridifyplus_register_ajax_handlers();

/**
 * Render additional grid rows for pagination_type = load_more.
 */
function gridifyplus_ajax_grid_more() {
	check_ajax_referer( 'gridifyplus_grid', 'nonce' );

	$grid_type = isset( $_POST['grid_type'] ) ? sanitize_key( wp_unslash( $_POST['grid_type'] ) ) : '';
	$page      = isset( $_POST['page'] ) ? max( 1, absint( wp_unslash( $_POST['page'] ) ) ) : 1;

	if ( ! isset( $_POST['settings'] ) ) {
		wp_send_json_error( array( 'message' => 'Bad request.' ), 400 );
	}

	$raw_json = isset( $_POST['settings'] ) ? sanitize_textarea_field( wp_unslash( $_POST['settings'] ) ) : '';
	$raw      = json_decode( $raw_json, true );

	if ( ! is_array( $raw ) ) {
		wp_send_json_error( array( 'message' => 'Bad request.' ), 400 );
	}

	if ( 'product' === $grid_type ) {
		if ( ! gridifyplus_is_woocommerce_active() ) {
			wp_send_json_error( array( 'message' => 'WooCommerce inactive.' ), 400 );
		}
		$settings = gridifyplus_sanitize_product_grid_settings_ajax( $raw );
		$query    = gridifyplus_posts_get_query( $settings, $page );
		$html     = '';

		ob_start();
		while ( $query->have_posts() ) {
			$query->the_post();
			gridifyplus_render_wc_product_card( $settings );
		}
		wp_reset_postdata();
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'html'       => $html,
				'max_pages'  => (int) $query->max_num_pages,
				'next_page'  => $page + 1,
				'has_more'   => $page < (int) $query->max_num_pages,
			)
		);
	}

	if ( 'post' === $grid_type ) {
		$settings = gridifyplus_sanitize_post_grid_settings_ajax( $raw );
		$query    = gridifyplus_posts_get_query( $settings, $page );
		$html     = '';

		ob_start();
		while ( $query->have_posts() ) {
			$query->the_post();
			gridifyplus_render_post_card( $settings );
		}
		wp_reset_postdata();
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'html'      => $html,
				'max_pages' => (int) $query->max_num_pages,
				'next_page' => $page + 1,
				'has_more'  => $page < (int) $query->max_num_pages,
			)
		);
	}

	wp_send_json_error( array( 'message' => 'Unsupported grid.' ), 400 );
}
