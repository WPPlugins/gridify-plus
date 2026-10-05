<?php
/**
 * Post Grid settings that are replayed over AJAX.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

return array(
	'post_type'           => array(
		'type'  => 'fixed',
		'value' => 'post',
	),
	'posts_per_page'      => array(
		'type'    => 'int',
		'default' => 6,
		'min'     => 1,
	),
	'source'              => array(
		'type'      => 'enum',
		'options'   => array( 'by_name' ),
		'normalize' => 'none',
		'default'   => '',
	),
	'posts_categories'    => array( 'type' => 'slugs' ),
	'posts_excludes'      => array( 'type' => 'text' ),
	'orderby'             => array(
		'type'      => 'enum',
		'options'   => array( 'date', 'title', 'ID', 'rand' ),
		// Compared as written: the default lower-casing would turn 'ID' into 'id' and reject it.
		'normalize' => 'none',
		'default'   => 'date',
	),
	'order'               => array(
		'type'      => 'enum',
		'options'   => array( 'ASC', 'DESC' ),
		'normalize' => 'upper',
		'default'   => 'DESC',
	),
	'gp_filter'           => array(
		'type'    => 'flag',
		'default' => false,
	),
	// Not used for inner query.
	'pagination_type'     => array(
		'type'  => 'fixed',
		'value' => '',
	),
	'show_image'          => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_title'          => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_author_block'   => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_category'       => array(
		'type'    => 'flag',
		'default' => true,
	),
	'show_excerpt'        => array(
		'type'    => 'flag',
		'default' => false,
	),
	'excerpt_length'      => array(
		'type'    => 'int',
		'default' => 20,
		'min'     => 5,
		'max'     => 80,
	),
	'show_post_date'      => array(
		'type'    => 'flag',
		'default' => false,
	),
	'ignore_sticky_posts' => array(
		'type'    => 'flag',
		'default' => true,
	),
);
