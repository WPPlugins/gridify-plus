<?php
/**
 * Plugin Name: Gridify Plus – Photo Gallery, Image Gallery, Post Grid & Product Grid
 * Plugin URI: https://wordpress.org/plugins/gridify-plus/
 * Description: Image galleries, post grids and WooCommerce product grids — responsive layouts, lightbox, filters and sliders. Use the shortcode anywhere, or the Elementor widgets.
 * Version: 1.2.3
 * Requires at least: 6.5
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Author: WPXERO
 * Author URI: https://wpxero.com/gridify-plus/
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: gridify-plus
 * Domain Path: /languages/
 * Elementor requires at least: 3.10.0
 * Elementor tested up to: 4.4.2
 * Elementor Pro tested up to: 4.1.2
 * WC requires at least: 8.0
 * WC tested up to: 11.3
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

define( 'GRIDIFYPLUS_VERSION', '1.2.3' );
define( 'GRIDIFYPLUS_FILE', __FILE__ );
define( 'GRIDIFYPLUS_PATH', plugin_dir_path( __FILE__ ) );
define( 'GRIDIFYPLUS_URL', plugin_dir_url( __FILE__ ) );

require_once GRIDIFYPLUS_PATH . 'includes/functions-general.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-schema.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-settings.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-query.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-slider.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-media.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-filter.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-protection.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-watermark.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-saved-gallery.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-block.php';
require_once GRIDIFYPLUS_PATH . 'includes/functions-album.php';
require_once GRIDIFYPLUS_PATH . 'includes/admin/functions-admin.php';
require_once GRIDIFYPLUS_PATH . 'includes/template-tags.php';
require_once GRIDIFYPLUS_PATH . 'includes/template-gallery.php';
require_once GRIDIFYPLUS_PATH . 'includes/ajax-load-more.php';
require_once GRIDIFYPLUS_PATH . 'includes/class-gridify-plus.php';

\GridifyPlus\GridifyPlus::instance();
