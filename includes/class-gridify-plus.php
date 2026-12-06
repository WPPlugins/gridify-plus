<?php
/**
 * Main plugin bootstrap.
 *
 * @package GridifyPlus
 */

namespace GridifyPlus;

use GridifyPlus\Widgets\Image_Gallery;
use GridifyPlus\Widgets\Post_Grid;
use GridifyPlus\Widgets\Product_Grid;
use GridifyPlus\Widgets\Saved_Gallery;

defined( 'ABSPATH' ) || exit;

final class GridifyPlus {

	const VERSION                   = GRIDIFYPLUS_VERSION;
	const MINIMUM_ELEMENTOR_VERSION = '3.10.0';
	const MINIMUM_PHP_VERSION       = '7.4';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'bootstrap' ), 20 );
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
	}

	public function bootstrap() {
		// Saved galleries (shortcode) work on their own; the widgets need Elementor.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ), 5 );

		if ( $this->is_compatible() ) {
			add_action( 'elementor/init', array( $this, 'init' ) );
		}
	}

	public function declare_hpos_compatibility() {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', GRIDIFYPLUS_FILE, true );
			// The product grid links to products and uses WooCommerce's own add-to-cart; it never touches the cart or checkout pages.
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', GRIDIFYPLUS_FILE, true );
		}
	}

	public function is_compatible() {
		// Elementor is optional: without it there are no widgets, and nothing to warn about.
		if ( ! did_action( 'elementor/loaded' ) ) {
			return false;
		}

		if ( version_compare( PHP_VERSION, self::MINIMUM_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'admin_notice_minimum_php_version' ) );
			return false;
		}

		if ( ! defined( 'ELEMENTOR_VERSION' ) || ! version_compare( ELEMENTOR_VERSION, self::MINIMUM_ELEMENTOR_VERSION, '>=' ) ) {
			add_action( 'admin_notices', array( $this, 'admin_notice_minimum_elementor_version' ) );
			return false;
		}

		if ( ! gridifyplus_is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'admin_notice_missing_woocommerce' ) );
		}

		return true;
	}

	public function init() {
		require_once GRIDIFYPLUS_PATH . 'includes/controls/functions-controls.php';

		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/frontend/before_register_scripts', array( $this, 'register_frontend_assets' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_assets' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_editor_styles' ) );
	}

	public function enqueue_editor_assets() {
		wp_enqueue_script(
			'gridify-plus-editor',
			GRIDIFYPLUS_URL . 'assets/js/editor.js',
			array( 'jquery' ),
			self::VERSION,
			true
		);
		wp_localize_script(
			'gridify-plus-editor',
			'gridifyPlusEditorData',
			array( 'presets' => gridifyplus_get_gallery_presets() )
		);
	}

	public function enqueue_editor_styles() {
		wp_enqueue_style(
			'gridify-plus-editor',
			GRIDIFYPLUS_URL . 'assets/css/editor.css',
			array(),
			self::VERSION
		);
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'gridify-plus',
			array(
				'title' => __( 'Gridify Plus', 'gridify-plus' ),
			)
		);
	}

	public function register_frontend_assets() {
		// Hooked for both WordPress and Elementor; registering twice is harmless but pointless.
		if ( wp_style_is( 'gridify-plus-base', 'registered' ) ) {
			return;
		}

		wp_register_style(
			'gridify-plus-base',
			GRIDIFYPLUS_URL . 'assets/css/base.css',
			array(),
			self::VERSION
		);
		wp_register_style(
			'gridify-plus-gallery',
			GRIDIFYPLUS_URL . 'assets/css/gallery.css',
			array(),
			self::VERSION
		);
		wp_register_style(
			'gridify-plus-post-grid',
			GRIDIFYPLUS_URL . 'assets/css/post-grid.css',
			array(),
			self::VERSION
		);
		wp_register_style(
			'gridify-plus-product-grid',
			GRIDIFYPLUS_URL . 'assets/css/product-grid.css',
			array(),
			self::VERSION
		);

		wp_register_script(
			'gridify-plus-load-more',
			GRIDIFYPLUS_URL . 'assets/js/gridify-plus-load-more.js',
			array(),
			self::VERSION,
			true
		);

		wp_register_style(
			'gridify-plus-album',
			GRIDIFYPLUS_URL . 'assets/css/album.css',
			array(),
			self::VERSION
		);
		wp_register_script(
			'gridify-plus-album',
			GRIDIFYPLUS_URL . 'assets/js/album.js',
			array(),
			self::VERSION,
			true
		);
		wp_register_style(
			'gridify-plus-filter',
			GRIDIFYPLUS_URL . 'assets/css/filter.css',
			array(),
			self::VERSION
		);
		wp_register_script(
			'gridify-plus-filter',
			GRIDIFYPLUS_URL . 'assets/js/filter.js',
			array(),
			self::VERSION,
			true
		);
		wp_localize_script(
			'gridify-plus-filter',
			'gridifyPlusFilter',
			array(
				'i18n' => array(
					/* translators: %d: number of items. */
					'showing' => __( 'Showing %d items', 'gridify-plus' ),
				),
			)
		);
		wp_register_script(
			'gridify-plus-gallery-more',
			GRIDIFYPLUS_URL . 'assets/js/gallery-more.js',
			array(),
			self::VERSION,
			true
		);
		wp_localize_script(
			'gridify-plus-gallery-more',
			'gridifyPlusMore',
			array(
				'i18n' => array(
					/* translators: %d: number of images. */
					'loaded' => __( '%d more images shown', 'gridify-plus' ),
				),
			)
		);
		wp_register_style(
			'gridify-plus-hover',
			GRIDIFYPLUS_URL . 'assets/css/hover.css',
			array(),
			self::VERSION
		);
		wp_register_style(
			'gridify-plus-lightbox',
			GRIDIFYPLUS_URL . 'assets/css/lightbox.css',
			array(),
			self::VERSION
		);
		wp_register_script(
			'gridify-plus-lightbox',
			GRIDIFYPLUS_URL . 'assets/js/lightbox.js',
			array(),
			self::VERSION,
			true
		);
		wp_localize_script(
			'gridify-plus-lightbox',
			'gridifyPlusLightbox',
			array(
				'i18n' => array(
					'label'   => __( 'Image viewer', 'gridify-plus' ),
					'close'   => __( 'Close', 'gridify-plus' ),
					'prev'    => __( 'Previous image', 'gridify-plus' ),
					'next'    => __( 'Next image', 'gridify-plus' ),
					/* translators: 1: current image number, 2: total number of images. */
					'counter' => __( '%1$d / %2$d', 'gridify-plus' ),
					/* translators: %d: image number. */
					'goTo'    => __( 'Show image %d', 'gridify-plus' ),
					'copy'    => __( 'Copy link to this image', 'gridify-plus' ),
					'copied'  => __( 'Link copied', 'gridify-plus' ),
					'play'    => __( 'Play slideshow', 'gridify-plus' ),
					'pause'   => __( 'Pause slideshow', 'gridify-plus' ),
					'share'   => __( 'Share', 'gridify-plus' ),
					'email'   => __( 'Email', 'gridify-plus' ),
					'video'   => __( 'Video', 'gridify-plus' ),
				),
			)
		);

		wp_register_style(
			'gridify-plus-slider',
			GRIDIFYPLUS_URL . 'assets/css/slider.css',
			array(),
			self::VERSION
		);
		wp_register_script(
			'gridify-plus-slider',
			GRIDIFYPLUS_URL . 'assets/js/slider.js',
			array(),
			self::VERSION,
			true
		);
		wp_localize_script(
			'gridify-plus-slider',
			'gridifyPlusSlider',
			array(
				'i18n' => array(
					'label' => __( 'Slider', 'gridify-plus' ),
					'prev'  => __( 'Previous', 'gridify-plus' ),
					'next'  => __( 'Next', 'gridify-plus' ),
					/* translators: %d: slide number. */
					'goTo'  => __( 'Go to slide %d', 'gridify-plus' ),
					'pause' => __( 'Pause', 'gridify-plus' ),
					'play'  => __( 'Play', 'gridify-plus' ),
				),
			)
		);

		wp_localize_script(
			'gridify-plus-load-more',
			'gridifyPlusAjax',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gridifyplus_grid' ),
				'action'  => 'gridifyplus_more',
				'i18n'    => array(
					'loadMore' => __( 'Load more', 'gridify-plus' ),
					'loading'  => __( 'Loading…', 'gridify-plus' ),
					'failed'   => __( 'Could not load more. Try again', 'gridify-plus' ),
				),
			)
		);
	}

	public function register_widgets( $widgets_manager ) {
		require_once GRIDIFYPLUS_PATH . 'widgets/post-grid.php';

		if ( method_exists( $widgets_manager, 'register' ) ) {
			$widgets_manager->register( new Post_Grid() );
		} else {
			$widgets_manager->register_widget_type( new Post_Grid() ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- Elementor legacy API.
		}

		require_once GRIDIFYPLUS_PATH . 'widgets/image-gallery.php';

		if ( method_exists( $widgets_manager, 'register' ) ) {
			$widgets_manager->register( new Image_Gallery() );
		} else {
			$widgets_manager->register_widget_type( new Image_Gallery() ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- Elementor legacy API.
		}

		require_once GRIDIFYPLUS_PATH . 'widgets/saved-gallery.php';

		if ( method_exists( $widgets_manager, 'register' ) ) {
			$widgets_manager->register( new Saved_Gallery() );
		} else {
			$widgets_manager->register_widget_type( new Saved_Gallery() ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- Elementor legacy API.
		}

		if ( gridifyplus_is_woocommerce_active() ) {
			require_once GRIDIFYPLUS_PATH . 'widgets/product-grid.php';

			if ( method_exists( $widgets_manager, 'register' ) ) {
				$widgets_manager->register( new Product_Grid() );
			} else {
				$widgets_manager->register_widget_type( new Product_Grid() ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- Elementor legacy API.
			}
		}
	}

	public function admin_notice_missing_woocommerce() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		// Optional, so it is only mentioned where plugins are managed.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}
		$message = sprintf(
			/* translators: 1: Plugin name 2: WooCommerce */
			wp_kses_post( __( '"%1$s" works best with "%2$s" installed and activated for product grids.', 'gridify-plus' ) ),
			'<strong>Gridify Plus</strong>',
			'<strong>WooCommerce</strong>'
		);
		echo '<div class="notice notice-info is-dismissible"><p>' . wp_kses_post( $message ) . '</p></div>';
	}

	public function admin_notice_minimum_elementor_version() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( isset( $_GET['activate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			unset( $_GET['activate'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$message = sprintf(
			/* translators: 1: Plugin name 2: Elementor 3: Minimum Elementor version */
			esc_html__( '"%1$s" requires "%2$s" version %3$s or greater.', 'gridify-plus' ),
			'Gridify Plus',
			'Elementor',
			self::MINIMUM_ELEMENTOR_VERSION
		);
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}

	public function admin_notice_minimum_php_version() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( isset( $_GET['activate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			unset( $_GET['activate'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$message = sprintf(
			/* translators: 1: Plugin name 2: PHP 3: Minimum PHP version */
			esc_html__( '"%1$s" requires "%2$s" version %3$s or greater.', 'gridify-plus' ),
			'Gridify Plus',
			'PHP',
			self::MINIMUM_PHP_VERSION
		);
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}
}
