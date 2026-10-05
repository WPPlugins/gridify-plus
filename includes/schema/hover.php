<?php
/**
 * Hover effect options, shared by every widget.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

return array(
	'gp_hover'      => array(
		'type'    => 'enum',
		'options' => array( 'none', 'zoom', 'lift', 'dim', 'color', 'blur', 'shine', 'tilt' ),
		'default' => 'none',
	),
	'gp_hover_fade' => array(
		'type'    => 'flag',
		'default' => false,
	),
);
