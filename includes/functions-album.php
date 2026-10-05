<?php
/**
 * Albums: several saved galleries shown as a grid of covers. Choosing a cover
 * opens that gallery in place, with a link back to the covers.
 *
 * Placed with [gridify_album id="123"]. The open gallery is named in the page
 * address (?gp_gallery=45), so it works without JavaScript, can be shared, and
 * the Back button behaves. assets/js/album.js swaps the content without a full
 * page load.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_sanitize_album_settings' ) ) {
	/**
	 * Sanitize an album's settings.
	 *
	 * @param mixed $raw Raw settings.
	 * @return array<string, mixed>
	 */
	function gridifyplus_sanitize_album_settings( $raw ) {
		return gridifyplus_sanitize_by_schema( $raw, gridifyplus_get_schema( 'album' ) );
	}
}

if ( ! function_exists( 'gridifyplus_register_album_post_type' ) ) {
	/**
	 * Register the album post type, its settings, and the public route that
	 * returns one published gallery for album.js.
	 */
	function gridifyplus_register_album_post_type() {
		register_post_type(
			'gridifyplus_album',
			array(
				'labels'              => array(
					'name'          => __( 'Albums', 'gridify-plus' ),
					'singular_name' => __( 'Album', 'gridify-plus' ),
				),
				'public'              => false,
				'show_ui'             => false,
				'show_in_rest'        => true,
				'rest_base'           => 'gridifyplus-albums',
				'supports'            => array( 'title', 'custom-fields' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'exclude_from_search' => true,
				'rewrite'             => false,
			)
		);

		register_post_meta(
			'gridifyplus_album',
			'_gridifyplus_settings',
			array(
				'type'              => 'object',
				'single'            => true,
				'default'           => array(),
				'sanitize_callback' => 'gridifyplus_sanitize_album_settings',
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
	}
}
add_action( 'init', 'gridifyplus_register_album_post_type' );

if ( ! function_exists( 'gridifyplus_register_album_routes' ) ) {
	/**
	 * Public, read-only: the HTML of one published gallery. It returns exactly
	 * what the gallery's shortcode would print for any visitor.
	 */
	function gridifyplus_register_album_routes() {
		register_rest_route(
			'gridify-plus/v1',
			'/gallery/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
				'callback'            => static function ( \WP_REST_Request $request ) {
					$gallery = get_post( (int) $request['id'] );
					if ( ! $gallery || 'gridifyplus_gallery' !== $gallery->post_type || 'publish' !== $gallery->post_status ) {
						return new \WP_Error( 'gridifyplus_not_found', __( 'Gallery not found.', 'gridify-plus' ), array( 'status' => 404 ) );
					}

					return rest_ensure_response(
						array(
							'title' => get_the_title( $gallery ),
							'html'  => gridifyplus_render_saved_gallery( $gallery->ID ),
						)
					);
				},
			)
		);
	}
}
add_action( 'rest_api_init', 'gridifyplus_register_album_routes' );

if ( ! function_exists( 'gridifyplus_get_album_galleries' ) ) {
	/**
	 * The album's galleries that exist and are published, in album order.
	 *
	 * @param array<string, mixed> $settings Sanitized album settings.
	 * @return \WP_Post[]
	 */
	function gridifyplus_get_album_galleries( array $settings ) {
		if ( ! $settings['gp_galleries'] ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'      => 'gridifyplus_gallery',
				'post_status'    => 'publish',
				'post__in'       => $settings['gp_galleries'],
				'orderby'        => 'post__in',
				'posts_per_page' => count( $settings['gp_galleries'] ),
				'no_found_rows'  => true,
			)
		);
	}
}

if ( ! function_exists( 'gridifyplus_render_album_open_gallery' ) ) {
	/**
	 * Print one opened gallery with its heading and the link back to the covers.
	 * Keep in step with showGallery() in assets/js/album.js.
	 *
	 * @param \WP_Post $gallery Gallery post.
	 */
	function gridifyplus_render_album_open_gallery( $gallery ) {
		?>
		<div class="gridify-plus gridify-plus-album__open">
			<a class="gridify-plus-album__back" href="<?php echo esc_url( remove_query_arg( 'gp_gallery' ) ); ?>"><?php esc_html_e( 'All galleries', 'gridify-plus' ); ?></a>
			<h3 class="gridify-plus-album__heading" tabindex="-1"><?php echo esc_html( get_the_title( $gallery ) ); ?></h3>
			<?php echo gridifyplus_render_saved_gallery( $gallery->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped by gridifyplus_render_gallery(). ?>
		</div>
		<?php
	}
}

if ( ! function_exists( 'gridifyplus_render_album' ) ) {
	/**
	 * Build the HTML of an album from its settings.
	 *
	 * @param array<string, mixed> $raw Settings (sanitized again here).
	 * @param string               $uid Unique ID for this album on the page: letters and digits.
	 * @return string Empty when the album has no published galleries.
	 */
	function gridifyplus_render_album( array $raw, $uid ) {
		$settings  = gridifyplus_sanitize_album_settings( $raw );
		$uid       = preg_replace( '/[^A-Za-z0-9]/', '', (string) $uid );
		$galleries = gridifyplus_get_album_galleries( $settings );
		if ( ! $galleries ) {
			return '';
		}

		// Which gallery the address asks for, if it belongs to this album. Read-only, so no nonce.
		$open_id = isset( $_GET['gp_gallery'] ) ? absint( wp_unslash( $_GET['gp_gallery'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$open    = null;
		foreach ( $galleries as $gallery ) {
			if ( $gallery->ID === $open_id ) {
				$open = $gallery;
			}
		}

		$selector = '#gp-album-' . $uid;
		$css      = sprintf(
			'%1$s{--gp-columns:%2$d;--gp-gap:%3$dpx;--gp-radius:%4$dpx}' .
			'@media(max-width:1024px){%1$s{--gp-columns:%5$d}}' .
			'@media(max-width:767px){%1$s{--gp-columns:%6$d}}',
			$selector,
			$settings['gp_cols_d'],
			$settings['gp_gap'],
			$settings['gp_radius'],
			$settings['gp_cols_t'],
			$settings['gp_cols_m']
		);
		$sizes    = sprintf(
			'(max-width: 767px) calc(100vw / %1$d), (max-width: 1024px) calc(100vw / %2$d), calc(100vw / %3$d)',
			$settings['gp_cols_m'],
			$settings['gp_cols_t'],
			$settings['gp_cols_d']
		);

		ob_start();
		?>
		<div class="gridify-plus-album-block" id="gp-album-<?php echo esc_attr( $uid ); ?>" data-gp-album data-gp-rest="<?php echo esc_url( rest_url( 'gridify-plus/v1/gallery/' ) ); ?>" data-gp-back="<?php esc_attr_e( 'All galleries', 'gridify-plus' ); ?>">
			<style><?php echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from integers and a letters-and-digits ID only. ?></style>
			<?php if ( $open ) : ?>
				<?php gridifyplus_render_album_open_gallery( $open ); ?>
			<?php else : ?>
			<div class="gridify-plus gridify-plus-album gridify-plus-gallery--shape-<?php echo esc_attr( $settings['gp_shape'] ); ?>">
				<?php
				foreach ( $galleries as $gallery ) :
					$gallery_settings = get_post_meta( $gallery->ID, '_gridifyplus_settings', true );
					$image_ids        = is_array( $gallery_settings ) && ! empty( $gallery_settings['gp_images'] ) ? array_map( 'absint', (array) $gallery_settings['gp_images'] ) : array();
					// A gallery with no images has nothing to show as a cover or when opened.
					if ( ! $image_ids ) {
						continue;
					}
					$locked           = ! gridifyplus_gallery_is_unlocked( $gallery->ID );
					if ( '' !== gridifyplus_get_gallery_password_hash( $gallery->ID ) ) {
						gridifyplus_prevent_page_caching();
					}
					$cover            = $locked ? '<span class="gridify-plus-album__locked" aria-hidden="true"></span>' : wp_get_attachment_image(
						$image_ids[0],
						'large',
						false,
						array(
							'class'    => 'gridify-plus-album__img',
							'loading'  => 'lazy',
							'decoding' => 'async',
							'sizes'    => $sizes,
							// The gallery name beside it already says what this is.
							'alt'      => '',
						)
					);
					?>
				<a class="gridify-plus-album__card" href="<?php echo esc_url( add_query_arg( 'gp_gallery', $gallery->ID ) ); ?>" data-gp-open="<?php echo esc_attr( (string) $gallery->ID ); ?>">
					<span class="gridify-plus-album__cover"><?php echo $cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A fixed padlock placeholder, or markup built and escaped by wp_get_attachment_image(). ?></span>
					<span class="gridify-plus-album__name"><?php echo esc_html( get_the_title( $gallery ) ); ?></span>
					<?php if ( $locked ) : ?>
					<span class="gridify-plus-album__count"><?php esc_html_e( 'Password needed', 'gridify-plus' ); ?></span>
					<?php elseif ( 'yes' === $settings['gp_album_counts'] ) : ?>
					<span class="gridify-plus-album__count">
						<?php
						/* translators: %d: number of images in the gallery. */
						echo esc_html( sprintf( _n( '%d image', '%d images', count( $image_ids ), 'gridify-plus' ), count( $image_ids ) ) );
						?>
					</span>
					<?php endif; ?>
				</a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}

if ( ! function_exists( 'gridifyplus_enqueue_album_assets' ) ) {
	/**
	 * Load what an album needs: its own files plus everything a gallery needs,
	 * since any of its galleries can be opened in place.
	 */
	function gridifyplus_enqueue_album_assets() {
		gridifyplus_enqueue_gallery_assets();
		wp_enqueue_style( 'gridify-plus-album' );
		wp_enqueue_script( 'gridify-plus-album' );
	}
}

if ( ! function_exists( 'gridifyplus_album_shortcode' ) ) {
	/**
	 * [gridify_album id="123"]
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	function gridifyplus_album_shortcode( $atts ) {
		$atts  = shortcode_atts( array( 'id' => 0 ), $atts, 'gridify_album' );
		$album = get_post( absint( $atts['id'] ) );

		$empty = __( 'This album has no galleries with images yet, or was deleted. Only people who can edit see this note.', 'gridify-plus' );

		if ( ! $album || 'gridifyplus_album' !== $album->post_type ) {
			return gridifyplus_get_empty_notice( $empty );
		}
		if ( 'publish' !== $album->post_status && ! current_user_can( 'edit_post', $album->ID ) ) {
			return '';
		}

		$settings = get_post_meta( $album->ID, '_gridifyplus_settings', true );
		$html     = gridifyplus_render_album( is_array( $settings ) ? $settings : array(), 'a' . $album->ID );

		if ( '' === $html ) {
			return gridifyplus_get_empty_notice( $empty );
		}

		gridifyplus_enqueue_album_assets();

		return $html;
	}
}
add_shortcode( 'gridify_album', 'gridifyplus_album_shortcode' );

if ( ! function_exists( 'gridifyplus_maybe_enqueue_for_album' ) ) {
	/**
	 * Load assets in the page head when the page being viewed contains the album shortcode.
	 */
	function gridifyplus_maybe_enqueue_for_album() {
		$post = is_singular() ? get_post() : null;
		if ( $post && has_shortcode( (string) $post->post_content, 'gridify_album' ) ) {
			gridifyplus_enqueue_album_assets();
		}
	}
}
add_action( 'wp_enqueue_scripts', 'gridifyplus_maybe_enqueue_for_album', 20 );
