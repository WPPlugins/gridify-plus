<?php

namespace GridifyPlus\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

defined('ABSPATH') || exit;

class Image_Gallery extends Widget_Base {

    public function get_name() {
        return 'gridify-plus-image-gallery';
    }

    public function get_title() {
        return esc_html__('Image Gallery', 'gridify-plus');
    }

    public function get_icon() {
        return 'eicon-gallery-grid';
    }

    public function get_categories() {
        return ['gridify-plus'];
    }

    public function get_keywords() {
        return ['gallery', 'image', 'photo', 'grid', 'portfolio', 'gridify'];
    }

    public function get_style_depends() {
        return ['gridify-plus-base', 'gridify-plus-slider', 'gridify-plus-gallery', 'gridify-plus-hover', 'gridify-plus-filter', 'gridify-plus-lightbox'];
    }

    public function get_script_depends() {
        return ['gridify-plus-slider', 'gridify-plus-lightbox', 'gridify-plus-filter', 'gridify-plus-gallery-more'];
    }

    protected function register_controls() {
        $this->register_images_controls();
        $this->register_layout_controls();
        gridifyplus_register_slider_controls($this);
        $this->register_caption_controls();
        $this->register_click_controls();
        gridifyplus_register_hover_controls($this, 'zoom');
        $this->register_more_controls();
        gridifyplus_register_filter_controls($this, esc_html__('Adds a row of choices above the gallery, one for each "Gallery tag". Add tags to images in the Media Library.', 'gridify-plus'));
        $this->register_image_style_controls();
        $this->register_caption_style_controls();
    }

    protected function register_images_controls() {
        $this->start_controls_section(
            'gp_section_images',
            [
                'label' => esc_html__('Images', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'gp_images',
            [
                'label'      => esc_html__('Images', 'gridify-plus'),
                'type'       => Controls_Manager::GALLERY,
                'default'    => [],
                'show_label' => false,
            ]
        );

        $this->add_control(
            'gp_order',
            [
                'label'   => esc_html__('Order', 'gridify-plus'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'manual',
                'options' => [
                    'manual' => esc_html__('As arranged', 'gridify-plus'),
                    'newest' => esc_html__('Newest first', 'gridify-plus'),
                    'oldest' => esc_html__('Oldest first', 'gridify-plus'),
                    'title'  => esc_html__('Title (A to Z)', 'gridify-plus'),
                    'random' => esc_html__('Random', 'gridify-plus'),
                ],
            ]
        );

        $advanced = gridifyplus_add_advanced_toggle($this, 'gp_section_images');

        $this->add_control(
            'gp_image_size',
            [
                'label'       => esc_html__('Image quality', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'default'     => 'large',
                'options'     => $this->get_image_size_options(),
                'description' => esc_html__('Larger sizes look sharper but load more slowly.', 'gridify-plus'),
                'condition'   => $advanced,
            ]
        );

        gridifyplus_add_section_reset($this, 'gp_section_images');

        $this->end_controls_section();
    }

    protected function register_layout_controls() {
        $this->start_controls_section(
            'gp_section_layout',
            [
                'label' => esc_html__('Layout', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'gp_presets',
            [
                'label'       => esc_html__('Quick style', 'gridify-plus'),
                'type'        => Controls_Manager::RAW_HTML,
                'raw'         => gridifyplus_get_preset_picker_html(),
                'description' => esc_html__('One click sets layout, spacing and captions together. Fine-tune below.', 'gridify-plus'),
            ]
        );

        $this->add_control(
            'gp_layout',
            [
                'label'   => esc_html__('Layout', 'gridify-plus'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'grid',
                'options' => [
                    'grid'      => esc_html__('Grid', 'gridify-plus'),
                    'masonry'   => esc_html__('Masonry', 'gridify-plus'),
                    'justified' => esc_html__('Justified rows', 'gridify-plus'),
                    'slider'    => esc_html__('Slider', 'gridify-plus'),
                ],
            ]
        );

        $this->add_responsive_control(
            'columns',
            [
                'label'          => esc_html__('Columns', 'gridify-plus'),
                'type'           => Controls_Manager::SLIDER,
                'range'          => [
                    'px' => [
                        'min'  => 1,
                        'max'  => 8,
                        'step' => 1,
                    ],
                ],
                'default'        => ['size' => 3],
                'tablet_default' => ['size' => 2],
                'mobile_default' => ['size' => 2],
                'selectors'      => [
                    '{{WRAPPER}} .gridify-plus-gallery' => '--gp-columns: {{SIZE}};',
                ],
                'condition'      => ['gp_layout' => ['grid', 'masonry', 'slider']],
            ]
        );

        $this->add_responsive_control(
            'gp_row_height',
            [
                'label'          => esc_html__('Row height', 'gridify-plus'),
                'type'           => Controls_Manager::SLIDER,
                'range'          => [
                    'px' => [
                        'min' => 80,
                        'max' => 600,
                    ],
                ],
                'default'        => ['size' => 220],
                'tablet_default' => ['size' => 180],
                'mobile_default' => ['size' => 140],
                'description'    => esc_html__('Rows are about this tall. Each row is adjusted slightly so it fills the full width.', 'gridify-plus'),
                'selectors'      => [
                    '{{WRAPPER}} .gridify-plus-gallery' => '--gp-row-h: {{SIZE}}px;',
                ],
                'condition'      => ['gp_layout' => 'justified'],
            ]
        );

        $this->add_responsive_control(
            'items_gap',
            [
                'label'     => esc_html__('Space between', 'gridify-plus'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default'   => ['size' => 12],
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-gallery' => '--gp-gap: {{SIZE}}px;',
                ],
            ]
        );

        $this->add_control(
            'gp_shape',
            [
                'label'       => esc_html__('Image shape', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'default'     => '1-1',
                'options'     => [
                    'original' => esc_html__('Original', 'gridify-plus'),
                    '1-1'      => esc_html__('Square', 'gridify-plus'),
                    '4-3'      => esc_html__('Standard (4:3)', 'gridify-plus'),
                    '3-2'      => esc_html__('Photo (3:2)', 'gridify-plus'),
                    '16-9'     => esc_html__('Wide (16:9)', 'gridify-plus'),
                    '3-4'      => esc_html__('Portrait (3:4)', 'gridify-plus'),
                ],
                'description' => esc_html__('Images are cropped to fit. "Original" keeps each image as it is.', 'gridify-plus'),
                'condition'   => ['gp_layout' => ['grid', 'slider']],
            ]
        );

        $advanced = gridifyplus_add_advanced_toggle($this, 'gp_section_layout');

        $this->add_control(
            'gp_featured',
            [
                'label'       => esc_html__('Make first image large', 'gridify-plus'),
                'type'        => Controls_Manager::SWITCHER,
                'default'     => '',
                'description' => esc_html__('The first image spans the full width above the rest.', 'gridify-plus'),
                'condition'   => array_merge(['gp_layout' => 'grid'], $advanced),
            ]
        );

        $this->add_control(
            'gp_last_row',
            [
                'label'       => esc_html__('Last row', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'default'     => 'left',
                'options'     => [
                    'left'    => esc_html__('Keep image size', 'gridify-plus'),
                    'stretch' => esc_html__('Stretch to fill', 'gridify-plus'),
                ],
                'description' => esc_html__('What to do when the last row has too few images to fill the width.', 'gridify-plus'),
                'condition'   => array_merge(['gp_layout' => 'justified'], $advanced),
            ]
        );

        gridifyplus_add_section_reset($this, 'gp_section_layout');

        $this->end_controls_section();
    }

    protected function register_caption_controls() {
        $this->start_controls_section(
            'gp_section_captions',
            [
                'label' => esc_html__('Captions', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'gp_caption_mode',
            [
                'label'   => esc_html__('Show captions', 'gridify-plus'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'hover',
                'options' => [
                    'none'  => esc_html__('None', 'gridify-plus'),
                    'below' => esc_html__('Below image', 'gridify-plus'),
                    'over'  => esc_html__('Over image', 'gridify-plus'),
                    'hover' => esc_html__('Over image on hover', 'gridify-plus'),
                ],
            ]
        );

        $captions_on = ['gp_caption_mode!' => 'none'];

        $this->add_control(
            'gp_caption_title',
            [
                'label'       => esc_html__('Title from', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'default'     => 'caption',
                'options'     => [
                    'title'   => esc_html__('Image title', 'gridify-plus'),
                    'caption' => esc_html__('Caption', 'gridify-plus'),
                    'alt'     => esc_html__('Alt text', 'gridify-plus'),
                    'none'    => esc_html__('None', 'gridify-plus'),
                ],
                'description' => esc_html__('Uses the details you entered for each image in the Media Library.', 'gridify-plus'),
                'condition'   => $captions_on,
            ]
        );

        $this->add_control(
            'gp_caption_text',
            [
                'label'     => esc_html__('Text from', 'gridify-plus'),
                'type'      => Controls_Manager::SELECT,
                'default'   => 'none',
                'options'   => [
                    'none'        => esc_html__('None', 'gridify-plus'),
                    'description' => esc_html__('Description', 'gridify-plus'),
                    'caption'     => esc_html__('Caption', 'gridify-plus'),
                ],
                'condition' => $captions_on,
            ]
        );

        $advanced = gridifyplus_add_advanced_toggle($this, 'gp_section_captions');

        $this->add_control(
            'gp_caption_lines',
            [
                'label'       => esc_html__('Max lines', 'gridify-plus'),
                'type'        => Controls_Manager::NUMBER,
                'min'         => 1,
                'max'         => 6,
                'default'     => 2,
                'description' => esc_html__('Longer captions are cut off with "…".', 'gridify-plus'),
                'condition'   => array_merge($captions_on, $advanced),
            ]
        );

        gridifyplus_add_section_reset($this, 'gp_section_captions');

        $this->end_controls_section();
    }

    protected function register_click_controls() {
        $this->start_controls_section(
            'gp_section_click',
            [
                'label' => esc_html__('Click & Lightbox', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'gp_click',
            [
                'label'       => esc_html__('When an image is clicked', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'default'     => 'lightbox',
                'options'     => [
                    'lightbox' => esc_html__('Open lightbox', 'gridify-plus'),
                    'file'     => esc_html__('Open image file', 'gridify-plus'),
                    'link'     => esc_html__('Open custom link', 'gridify-plus'),
                    'none'     => esc_html__('Do nothing', 'gridify-plus'),
                ],
                'description' => esc_html__('The lightbox shows images full screen, one at a time, and plays videos. For custom links or videos, fill in "Gallery link" or "Gallery video link" on each image in the Media Library.', 'gridify-plus'),
            ]
        );

        $lightbox_on = ['gp_click' => 'lightbox'];

        $this->add_control(
            'gp_lb_captions',
            [
                'label'        => esc_html__('Show captions', 'gridify-plus'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
                'condition'    => $lightbox_on,
            ]
        );

        $this->add_control(
            'gp_lb_thumbs',
            [
                'label'        => esc_html__('Show thumbnails', 'gridify-plus'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => '',
                'return_value' => 'yes',
                'description'  => esc_html__('A strip of small images along the bottom for jumping around.', 'gridify-plus'),
                'condition'    => $lightbox_on,
            ]
        );

        $this->add_control(
            'gp_lb_counter',
            [
                'label'        => esc_html__('Show image counter', 'gridify-plus'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
                'condition'    => $lightbox_on,
            ]
        );

        $this->add_control(
            'gp_lb_share',
            [
                'label'        => esc_html__('Share buttons', 'gridify-plus'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => '',
                'return_value' => 'yes',
                'description'  => esc_html__('Lets visitors send an image to social networks or by email.', 'gridify-plus'),
                'condition'    => $lightbox_on,
            ]
        );

        $advanced = gridifyplus_add_advanced_toggle($this, 'gp_section_click');

        $this->add_control(
            'gp_lb_networks',
            [
                'label'       => esc_html__('Share to', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT2,
                'multiple'    => true,
                'label_block' => true,
                'default'     => ['facebook', 'x', 'pinterest', 'whatsapp', 'email'],
                'options'     => [
                    'facebook'  => 'Facebook',
                    'x'         => 'X',
                    'pinterest' => 'Pinterest',
                    'whatsapp'  => 'WhatsApp',
                    'email'     => esc_html__('Email', 'gridify-plus'),
                ],
                'condition'   => array_merge($lightbox_on, ['gp_lb_share' => 'yes'], $advanced),
            ]
        );

        $this->add_control(
            'gp_lb_slideshow',
            [
                'label'        => esc_html__('Slideshow button', 'gridify-plus'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => '',
                'return_value' => 'yes',
                'description'  => esc_html__('Lets visitors play the images automatically.', 'gridify-plus'),
                'condition'    => array_merge($lightbox_on, $advanced),
            ]
        );

        $this->add_control(
            'gp_lb_deeplink',
            [
                'label'        => esc_html__('Link to each image', 'gridify-plus'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
                'description'  => esc_html__('Each image gets its own web address and a "copy link" button, so it can be shared directly.', 'gridify-plus'),
                'condition'    => array_merge($lightbox_on, $advanced),
            ]
        );

        $this->add_control(
            'gp_lb_theme',
            [
                'label'     => esc_html__('Color scheme', 'gridify-plus'),
                'type'      => Controls_Manager::SELECT,
                'default'   => 'dark',
                'options'   => [
                    'dark'  => esc_html__('Dark', 'gridify-plus'),
                    'light' => esc_html__('Light', 'gridify-plus'),
                ],
                'condition' => array_merge($lightbox_on, $advanced),
            ]
        );

        gridifyplus_add_section_reset($this, 'gp_section_click');

        $this->end_controls_section();
    }

    protected function register_more_controls() {
        $this->start_controls_section(
            'gp_section_more',
            [
                'label'     => esc_html__('Load More', 'gridify-plus'),
                'tab'       => Controls_Manager::TAB_CONTENT,
                'condition' => ['gp_layout!' => 'slider'],
            ]
        );

        $this->add_control(
            'gp_more',
            [
                'label'       => esc_html__('Show images', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'default'     => 'all',
                'options'     => [
                    'all'    => esc_html__('All at once', 'gridify-plus'),
                    'button' => esc_html__('Load more button', 'gridify-plus'),
                    'scroll' => esc_html__('Load as you scroll', 'gridify-plus'),
                ],
                'description' => esc_html__('For large galleries: show a first batch, then more on request. Hidden images are not downloaded until shown.', 'gridify-plus'),
            ]
        );

        $batches_on = ['gp_more!' => 'all'];

        $this->add_control(
            'gp_per_batch',
            [
                'label'     => esc_html__('Images per batch', 'gridify-plus'),
                'type'      => Controls_Manager::NUMBER,
                'min'       => 1,
                'max'       => 100,
                'default'   => 12,
                'condition' => $batches_on,
            ]
        );

        $this->add_control(
            'gp_more_text',
            [
                'label'       => esc_html__('Button text', 'gridify-plus'),
                'type'        => Controls_Manager::TEXT,
                'default'     => esc_html__('Load more', 'gridify-plus'),
                'description' => esc_html__('With "Load as you scroll" the button stays as a fallback for keyboard users.', 'gridify-plus'),
                'condition'   => $batches_on,
            ]
        );

        gridifyplus_add_section_reset($this, 'gp_section_more');

        $this->end_controls_section();
    }

    protected function register_image_style_controls() {
        $this->start_controls_section(
            'gp_section_style_images',
            [
                'label' => esc_html__('Images', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'gp_image_radius',
            [
                'label'     => esc_html__('Rounded corners', 'gridify-plus'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default'   => ['size' => 8],
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-gallery' => '--gp-radius: {{SIZE}}px;',
                ],
            ]
        );

        $this->add_control(
            'gp_frame',
            [
                'label'       => esc_html__('Photo frame', 'gridify-plus'),
                'type'        => Controls_Manager::SWITCHER,
                'default'     => '',
                'description' => esc_html__('Adds a white border and a slight tilt, like an instant print.', 'gridify-plus'),
            ]
        );

        $this->add_control(
            'gp_image_bg',
            [
                'label'       => esc_html__('Background', 'gridify-plus'),
                'type'        => Controls_Manager::COLOR,
                'description' => esc_html__('Shown while an image loads and behind transparent images.', 'gridify-plus'),
                'selectors'   => [
                    '{{WRAPPER}} .gridify-plus-gallery__media' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'gp_image_border',
                'selector' => '{{WRAPPER}} .gridify-plus-gallery__media',
            ]
        );

        $this->start_controls_tabs('gp_image_shadow_tabs');

        $this->start_controls_tab(
            'gp_image_shadow_tab_normal',
            ['label' => esc_html__('Normal', 'gridify-plus')]
        );
        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'gp_image_shadow',
                'selector' => '{{WRAPPER}} .gridify-plus-gallery__media',
            ]
        );
        $this->end_controls_tab();

        $this->start_controls_tab(
            'gp_image_shadow_tab_hover',
            ['label' => esc_html__('Hover', 'gridify-plus')]
        );
        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'gp_image_shadow_hover',
                'selector' => '{{WRAPPER}} .gridify-plus-gallery__item:hover .gridify-plus-gallery__media',
            ]
        );
        $this->end_controls_tab();

        $this->end_controls_tabs();

        gridifyplus_add_section_reset($this, 'gp_section_style_images');

        $this->end_controls_section();
    }

    protected function register_caption_style_controls() {
        $this->start_controls_section(
            'gp_section_style_captions',
            [
                'label'     => esc_html__('Captions', 'gridify-plus'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['gp_caption_mode!' => 'none'],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'gp_caption_typography',
                'selector' => '{{WRAPPER}} .gridify-plus-gallery__caption',
            ]
        );

        $this->add_control(
            'gp_caption_color',
            [
                'label'     => esc_html__('Text color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-gallery' => '--gp-caption-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'gp_caption_bg',
            [
                'label'     => esc_html__('Overlay color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-gallery' => '--gp-caption-bg: {{VALUE}};',
                ],
                'condition' => ['gp_caption_mode' => ['over', 'hover']],
            ]
        );

        $this->add_responsive_control(
            'gp_caption_align',
            [
                'label'     => esc_html__('Alignment', 'gridify-plus'),
                'type'      => Controls_Manager::CHOOSE,
                'options'   => [
                    'start'  => [
                        'title' => esc_html__('Start', 'gridify-plus'),
                        'icon'  => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => esc_html__('Center', 'gridify-plus'),
                        'icon'  => 'eicon-text-align-center',
                    ],
                    'end'    => [
                        'title' => esc_html__('End', 'gridify-plus'),
                        'icon'  => 'eicon-text-align-right',
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-gallery__caption' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'gp_caption_padding',
            [
                'label'     => esc_html__('Padding', 'gridify-plus'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default'   => ['size' => 12],
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-gallery' => '--gp-caption-pad: {{SIZE}}px;',
                ],
            ]
        );

        gridifyplus_add_section_reset($this, 'gp_section_style_captions');

        $this->end_controls_section();
    }

    /**
     * Registered image sizes as readable select options.
     *
     * @return array<string, string>
     */
    protected function get_image_size_options() {
        $options = [];
        foreach (get_intermediate_image_sizes() as $size) {
            $options[$size] = ucwords(str_replace(['_', '-'], ' ', $size));
        }
        $options['full'] = esc_html__('Full size', 'gridify-plus');

        return $options;
    }

    protected function render() {
        $raw             = $this->get_settings_for_display();
        $raw['gp_sizes'] = gridifyplus_get_gallery_sizes_attr($raw);
        $settings        = gridifyplus_sanitize_by_schema($raw, gridifyplus_get_schema('image-gallery'));
        $image_ids       = gridifyplus_get_gallery_image_ids($settings);

        $this->add_render_attribute(
            'gallery',
            [
                'class' => gridifyplus_get_gallery_classes($settings),
                'style' => '--gp-caption-lines: ' . (int) $settings['gp_caption_lines'] . ';',
            ]
        );

        if (!$image_ids) {
            $this->render_empty_state();
            return;
        }

        $this->add_render_attribute('gallery', 'class', gridifyplus_get_hover_classes($raw));
        $this->add_render_attribute('gallery', 'data-gp-gallery', $this->get_id());
        $this->add_render_attribute('gallery', 'data-gp-filterable', '');
        if ('lightbox' === $settings['gp_click']) {
            $this->add_render_attribute('gallery', 'data-gp-lightbox-options', gridifyplus_get_lightbox_options($settings));
        }

        if ('slider' === $settings['gp_layout']) {
            $slider = gridifyplus_get_slider_attrs($raw);
            $this->add_render_attribute(
                'gallery',
                [
                    'class'          => $slider['classes'],
                    'data-gp-slider' => $slider['data'],
                ]
            );
        }

        if ('yes' === $settings['gp_filter']) {
            // One query for every image's tags instead of one per image.
            update_object_term_cache($image_ids, 'attachment');
            gridifyplus_render_filter_bar($raw, gridifyplus_collect_filter_terms($image_ids, 'gridifyplus_tag'), count($image_ids));
        }
        ?>
        <div <?php $this->print_render_attribute_string('gallery'); ?>>
            <?php
            foreach ($image_ids as $index => $image_id) {
                gridifyplus_render_gallery_item($image_id, $settings, $index);
            }
            ?>
        </div>
        <?php
        gridifyplus_render_gallery_more($settings, count($image_ids));
    }

    /**
     * Placeholder tiles for the editor. Visitors see nothing until images are chosen.
     */
    protected function render_empty_state() {
        $elementor = \Elementor\Plugin::$instance;
        if (!$elementor->editor->is_edit_mode() && !$elementor->preview->is_preview_mode()) {
            return;
        }
        ?>
        <div <?php $this->print_render_attribute_string('gallery'); ?>>
            <?php for ($i = 0; $i < 6; $i++) : ?>
            <div class="gridify-plus-gallery__placeholder"></div>
            <?php endfor; ?>
        </div>
        <p class="gridify-plus-gallery-empty-note"><?php esc_html_e('Choose images in the panel to build your gallery.', 'gridify-plus'); ?></p>
        <?php
    }
}
