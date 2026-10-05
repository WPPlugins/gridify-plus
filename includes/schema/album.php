<?php
/**
 * Album settings. An album is an ordered set of saved galleries shown as covers.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

return array(
	'gp_galleries'    => array( 'type' => 'ids' ),
	'gp_cols_d'       => array(
		'type'    => 'int',
		'default' => 3,
		'min'     => 1,
		'max'     => 6,
	),
	'gp_cols_t'       => array(
		'type'    => 'int',
		'default' => 2,
		'min'     => 1,
		'max'     => 6,
	),
	'gp_cols_m'       => array(
		'type'    => 'int',
		'default' => 1,
		'min'     => 1,
		'max'     => 6,
	),
	'gp_gap'          => array(
		'type'    => 'int',
		'default' => 20,
		'min'     => 0,
		'max'     => 60,
	),
	'gp_radius'       => array(
		'type'    => 'int',
		'default' => 8,
		'min'     => 0,
		'max'     => 60,
	),
	'gp_shape'        => array(
		'type'    => 'enum',
		'options' => array( '1-1', '4-3', '3-2', '16-9', '3-4' ),
		'default' => '4-3',
	),
	'gp_album_counts' => array(
		'type'    => 'flag',
		'default' => true,
	),
);
