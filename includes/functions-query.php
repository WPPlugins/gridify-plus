<?php
/**
 * Query and pagination helpers.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_parse_id_list' ) ) {
	/**
	 * Comma-separated IDs to unique positive integers.
	 *
	 * @param string $csv Raw list.
	 * @return int[]
	 */
	function gridifyplus_parse_id_list( $csv ) {
		if ( '' === (string) $csv ) {
			return array();
		}
		$parts = explode( ',', (string) $csv );
		$ids   = array();
		foreach ( $parts as $part ) {
			$id = absint( trim( $part ) );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}
}

if ( ! function_exists( 'gridifyplus_posts_get_query' ) ) {
	/**
	 * Build main loop query from Elementor widget settings.
	 *
	 * @param array<string, mixed> $settings       Widget settings.
	 * @param int|null             $paged_override Optional fixed page (AJAX load more).
	 * @return \WP_Query
	 */
	function gridifyplus_posts_get_query( array $settings, $paged_override = null ) {
		if ( null !== $paged_override ) {
			$paged = max( 1, (int) $paged_override );
		} elseif ( get_query_var( 'paged' ) ) {
			$paged = (int) get_query_var( 'paged' );
		} elseif ( get_query_var( 'page' ) ) {
			$paged = (int) get_query_var( 'page' );
		} else {
			$paged = 1;
		}

		$raw_post_type = isset( $settings['post_type'] ) ? $settings['post_type'] : 'post';
		if ( ! is_string( $raw_post_type ) || '' === $raw_post_type ) {
			$raw_post_type = 'post';
		}
		$post_type = sanitize_key( $raw_post_type );

		$exclude_ids = isset( $settings['posts_excludes'] )
			? gridifyplus_parse_id_list( $settings['posts_excludes'] )
			: array();

		$posts_per_page = isset( $settings['posts_per_page'] ) ? max( 1, (int) $settings['posts_per_page'] ) : 6;

		$ignore_sticky = true;
		if ( 'post' === $post_type ) {
			$ignore_sticky = ! isset( $settings['ignore_sticky_posts'] ) || 'yes' === $settings['ignore_sticky_posts'];
		}

		$query_args = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => $posts_per_page,
			'ignore_sticky_posts' => $ignore_sticky,
			'meta_query'          => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Arguments extended by WooCommerce catalog filters when applicable.
			'tax_query'           => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Arguments extended by taxonomy filters when applicable.
			'paged'               => max( 1, $paged ),
			'post__not_in'        => $exclude_ids, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- User-defined exclusions from widget settings.
		);

		if ( isset( $settings['order'] ) ) {
			$query_args['order'] = 'ASC' === strtoupper( (string) $settings['order'] ) ? 'ASC' : 'DESC';
		}

		$orderby_setting = isset( $settings['orderby'] ) ? (string) $settings['orderby'] : 'date';

		if ( 'product' === $post_type && gridifyplus_is_woocommerce_active() ) {
			$query_args = gridifyplus_apply_product_query_filters( $query_args, $settings, $orderby_setting );
		} else {
			$query_args['orderby'] = gridifyplus_map_post_orderby( $orderby_setting );
		}

		$source = isset( $settings['source'] ) ? (string) $settings['source'] : '';

		if ( 'by_name' === $source && ! empty( $settings['posts_categories'] ) && is_array( $settings['posts_categories'] ) ) {
			$taxonomy = 'product' === $post_type ? 'product_cat' : 'category';
			$query_args['tax_query'][] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', $settings['posts_categories'] ),
			);
		}

		if ( 'product' === $post_type && gridifyplus_is_woocommerce_active() && 'by_name' === $source && ! empty( $settings['product_tags'] ) && is_array( $settings['product_tags'] ) ) {
			$query_args['tax_query'][] = array(
				'taxonomy' => 'product_tag',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', $settings['product_tags'] ),
			);
		}

		if ( isset( $query_args['tax_query'] ) && count( $query_args['tax_query'] ) > 1 ) {
			$query_args['tax_query']['relation'] = 'AND';
		}

		if ( ! empty( $query_args['meta_query'] ) && count( $query_args['meta_query'] ) > 1 ) {
			$query_args['meta_query']['relation'] = 'AND';
		}

		return new \WP_Query( $query_args );
	}
}

if ( ! function_exists( 'gridifyplus_map_post_orderby' ) ) {
	/**
	 * Map widget orderby keys to WP_Query orderby.
	 *
	 * @param string $orderby_setting Setting value.
	 * @return string
	 */
	function gridifyplus_map_post_orderby( $orderby_setting ) {
		switch ( $orderby_setting ) {
			case 'rand':
				return 'rand';
			case 'title':
				return 'title';
			case 'ID':
				return 'ID';
			case 'date':
			default:
				return 'date';
		}
	}
}

if ( ! function_exists( 'gridifyplus_apply_product_query_filters' ) ) {
	/**
	 * WooCommerce-specific query arguments.
	 *
	 * @param array<string, mixed> $query_args       Query args.
	 * @param array<string, mixed> $settings         Widget settings.
	 * @param string               $orderby_setting Raw orderby key.
	 * @return array<string, mixed>
	 */
	function gridifyplus_apply_product_query_filters( array $query_args, array $settings, $orderby_setting ) {
		$visibility_ids = wc_get_product_visibility_term_ids();

		if ( ! empty( $settings['hide_free'] ) && 'yes' === $settings['hide_free'] ) {
			$query_args['meta_query'][] = array(
				'key'     => '_price',
				'value'   => 0,
				'compare' => '>',
				'type'    => 'DECIMAL',
			);
		}

		if ( ! empty( $settings['hide_out_stock'] ) && 'yes' === $settings['hide_out_stock'] ) {
			$query_args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $visibility_ids['outofstock'] ),
				'operator' => 'NOT IN',
			);
		}

		$show_type = isset( $settings['show_product_type'] ) ? (string) $settings['show_product_type'] : 'all';

		switch ( $show_type ) {
			case 'featured':
				$query_args['tax_query'][] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => array( $visibility_ids['featured'] ),
				);
				gridifyplus_apply_product_orderby_clause( $query_args, $orderby_setting );
				break;
			case 'onsale':
				$on_sale = wc_get_product_ids_on_sale();
				$query_args['post__in'] = ! empty( $on_sale ) ? array_map( 'absint', $on_sale ) : array( 0 );
				gridifyplus_apply_product_orderby_clause( $query_args, $orderby_setting );
				break;
			case 'best_selling':
				$query_args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce pattern.
				$query_args['orderby'] = 'meta_value_num';
				break;
			case 'top_rated':
				$query_args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce pattern.
				$query_args['orderby'] = 'meta_value_num';
				break;
			case 'recent':
				$query_args['orderby'] = 'date';
				break;
			default:
				gridifyplus_apply_product_orderby_clause( $query_args, $orderby_setting );
				break;
		}

		return $query_args;
	}
}

if ( ! function_exists( 'gridifyplus_apply_product_orderby_clause' ) ) {
	/**
	 * Apply catalog orderby for products (respects widget order + ASC/DESC).
	 *
	 * @param array<string, mixed> $query_args       Query args (by reference).
	 * @param string               $orderby_setting Widget orderby key.
	 */
	function gridifyplus_apply_product_orderby_clause( array &$query_args, $orderby_setting ) {
		unset( $query_args['meta_key'] );

		switch ( $orderby_setting ) {
			case 'price':
				$query_args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce pattern.
				$query_args['orderby']  = 'meta_value_num';
				break;
			case 'sales':
				$query_args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce pattern.
				$query_args['orderby']  = 'meta_value_num';
				break;
			case 'rand':
				$query_args['orderby'] = 'rand';
				break;
			case 'title':
				$query_args['orderby'] = 'title';
				break;
			case 'date':
			default:
				$query_args['orderby'] = 'date';
				break;
		}
	}
}

if ( ! function_exists( 'gridifyplus_pagination' ) ) {
	/**
	 * Pagination markup for a custom WP_Query (single query instance — avoids duplicate DB hits).
	 *
	 * @param \WP_Query $wp_query Custom query.
	 */
	function gridifyplus_pagination( \WP_Query $wp_query ) {
		if ( $wp_query->max_num_pages <= 1 ) {
			return;
		}

		if ( get_query_var( 'paged' ) ) {
			$paged = (int) get_query_var( 'paged' );
		} elseif ( get_query_var( 'page' ) ) {
			$paged = (int) get_query_var( 'page' );
		} else {
			$paged = 1;
		}

		$paged = max( 1, $paged );
		$max   = (int) $wp_query->max_num_pages;

		$links = array();
		if ( $paged >= 1 ) {
			$links[] = $paged;
		}
		if ( $paged >= 3 ) {
			$links[] = $paged - 1;
			$links[] = $paged - 2;
		}
		if ( ( $paged + 2 ) <= $max ) {
			$links[] = $paged + 2;
			$links[] = $paged + 1;
		}

		echo '<ul class="gridify-plus-pagination">' . "\n";

		if ( $paged > 1 ) {
			echo '<li>' . wp_kses_post(
				sprintf(
					'<a href="%1$s" class="prev page-numbers" aria-label="%2$s"><span class="eicon-arrow-left" aria-hidden="true"></span></a>',
					esc_url( get_pagenum_link( $paged - 1 ) ),
					esc_attr__( 'Previous page', 'gridify-plus' )
				)
			) . '</li>' . "\n";
		}

		if ( ! in_array( 1, $links, true ) ) {
			$class = ( 1 === $paged ) ? 'gridify-plus-active' : '';
			echo '<li' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '><a href="' . esc_url( get_pagenum_link( 1 ) ) . '">1</a></li>' . "\n";
			if ( ! in_array( 2, $links, true ) ) {
				echo '<li class="gridify-plus-pagination-dot-dot"><span>...</span></li>';
			}
		}

		sort( $links );
		foreach ( array_unique( array_filter( $links ) ) as $link ) {
			$link  = (int) $link;
			$class = ( $paged === $link ) ? 'gridify-plus-active' : '';
			echo '<li' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '><a href="' . esc_url( get_pagenum_link( $link ) ) . '"' . ( $class ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) $link ) . '</a></li>' . "\n";
		}

		if ( ! in_array( $max, $links, true ) ) {
			if ( ! in_array( $max - 1, $links, true ) ) {
				echo '<li class="gridify-plus-pagination-dot-dot"><span>...</span></li>' . "\n";
			}
			$class = ( $paged === $max ) ? 'gridify-plus-active' : '';
			echo '<li' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '><a href="' . esc_url( get_pagenum_link( $max ) ) . '">' . esc_html( (string) $max ) . '</a></li>' . "\n";
		}

		if ( $paged < $max ) {
			echo '<li>' . wp_kses_post(
				sprintf(
					'<a href="%1$s" class="next page-numbers" aria-label="%2$s"><span class="eicon-arrow-right" aria-hidden="true"></span></a>',
					esc_url( get_pagenum_link( $paged + 1 ) ),
					esc_attr__( 'Next page', 'gridify-plus' )
				)
			) . '</li>' . "\n";
		}

		echo '</ul>' . "\n";
	}
}
