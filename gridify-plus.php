<?php
/**
 * Plugin Name: Gridify Plus
 * Plugin URI: https://wordpress.org/plugins/gridify-plus/
 * Description: Professional Elementor grids for WordPress posts and WooCommerce — responsive layouts, advanced queries, merchandising filters, and HPOS-ready compatibility for high-traffic stores.
 * Version: 1.1.1
 * Requires at least: 6.5
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * Author: WPXERO
 * Author URI: https://wpxero.com/gridify-plus/
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: gridify-plus
 * Domain Path: /languages/
 * Elementor requires at least: 3.10.0
 * Elementor tested up to: 4.1.2
 * Elementor Pro tested up to: 4.1.2
 * WC requires at least: 8.0
 * WC tested up to: 10.8
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

define( 'GRIDIFYPLUS_VERSION', '1.1.1' );
define( 'GRIDIFYPLUS_FILE', __FILE__ );
define( 'GRIDIFYPLUS_PATH', plugin_dir_path( __FILE__ ) );
define( 'GRIDIFYPLUS_URL', plugin_dir_url( __FILE__ ) );

require_once GRIDIFYPLUS_PATH . 'includes/functions-general.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-settings.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-query.php';
require_once GRIDIFYPLUS_PATH . 'includes/template-tags.php';
require_once GRIDIFYPLUS_PATH . 'includes/ajax-load-more.php';
require_once GRIDIFYPLUS_PATH . 'includes/class-gridify-plus.php';

\GridifyPlus\GridifyPlus::instance();
