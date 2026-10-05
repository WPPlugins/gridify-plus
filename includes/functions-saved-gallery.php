<?php
/**
 * Saved galleries: built once in the Gridify Plus admin screen, then placed
 * anywhere with [gridify_gallery id="123"]. Works without Elementor.
 *
 * A gallery is a post of type gridifyplus_gallery whose settings live in one
 * meta value, sanitized against the same schemas the Elementor widget uses.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_sanitize_gallery_settings' ) ) {
	/**
	 * Sanitize the full settings of a saved gallery.
	 *
	 * @param mixed $raw Raw settings.
	 * @return array<string, mixed>
	 */
	function gridifyplus_sanitize_gallery_settings( $raw ) {
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		// A gallery starts with the zoom effect; the shared schema starts with none.
		if ( ! isset( $raw['gp_hover'] ) ) {
			$raw['gp_hover'] = 'zoom';
		}

		$clean = array();
		foreach ( array( 'image-gallery', 'slider', 'hover', 'filter', 'gallery-style' ) as $schema ) {
			$clean += gridifyplus_sanitize_by_schema( $raw, gridifyplus_get_schema( $schema ) );
		}

		// Derived from the column counts on every render, never stored.
		unset( $clean['gp_sizes'] );

		return $clean;
	}
}

if ( ! function_exists( 'gridifyplus_register_gallery_post_type' ) ) {
	/**
	 * Register the gallery post type and its settings.
	 */
	function gridifyplus_register_gallery_post_type() {
		register_post_type(
			'gridifyplus_gallery',
			array(
				'labels'              => array(
					'name'          => __( 'Galleries', 'gridify-plus' ),
					'singular_name' => __( 'Gallery', 'gridify-plus' ),
				),
				'public'              => false,
				// Managed on the Gridify Plus screen instead of the standard post screens.
				'show_ui'             => false,
				'show_in_rest'        => true,
				'rest_base'           => 'gridifyplus-galleries',
				'supports'            => array( 'title', 'custom-fields' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'exclude_from_search' => true,
				'rewrite'             => false,
			)
		);

		register_post_meta(
			'gridifyplus_gallery',
			'_gridifyplus_settings',
			array(
				'type'              => 'object',
				'single'            => true,
				'default'           => array(),
				'sanitize_callback' => 'gridifyplus_sanitize_gallery_settings',
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
				),
			)
		);

		register_setting(
			'gridifyplus',
			'gridifyplus_delete_data',
			array(
				'type'              => 'boolean',
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'show_in_rest'      => true,
			)
		);
	}
}
add_action( 'init', 'gridifyplus_register_gallery_post_type' );

if ( ! function_exists( 'gridifyplus_get_gallery_asset_handles' ) ) {
	/**
	 * Style and script handles a rendered gallery needs.
	 *
	 * @return array{styles: string[], scripts: string[]}
	 */
	function gridifyplus_get_gallery_asset_handles() {
		return array(
			'styles'  => array( 'gridify-plus-base', 'gridify-plus-slider', 'gridify-plus-gallery', 'gridify-plus-hover', 'gridify-plus-filter', 'gridify-plus-lightbox' ),
			'scripts' => array( 'gridify-plus-slider', 'gridify-plus-lightbox', 'gridify-plus-filter', 'gridify-plus-gallery-more' ),
		);
	}
}

if ( ! function_exists( 'gridifyplus_enqueue_gallery_assets' ) ) {
	/**
	 * Load the gallery's CSS and JS on the current page.
	 */
	function gridifyplus_enqueue_gallery_assets() {
		if ( ! wp_style_is( 'gridify-plus-base', 'registered' ) ) {
			\GridifyPlus\GridifyPlus::instance()->register_frontend_assets();
		}

		$handles = gridifyplus_get_gallery_asset_handles();
		array_map( 'wp_enqueue_style', $handles['styles'] );
		array_map( 'wp_enqueue_script', $handles['scripts'] );
	}
}

if ( ! function_exists( 'gridifyplus_maybe_enqueue_for_shortcode' ) ) {
	/**
	 * Load assets in the page head when the page being viewed contains the
	 * shortcode or the block, so the gallery is styled from the first paint. Galleries placed
	 * elsewhere (widgets, templates) still get their assets when they render.
	 */
	function gridifyplus_maybe_enqueue_for_shortcode() {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_post();
		if ( ! $post ) {
			return;
		}

		if ( has_shortcode( (string) $post->post_content, 'gridify_gallery' ) || has_block( 'gridify-plus/gallery', $post ) ) {
			gridifyplus_enqueue_gallery_assets();
		}
	}
}
add_action( 'wp_enqueue_scripts', 'gridifyplus_maybe_enqueue_for_shortcode', 20 );

if ( ! function_exists( 'gridifyplus_render_gallery' ) ) {
	/**
	 * Build the HTML of a gallery from its settings.
	 *
	 * @param array<string, mixed> $raw Settings (sanitized again here).
	 * @param string               $uid Unique ID for this gallery on the page: letters and digits.
	 * @return string Empty when the gallery has no images.
	 */
	function gridifyplus_render_gallery( array $raw, $uid ) {
		$settings = gridifyplus_sanitize_gallery_settings( $raw );
		$uid      = preg_replace( '/[^A-Za-z0-9]/', '', (string) $uid );

		$settings['gp_sizes'] = 'justified' === $settings['gp_layout']
			? '(max-width: 767px) 60vw, 34vw'
			: sprintf(
				'(max-width: 767px) calc(100vw / %1$d), (max-width: 1024px) calc(100vw / %2$d), calc(100vw / %3$d)',
				$settings['gp_cols_m'],
				$settings['gp_cols_t'],
				$settings['gp_cols_d']
			);

		$image_ids = gridifyplus_get_gallery_image_ids( $settings );
		if ( ! $image_ids ) {
			return '';
		}

		// Set here, after sanitizing, so it can only come from the gallery's own settings.
		$settings['gp_wm'] = gridifyplus_get_watermark_options( $settings );

		$attrs = array(
			'id'                 => 'gp-gallery-' . $uid,
			'class'              => implode( ' ', array_merge( gridifyplus_get_gallery_classes( $settings ), gridifyplus_get_hover_classes( $settings ) ) ),
			'data-gp-gallery'    => $uid,
			// Presence is all that matters; the value only keeps the attribute from being skipped.
			'data-gp-filterable' => '1',
		);
		if ( 'lightbox' === $settings['gp_click'] ) {
			$attrs['data-gp-lightbox-options'] = gridifyplus_get_lightbox_options( $settings );
		}
		if ( 'slider' === $settings['gp_layout'] ) {
			$slider                  = gridifyplus_get_slider_attrs( $settings );
			$attrs['class']         .= ' ' . implode( ' ', $slider['classes'] );
			$attrs['data-gp-slider'] = $slider['data'];
		}

		// Sizes as CSS variables; tablet and mobile get their own column counts.
		$selector = '#gp-gallery-' . $uid;
		$css      = sprintf(
			'%1$s{--gp-columns:%2$d;--gp-gap:%3$dpx;--gp-radius:%4$dpx;--gp-row-h:%5$dpx;--gp-caption-lines:%6$d}' .
			'@media(max-width:1024px){%1$s{--gp-columns:%7$d;--gp-row-h:%8$dpx}}' .
			'@media(max-width:767px){%1$s{--gp-columns:%9$d;--gp-row-h:%10$dpx}}',
			$selector,
			$settings['gp_cols_d'],
			$settings['gp_gap'],
			$settings['gp_radius'],
			$settings['gp_row_h'],
			$settings['gp_caption_lines'],
			$settings['gp_cols_t'],
			(int) round( $settings['gp_row_h'] * 0.82 ),
			$settings['gp_cols_m'],
			(int) round( $settings['gp_row_h'] * 0.64 )
		);

		ob_start();
		?>
		<div class="gridify-plus-gallery-block">
			<style><?php echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from integers and a letters-and-digits ID only. ?></style>
			<?php
			if ( 'yes' === $settings['gp_filter'] ) {
				// One query for every image's tags instead of one per image.
				update_object_term_cache( $image_ids, 'attachment' );
				gridifyplus_render_filter_bar( $settings, gridifyplus_collect_filter_terms( $image_ids, 'gridifyplus_tag' ), count( $image_ids ) );
			}
			?>
			<div<?php gridifyplus_print_html_attrs( $attrs ); ?>>
				<?php
				foreach ( $image_ids as $index => $image_id ) {
					gridifyplus_render_gallery_item( $image_id, $settings, $index );
				}
				?>
			</div>
			<?php gridifyplus_render_gallery_more( $settings, count( $image_ids ) ); ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}

if ( ! function_exists( 'gridifyplus_render_saved_gallery' ) ) {
	/**
	 * Build the HTML of a saved gallery.
	 *
	 * @param int $gallery_id Gallery post ID.
	 * @return string Empty when the gallery does not exist or may not be seen;
	 *                a password form when it is protected and not yet unlocked.
	 */
	function gridifyplus_render_saved_gallery( $gallery_id ) {
		$gallery = get_post( (int) $gallery_id );
		if ( ! $gallery || 'gridifyplus_gallery' !== $gallery->post_type ) {
			return '';
		}
		// Unpublished galleries are only shown to people who could edit them.
		if ( 'publish' !== $gallery->post_status && ! current_user_can( 'edit_post', $gallery->ID ) ) {
			return '';
		}

		if ( '' !== gridifyplus_get_gallery_password_hash( $gallery->ID ) ) {
			// Locked or unlocked, this page now differs per visitor.
			gridifyplus_prevent_page_caching();

			if ( ! gridifyplus_gallery_is_unlocked( $gallery->ID ) ) {
				return gridifyplus_render_unlock_form( $gallery->ID );
			}
		}

		$settings = get_post_meta( $gallery->ID, '_gridifyplus_settings', true );

		return gridifyplus_render_gallery( is_array( $settings ) ? $settings : array(), 'g' . $gallery->ID );
	}
}

if ( ! function_exists( 'gridifyplus_get_empty_notice' ) ) {
	/**
	 * A short note in place of a gallery or album that has nothing to show.
	 * Visitors get nothing; people who can edit get told why the space is empty.
	 *
	 * @param string $message What is wrong, already translated.
	 * @return string
	 */
	function gridifyplus_get_empty_notice( $message ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}

		gridifyplus_enqueue_gallery_assets();

		return sprintf(
			'<p class="gridify-plus-notice"><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p>',
			esc_html__( 'Gridify Plus:', 'gridify-plus' ),
			esc_html( $message ),
			esc_url( admin_url( 'admin.php?page=gridify-plus' ) ),
			esc_html__( 'Open Gridify Plus', 'gridify-plus' )
		);
	}
}

if ( ! function_exists( 'gridifyplus_gallery_shortcode' ) ) {
	/**
	 * [gridify_gallery id="123"]
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	function gridifyplus_gallery_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'gridify_gallery' );
		$html = gridifyplus_render_saved_gallery( absint( $atts['id'] ) );

		if ( '' === $html ) {
			return gridifyplus_get_empty_notice( __( 'This gallery has no images yet, or was deleted. Only people who can edit see this note.', 'gridify-plus' ) );
		}

		gridifyplus_enqueue_gallery_assets();

		return $html;
	}
}
add_shortcode( 'gridify_gallery', 'gridifyplus_gallery_shortcode' );
