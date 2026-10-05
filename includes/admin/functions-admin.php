<?php
/**
 * Gridify Plus admin screen: the list of saved galleries and the gallery editor.
 *
 * The screen is a React app (src/admin, built to build/admin.js). PHP hands it
 * the field definitions below, so labels, defaults and limits have one source.
 * Galleries are read and written through the WordPress REST API for the
 * gridifyplus_gallery post type; the only custom route is the live preview.
 *
 * @package GridifyPlus
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_get_standalone_presets' ) ) {
	/**
	 * The one-click styles, expressed in saved-gallery setting keys.
	 *
	 * @return array<string, array{label: string, settings: array<string, mixed>}>
	 */
	function gridifyplus_get_standalone_presets() {
		require_once GRIDIFYPLUS_PATH . 'includes/controls/functions-controls.php';

		// Elementor stores sizes as array( 'size' => 3 ) under its own control IDs.
		$renamed = array(
			'columns'         => 'gp_cols_d',
			'items_gap'       => 'gp_gap',
			'gp_row_height'   => 'gp_row_h',
			'gp_image_radius' => 'gp_radius',
		);

		$presets = array();
		foreach ( gridifyplus_get_gallery_presets() as $preset_id => $preset ) {
			$settings = array();
			foreach ( $preset['settings'] as $key => $value ) {
				if ( isset( $renamed[ $key ] ) ) {
					$settings[ $renamed[ $key ] ] = (int) $value['size'];
				} elseif ( 'gp_caption_align' !== $key ) {
					$settings[ $key ] = $value;
				}
			}
			$presets[ $preset_id ] = array(
				'label'    => $preset['label'],
				'settings' => $settings,
			);
		}

		return $presets;
	}
}

if ( ! function_exists( 'gridifyplus_get_editor_sections' ) ) {
	/**
	 * Every control of the gallery editor, grouped into sections.
	 *
	 * Field keys:
	 * - type:     select | switch | number | text | multi.
	 * - when:     Setting values that must match for the field to show.
	 *             A key ending in "!" means "is not". A list means "any of".
	 * - advanced: Hidden until the section's Advanced switch is on.
	 * - help:     One line shown under the control.
	 *
	 * Wording matches the Elementor widget so both feel the same.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function gridifyplus_get_editor_sections() {
		$lightbox = array( 'gp_click' => 'lightbox' );
		$captions = array( 'gp_caption_mode!' => 'none' );
		$filter   = array( 'gp_filter' => 'yes' );
		$batches  = array( 'gp_more!' => 'all' );

		$size_options = array();
		foreach ( get_intermediate_image_sizes() as $size ) {
			$size_options[ $size ] = ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
		}
		$size_options['full'] = __( 'Full size', 'gridify-plus' );

		return array(
			array(
				'id'     => 'layout',
				'label'  => __( 'Layout', 'gridify-plus' ),
				'fields' => array(
					array(
						'key'     => 'gp_layout',
						'label'   => __( 'Layout', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'grid'      => __( 'Grid', 'gridify-plus' ),
							'masonry'   => __( 'Masonry', 'gridify-plus' ),
							'justified' => __( 'Justified rows', 'gridify-plus' ),
							'slider'    => __( 'Slider', 'gridify-plus' ),
						),
					),
					array(
						'key'    => 'gp_cols',
						'label'  => __( 'Columns', 'gridify-plus' ),
						'type'   => 'number',
						// One control, three stored values: the editor's device switch picks which.
						'device' => array(
							'desktop' => 'gp_cols_d',
							'tablet'  => 'gp_cols_t',
							'mobile'  => 'gp_cols_m',
						),
						'min'    => 1,
						'max'    => 8,
						'when'   => array( 'gp_layout' => array( 'grid', 'masonry', 'slider' ) ),
					),
					array(
						'key'   => 'gp_row_h',
						'label' => __( 'Row height', 'gridify-plus' ),
						'type'  => 'number',
						'min'   => 80,
						'max'   => 600,
						'help'  => __( 'Rows are about this tall. Each row is adjusted slightly so it fills the full width.', 'gridify-plus' ),
						'when'  => array( 'gp_layout' => 'justified' ),
					),
					array(
						'key'   => 'gp_gap',
						'label' => __( 'Space between', 'gridify-plus' ),
						'type'  => 'number',
						'min'   => 0,
						'max'   => 60,
					),
					array(
						'key'     => 'gp_shape',
						'label'   => __( 'Image shape', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'original' => __( 'Original', 'gridify-plus' ),
							'1-1'      => __( 'Square', 'gridify-plus' ),
							'4-3'      => __( 'Standard (4:3)', 'gridify-plus' ),
							'3-2'      => __( 'Photo (3:2)', 'gridify-plus' ),
							'16-9'     => __( 'Wide (16:9)', 'gridify-plus' ),
							'3-4'      => __( 'Portrait (3:4)', 'gridify-plus' ),
						),
						'help'    => __( 'Images are cropped to fit. "Original" keeps each image as it is.', 'gridify-plus' ),
						'when'    => array( 'gp_layout' => array( 'grid', 'slider' ) ),
					),
					array(
						'key'      => 'gp_featured',
						'label'    => __( 'Make first image large', 'gridify-plus' ),
						'type'     => 'switch',
						'help'     => __( 'The first image spans the full width above the rest.', 'gridify-plus' ),
						'when'     => array( 'gp_layout' => 'grid' ),
						'advanced' => true,
					),
					array(
						'key'      => 'gp_last_row',
						'label'    => __( 'Last row', 'gridify-plus' ),
						'type'     => 'select',
						'options'  => array(
							'left'    => __( 'Keep image size', 'gridify-plus' ),
							'stretch' => __( 'Stretch to fill', 'gridify-plus' ),
						),
						'help'     => __( 'What to do when the last row has too few images to fill the width.', 'gridify-plus' ),
						'when'     => array( 'gp_layout' => 'justified' ),
						'advanced' => true,
					),
					array(
						'key'      => 'gp_order',
						'label'    => __( 'Order', 'gridify-plus' ),
						'type'     => 'select',
						'options'  => array(
							'manual' => __( 'As arranged', 'gridify-plus' ),
							'newest' => __( 'Newest first', 'gridify-plus' ),
							'oldest' => __( 'Oldest first', 'gridify-plus' ),
							'title'  => __( 'Title (A to Z)', 'gridify-plus' ),
							'random' => __( 'Random', 'gridify-plus' ),
						),
						'advanced' => true,
					),
					array(
						'key'      => 'gp_image_size',
						'label'    => __( 'Image quality', 'gridify-plus' ),
						'type'     => 'select',
						'options'  => $size_options,
						'help'     => __( 'Larger sizes look sharper but load more slowly.', 'gridify-plus' ),
						'advanced' => true,
					),
				),
			),
			array(
				'id'     => 'slider',
				'label'  => __( 'Slider', 'gridify-plus' ),
				'when'   => array( 'gp_layout' => 'slider' ),
				'fields' => array(
					array(
						'key'   => 'gp_slider_arrows',
						'label' => __( 'Arrows', 'gridify-plus' ),
						'type'  => 'switch',
					),
					array(
						'key'   => 'gp_slider_dots',
						'label' => __( 'Dots', 'gridify-plus' ),
						'type'  => 'switch',
					),
					array(
						'key'   => 'gp_slider_loop',
						'label' => __( 'Loop', 'gridify-plus' ),
						'type'  => 'switch',
						'help'  => __( 'After the last slide, go back to the first.', 'gridify-plus' ),
					),
					array(
						'key'   => 'gp_slider_autoplay',
						'label' => __( 'Play automatically', 'gridify-plus' ),
						'type'  => 'switch',
						'help'  => __( 'Visitors get a pause button. Does not play for visitors who turned off animations.', 'gridify-plus' ),
					),
					array(
						'key'   => 'gp_slider_delay',
						'label' => __( 'Seconds per slide', 'gridify-plus' ),
						'type'  => 'number',
						'min'   => 2,
						'max'   => 20,
						'when'  => array( 'gp_slider_autoplay' => 'yes' ),
					),
					array(
						'key'      => 'gp_slider_pause',
						'label'    => __( 'Pause on hover', 'gridify-plus' ),
						'type'     => 'switch',
						'when'     => array( 'gp_slider_autoplay' => 'yes' ),
						'advanced' => true,
					),
				),
			),
			array(
				'id'     => 'captions',
				'label'  => __( 'Captions', 'gridify-plus' ),
				'fields' => array(
					array(
						'key'     => 'gp_caption_mode',
						'label'   => __( 'Show captions', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'none'  => __( 'None', 'gridify-plus' ),
							'below' => __( 'Below image', 'gridify-plus' ),
							'over'  => __( 'Over image', 'gridify-plus' ),
							'hover' => __( 'Over image on hover', 'gridify-plus' ),
						),
					),
					array(
						'key'     => 'gp_caption_title',
						'label'   => __( 'Title from', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'title'   => __( 'Image title', 'gridify-plus' ),
							'caption' => __( 'Caption', 'gridify-plus' ),
							'alt'     => __( 'Alt text', 'gridify-plus' ),
							'none'    => __( 'None', 'gridify-plus' ),
						),
						'help'    => __( 'Uses the details you entered for each image in the Media Library.', 'gridify-plus' ),
						'when'    => $captions,
					),
					array(
						'key'     => 'gp_caption_text',
						'label'   => __( 'Text from', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'none'        => __( 'None', 'gridify-plus' ),
							'description' => __( 'Description', 'gridify-plus' ),
							'caption'     => __( 'Caption', 'gridify-plus' ),
						),
						'when'    => $captions,
					),
					array(
						'key'      => 'gp_caption_lines',
						'label'    => __( 'Max lines', 'gridify-plus' ),
						'type'     => 'number',
						'min'      => 1,
						'max'      => 6,
						'help'     => __( 'Longer captions are cut off with "…".', 'gridify-plus' ),
						'when'     => $captions,
						'advanced' => true,
					),
				),
			),
			array(
				'id'     => 'click',
				'label'  => __( 'Click & Lightbox', 'gridify-plus' ),
				'fields' => array(
					array(
						'key'     => 'gp_click',
						'label'   => __( 'When an image is clicked', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'lightbox' => __( 'Open lightbox', 'gridify-plus' ),
							'file'     => __( 'Open image file', 'gridify-plus' ),
							'link'     => __( 'Open custom link', 'gridify-plus' ),
							'none'     => __( 'Do nothing', 'gridify-plus' ),
						),
						'help'    => __( 'The lightbox shows images full screen, one at a time, and plays videos. For custom links or videos, fill in "Gallery link" or "Gallery video link" on each image in the Media Library.', 'gridify-plus' ),
					),
					array(
						'key'   => 'gp_lb_captions',
						'label' => __( 'Show captions', 'gridify-plus' ),
						'type'  => 'switch',
						'when'  => $lightbox,
					),
					array(
						'key'   => 'gp_lb_thumbs',
						'label' => __( 'Show thumbnails', 'gridify-plus' ),
						'type'  => 'switch',
						'help'  => __( 'A strip of small images along the bottom for jumping around.', 'gridify-plus' ),
						'when'  => $lightbox,
					),
					array(
						'key'   => 'gp_lb_counter',
						'label' => __( 'Show image counter', 'gridify-plus' ),
						'type'  => 'switch',
						'when'  => $lightbox,
					),
					array(
						'key'   => 'gp_lb_share',
						'label' => __( 'Share buttons', 'gridify-plus' ),
						'type'  => 'switch',
						'help'  => __( 'Lets visitors send an image to social networks or by email.', 'gridify-plus' ),
						'when'  => $lightbox,
					),
					array(
						'key'      => 'gp_lb_networks',
						'label'    => __( 'Share to', 'gridify-plus' ),
						'type'     => 'multi',
						'options'  => array(
							'facebook'  => 'Facebook',
							'x'         => 'X',
							'pinterest' => 'Pinterest',
							'whatsapp'  => 'WhatsApp',
							'email'     => __( 'Email', 'gridify-plus' ),
						),
						'when'     => $lightbox + array( 'gp_lb_share' => 'yes' ),
						'advanced' => true,
					),
					array(
						'key'      => 'gp_lb_slideshow',
						'label'    => __( 'Slideshow button', 'gridify-plus' ),
						'type'     => 'switch',
						'help'     => __( 'Lets visitors play the images automatically.', 'gridify-plus' ),
						'when'     => $lightbox,
						'advanced' => true,
					),
					array(
						'key'      => 'gp_lb_deeplink',
						'label'    => __( 'Link to each image', 'gridify-plus' ),
						'type'     => 'switch',
						'help'     => __( 'Each image gets its own web address and a "copy link" button, so it can be shared directly.', 'gridify-plus' ),
						'when'     => $lightbox,
						'advanced' => true,
					),
					array(
						'key'      => 'gp_lb_theme',
						'label'    => __( 'Color scheme', 'gridify-plus' ),
						'type'     => 'select',
						'options'  => array(
							'dark'  => __( 'Dark', 'gridify-plus' ),
							'light' => __( 'Light', 'gridify-plus' ),
						),
						'when'     => $lightbox,
						'advanced' => true,
					),
				),
			),
			array(
				'id'     => 'hover',
				'label'  => __( 'Hover Effect', 'gridify-plus' ),
				'when'   => array( 'gp_layout!' => 'slider' ),
				'fields' => array(
					array(
						'key'     => 'gp_hover',
						'label'   => __( 'Effect', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'none'  => __( 'None', 'gridify-plus' ),
							'zoom'  => __( 'Zoom in', 'gridify-plus' ),
							'lift'  => __( 'Lift up', 'gridify-plus' ),
							'dim'   => __( 'Darken', 'gridify-plus' ),
							'color' => __( 'Grey to color', 'gridify-plus' ),
							'blur'  => __( 'Blurred to sharp', 'gridify-plus' ),
							'shine' => __( 'Shine', 'gridify-plus' ),
							'tilt'  => __( 'Tilt', 'gridify-plus' ),
						),
						'help'    => __( 'What happens when a visitor points at an item. Touch screens show the item normally.', 'gridify-plus' ),
					),
					array(
						'key'      => 'gp_hover_fade',
						'label'    => __( 'Fade other items', 'gridify-plus' ),
						'type'     => 'switch',
						'help'     => __( 'The items not being pointed at become paler.', 'gridify-plus' ),
						'when'     => array( 'gp_hover!' => 'none' ),
						'advanced' => true,
					),
				),
			),
			array(
				'id'     => 'filter',
				'label'  => __( 'Filter Bar', 'gridify-plus' ),
				'fields' => array(
					array(
						'key'   => 'gp_filter',
						'label' => __( 'Let visitors filter', 'gridify-plus' ),
						'type'  => 'switch',
						'help'  => __( 'Adds a row of choices above the gallery, one for each "Gallery tag". Add tags to images in the Media Library.', 'gridify-plus' ),
					),
					array(
						'key'     => 'gp_filter_style',
						'label'   => __( 'Style', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'buttons'  => __( 'Buttons', 'gridify-plus' ),
							'dropdown' => __( 'Dropdown', 'gridify-plus' ),
						),
						'when'    => $filter,
					),
					array(
						'key'         => 'gp_filter_all',
						'label'       => __( '"All" label', 'gridify-plus' ),
						'type'        => 'text',
						'placeholder' => __( 'All', 'gridify-plus' ),
						'help'        => __( 'The first choice, which shows everything.', 'gridify-plus' ),
						'when'        => $filter,
					),
					array(
						'key'      => 'gp_filter_multi',
						'label'    => __( 'Allow several at once', 'gridify-plus' ),
						'type'     => 'switch',
						'help'     => __( 'Visitors can pick more than one group; items in any of them are shown.', 'gridify-plus' ),
						'when'     => $filter + array( 'gp_filter_style' => 'buttons' ),
						'advanced' => true,
					),
					array(
						'key'      => 'gp_filter_counts',
						'label'    => __( 'Show counts', 'gridify-plus' ),
						'type'     => 'switch',
						'help'     => __( 'Shows how many items are in each group.', 'gridify-plus' ),
						'when'     => $filter,
						'advanced' => true,
					),
				),
			),
			array(
				'id'     => 'more',
				'label'  => __( 'Load More', 'gridify-plus' ),
				'when'   => array( 'gp_layout!' => 'slider' ),
				'fields' => array(
					array(
						'key'     => 'gp_more',
						'label'   => __( 'Show images', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'all'    => __( 'All at once', 'gridify-plus' ),
							'button' => __( 'Load more button', 'gridify-plus' ),
							'scroll' => __( 'Load as you scroll', 'gridify-plus' ),
						),
						'help'    => __( 'For large galleries: show a first batch, then more on request. Hidden images are not downloaded until shown.', 'gridify-plus' ),
					),
					array(
						'key'   => 'gp_per_batch',
						'label' => __( 'Images per batch', 'gridify-plus' ),
						'type'  => 'number',
						'min'   => 1,
						'max'   => 100,
						'when'  => $batches,
					),
					array(
						'key'         => 'gp_more_text',
						'label'       => __( 'Button text', 'gridify-plus' ),
						'type'        => 'text',
						'placeholder' => __( 'Load more', 'gridify-plus' ),
						'help'        => __( 'With "Load as you scroll" the button stays as a fallback for keyboard users.', 'gridify-plus' ),
						'when'        => $batches,
					),
				),
			),
			array(
				'id'     => 'watermark',
				'label'  => __( 'Watermark', 'gridify-plus' ),
				'fields' => array(
					array(
						'key'         => 'gp_wm_text',
						'label'       => __( 'Watermark text', 'gridify-plus' ),
						'type'        => 'text',
						'placeholder' => __( 'For example: © Your Name', 'gridify-plus' ),
						'help'        => gridifyplus_watermark_supported()
							? __( 'Written on every image in this gallery. Leave empty for no watermark. Your original files are not changed, and can still be opened by anyone who has their direct address.', 'gridify-plus' )
							: __( 'Your server cannot add watermarks (it lacks the GD image library with FreeType). Ask your host to enable it.', 'gridify-plus' ),
					),
					array(
						'key'      => 'gp_wm_position',
						'label'    => __( 'Position', 'gridify-plus' ),
						'type'     => 'select',
						'options'  => array(
							'bottom-right' => __( 'Bottom right', 'gridify-plus' ),
							'bottom-left'  => __( 'Bottom left', 'gridify-plus' ),
							'center'       => __( 'Center', 'gridify-plus' ),
						),
						'when'     => array( 'gp_wm_text!' => '' ),
						'advanced' => true,
					),
					array(
						'key'      => 'gp_wm_opacity',
						'label'    => __( 'Strength', 'gridify-plus' ),
						'type'     => 'number',
						'min'      => 10,
						'max'      => 100,
						'help'     => __( '100 is solid white text; lower numbers are more see-through.', 'gridify-plus' ),
						'when'     => array( 'gp_wm_text!' => '' ),
						'advanced' => true,
					),
					array(
						'key'      => 'gp_wm_size',
						'label'    => __( 'Text size', 'gridify-plus' ),
						'type'     => 'number',
						'min'      => 2,
						'max'      => 12,
						'help'     => __( 'As a share of the image width, so it looks the same on small and large images.', 'gridify-plus' ),
						'when'     => array( 'gp_wm_text!' => '' ),
						'advanced' => true,
					),
				),
			),
			array(
				'id'     => 'style',
				'label'  => __( 'Style', 'gridify-plus' ),
				'fields' => array(
					array(
						'key'   => 'gp_radius',
						'label' => __( 'Rounded corners', 'gridify-plus' ),
						'type'  => 'number',
						'min'   => 0,
						'max'   => 60,
					),
					array(
						'key'   => 'gp_frame',
						'label' => __( 'Photo frame', 'gridify-plus' ),
						'type'  => 'switch',
						'help'  => __( 'Adds a white border and a slight tilt, like an instant print.', 'gridify-plus' ),
					),
				),
			),
		);
	}
}

if ( ! function_exists( 'gridifyplus_get_album_editor_sections' ) ) {
	/**
	 * Every control of the album editor. Same format as gridifyplus_get_editor_sections().
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function gridifyplus_get_album_editor_sections() {
		return array(
			array(
				'id'     => 'layout',
				'label'  => __( 'Layout', 'gridify-plus' ),
				'fields' => array(
					array(
						'key'    => 'gp_cols',
						'label'  => __( 'Columns', 'gridify-plus' ),
						'type'   => 'number',
						'device' => array(
							'desktop' => 'gp_cols_d',
							'tablet'  => 'gp_cols_t',
							'mobile'  => 'gp_cols_m',
						),
						'min'    => 1,
						'max'    => 6,
					),
					array(
						'key'   => 'gp_gap',
						'label' => __( 'Space between', 'gridify-plus' ),
						'type'  => 'number',
						'min'   => 0,
						'max'   => 60,
					),
					array(
						'key'     => 'gp_shape',
						'label'   => __( 'Cover shape', 'gridify-plus' ),
						'type'    => 'select',
						'options' => array(
							'1-1'  => __( 'Square', 'gridify-plus' ),
							'4-3'  => __( 'Standard (4:3)', 'gridify-plus' ),
							'3-2'  => __( 'Photo (3:2)', 'gridify-plus' ),
							'16-9' => __( 'Wide (16:9)', 'gridify-plus' ),
							'3-4'  => __( 'Portrait (3:4)', 'gridify-plus' ),
						),
						'help'    => __( 'Each cover is the first image of its gallery, cropped to fit.', 'gridify-plus' ),
					),
					array(
						'key'   => 'gp_radius',
						'label' => __( 'Rounded corners', 'gridify-plus' ),
						'type'  => 'number',
						'min'   => 0,
						'max'   => 60,
					),
					array(
						'key'   => 'gp_album_counts',
						'label' => __( 'Show number of images', 'gridify-plus' ),
						'type'  => 'switch',
					),
				),
			),
		);
	}
}

if ( ! function_exists( 'gridifyplus_admin_menu' ) ) {
	/**
	 * Add the Gridify Plus screen to the admin menu.
	 */
	function gridifyplus_admin_menu() {
		// The four tiles of the logo in the screen's header. WordPress recolors
		// a base64 SVG menu icon to match the menu's normal, hover and current states.
		$icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="black">'
			. '<rect x="1" y="1" width="8" height="10" rx="2"/>'
			. '<rect x="11" y="1" width="8" height="6" rx="2" opacity=".75"/>'
			. '<rect x="1" y="13" width="8" height="6" rx="2" opacity=".75"/>'
			. '<rect x="11" y="9" width="8" height="10" rx="2"/>'
			. '</svg>';

		add_menu_page(
			__( 'Gridify Plus', 'gridify-plus' ),
			__( 'Gridify Plus', 'gridify-plus' ),
			'edit_posts',
			'gridify-plus',
			'gridifyplus_render_admin_page',
			'data:image/svg+xml;base64,' . base64_encode( $icon ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The format WordPress expects for an SVG menu icon.
			26
		);
	}
}
add_action( 'admin_menu', 'gridifyplus_admin_menu' );

if ( ! function_exists( 'gridifyplus_render_admin_page' ) ) {
	/**
	 * Print the element the React app mounts on.
	 */
	function gridifyplus_render_admin_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		?>
		<div class="wrap gridifyplus-wrap">
			<?php // Notices from WordPress and other plugins are moved to just below this line. ?>
			<h1 class="screen-reader-text"><?php esc_html_e( 'Gridify Plus', 'gridify-plus' ); ?></h1>
			<hr class="wp-header-end">
			<div id="gridify-plus-admin">
				<noscript><?php esc_html_e( 'Gridify Plus needs JavaScript to manage galleries.', 'gridify-plus' ); ?></noscript>
			</div>
		</div>
		<?php
	}
}

if ( ! function_exists( 'gridifyplus_admin_assets' ) ) {
	/**
	 * Load the admin app on the Gridify Plus screen only.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	function gridifyplus_admin_assets( $hook ) {
		if ( 'toplevel_page_gridify-plus' !== $hook ) {
			return;
		}

		$asset_file = GRIDIFYPLUS_PATH . 'build/admin.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = include $asset_file;

		// The image picker.
		wp_enqueue_media();

		wp_enqueue_script(
			'gridify-plus-admin',
			GRIDIFYPLUS_URL . 'build/admin.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);
		wp_set_script_translations( 'gridify-plus-admin', 'gridify-plus', GRIDIFYPLUS_PATH . 'languages' );

		// wp-components brings the admin color scheme variable the app takes its accent from.
		wp_enqueue_style( 'gridify-plus-admin', GRIDIFYPLUS_URL . 'assets/css/admin.css', array( 'wp-components' ), GRIDIFYPLUS_VERSION );
		wp_enqueue_style( 'gridify-plus-editor', GRIDIFYPLUS_URL . 'assets/css/editor.css', array(), GRIDIFYPLUS_VERSION );

		// The preview frame loads the same files visitors get.
		\GridifyPlus\GridifyPlus::instance()->register_frontend_assets();
		$handles              = gridifyplus_get_gallery_asset_handles();
		$handles['styles'][]  = 'gridify-plus-album';
		$handles['scripts'][] = 'gridify-plus-album';
		$urls                 = array(
			'styles'  => array(),
			'scripts' => array(),
		);
		foreach ( $handles['styles'] as $handle ) {
			$urls['styles'][] = wp_styles()->registered[ $handle ]->src;
		}
		foreach ( $handles['scripts'] as $handle ) {
			$urls['scripts'][] = wp_scripts()->registered[ $handle ]->src;
		}

		wp_localize_script(
			'gridify-plus-admin',
			'gridifyPlusAdmin',
			array(
				'sections'      => gridifyplus_get_editor_sections(),
				'defaults'      => gridifyplus_sanitize_gallery_settings( array() ),
				'presets'       => gridifyplus_get_standalone_presets(),
				'presetPicker'  => gridifyplus_get_preset_picker_html(),
				'album'         => array(
					'sections' => gridifyplus_get_album_editor_sections(),
					'defaults' => gridifyplus_sanitize_album_settings( array() ),
				),
				'previewAssets' => $urls,
				'isRtl'         => is_rtl(),
				'canManage'     => current_user_can( 'manage_options' ),
				'version'       => GRIDIFYPLUS_VERSION,
				'supportUrl'    => 'https://wordpress.org/support/plugin/gridify-plus/',
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'gridifyplus_admin_assets' );

if ( ! function_exists( 'gridifyplus_register_preview_route' ) ) {
	/**
	 * REST routes that render unsaved settings for the editors' live previews.
	 */
	function gridifyplus_register_preview_route() {
		register_rest_route(
			'gridify-plus/v1',
			'/preview',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'settings' => array(
						'type'     => 'object',
						'required' => true,
					),
				),
				'callback'            => static function ( \WP_REST_Request $request ) {
					$settings = $request->get_param( 'settings' );

					return rest_ensure_response(
						array(
							'html' => gridifyplus_render_gallery( is_array( $settings ) ? $settings : array(), 'preview' ),
						)
					);
				},
			)
		);

		register_rest_route(
			'gridify-plus/v1',
			'/preview-album',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'settings' => array(
						'type'     => 'object',
						'required' => true,
					),
				),
				'callback'            => static function ( \WP_REST_Request $request ) {
					$settings = $request->get_param( 'settings' );

					return rest_ensure_response(
						array(
							'html' => gridifyplus_render_album( is_array( $settings ) ? $settings : array(), 'preview' ),
						)
					);
				},
			)
		);
	}
}
add_action( 'rest_api_init', 'gridifyplus_register_preview_route' );

if ( ! function_exists( 'gridifyplus_plugin_action_links' ) ) {
	/**
	 * Add a "Galleries" link to the plugin's row on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	function gridifyplus_plugin_action_links( $links ) {
		if ( current_user_can( 'edit_posts' ) ) {
			array_unshift(
				$links,
				sprintf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'admin.php?page=gridify-plus' ) ),
					esc_html__( 'Galleries', 'gridify-plus' )
				)
			);
		}

		return $links;
	}
}
add_filter( 'plugin_action_links_' . plugin_basename( GRIDIFYPLUS_FILE ), 'gridifyplus_plugin_action_links' );
