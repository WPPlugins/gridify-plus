<?php
/**
 * Slider options, shared by every widget that offers the Slider layout.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

return array(
	'gp_slider_arrows'   => array(
		'type'    => 'flag',
		'default' => true,
	),
	'gp_slider_dots'     => array(
		'type'    => 'flag',
		'default' => true,
	),
	'gp_slider_autoplay' => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_slider_delay'    => array(
		'type'    => 'int',
		'default' => 4,
		'min'     => 2,
		'max'     => 20,
	),
	'gp_slider_loop'     => array(
		'type'    => 'flag',
		'default' => true,
	),
	'gp_slider_pause'    => array(
		'type'    => 'flag',
		'default' => true,
	),
);
