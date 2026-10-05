<?php
/**
 * Control helpers shared by every Gridify Plus widget, so the same kind of
 * setting always gets the same control and the same wording.
 *
 * Loaded on elementor/init only.
 *
 * @package GridifyPlus
 */

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gridifyplus_add_advanced_toggle' ) ) {
	/**
	 * Add the "Advanced" switch that reveals a section's rarely used controls.
	 *
	 * Call inside an open section, after its everyday controls. Pass the
	 * returned array as the 'condition' of each advanced control (merge it with
	 * the control's own conditions when it has any).
	 *
	 * @param \Elementor\Controls_Stack $widget     Widget being built.
	 * @param string                    $section_id Section ID the toggle belongs to.
	 * @return array<string, string> Condition that is true while the toggle is on.
	 */
	function gridifyplus_add_advanced_toggle( $widget, $section_id ) {
		$control_id = 'gp_adv_' . sanitize_key( $section_id );

		$widget->add_control(
			$control_id,
			array(
				'label'     => esc_html__( 'Advanced', 'gridify-plus' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'separator' => 'before',
			)
		);

		return array( $control_id => 'yes' );
	}
}

if ( ! function_exists( 'gridifyplus_add_section_reset' ) ) {
	/**
	 * Add the "Reset to default" button. Call it last inside an open section.
	 *
	 * The click is handled by assets/js/editor.js, which restores every control
	 * of the same section to its default as one undoable step.
	 *
	 * @param \Elementor\Controls_Stack $widget     Widget being built.
	 * @param string                    $section_id Section ID the button belongs to.
	 */
	function gridifyplus_add_section_reset( $widget, $section_id ) {
		$widget->add_control(
			'gp_reset_' . sanitize_key( $section_id ),
			array(
				'label'     => esc_html__( 'Reset this section', 'gridify-plus' ),
				'type'      => Controls_Manager::BUTTON,
				'text'      => esc_html__( 'Reset to default', 'gridify-plus' ),
				'event'     => 'gridifyplus:editor:reset',
				'separator' => 'before',
			)
		);
	}
}

if ( ! function_exists( 'gridifyplus_get_gallery_presets' ) ) {
	/**
	 * One-click Image Gallery styles. Each preset is a set of control values
	 * that assets/js/editor.js applies together.
	 *
	 * @return array<string, array{label: string, settings: array<string, mixed>}>
	 */
	function gridifyplus_get_gallery_presets() {
		$slider = static function ( $size ) {
			return array(
				'unit'  => 'px',
				'size'  => $size,
				'sizes' => array(),
			);
		};

		// Every preset sets the same keys, so switching presets never leaves a stale value behind.
		$base = array(
			'gp_layout'        => 'grid',
			'gp_shape'         => '1-1',
			'columns'          => $slider( 3 ),
			'items_gap'        => $slider( 12 ),
			'gp_row_height'    => $slider( 220 ),
			'gp_featured'      => '',
			'gp_frame'         => '',
			'gp_image_radius'  => $slider( 8 ),
			'gp_caption_mode'  => 'hover',
			'gp_caption_align' => '',
			'gp_hover'         => 'zoom',
		);

		return array(
			'grid'      => array(
				'label'    => __( 'Clean grid', 'gridify-plus' ),
				'settings' => $base,
			),
			'masonry'   => array(
				'label'    => __( 'Masonry', 'gridify-plus' ),
				'settings' => array_merge( $base, array( 'gp_layout' => 'masonry' ) ),
			),
			'justified' => array(
				'label'    => __( 'Justified', 'gridify-plus' ),
				'settings' => array_merge(
					$base,
					array(
						'gp_layout'       => 'justified',
						'items_gap'       => $slider( 6 ),
						'gp_image_radius' => $slider( 2 ),
					)
				),
			),
			'slider'    => array(
				'label'    => __( 'Slider', 'gridify-plus' ),
				'settings' => array_merge(
					$base,
					array(
						'gp_layout' => 'slider',
						'gp_shape'  => '3-2',
					)
				),
			),
			'featured'  => array(
				'label'    => __( 'Featured', 'gridify-plus' ),
				'settings' => array_merge(
					$base,
					array(
						'gp_shape'    => '4-3',
						'gp_featured' => 'yes',
					)
				),
			),
			'polaroid'  => array(
				'label'    => __( 'Framed prints', 'gridify-plus' ),
				'settings' => array_merge(
					$base,
					array(
						'items_gap'        => $slider( 24 ),
						'gp_frame'         => 'yes',
						'gp_image_radius'  => $slider( 2 ),
						'gp_caption_mode'  => 'below',
						'gp_caption_align' => 'center',
						// The frame already straightens on hover.
						'gp_hover'         => 'none',
					)
				),
			),
		);
	}
}

if ( ! function_exists( 'gridifyplus_get_preset_picker_html' ) ) {
	/**
	 * Markup for the preset tiles shown in the editor panel.
	 *
	 * @return string
	 */
	function gridifyplus_get_preset_picker_html() {
		// Small pictures of each layout, drawn as rectangles on a 30x24 canvas: x, y, width, height.
		$icons = array(
			'grid'      => array( array( 1, 1, 8, 10 ), array( 11, 1, 8, 10 ), array( 21, 1, 8, 10 ), array( 1, 13, 8, 10 ), array( 11, 13, 8, 10 ), array( 21, 13, 8, 10 ) ),
			'masonry'   => array( array( 1, 1, 8, 13 ), array( 11, 1, 8, 7 ), array( 21, 1, 8, 11 ), array( 1, 16, 8, 7 ), array( 11, 10, 8, 13 ), array( 21, 14, 8, 9 ) ),
			'justified' => array( array( 1, 1, 12, 10 ), array( 15, 1, 6, 10 ), array( 23, 1, 6, 10 ), array( 1, 13, 6, 10 ), array( 9, 13, 9, 10 ), array( 20, 13, 9, 10 ) ),
			'slider'    => array( array( 5, 4, 20, 14 ), array( 0, 6, 3, 10 ), array( 27, 6, 3, 10 ), array( 11, 21, 2, 2 ), array( 14, 21, 2, 2 ), array( 17, 21, 2, 2 ) ),
			'featured'  => array( array( 1, 1, 28, 12 ), array( 1, 15, 8, 8 ), array( 11, 15, 8, 8 ), array( 21, 15, 8, 8 ) ),
			'polaroid'  => array( array( 2, 2, 11, 9 ), array( 17, 2, 11, 9 ), array( 2, 15, 11, 7 ), array( 17, 15, 11, 7 ) ),
		);

		$html = '<div class="gridifyplus-presets">';
		foreach ( gridifyplus_get_gallery_presets() as $preset_id => $preset ) {
			$rects = '';
			foreach ( isset( $icons[ $preset_id ] ) ? $icons[ $preset_id ] : array() as $rect ) {
				$rects .= sprintf( '<rect x="%d" y="%d" width="%d" height="%d" rx="1"/>', $rect[0], $rect[1], $rect[2], $rect[3] );
			}

			$html .= sprintf(
				'<button type="button" class="gridifyplus-preset" data-preset="%1$s"><svg viewBox="0 0 30 24" aria-hidden="true" focusable="false">%2$s</svg><span>%3$s</span></button>',
				esc_attr( $preset_id ),
				$rects,
				esc_html( $preset['label'] )
			);
		}
		$html .= '</div>';

		return $html;
	}
}

if ( ! function_exists( 'gridifyplus_register_slider_controls' ) ) {
	/**
	 * Add the Slider section. It is shown only while the widget's Layout is Slider.
	 *
	 * @param \Elementor\Controls_Stack $widget Widget being built.
	 */
	function gridifyplus_register_slider_controls( $widget ) {
		$widget->start_controls_section(
			'gp_section_slider',
			array(
				'label'     => esc_html__( 'Slider', 'gridify-plus' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'gp_layout' => 'slider' ),
			)
		);

		$widget->add_control(
			'gp_slider_arrows',
			array(
				'label'        => esc_html__( 'Arrows', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$widget->add_control(
			'gp_slider_dots',
			array(
				'label'        => esc_html__( 'Dots', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$widget->add_control(
			'gp_slider_loop',
			array(
				'label'        => esc_html__( 'Loop', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => esc_html__( 'After the last slide, go back to the first.', 'gridify-plus' ),
			)
		);

		$widget->add_control(
			'gp_slider_autoplay',
			array(
				'label'        => esc_html__( 'Play automatically', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Visitors get a pause button. Does not play for visitors who turned off animations.', 'gridify-plus' ),
			)
		);

		$widget->add_control(
			'gp_slider_delay',
			array(
				'label'     => esc_html__( 'Seconds per slide', 'gridify-plus' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 20,
				'default'   => 4,
				'condition' => array( 'gp_slider_autoplay' => 'yes' ),
			)
		);

		$advanced = gridifyplus_add_advanced_toggle( $widget, 'gp_section_slider' );

		$widget->add_control(
			'gp_slider_pause',
			array(
				'label'        => esc_html__( 'Pause on hover', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array_merge( array( 'gp_slider_autoplay' => 'yes' ), $advanced ),
			)
		);

		gridifyplus_add_section_reset( $widget, 'gp_section_slider' );

		$widget->end_controls_section();
	}
}

if ( ! function_exists( 'gridifyplus_register_hover_controls' ) ) {
	/**
	 * Add the Hover Effect section. Hidden while the widget's Layout is Slider.
	 *
	 * @param \Elementor\Controls_Stack $widget  Widget being built.
	 * @param string                    $default Effect a new widget starts with.
	 */
	function gridifyplus_register_hover_controls( $widget, $default = 'none' ) {
		$widget->start_controls_section(
			'gp_section_hover',
			array(
				'label'     => esc_html__( 'Hover Effect', 'gridify-plus' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'gp_layout!' => 'slider' ),
			)
		);

		$widget->add_control(
			'gp_hover',
			array(
				'label'       => esc_html__( 'Effect', 'gridify-plus' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => $default,
				'options'     => array(
					'none'  => esc_html__( 'None', 'gridify-plus' ),
					'zoom'  => esc_html__( 'Zoom in', 'gridify-plus' ),
					'lift'  => esc_html__( 'Lift up', 'gridify-plus' ),
					'dim'   => esc_html__( 'Darken', 'gridify-plus' ),
					'color' => esc_html__( 'Grey to color', 'gridify-plus' ),
					'blur'  => esc_html__( 'Blurred to sharp', 'gridify-plus' ),
					'shine' => esc_html__( 'Shine', 'gridify-plus' ),
					'tilt'  => esc_html__( 'Tilt', 'gridify-plus' ),
				),
				'description' => esc_html__( 'What happens when a visitor points at an item. Touch screens show the item normally.', 'gridify-plus' ),
			)
		);

		$advanced = gridifyplus_add_advanced_toggle( $widget, 'gp_section_hover' );

		$widget->add_control(
			'gp_hover_fade',
			array(
				'label'        => esc_html__( 'Fade other items', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => esc_html__( 'The items not being pointed at become paler.', 'gridify-plus' ),
				'condition'    => array_merge( array( 'gp_hover!' => 'none' ), $advanced ),
			)
		);

		gridifyplus_add_section_reset( $widget, 'gp_section_hover' );

		$widget->end_controls_section();
	}
}

if ( ! function_exists( 'gridifyplus_register_filter_controls' ) ) {
	/**
	 * Add the Filter Bar section (Content tab) and its Style section.
	 *
	 * @param \Elementor\Controls_Stack $widget     Widget being built.
	 * @param string                    $group_help One line saying what items are grouped by.
	 */
	function gridifyplus_register_filter_controls( $widget, $group_help ) {
		$widget->start_controls_section(
			'gp_section_filter',
			array(
				'label' => esc_html__( 'Filter Bar', 'gridify-plus' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$widget->add_control(
			'gp_filter',
			array(
				'label'        => esc_html__( 'Let visitors filter', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => $group_help,
			)
		);

		$filter_on = array( 'gp_filter' => 'yes' );

		$widget->add_control(
			'gp_filter_style',
			array(
				'label'     => esc_html__( 'Style', 'gridify-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'buttons',
				'options'   => array(
					'buttons'  => esc_html__( 'Buttons', 'gridify-plus' ),
					'dropdown' => esc_html__( 'Dropdown', 'gridify-plus' ),
				),
				'condition' => $filter_on,
			)
		);

		$widget->add_control(
			'gp_filter_all',
			array(
				'label'       => esc_html__( '"All" label', 'gridify-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'All', 'gridify-plus' ),
				'description' => esc_html__( 'The first choice, which shows everything.', 'gridify-plus' ),
				'condition'   => $filter_on,
			)
		);

		$widget->add_responsive_control(
			'gp_filter_align',
			array(
				'label'     => esc_html__( 'Alignment', 'gridify-plus' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'flex-start' => array(
						'title' => esc_html__( 'Start', 'gridify-plus' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => esc_html__( 'Center', 'gridify-plus' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => esc_html__( 'End', 'gridify-plus' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .gridify-plus-filter' => 'justify-content: {{VALUE}};',
				),
				'condition' => $filter_on,
			)
		);

		$advanced = gridifyplus_add_advanced_toggle( $widget, 'gp_section_filter' );

		$widget->add_control(
			'gp_filter_multi',
			array(
				'label'        => esc_html__( 'Allow several at once', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Visitors can pick more than one group; items in any of them are shown.', 'gridify-plus' ),
				'condition'    => array_merge(
					$filter_on,
					array( 'gp_filter_style' => 'buttons' ),
					$advanced
				),
			)
		);

		$widget->add_control(
			'gp_filter_counts',
			array(
				'label'        => esc_html__( 'Show counts', 'gridify-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Shows how many items are in each group.', 'gridify-plus' ),
				'condition'    => array_merge( $filter_on, $advanced ),
			)
		);

		gridifyplus_add_section_reset( $widget, 'gp_section_filter' );

		$widget->end_controls_section();

		$widget->start_controls_section(
			'gp_section_style_filter',
			array(
				'label'     => esc_html__( 'Filter Bar', 'gridify-plus' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $filter_on,
			)
		);

		$widget->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'gp_filter_typography',
				'selector' => '{{WRAPPER}} .gridify-plus-filter',
			)
		);

		$colors = array(
			'gp_filter_color'        => array( esc_html__( 'Text color', 'gridify-plus' ), '--gp-filter-color' ),
			'gp_filter_active_color' => array( esc_html__( 'Selected text color', 'gridify-plus' ), '--gp-filter-active-color' ),
			'gp_filter_active_bg'    => array( esc_html__( 'Selected background', 'gridify-plus' ), '--gp-filter-active-bg' ),
		);
		foreach ( $colors as $control_id => $color ) {
			$widget->add_control(
				$control_id,
				array(
					'label'     => $color[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array(
						'{{WRAPPER}} .gridify-plus-filter' => $color[1] . ': {{VALUE}};',
					),
				)
			);
		}

		$widget->add_control(
			'gp_filter_gap',
			array(
				'label'     => esc_html__( 'Space between', 'gridify-plus' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'default'   => array( 'size' => 8 ),
				'selectors' => array(
					'{{WRAPPER}} .gridify-plus-filter' => '--gp-filter-gap: {{SIZE}}px;',
				),
			)
		);

		$widget->add_control(
			'gp_filter_radius',
			array(
				'label'     => esc_html__( 'Rounded corners', 'gridify-plus' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .gridify-plus-filter' => '--gp-filter-radius: {{SIZE}}px;',
				),
			)
		);

		gridifyplus_add_section_reset( $widget, 'gp_section_style_filter' );

		$widget->end_controls_section();
	}
}
