<?php
/**
 * Product Grid settings that are replayed over AJAX.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

return array(
	'post_type'         => array(
		'type'  => 'fixed',
		'value' => 'product',
	),
	'posts_per_page'    => array(
		'type'    => 'int',
		'default' => 6,
		'min'     => 1,
	),
	'source'            => array(
		'type'      => 'enum',
		'options'   => array( 'by_name' ),
		'normalize' => 'none',
		'default'   => '',
	),
	'posts_categories'  => array( 'type' => 'slugs' ),
	'product_tags'      => array( 'type' => 'slugs' ),
	'posts_excludes'    => array( 'type' => 'text' ),
	'show_product_type' => array(
		'type'    => 'enum',
		'options' => array( 'all', 'featured', 'onsale', 'best_selling', 'top_rated', 'recent' ),
		'default' => 'all',
	),
	'orderby'           => array(
		'type'    => 'enum',
		'options' => array( 'date', 'title', 'price', 'sales', 'rand' ),
		'default' => 'date',
	),
	'order'             => array(
		'type'      => 'enum',
		'options'   => array( 'ASC', 'DESC' ),
		'normalize' => 'upper',
		'default'   => 'DESC',
	),
	'hide_free'         => array(
		'type'    => 'flag',
		'default' => false,
	),
	'hide_out_stock'    => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_filter'         => array(
		'type'    => 'flag',
		'default' => false,
	),
	// Not used for inner query.
	'pagination_type'   => array(
		'type'  => 'fixed',
		'value' => '',
	),
	'show_image'        => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_title'        => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_price'        => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_rating'       => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_sale_badge'   => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_category'     => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_add_to_cart'  => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_vendor_block' => array(
		'type'    => 'flag',
		'default' => true,
	),
	'secondary_image'   => array(
		'type'    => 'flag',
		'default' => false,
	),
);
