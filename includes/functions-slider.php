<?php
/**
 * Slider layout and hover effect helpers shared by every widget.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_get_slider_attrs' ) ) {
	/**
	 * Classes and data attribute that turn an element into a slider track.
	 * assets/js/slider.js reads the data attribute.
	 *
	 * @param array<string, mixed> $settings Raw widget settings.
	 * @return array{classes: string[], data: string}
	 */
	function gridifyplus_get_slider_attrs( array $settings ) {
		$options = gridifyplus_sanitize_by_schema( $settings, gridifyplus_get_schema( 'slider' ) );
		$dots     = 'yes' === $options['gp_slider_dots'];
		$autoplay = 'yes' === $options['gp_slider_autoplay'];

		$classes = array( 'gridify-plus-slider__track' );
		if ( $dots || $autoplay ) {
			// Reserves the room the dots and pause button need, so the page does not jump when they appear.
			$classes[] = 'gridify-plus-slider__track--dots';
		}

		$data = wp_json_encode(
			array(
				'arrows'   => 'yes' === $options['gp_slider_arrows'],
				'dots'     => $dots,
				'autoplay' => $autoplay,
				'delay'    => (int) $options['gp_slider_delay'],
				'loop'     => 'yes' === $options['gp_slider_loop'],
				'pause'    => 'yes' === $options['gp_slider_pause'],
			)
		);

		return array(
			'classes' => $classes,
			'data'    => false === $data ? '{}' : $data,
		);
	}
}

if ( ! function_exists( 'gridifyplus_print_card_grid_attrs' ) ) {
	/**
	 * Echo the class (and slider data) attributes of a Post Grid or Product
	 * Grid container for the chosen layout.
	 *
	 * @param string               $base_class post-grid|product-grid.
	 * @param array<string, mixed> $settings   Raw widget settings.
	 */
	function gridifyplus_print_card_grid_attrs( $base_class, array $settings ) {
		$layout  = isset( $settings['gp_layout'] ) && is_string( $settings['gp_layout'] ) ? $settings['gp_layout'] : 'grid';
		$classes = array( $base_class );
		$data    = '';

		if ( 'masonry' === $layout ) {
			$classes[] = 'gridify-plus-masonry';
		} elseif ( 'slider' === $layout ) {
			$slider  = gridifyplus_get_slider_attrs( $settings );
			$classes = array_merge( $classes, $slider['classes'] );
			$data    = $slider['data'];
		}

		$classes = array_merge( $classes, gridifyplus_get_hover_classes( $settings ) );

		printf( ' class="%s" data-gp-filterable', esc_attr( implode( ' ', $classes ) ) );
		if ( '' !== $data ) {
			printf( ' data-gp-slider="%s"', esc_attr( $data ) );
		}
	}
}

if ( ! function_exists( 'gridifyplus_get_hover_classes' ) ) {
	/**
	 * Wrapper classes for the chosen hover effect. assets/css/hover.css does the rest.
	 *
	 * @param array<string, mixed> $settings Raw widget settings.
	 * @return string[]
	 */
	function gridifyplus_get_hover_classes( array $settings ) {
		// A slider clips anything that moves outside its row, so effects are off there.
		if ( isset( $settings['gp_layout'] ) && 'slider' === $settings['gp_layout'] ) {
			return array();
		}

		$options = gridifyplus_sanitize_by_schema( $settings, gridifyplus_get_schema( 'hover' ) );
		if ( 'none' === $options['gp_hover'] ) {
			return array();
		}

		$classes = array( 'gridify-plus-hover--' . $options['gp_hover'] );
		if ( 'yes' === $options['gp_hover_fade'] ) {
			$classes[] = 'gridify-plus-hover-fade';
		}

		return $classes;
	}
}
