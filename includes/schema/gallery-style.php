<?php
/**
 * Sizes for saved galleries (shortcode and block).
 *
 * In Elementor these values are style controls that write CSS directly, so
 * they are not part of the image-gallery schema.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

return array(
	'gp_cols_d' => array(
		'type'    => 'int',
		'default' => 3,
		'min'     => 1,
		'max'     => 8,
	),
	'gp_cols_t' => array(
		'type'    => 'int',
		'default' => 2,
		'min'     => 1,
		'max'     => 8,
	),
	'gp_cols_m' => array(
		'type'    => 'int',
		'default' => 2,
		'min'     => 1,
		'max'     => 8,
	),
	'gp_gap'    => array(
		'type'    => 'int',
		'default' => 12,
		'min'     => 0,
		'max'     => 60,
	),
	'gp_row_h'  => array(
		'type'    => 'int',
		'default' => 220,
		'min'     => 80,
		'max'     => 600,
	),
	'gp_radius' => array(
		'type'    => 'int',
		'default' => 8,
		'min'     => 0,
		'max'     => 60,
	),
	// Watermark: empty text means none.
	'gp_wm_text'     => array( 'type' => 'text' ),
	'gp_wm_position' => array(
		'type'    => 'enum',
		'options' => array( 'bottom-right', 'bottom-left', 'center' ),
		'default' => 'bottom-right',
	),
	'gp_wm_opacity'  => array(
		'type'    => 'int',
		'default' => 60,
		'min'     => 10,
		'max'     => 100,
	),
	'gp_wm_size'     => array(
		'type'    => 'int',
		'default' => 4,
		'min'     => 2,
		'max'     => 12,
	),
);
