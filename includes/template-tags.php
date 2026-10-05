<?php
/**
 * Loop markup shared by Elementor widgets and AJAX responses.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_render_wc_product_card' ) ) {
	/**
	 * Output a single product card inside the loop.
	 *
	 * @param array<string, mixed> $settings Display + query settings.
	 */
	function gridifyplus_render_wc_product_card( array $settings ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) {
			return;
		}

		$permalink        = $product->get_permalink();
		$title            = $product->get_name();
		$author_id        = (int) get_the_author_meta( 'ID' );
		$show_image       = gridifyplus_is_yes( $settings, 'show_image', true );
		$show_title       = gridifyplus_is_yes( $settings, 'show_title', true );
		$show_price       = gridifyplus_is_yes( $settings, 'show_price', true );
		$show_rating      = gridifyplus_is_yes( $settings, 'show_rating', true );
		$show_sale_badge  = gridifyplus_is_yes( $settings, 'show_sale_badge', true );
		$show_category    = gridifyplus_is_yes( $settings, 'show_category', true );
		$show_atc         = gridifyplus_is_yes( $settings, 'show_add_to_cart', true );
		$show_vendor      = gridifyplus_is_yes( $settings, 'show_vendor_block', true );
		$secondary_image  = gridifyplus_is_yes( $settings, 'secondary_image', false );

		$gallery_ids = $secondary_image ? $product->get_gallery_image_ids() : array();
		$second_id   = ! empty( $gallery_ids ) ? absint( $gallery_ids[0] ) : 0;

		$category_markup = '';
		if ( $show_category ) {
			$terms = get_the_terms( get_the_ID(), 'product_cat' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				// The first one, so the card looks the same on every page load.
				$term            = reset( $terms );
				$category_markup = '<a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
			}
		}

		$stack_class = ( $show_image && $second_id ) ? ' gridify-plus-product-image-stack' : '';
		?>
		<div class="product-item"<?php gridifyplus_print_filter_tags_attr( get_the_ID(), 'product_cat', $settings ); ?>>
			<div class="product-item-box">
				<?php if ( $show_image ) : ?>
				<div class="product-image<?php echo esc_attr( $stack_class ); ?>">
					<?php if ( $show_sale_badge && $product->is_on_sale() ) : ?>
						<span class="gridify-plus-onsale"><?php echo esc_html__( 'Sale', 'gridify-plus' ); ?></span>
					<?php endif; ?>
					<a href="<?php echo esc_url( $permalink ); ?>">
						<?php
						if ( has_post_thumbnail() ) {
							echo wp_get_attachment_image(
								get_post_thumbnail_id(),
								'woocommerce_thumbnail',
								false,
								array(
									'class'    => 'product-img product-img-primary',
									'loading'  => 'lazy',
									'decoding' => 'async',
									'alt'      => esc_attr( $title ),
								)
							);
						} elseif ( function_exists( 'wc_placeholder_img' ) ) {
							echo wp_kses_post( wc_placeholder_img( 'woocommerce_thumbnail', array( 'class' => 'product-img product-img-primary' ) ) );
						}

						if ( $second_id ) {
							echo wp_get_attachment_image(
								$second_id,
								'woocommerce_thumbnail',
								false,
								array(
									'class'    => 'product-img product-img-secondary',
									'loading'  => 'lazy',
									'decoding' => 'async',
									'alt'      => esc_attr( $title ),
								)
							);
						}
						?>
					</a>
				</div>
				<?php endif; ?>
				<div class="product-content">
					<?php if ( $show_title ) : ?>
					<a class="product-title" href="<?php echo esc_url( $permalink ); ?>">
						<h3 class="title"><?php echo esc_html( $title ); ?></h3>
					</a>
					<?php endif; ?>

					<?php if ( $show_rating && function_exists( 'wc_review_ratings_enabled' ) && wc_review_ratings_enabled() ) : ?>
					<div class="gridify-plus-product-rating woocommerce">
						<?php
						if ( function_exists( 'wc_get_rating_html' ) ) {
							$rating_html = wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() );
							if ( $rating_html ) {
								$allowed = wp_kses_allowed_html( 'post' );
								// WooCommerce star-rating markup commonly uses inline width on spans.
								if ( ! isset( $allowed['span'] ) ) {
									$allowed['span'] = array();
								}
								$allowed['span']['style'] = true;
								if ( ! isset( $allowed['div'] ) ) {
									$allowed['div'] = array();
								}
								$allowed['div']['role']       = true;
								$allowed['div']['aria-label'] = true;
								$allowed['div']['title']      = true;
								echo wp_kses( $rating_html, $allowed );
							}
						}
						?>
					</div>
					<?php endif; ?>

					<?php if ( $show_vendor ) : ?>
					<div class="product-seller-wrap">
						<div class="product-seller-image">
							<?php echo wp_kses_post( get_avatar( $author_id, 48 ) ); ?>
						</div>
						<div class="seller-info-wrap">
							<span class="author-name">
								<div class="author-depertment">
									<?php echo esc_html( gridifyplus_get_user_role( $author_id ) ); ?>
								</div>
								<a class="name" href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>">
									<?php echo esc_html( get_the_author() ); ?>
								</a>
							</span>
						</div>
					</div>
					<?php endif; ?>

					<?php if ( $show_price ) : ?>
					<div class="product-price">
						<?php echo wp_kses_post( $product->get_price_html() ); ?>
					</div>
					<?php endif; ?>

					<?php if ( $show_atc ) : ?>
					<div class="gridify-plus-add-to-cart">
						<?php
						// WooCommerce loop/add-to-cart.php reads global $product (template declares `global $product`; cannot use a prefixed global).
						// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
						$GLOBALS['product'] = $product;
						if ( function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
							woocommerce_template_loop_add_to_cart();
						}
						unset( $GLOBALS['product'] );
						// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
						?>
					</div>
					<?php endif; ?>

					<?php if ( $show_category ) : ?>
					<div class="product-category">
						<?php echo wp_kses_post( $category_markup ); ?>
					</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}

if ( ! function_exists( 'gridifyplus_render_post_card' ) ) {
	/**
	 * Output a single blog card inside the loop.
	 *
	 * @param array<string, mixed> $settings Display + query settings.
	 */
	function gridifyplus_render_post_card( array $settings ) {
		$author_id       = (int) get_the_author_meta( 'ID' );
		$show_image      = gridifyplus_is_yes( $settings, 'show_image', true );
		$show_title      = gridifyplus_is_yes( $settings, 'show_title', true );
		$show_author     = gridifyplus_is_yes( $settings, 'show_author_block', true );
		$show_category   = gridifyplus_is_yes( $settings, 'show_category', true );
		$show_excerpt    = gridifyplus_is_yes( $settings, 'show_excerpt', false );
		$show_date       = gridifyplus_is_yes( $settings, 'show_post_date', false );
		$excerpt_length  = isset( $settings['excerpt_length'] ) ? max( 5, min( 80, absint( $settings['excerpt_length'] ) ) ) : 20;

		$category_markup = '';
		if ( $show_category ) {
			$terms = get_the_terms( get_the_ID(), 'category' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				// The first one, so the card looks the same on every page load.
				$term            = reset( $terms );
				$category_markup = '<a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
			}
		}
		?>
		<div class="post-item"<?php gridifyplus_print_filter_tags_attr( get_the_ID(), 'category', $settings ); ?>>
			<div class="post-item-box">
				<?php if ( $show_image ) : ?>
				<div class="post-image">
					<a href="<?php echo esc_url( get_the_permalink() ); ?>">
						<?php
						if ( has_post_thumbnail() ) {
							echo wp_get_attachment_image(
								get_post_thumbnail_id(),
								'large',
								false,
								array(
									'class'    => 'post-img',
									'loading'  => 'lazy',
									'decoding' => 'async',
									'alt'      => esc_attr( get_the_title() ),
								)
							);
						}
						?>
					</a>
				</div>
				<?php endif; ?>
				<div class="post-content">
					<?php if ( $show_title ) : ?>
					<a class="post-title" href="<?php echo esc_url( get_the_permalink() ); ?>">
						<h3 class="title"><?php echo esc_html( get_the_title() ); ?></h3>
					</a>
					<?php endif; ?>

					<?php if ( $show_date ) : ?>
						<div class="gridify-plus-post-meta">
							<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						</div>
					<?php endif; ?>

					<?php if ( $show_excerpt ) : ?>
						<div class="gridify-plus-post-excerpt">
							<?php echo wp_kses_post( wp_trim_words( get_the_excerpt(), $excerpt_length, '&hellip;' ) ); ?>
						</div>
					<?php endif; ?>

					<?php if ( $show_author || $show_category ) : ?>
					<div class="post-seller-wrap">
						<?php if ( $show_author ) : ?>
						<div class="post-seller-image">
							<?php echo wp_kses_post( get_avatar( $author_id, 48 ) ); ?>
						</div>
						<div class="seller-info-wrap">
							<span class="author-name">
								<div class="author-depertment">
									<?php echo esc_html( gridifyplus_get_user_role( $author_id ) ); ?>
								</div>
								<a class="name" href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>">
									<?php echo esc_html( get_the_author() ); ?>
								</a>
							</span>
							<?php if ( $show_category ) : ?>
							<div class="post-category">
								<?php echo wp_kses_post( $category_markup ); ?>
							</div>
							<?php endif; ?>
						</div>
						<?php elseif ( $show_category ) : ?>
						<div class="seller-info-wrap">
							<div class="post-category">
								<?php echo wp_kses_post( $category_markup ); ?>
							</div>
						</div>
						<?php endif; ?>
					</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}

if ( ! function_exists( 'gridifyplus_is_yes' ) ) {
	/**
	 * Interpret Elementor-style yes flags from arbitrary settings arrays.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $key      Key.
	 * @param bool                 $default  Default when missing.
	 */
	function gridifyplus_is_yes( array $settings, $key, $default = true ) {
		if ( ! array_key_exists( $key, $settings ) ) {
			return $default;
		}
		return ! empty( $settings[ $key ] ) && 'yes' === $settings[ $key ];
	}
}
