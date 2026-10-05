<?php
/**
 * Shared helpers.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_is_woocommerce_active' ) ) {
	/**
	 * Whether WooCommerce is active (single-site or network).
	 *
	 * @return bool
	 */
	function gridifyplus_is_woocommerce_active() {
		if ( class_exists( 'WooCommerce' ) ) {
			return true;
		}

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			return true;
		}

		return is_multisite() && is_plugin_active_for_network( 'woocommerce/woocommerce.php' );
	}
}

if ( ! function_exists( 'gridifyplus_get_user_role' ) ) {
	/**
	 * First role slug for a user ID.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	function gridifyplus_get_user_role( $user_id ) {
		$user = new \WP_User( (int) $user_id );
		if ( empty( $user->roles ) ) {
			return '';
		}
		return (string) array_shift( $user->roles );
	}
}

if ( ! function_exists( 'gridifyplus_get_category' ) ) {
	/**
	 * Terms keyed by slug for SELECT2 options.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return array<string, string>
	 */
	function gridifyplus_get_category( $taxonomy = 'category' ) {
		$options = array();

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return $options;
		}

		foreach ( $terms as $term ) {
			$options[ $term->slug ] = $term->name;
		}

		return $options;
	}
}

if ( ! function_exists( 'gridifyplus_resolve_pagination_type' ) ) {
	/**
	 * Map legacy switch + modern pagination modes.
	 *
	 * @param array<string, mixed> $settings Widget settings.
	 * @return string numbers|load_more|scroll|none
	 */
	function gridifyplus_resolve_pagination_type( array $settings ) {
		$raw = isset( $settings['pagination_type'] ) ? $settings['pagination_type'] : '';
		if ( is_array( $raw ) ) {
			$raw = isset( $raw['size'] ) ? $raw['size'] : ( isset( $raw['value'] ) ? $raw['value'] : '' );
			if ( is_array( $raw ) ) {
				$raw = '';
			}
		}

		if ( '' !== $raw && null !== $raw ) {
			$mode = sanitize_key( (string) $raw );
		} elseif ( isset( $settings['show_pagination'] ) ) {
			$legacy = $settings['show_pagination'];
			if ( is_array( $legacy ) ) {
				$legacy = '';
			}
			$mode = ( 'yes' === $legacy ) ? 'numbers' : 'none';
		} else {
			$mode = 'numbers';
		}

		if ( in_array( $mode, array( 'numbers', 'load_more', 'scroll', 'none' ), true ) ) {
			return $mode;
		}

		return 'numbers';
	}
}

if ( ! function_exists( 'gridifyplus_print_grid_ajax_attrs' ) ) {
	/**
	 * Echo escaped data-* attributes for AJAX load-more (Plugin Check–safe escaping).
	 *
	 * @param string               $grid_type  post|product.
	 * @param int                  $next_page  Next page number.
	 * @param int                  $max_pages  Total pages.
	 * @param array<string, mixed> $snapshot   Sanitized widget settings for replay.
	 */
	function gridifyplus_print_grid_ajax_attrs( $grid_type, $next_page, $max_pages, array $snapshot ) {
		$json = wp_json_encode( $snapshot, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP );
		if ( false === $json ) {
			return;
		}
		printf(
			' data-gridify-load-more="1" data-grid-type="%s" data-next-page="%d" data-max-pages="%d" data-settings="%s"',
			esc_attr( $grid_type ),
			absint( $next_page ),
			absint( $max_pages ),
			esc_attr( $json )
		);
	}
}
