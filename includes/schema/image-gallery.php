<?php
/**
 * Image Gallery settings used to render gallery items.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

return array(
	'gp_images'        => array( 'type' => 'ids' ),
	'gp_order'         => array(
		'type'    => 'enum',
		'options' => array( 'manual', 'newest', 'oldest', 'title', 'random' ),
		'default' => 'manual',
	),
	'gp_image_size'    => array(
		'type'      => 'enum',
		'options'   => array_merge( get_intermediate_image_sizes(), array( 'full' ) ),
		'normalize' => 'none',
		'default'   => 'large',
	),
	// Computed by the widget from its column settings; never a control.
	'gp_sizes'         => array( 'type' => 'text' ),
	'gp_layout'        => array(
		'type'    => 'enum',
		'options' => array( 'grid', 'masonry', 'justified', 'slider' ),
		'default' => 'grid',
	),
	'gp_featured'      => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_last_row'      => array(
		'type'    => 'enum',
		'options' => array( 'left', 'stretch' ),
		'default' => 'left',
	),
	'gp_frame'         => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_shape'         => array(
		'type'    => 'enum',
		'options' => array( 'original', '1-1', '4-3', '3-2', '16-9', '3-4' ),
		'default' => '1-1',
	),
	'gp_caption_mode'  => array(
		'type'    => 'enum',
		'options' => array( 'none', 'below', 'over', 'hover' ),
		'default' => 'hover',
	),
	'gp_caption_title' => array(
		'type'    => 'enum',
		'options' => array( 'title', 'caption', 'alt', 'none' ),
		'default' => 'caption',
	),
	'gp_caption_text'  => array(
		'type'    => 'enum',
		'options' => array( 'none', 'description', 'caption' ),
		'default' => 'none',
	),
	'gp_filter'        => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_more'          => array(
		'type'    => 'enum',
		'options' => array( 'all', 'button', 'scroll' ),
		'default' => 'all',
	),
	'gp_per_batch'     => array(
		'type'    => 'int',
		'default' => 12,
		'min'     => 1,
		'max'     => 100,
	),
	'gp_more_text'     => array( 'type' => 'text' ),
	'gp_click'         => array(
		'type'    => 'enum',
		'options' => array( 'lightbox', 'file', 'link', 'none' ),
		'default' => 'lightbox',
	),
	'gp_lb_captions'   => array(
		'type'    => 'flag',
		'default' => true,
	),
	'gp_lb_thumbs'     => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_lb_counter'    => array(
		'type'    => 'flag',
		'default' => true,
	),
	'gp_lb_slideshow'  => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_lb_deeplink'   => array(
		'type'    => 'flag',
		'default' => true,
	),
	'gp_lb_share'      => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_lb_networks'   => array(
		'type'    => 'enums',
		'options' => array( 'facebook', 'x', 'pinterest', 'whatsapp', 'email' ),
		'default' => array( 'facebook', 'x', 'pinterest', 'whatsapp', 'email' ),
	),
	'gp_lb_theme'      => array(
		'type'    => 'enum',
		'options' => array( 'dark', 'light' ),
		'default' => 'dark',
	),
	'gp_caption_lines' => array(
		'type'    => 'int',
		'default' => 2,
		'min'     => 1,
		'max'     => 6,
	),
);
