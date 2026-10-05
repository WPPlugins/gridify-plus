<?php
/**
 * Image Gallery query and markup.
 *
 * Every function here expects settings already sanitized against the
 * image-gallery schema.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_get_gallery_image_ids' ) ) {
	/**
	 * Selected image IDs in display order, limited to images that still exist.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return int[]
	 */
	function gridifyplus_get_gallery_image_ids( array $settings ) {
		$ids = isset( $settings['gp_images'] ) && is_array( $settings['gp_images'] ) ? $settings['gp_images'] : array();
		if ( ! $ids ) {
			return array();
		}

		$order = isset( $settings['gp_order'] ) ? $settings['gp_order'] : 'manual';

		$query_args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'post__in'       => $ids,
			'posts_per_page' => count( $ids ),
			'fields'         => 'ids',
			'orderby'        => 'post__in',
			'no_found_rows'  => true,
		);

		if ( 'newest' === $order || 'oldest' === $order ) {
			$query_args['orderby'] = 'date';
			$query_args['order']   = 'newest' === $order ? 'DESC' : 'ASC';
		} elseif ( 'title' === $order ) {
			$query_args['orderby'] = 'title';
			$query_args['order']   = 'ASC';
		}

		$found = array_map( 'intval', get_posts( $query_args ) );

		if ( 'random' === $order ) {
			shuffle( $found );
		}

		return $found;
	}
}

if ( ! function_exists( 'gridifyplus_get_gallery_caption' ) ) {
	/**
	 * Caption title and text for one image.
	 *
	 * The grid can hide captions while the lightbox still shows them, so the
	 * caption is always resolved; callers decide where to print it.
	 *
	 * @param int                  $attachment_id Image ID.
	 * @param array<string, mixed> $settings      Sanitized settings.
	 * @return array{title: string, text: string}
	 */
	function gridifyplus_get_gallery_caption( $attachment_id, array $settings ) {
		$caption = array(
			'title' => '',
			'text'  => '',
		);

		switch ( $settings['gp_caption_title'] ) {
			case 'title':
				$caption['title'] = get_the_title( $attachment_id );
				break;
			case 'caption':
				$caption['title'] = wp_get_attachment_caption( $attachment_id );
				break;
			case 'alt':
				$caption['title'] = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
				break;
		}

		if ( 'description' === $settings['gp_caption_text'] ) {
			$attachment      = get_post( $attachment_id );
			$caption['text'] = $attachment ? $attachment->post_content : '';
		} elseif ( 'caption' === $settings['gp_caption_text'] ) {
			$caption['text'] = wp_get_attachment_caption( $attachment_id );
		}

		$caption['title'] = trim( wp_strip_all_tags( (string) $caption['title'] ) );
		$caption['text']  = trim( wp_strip_all_tags( (string) $caption['text'] ) );

		if ( $caption['text'] === $caption['title'] ) {
			$caption['text'] = '';
		}

		return $caption;
	}
}

if ( ! function_exists( 'gridifyplus_render_gallery_item' ) ) {
	/**
	 * Print one gallery item.
	 *
	 * @param int                  $attachment_id Image ID.
	 * @param array<string, mixed> $settings      Sanitized settings.
	 * @param int                  $index         Zero-based position in the gallery.
	 */
	function gridifyplus_render_gallery_item( $attachment_id, array $settings, $index = 0 ) {
		$image_attr = array(
			'class'    => 'gridify-plus-gallery__img',
			'loading'  => 'lazy',
			'decoding' => 'async',
		);
		if ( 0 === $index && gridifyplus_gallery_has_featured_item( $settings ) ) {
			$image_attr['sizes'] = '100vw';
		} elseif ( ! empty( $settings['gp_sizes'] ) ) {
			$image_attr['sizes'] = $settings['gp_sizes'];
		}

		// Watermarked galleries show one watermarked copy; the other sizes are not offered.
		$watermarked = '';
		if ( ! empty( $settings['gp_wm'] ) ) {
			$watermarked = gridifyplus_get_watermarked_url( $attachment_id, $settings['gp_image_size'], $settings['gp_wm'] );
		}
		if ( '' !== $watermarked ) {
			$image_attr['src'] = $watermarked;
			add_filter( 'wp_calculate_image_srcset', '__return_false' );
		}

		$image = wp_get_attachment_image( $attachment_id, $settings['gp_image_size'], false, $image_attr );

		if ( '' !== $watermarked ) {
			remove_filter( 'wp_calculate_image_srcset', '__return_false' );
		}
		if ( ! $image ) {
			return;
		}

		$caption      = gridifyplus_get_gallery_caption( $attachment_id, $settings );
		$link_attrs   = gridifyplus_get_gallery_link_attrs( $attachment_id, $settings, $caption, $index );
		$show_caption = 'none' !== $settings['gp_caption_mode'] && ( '' !== $caption['title'] || '' !== $caption['text'] );

		// Justified rows size each item from its own width-to-height ratio.
		$item_style = '';
		if ( 'justified' === $settings['gp_layout'] ) {
			$item_style = '--gp-r: ' . gridifyplus_get_image_ratio( $attachment_id, $settings['gp_image_size'] ) . ';';
		}
		?>
		<figure class="gridify-plus-gallery__item<?php echo $index >= gridifyplus_get_gallery_batch_size( $settings ) ? ' gridify-plus-is-queued' : ''; ?>"<?php gridifyplus_print_filter_tags_attr( $attachment_id, 'gridifyplus_tag', $settings ); ?><?php echo '' !== $item_style ? ' style="' . esc_attr( $item_style ) . '"' : ''; ?>>
			<div class="gridify-plus-gallery__media">
				<?php if ( $link_attrs ) : ?>
				<a class="gridify-plus-gallery__link"<?php gridifyplus_print_html_attrs( $link_attrs ); ?>>
					<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built and escaped by wp_get_attachment_image(). ?>
					<?php if ( 'link' !== $settings['gp_click'] && gridifyplus_get_attachment_video( $attachment_id ) ) : ?>
					<span class="gridify-plus-gallery__play" aria-hidden="true"></span>
					<?php endif; ?>
				</a>
				<?php else : ?>
					<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup built and escaped by wp_get_attachment_image(). ?>
				<?php endif; ?>
			</div>
			<?php if ( $show_caption ) : ?>
			<figcaption class="gridify-plus-gallery__caption">
				<?php if ( '' !== $caption['title'] ) : ?>
				<span class="gridify-plus-gallery__title"><?php echo esc_html( $caption['title'] ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $caption['text'] ) : ?>
				<span class="gridify-plus-gallery__text"><?php echo esc_html( $caption['text'] ); ?></span>
				<?php endif; ?>
			</figcaption>
			<?php endif; ?>
		</figure>
		<?php
	}
}

if ( ! function_exists( 'gridifyplus_get_gallery_link_attrs' ) ) {
	/**
	 * Attributes of the link around an image, or an empty array when the image
	 * is not clickable.
	 *
	 * @param int                           $attachment_id Image ID.
	 * @param array<string, mixed>          $settings      Sanitized settings.
	 * @param array{title: string, text: string} $caption  Resolved caption.
	 * @param int                           $index         Zero-based position in the gallery.
	 * @return array<string, string>
	 */
	function gridifyplus_get_gallery_link_attrs( $attachment_id, array $settings, array $caption, $index ) {
		$click = $settings['gp_click'];

		if ( 'none' === $click ) {
			return array();
		}

		if ( 'link' === $click ) {
			$url = esc_url_raw( (string) get_post_meta( $attachment_id, '_gridifyplus_link', true ) );
			return '' !== $url ? array( 'href' => $url ) : array();
		}

		$full = wp_get_attachment_image_src( $attachment_id, 'full' );
		if ( ! $full ) {
			return array();
		}

		$video = gridifyplus_get_attachment_video( $attachment_id );

		$label = $video
			/* translators: %d: position of the video in the gallery. */
			? sprintf( __( 'Play video %d', 'gridify-plus' ), $index + 1 )
			/* translators: %d: position of the image in the gallery. */
			: sprintf( __( 'Open image %d', 'gridify-plus' ), $index + 1 );
		if ( '' !== $caption['title'] ) {
			$label .= ': ' . $caption['title'];
		}

		// A watermarked gallery links to the watermarked copy of the full image.
		$full_url    = $full[0];
		$full_srcset = (string) wp_get_attachment_image_srcset( $attachment_id, 'full' );
		if ( ! empty( $settings['gp_wm'] ) ) {
			$watermarked = gridifyplus_get_watermarked_url( $attachment_id, 'full', $settings['gp_wm'] );
			if ( '' !== $watermarked ) {
				$full_url    = $watermarked;
				$full_srcset = '';
			}
		}

		$attrs = array(
			// Outside the lightbox, a video item leads to the video itself.
			'href'       => $video && 'file' === $click ? $video['url'] : $full_url,
			'aria-label' => $label,
			// Stops Elementor's own lightbox from opening on top of ours.
			'data-elementor-open-lightbox' => 'no',
		);

		if ( 'lightbox' === $click ) {
			$attrs['data-gp-lightbox'] = '1';
			$attrs['data-gp-id']       = (string) $attachment_id;
			$attrs['data-gp-w']        = (string) (int) $full[1];
			$attrs['data-gp-h']        = (string) (int) $full[2];
			$attrs['data-gp-srcset']   = $full_srcset;
			$attrs['data-gp-alt']      = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
			$attrs['data-gp-title']    = $caption['title'];
			$attrs['data-gp-text']     = $caption['text'];
			if ( $video ) {
				$attrs['data-gp-video-type'] = $video['type'];
				$attrs['data-gp-video']      = $video['value'];
			}
		}

		return $attrs;
	}
}

if ( ! function_exists( 'gridifyplus_print_html_attrs' ) ) {
	/**
	 * Echo escaped HTML attributes. Empty values are skipped.
	 *
	 * @param array<string, string> $attrs Attribute name => value.
	 */
	function gridifyplus_print_html_attrs( array $attrs ) {
		foreach ( $attrs as $name => $value ) {
			if ( '' === $value ) {
				continue;
			}
			printf(
				' %s="%s"',
				esc_attr( $name ),
				'href' === $name ? esc_url( $value ) : esc_attr( $value )
			);
		}
	}
}

if ( ! function_exists( 'gridifyplus_get_lightbox_options' ) ) {
	/**
	 * Lightbox options as JSON for the gallery wrapper; read by assets/js/lightbox.js.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return string
	 */
	function gridifyplus_get_lightbox_options( array $settings ) {
		$json = wp_json_encode(
			array(
				'captions'  => 'yes' === $settings['gp_lb_captions'],
				'thumbs'    => 'yes' === $settings['gp_lb_thumbs'],
				'counter'   => 'yes' === $settings['gp_lb_counter'],
				'slideshow' => 'yes' === $settings['gp_lb_slideshow'],
				'deeplink'  => 'yes' === $settings['gp_lb_deeplink'],
				'share'     => 'yes' === $settings['gp_lb_share'] ? $settings['gp_lb_networks'] : array(),
				'theme'     => $settings['gp_lb_theme'],
			)
		);

		return false === $json ? '{}' : $json;
	}
}

if ( ! function_exists( 'gridifyplus_get_gallery_batch_size' ) ) {
	/**
	 * How many images are shown before the visitor asks for more.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return int PHP_INT_MAX when everything is shown at once.
	 */
	function gridifyplus_get_gallery_batch_size( array $settings ) {
		// A slider shows one row; batches make no sense there.
		if ( 'all' === $settings['gp_more'] || 'slider' === $settings['gp_layout'] ) {
			return PHP_INT_MAX;
		}

		return (int) $settings['gp_per_batch'];
	}
}

if ( ! function_exists( 'gridifyplus_render_gallery_more' ) ) {
	/**
	 * Print the "Load more" button for a gallery shown in batches.
	 * assets/js/gallery-more.js reveals the waiting images.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @param int                  $total    Number of images in the gallery.
	 */
	function gridifyplus_render_gallery_more( array $settings, $total ) {
		$batch = gridifyplus_get_gallery_batch_size( $settings );
		if ( $total <= $batch ) {
			return;
		}

		$config = wp_json_encode(
			array(
				'per'  => $batch,
				'mode' => $settings['gp_more'],
			)
		);
		$text   = '' !== $settings['gp_more_text'] ? $settings['gp_more_text'] : __( 'Load more', 'gridify-plus' );
		?>
		<div class="gridify-plus gridify-plus-more" data-gp-more="<?php echo esc_attr( false === $config ? '{}' : $config ); ?>">
			<button type="button" class="gridify-plus-more__button"><?php echo esc_html( $text ); ?></button>
			<span class="gridify-plus-more__status" role="status"></span>
		</div>
		<?php // Without JavaScript nothing could reveal the waiting images, so show them all. ?>
		<noscript><style>.gridify-plus-is-queued { display: revert !important; } .gridify-plus-more { display: none !important; }</style></noscript>
		<?php
	}
}

if ( ! function_exists( 'gridifyplus_gallery_has_featured_item' ) ) {
	/**
	 * Whether the first image is shown large. Only the grid layout supports it.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return bool
	 */
	function gridifyplus_gallery_has_featured_item( array $settings ) {
		return 'grid' === $settings['gp_layout'] && 'yes' === $settings['gp_featured'];
	}
}

if ( ! function_exists( 'gridifyplus_get_image_ratio' ) ) {
	/**
	 * Width divided by height of an image size, kept within sane bounds.
	 *
	 * @param int    $attachment_id Image ID.
	 * @param string $size          Image size name.
	 * @return float
	 */
	function gridifyplus_get_image_ratio( $attachment_id, $size ) {
		$source = wp_get_attachment_image_src( $attachment_id, $size );
		if ( ! $source || empty( $source[1] ) || empty( $source[2] ) ) {
			return 1.0;
		}

		return round( max( 0.25, min( 4, $source[1] / $source[2] ) ), 4 );
	}
}

if ( ! function_exists( 'gridifyplus_get_gallery_classes' ) ) {
	/**
	 * Wrapper classes for a gallery. Settings that do not apply to the chosen
	 * layout are ignored here, so no combination can break the layout.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return string[]
	 */
	function gridifyplus_get_gallery_classes( array $settings ) {
		$layout = $settings['gp_layout'];

		$classes = array(
			'gridify-plus',
			'gridify-plus-gallery',
			'gridify-plus-gallery--' . $layout,
			// Masonry and justified rows keep each image's own proportions.
			'gridify-plus-gallery--shape-' . ( in_array( $layout, array( 'grid', 'slider' ), true ) ? $settings['gp_shape'] : 'original' ),
			'gridify-plus-gallery--caption-' . $settings['gp_caption_mode'],
		);

		if ( gridifyplus_gallery_has_featured_item( $settings ) ) {
			$classes[] = 'gridify-plus-gallery--featured';
		}
		if ( 'justified' === $layout ) {
			$classes[] = 'gridify-plus-gallery--last-' . $settings['gp_last_row'];
		}
		if ( 'yes' === $settings['gp_frame'] ) {
			$classes[] = 'gridify-plus-gallery--framed';
		}

		return $classes;
	}
}

if ( ! function_exists( 'gridifyplus_get_gallery_sizes_attr' ) ) {
	/**
	 * Build the img "sizes" hint from the per-device column counts, so the
	 * browser picks a file close to the size the image is shown at.
	 *
	 * @param array<string, mixed> $settings Raw widget settings.
	 * @return string
	 */
	function gridifyplus_get_gallery_sizes_attr( array $settings ) {
		// Justified rows have no column count; images are roughly a third of the row.
		if ( isset( $settings['gp_layout'] ) && 'justified' === $settings['gp_layout'] ) {
			return '(max-width: 767px) 60vw, 34vw';
		}

		$columns = array();
		foreach ( array( 'columns', 'columns_tablet', 'columns_mobile' ) as $key ) {
			$value           = isset( $settings[ $key ]['size'] ) ? absint( $settings[ $key ]['size'] ) : 0;
			$columns[ $key ] = max( 0, min( 8, $value ) );
		}

		$desktop = $columns['columns'] ? $columns['columns'] : 3;
		$tablet  = $columns['columns_tablet'] ? $columns['columns_tablet'] : $desktop;
		$mobile  = $columns['columns_mobile'] ? $columns['columns_mobile'] : $tablet;

		return sprintf(
			'(max-width: 767px) calc(100vw / %1$d), (max-width: 1024px) calc(100vw / %2$d), calc(100vw / %3$d)',
			$mobile,
			$tablet,
			$desktop
		);
	}
}
