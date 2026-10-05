<?php
/**
 * "Gridify Plus Gallery" block: shows a saved gallery in the block editor.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_register_block' ) ) {
	/**
	 * Register the block. Its editor script is src/block, built to build/block.js.
	 */
	function gridifyplus_register_block() {
		$asset_file = GRIDIFYPLUS_PATH . 'build/block.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = include $asset_file;

		wp_register_script(
			'gridify-plus-block',
			GRIDIFYPLUS_URL . 'build/block.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);
		wp_set_script_translations( 'gridify-plus-block', 'gridify-plus', GRIDIFYPLUS_PATH . 'languages' );
		wp_localize_script(
			'gridify-plus-block',
			'gridifyPlusBlock',
			array( 'adminUrl' => admin_url( 'admin.php?page=gridify-plus' ) )
		);

		// The editor preview needs the gallery styles. Visitors get them from
		// gridifyplus_enqueue_gallery_assets(), only on pages that show a gallery.
		\GridifyPlus\GridifyPlus::instance()->register_frontend_assets();
		$handles = gridifyplus_get_gallery_asset_handles();

		register_block_type(
			'gridify-plus/gallery',
			array(
				'api_version'           => 3,
				'title'                 => __( 'Gridify Plus Gallery', 'gridify-plus' ),
				'description'           => __( 'Show a gallery you built in Gridify Plus.', 'gridify-plus' ),
				'category'              => 'media',
				'icon'                  => 'grid-view',
				'keywords'              => array( 'gallery', 'images', 'photos', 'lightbox', 'slider' ),
				'attributes'            => array(
					'galleryId' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
				'supports'              => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
				'editor_script_handles' => array( 'gridify-plus-block' ),
				'editor_style_handles'  => $handles['styles'],
				'render_callback'       => 'gridifyplus_render_block',
			)
		);
	}
}
add_action( 'init', 'gridifyplus_register_block', 20 );

if ( ! function_exists( 'gridifyplus_render_block' ) ) {
	/**
	 * Print the chosen gallery.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	function gridifyplus_render_block( $attributes ) {
		$gallery_id = isset( $attributes['galleryId'] ) ? absint( $attributes['galleryId'] ) : 0;
		$html       = $gallery_id ? gridifyplus_render_saved_gallery( $gallery_id ) : '';

		if ( '' === $html ) {
			return '';
		}

		gridifyplus_enqueue_gallery_assets();

		return sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html );
	}
}
