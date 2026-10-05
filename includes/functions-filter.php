<?php
/**
 * Filter bar: lets visitors narrow a gallery or grid to one group.
 *
 * Images are grouped by "Gallery tags" (a Media Library taxonomy registered
 * here), posts by category and products by product category. Every item
 * carries its groups in a data-gp-tags attribute; assets/js/filter.js shows
 * and hides items. The bar is also printed by PHP so the page does not jump
 * when the script starts.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_register_media_tags' ) ) {
	/**
	 * Register the "Gallery tags" taxonomy for Media Library items.
	 */
	function gridifyplus_register_media_tags() {
		register_taxonomy(
			'gridifyplus_tag',
			'attachment',
			array(
				'labels'                => array(
					'name'          => __( 'Gallery tags', 'gridify-plus' ),
					'singular_name' => __( 'Gallery tag', 'gridify-plus' ),
					'search_items'  => __( 'Search gallery tags', 'gridify-plus' ),
					'all_items'     => __( 'All gallery tags', 'gridify-plus' ),
					'edit_item'     => __( 'Edit gallery tag', 'gridify-plus' ),
					'update_item'   => __( 'Update gallery tag', 'gridify-plus' ),
					'add_new_item'  => __( 'Add new gallery tag', 'gridify-plus' ),
					'new_item_name' => __( 'New gallery tag name', 'gridify-plus' ),
					'menu_name'     => __( 'Gallery tags', 'gridify-plus' ),
				),
				'public'                => false,
				'show_ui'               => true,
				'show_admin_column'     => true,
				'show_in_rest'          => true,
				'hierarchical'          => false,
				'rewrite'               => false,
				// Attachments have the "inherit" status, which the default counter ignores.
				'update_count_callback' => '_update_generic_term_count',
			)
		);
	}
}
add_action( 'init', 'gridifyplus_register_media_tags' );

if ( ! function_exists( 'gridifyplus_get_filter_options' ) ) {
	/**
	 * Sanitized filter bar options.
	 *
	 * @param array<string, mixed> $settings Raw widget settings.
	 * @return array<string, mixed>
	 */
	function gridifyplus_get_filter_options( array $settings ) {
		$options = gridifyplus_sanitize_by_schema( $settings, gridifyplus_get_schema( 'filter' ) );

		if ( '' === $options['gp_filter_all'] ) {
			$options['gp_filter_all'] = __( 'All', 'gridify-plus' );
		}
		// A dropdown can only hold one choice.
		if ( 'dropdown' === $options['gp_filter_style'] ) {
			$options['gp_filter_multi'] = '';
		}

		return $options;
	}
}

if ( ! function_exists( 'gridifyplus_get_item_filter_terms' ) ) {
	/**
	 * Groups one item belongs to.
	 *
	 * @param int    $post_id  Post, product or attachment ID.
	 * @param string $taxonomy Taxonomy slug.
	 * @return array<string, string> Slug => name.
	 */
	function gridifyplus_get_item_filter_terms( $post_id, $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}

		$map = array();
		foreach ( $terms as $term ) {
			$map[ $term->slug ] = $term->name;
		}

		return $map;
	}
}

if ( ! function_exists( 'gridifyplus_collect_filter_terms' ) ) {
	/**
	 * Every group used by a set of items, with how many items are in each.
	 *
	 * @param array<int, int|\WP_Post> $posts    Posts or IDs.
	 * @param string                   $taxonomy Taxonomy slug.
	 * @return array<string, array{name: string, count: int}> Sorted by name.
	 */
	function gridifyplus_collect_filter_terms( array $posts, $taxonomy ) {
		$collected = array();

		foreach ( $posts as $post ) {
			$post_id = is_object( $post ) ? (int) $post->ID : (int) $post;
			foreach ( gridifyplus_get_item_filter_terms( $post_id, $taxonomy ) as $slug => $name ) {
				if ( ! isset( $collected[ $slug ] ) ) {
					$collected[ $slug ] = array(
						'name'  => $name,
						'count' => 0,
					);
				}
				++$collected[ $slug ]['count'];
			}
		}

		uasort(
			$collected,
			static function ( $a, $b ) {
				return strnatcasecmp( $a['name'], $b['name'] );
			}
		);

		return $collected;
	}
}

if ( ! function_exists( 'gridifyplus_print_filter_tags_attr' ) ) {
	/**
	 * Echo an item's data-gp-tags attribute when the filter bar is on.
	 *
	 * @param int                  $post_id  Post, product or attachment ID.
	 * @param string               $taxonomy Taxonomy slug.
	 * @param array<string, mixed> $settings Widget settings.
	 */
	function gridifyplus_print_filter_tags_attr( $post_id, $taxonomy, array $settings ) {
		if ( empty( $settings['gp_filter'] ) || 'yes' !== $settings['gp_filter'] ) {
			return;
		}

		$json = wp_json_encode( (object) gridifyplus_get_item_filter_terms( $post_id, $taxonomy ) );
		printf( ' data-gp-tags="%s"', esc_attr( false === $json ? '{}' : $json ) );
	}
}

if ( ! function_exists( 'gridifyplus_render_filter_bar' ) ) {
	/**
	 * Print the filter bar. Prints nothing unless there are at least two groups
	 * to choose between.
	 *
	 * Keep the markup in step with render() in assets/js/filter.js, which
	 * rebuilds the bar when more items are loaded.
	 *
	 * @param array<string, mixed>                           $settings Raw widget settings.
	 * @param array<string, array{name: string, count: int}> $terms    From gridifyplus_collect_filter_terms().
	 * @param int                                            $total    Number of items shown.
	 */
	function gridifyplus_render_filter_bar( array $settings, array $terms, $total ) {
		$options = gridifyplus_get_filter_options( $settings );
		if ( 'yes' !== $options['gp_filter'] ) {
			return;
		}

		$style  = $options['gp_filter_style'];
		$counts = 'yes' === $options['gp_filter_counts'];
		$config = wp_json_encode(
			array(
				'style'  => $style,
				'multi'  => 'yes' === $options['gp_filter_multi'],
				'counts' => $counts,
				'all'    => $options['gp_filter_all'],
			)
		);
		?>
		<div class="gridify-plus-filter gridify-plus-filter--<?php echo esc_attr( $style ); ?>" data-gp-filter="<?php echo esc_attr( false === $config ? '{}' : $config ); ?>"<?php echo count( $terms ) < 2 ? ' hidden' : ''; ?>>
			<?php if ( 'dropdown' === $style ) : ?>
			<select class="gridify-plus-filter__select" aria-label="<?php esc_attr_e( 'Filter', 'gridify-plus' ); ?>">
				<option value=""><?php echo esc_html( $options['gp_filter_all'] . ( $counts ? ' (' . (int) $total . ')' : '' ) ); ?></option>
				<?php foreach ( $terms as $slug => $term ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $term['name'] . ( $counts ? ' (' . (int) $term['count'] . ')' : '' ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php else : ?>
			<div class="gridify-plus-filter__list" role="group" aria-label="<?php esc_attr_e( 'Filter', 'gridify-plus' ); ?>">
				<button type="button" class="gridify-plus-filter__button" data-gp-tag="" aria-pressed="true"><?php echo esc_html( $options['gp_filter_all'] ); ?><?php if ( $counts ) : ?> <span class="gridify-plus-filter__count"><?php echo (int) $total; ?></span><?php endif; ?></button>
				<?php foreach ( $terms as $slug => $term ) : ?>
				<button type="button" class="gridify-plus-filter__button" data-gp-tag="<?php echo esc_attr( $slug ); ?>" aria-pressed="false"><?php echo esc_html( $term['name'] ); ?><?php if ( $counts ) : ?> <span class="gridify-plus-filter__count"><?php echo (int) $term['count']; ?></span><?php endif; ?></button>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<span class="gridify-plus-filter__status" role="status"></span>
		</div>
		<?php
	}
}
