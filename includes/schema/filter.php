<?php
/**
 * Filter bar options, shared by every widget.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

return array(
	'gp_filter'        => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_filter_style'  => array(
		'type'    => 'enum',
		'options' => array( 'buttons', 'dropdown' ),
		'default' => 'buttons',
	),
	'gp_filter_all'    => array( 'type' => 'text' ),
	'gp_filter_multi'  => array(
		'type'    => 'flag',
		'default' => false,
	),
	'gp_filter_counts' => array(
		'type'    => 'flag',
		'default' => false,
	),
);
