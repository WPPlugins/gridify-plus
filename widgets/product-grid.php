<?php

namespace GridifyPlus\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;


class Product_Grid extends Widget_Base {

    public function get_name() {
        return 'product-grid';
    }

    public function get_title() {
        return __('Product Grid', 'gridify-plus');
    }

    public function get_icon() {
        return 'eicon-posts-grid';
    }

    public function get_categories() {
        return ['gridify-plus'];
    }

    public function get_keywords() {
        return ['product', 'grid', 'woocommerce', 'shop', 'ecommerce', 'store', 'category', 'sale', 'featured', 'onsale', 'best selling', 'top rated', 'recent products', 'product grid', 'product category'];
    }


    public function get_style_depends() {
        return ['gridify-plus-base', 'gridify-plus-slider', 'gridify-plus-hover', 'gridify-plus-filter', 'gridify-plus-product-grid'];
    }

    public function get_script_depends() {
        // Never call get_settings_for_display() here — Elementor resolves dependencies
        // before the widget is initialized and it fatals the editor (HTTP 500).
        return array( 'gridify-plus-load-more', 'gridify-plus-slider', 'gridify-plus-filter' );
    }


    protected function register_controls() {
        /**
         * !Content Section
         */
        $this->start_controls_section(
            'content_section_layout',
            [
                'label' => __('Layout', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );
        $this->add_control(
            'gp_layout',
            [
                'label'       => esc_html__('Layout', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'default'     => 'grid',
                'options'     => [
                    'grid'    => esc_html__('Grid', 'gridify-plus'),
                    'masonry' => esc_html__('Masonry', 'gridify-plus'),
                    'slider'  => esc_html__('Slider', 'gridify-plus'),
                ],
                'description' => esc_html__('Grid keeps rows level. Masonry packs cards of different heights tightly, like a pinboard. Slider shows one row that visitors swipe through.', 'gridify-plus'),
            ]
        );
        $this->add_responsive_control(
            'columns',
            [
                'label'          => esc_html__('Columns', 'gridify-plus'),
                'type'           => Controls_Manager::SELECT,
                'default'        => '3',
                'tablet_default' => '2',
                'mobile_default' => '1',
                'options'        => [
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                ],
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr); --gp-columns: {{VALUE}};',
                ],
            ]
        );
        $this->add_responsive_control(
            'items_gap',
            [
                'label'     => esc_html__('Items Gap', 'gridify-plus'),
                'type'      => Controls_Manager::SLIDER,
                'default'   => [
                    'size' => 30,
                ],
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-grid' => 'grid-gap: {{SIZE}}px; --gp-gap: {{SIZE}}px;',
                ],
            ]
        );

        $this->end_controls_section();

        gridifyplus_register_slider_controls($this);
        gridifyplus_register_hover_controls($this);
        gridifyplus_register_filter_controls($this, esc_html__('Adds a row of choices above the grid, one for each product category shown.', 'gridify-plus'));

        $this->start_controls_section(
            'section_content_query',
            [
                'label' => esc_html__('Query', 'gridify-plus'),
            ]
        );

        $this->add_control(
            'post_type',
            [
                'label'      => __('Post type', 'gridify-plus'),
                'type'       => Controls_Manager::HIDDEN,
                'options'    => [
                    'product'  => __('Product', 'gridify-plus'),
                ],
                'default'    => 'product',
                'dynamic'    => ['active' => true],
            ]
        );
        $this->add_control(
            'posts_per_page',
            [
                'label'   => esc_html__('Product Limit', 'gridify-plus'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 6,
            ]
        );

        $this->add_control(
            'source',
            [
                'label'       => _x('Source', 'Posts Query Control', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'options'     => [
                    ''        => esc_html__('Show All', 'gridify-plus'),
                    'by_name' => esc_html__('Manual Selection', 'gridify-plus'),
                ],
                'label_block' => true,
            ]
        );

        $this->add_control(
            'posts_categories',
            [
                'label'       => esc_html__('Categories', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT2,
                'options'     => gridifyplus_get_category('product_cat'),
                'default'     => [],
                'label_block' => true,
                'multiple'    => true,
                'condition'   => [
                    'source' => 'by_name',
                ],
            ]
        );

        $this->add_control(
            'product_tags',
            [
                'label'       => esc_html__('Tags', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT2,
                'options'     => gridifyplus_get_category('product_tag'),
                'default'     => [],
                'label_block' => true,
                'multiple'    => true,
                'condition'   => [
                    'source' => 'by_name',
                ],
            ]
        );

        $this->add_control(
            'posts_excludes',
            [
                'label'       => esc_html__('Exclude Product(s)', 'gridify-plus'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'product_id',
                'label_block' => true,
                'description' => esc_html__('Write product id here, if you want to exclude multiple products so use comma as separator. Such as 1 , 2', 'gridify-plus'),
            ]
        );


        $this->add_control(
            'show_product_type',
            [
                'label'      => __('Show Only', 'gridify-plus'),
                'type'       => Controls_Manager::SELECT,
                'default'    => 'all',
                'options'    => [
                    'all'       => __('All (default)', 'gridify-plus'),
                    'featured'  => __('Featured', 'gridify-plus'),
                    'onsale'    => __('On Sale', 'gridify-plus'),
                    'best_selling' => __('Best Selling', 'gridify-plus'),
                    'top_rated' => __('Top Rated', 'gridify-plus'),
                    'recent'    => __('Recent', 'gridify-plus'),

                ],
                'dynamic'    => ['active' => true],
            ]
        );

        $this->add_control(
            'orderby',
            [
                'label'   => esc_html__('Order by', 'gridify-plus'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'date',
                'options' => [
                    'date'  => esc_html__('Date', 'gridify-plus'),
                    'title' => esc_html__('Title', 'gridify-plus'),
                    'price' => esc_html__('Price', 'gridify-plus'),
                    'sales' => esc_html__('Sales', 'gridify-plus'),
                    'rand'  => esc_html__('Random', 'gridify-plus'),
                ],
            ]
        );

        $this->add_control(
            'order',
            [
                'label'   => esc_html__('Order', 'gridify-plus'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'DESC',
                'options' => [
                    'DESC' => esc_html__('Descending', 'gridify-plus'),
                    'ASC'  => esc_html__('Ascending', 'gridify-plus'),
                ],
            ]
        );
        $this->add_control(
            'hide_free',
            [
                'label' => esc_html__('Hide Free', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
            ]
        );

        $this->add_control(
            'hide_out_stock',
            [
                'label' => esc_html__('Hide Out of Stock', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_display_elements',
            [
                'label' => esc_html__('Display Elements', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_image',
            [
                'label' => esc_html__('Show Featured Image', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'secondary_image',
            [
                'label' => esc_html__('Gallery Image on Hover', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'description' => esc_html__('Uses first gallery image when available.', 'gridify-plus'),
                'condition' => [
                    'show_image' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'show_title',
            [
                'label' => esc_html__('Show Title', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_rating',
            [
                'label' => esc_html__('Show Rating', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_sale_badge',
            [
                'label' => esc_html__('Show Sale Badge', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'default' => 'yes',
                'condition' => [
                    'show_image' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'show_vendor_block',
            [
                'label' => esc_html__('Show Seller / Author Row', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_price',
            [
                'label' => esc_html__('Show Price', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_add_to_cart',
            [
                'label' => esc_html__('Show Add to Cart', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_category',
            [
                'label' => esc_html__('Show Category Badge', 'gridify-plus'),
                'type'  => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_content_query_part2',
            [
                'label' => esc_html__('Pagination', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'pagination_type',
            [
                'label' => esc_html__('Pagination Type', 'gridify-plus'),
                'type' => Controls_Manager::SELECT,
                'default' => 'numbers',
                'options' => [
                    'numbers' => esc_html__('Page Numbers', 'gridify-plus'),
                    'load_more' => esc_html__('Load More (AJAX)', 'gridify-plus'),
                    'scroll'    => esc_html__('Load as you scroll', 'gridify-plus'),
                    'none' => esc_html__('None', 'gridify-plus'),
                ],
            ]
        );

        $this->add_control(
            'load_more_button_text',
            [
                'label' => esc_html__('Load More Button Text', 'gridify-plus'),
                'type' => Controls_Manager::TEXT,
                'default' => esc_html__('Load more', 'gridify-plus'),
                'description' => esc_html__('With "Load as you scroll" the button stays as a fallback for keyboard users.', 'gridify-plus'),
                'condition' => [
                    'pagination_type' => ['load_more', 'scroll'],
                ],
            ]
        );

        $this->end_controls_section();
        $this->start_controls_section(
            'section_style_item',
            [
                'label' => esc_html__('Products', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );
        $this->start_controls_tabs(
            'item_tabs'
        );
        $this->start_controls_tab(
            'item_tab_normal',
            [
                'label' => esc_html__('Normal', 'gridify-plus'),
            ]
        );
        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'      => 'product_background',
                'label'     => __('Background', 'gridify-plus'),
                'types'     => ['classic', 'gradient'],
                'selector'  => '{{WRAPPER}} .gridify-plus .product-item',
            ]
        );
        $this->add_control(
            'item_padding',
            [
                'label'                 => esc_html__('Padding', 'gridify-plus'),
                'type'                  => Controls_Manager::DIMENSIONS,
                'size_units'            => ['px', '%', 'em'],
                'selectors'             => [
                    '{{WRAPPER}} .gridify-plus .product-item'    => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        $this->add_control(
            'item_margin',
            [
                'label'                 => esc_html__('Margin', 'gridify-plus'),
                'type'                  => Controls_Manager::DIMENSIONS,
                'size_units'            => ['px', '%', 'em'],
                'selectors'             => [
                    '{{WRAPPER}} .gridify-plus .product-item'    => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'      => 'item_border',
                'label'     => esc_html__('Border', 'gridify-plus'),
                'selector'  => '{{WRAPPER}} .gridify-plus .product-item',
            ]
        );
        $this->add_control(
            'item_radius',
            [
                'label'                 => esc_html__('Radius', 'gridify-plus'),
                'type'                  => Controls_Manager::DIMENSIONS,
                'size_units'            => ['px', '%', 'em'],
                'selectors'             => [
                    '{{WRAPPER}} .gridify-plus .product-item'    => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'item_shadow',
                'selector' => '{{WRAPPER}} .gridify-plus .product-item',
            ]
        );
        $this->end_controls_tab();
        $this->start_controls_tab(
            'item_tab_hover',
            [
                'label' => esc_html__('Hover', 'gridify-plus'),
            ]
        );
        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'      => 'product_background_hover',
                'label'     => __('Background', 'gridify-plus'),
                'types'     => ['classic', 'gradient'],
                'selector'  => '{{WRAPPER}} .gridify-plus .product-item:hover',
            ]
        );
        $this->add_control(
            'item_hover_border_color',
            [
                'label'     => esc_html__('Border Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-item:hover' => 'border-color: {{VALUE}}',
                ],
            ]
        );
        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'item_hover_shadow',
                'selector' => '{{WRAPPER}} .gridify-plus .product-item:hover',
            ]
        );
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->end_controls_section();
        $this->start_controls_section(
            'section_style_image',
            [
                'label' => esc_html__('Image', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );
        $this->start_controls_tabs(
            'style_tabs_image'
        );
        $this->start_controls_tab(
            'image_normal',
            [
                'label' => esc_html__('Normal', 'gridify-plus'),
            ]
        );
        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'image_border',
                'label'    => esc_html__('Image Border', 'gridify-plus'),
                'selector' => '{{WRAPPER}} .gridify-plus .product-item .product-image',
            ]
        );

        $this->add_responsive_control(
            'image_border_radius',
            [
                'label'      => esc_html__('Border Radius', 'gridify-plus'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .gridify-plus .product-item .product-image' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'image_shadow',
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Elementor Group_Control API key, not WP_Query exclusion.
                'exclude'  => [
                    'shadow_position',
                ],
                'selector' => '{{WRAPPER}} .gridify-plus .product-item .product-image',
            ]
        );
        $this->end_controls_tab();
        $this->start_controls_tab(
            'image_hover',
            [
                'label' => esc_html__('Hover', 'gridify-plus'),
            ]
        );
        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'image_hover_border',
                'label'    => esc_html__('Image Border', 'gridify-plus'),
                'selector' => '{{WRAPPER}} .gridify-plus .product-item .product-image:hover',
            ]
        );

        $this->add_responsive_control(
            'image_hover_border_radius',
            [
                'label'      => esc_html__('Border Radius', 'gridify-plus'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .gridify-plus .product-item .product-image:hover' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'image_hover_shadow',
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Elementor Group_Control API key, not WP_Query exclusion.
                'exclude'  => [
                    'shadow_position',
                ],
                'selector' => '{{WRAPPER}} .gridify-plus .product-item .product-image:hover',
            ]
        );
        $this->end_controls_tab();
        $this->end_controls_tabs();

        $this->end_controls_section();
        $this->start_controls_section(
            'section_style_title',
            [
                'label' => esc_html__('Title', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => esc_html__('Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-title .title' => 'color: {{VALUE}}',
                ],
            ]
        );

        $this->add_control(
            'hover_title_color',
            [
                'label'     => esc_html__('Hover Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-title .title:hover' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'title_margin',
            [
                'label'      => esc_html__('Margin', 'gridify-plus'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .gridify-plus .product-title .title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => esc_html__('Typography', 'gridify-plus'),
                'selector' => '{{WRAPPER}} .gridify-plus .product-title .title',
            ]
        );

        $this->end_controls_section();
        $this->start_controls_section(
            'section_style_author',
            [
                'label'     => esc_html__('Seller/Vendor', 'gridify-plus'),
                'tab'       => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'author_border_radius',
            [
                'label'      => __('Border Radius', 'gridify-plus'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .gridify-plus .product-seller-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'author_image_heading',
            [
                'label'     => esc_html__('Image', 'gridify-plus'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before'
            ]
        );

        $this->add_responsive_control(
            'author_image_spacing',
            [
                'label'     => esc_html__('Spacing', 'gridify-plus'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .author-name' => 'margin-left: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'author_name_heading',
            [
                'label'     => esc_html__('Name', 'gridify-plus'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before'
            ]
        );

        $this->add_control(
            'author_name_color',
            [
                'label'     => esc_html__('Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .author-name .name' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'author_name_hover_color',
            [
                'label'     => esc_html__('Hover Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .author-name .name:hover' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'author_name_typography',
                'label'    => esc_html__('Typography', 'gridify-plus'),
                'selector' => '{{WRAPPER}} .gridify-plus .author-name .name',
            ]
        );

        $this->add_control(
            'author_role_heading',
            [
                'label'     => esc_html__('Role', 'gridify-plus'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before'
            ]
        );

        $this->add_control(
            'author_role_color',
            [
                'label'     => esc_html__('Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .author-depertment' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'author_role_typography',
                'label'    => esc_html__('Typography', 'gridify-plus'),
                'selector' => '{{WRAPPER}} .gridify-plus .author-depertment',
            ]
        );

        $this->add_responsive_control(
            'author_role_spacing',
            [
                'label'     => esc_html__('Spacing', 'gridify-plus'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .author-name' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
        $this->start_controls_section(
            'section_style_price',
            [
                'label'     => esc_html__('Price', 'gridify-plus'),
                'tab'       => Controls_Manager::TAB_STYLE,
            ]
        );
        $this->add_control(
            'sale_price_color',
            [
                'label'     => esc_html__('Sale Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-price'                                        => 'color: {{VALUE}}',
                    '{{WRAPPER}} .gridify-plus .product-price ins span'                               => 'color: {{VALUE}}',
                    '{{WRAPPER}} .gridify-plus .product-price .woocommerce-Price-amount.amount'       => 'color: {{VALUE}}',
                    '{{WRAPPER}} .gridify-plus .product-price > .woocommerce-Price-amount.amount bdi' => 'color: {{VALUE}}',
                ],
            ]
        );
        $this->add_control(
            'regular_price_color',
            [
                'label'     => esc_html__('Regular Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-price del .woocommerce-Price-amount.amount' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .gridify-plus .product-price del' => 'color: {{VALUE}};',
                ],

            ]
        );
        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'sale_price_typography',
                'label'    => esc_html__('Typography', 'gridify-plus'),
                'selector' => '
                {{WRAPPER}} .gridify-plus .product-price',
            ]
        );

        $this->end_controls_section();
        $this->start_controls_section(
            'section_style_category',
            [
                'label'     => esc_html__('Category', 'gridify-plus'),
                'tab'       => Controls_Manager::TAB_STYLE,
            ]
        );
        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'      => 'category_border',
                'label'     => esc_html__('Border', 'gridify-plus'),
                'selector'  => '{{WRAPPER}} .gridify-plus .product-category a',
            ]
        );
        $this->add_responsive_control(
            'category_radius',
            [
                'label'                 => esc_html__('Radius', 'gridify-plus'),
                'type'                  => Controls_Manager::DIMENSIONS,
                'size_units'            => ['px', '%', 'em'],
                'selectors'             => [
                    '{{WRAPPER}} .gridify-plus .product-category a'    => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        $this->add_responsive_control(
            'category_padding',
            [
                'label'      => esc_html__('Padding', 'gridify-plus'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .gridify-plus .product-category a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        $this->add_responsive_control(
            'category_margin',
            [
                'label'      => esc_html__('Margin', 'gridify-plus'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .gridify-plus .product-category a' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'category_typography',
                'label'    => esc_html__('Typography', 'gridify-plus'),
                'selector' => '{{WRAPPER}} .gridify-plus .product-category a',
                'separator' => 'after'
            ]
        );
        $this->start_controls_tabs(
            'category_tabs'
        );
        $this->start_controls_tab(
            'category_tab_normal',
            [
                'label' => esc_html__('Normal', 'gridify-plus'),
            ]
        );
        $this->add_control(
            'category_color',
            [
                'label'     => esc_html__('Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-category a' => 'color: {{VALUE}};',
                ],
            ]
        );
        $this->add_control(
            'category_bg_color',
            [
                'label'     => esc_html__('Background', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-category a' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_tab();
        $this->start_controls_tab(
            'category_tab_hover',
            [
                'label' => esc_html__('Hover', 'gridify-plus'),
            ]
        );
        $this->add_control(
            'hover_category_color',
            [
                'label'     => esc_html__('Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-category a:hover' => 'color: {{VALUE}};',
                ],
            ]
        );
        $this->add_control(
            'hover_category_bg_color',
            [
                'label'     => esc_html__('Background', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-category a:hover' => 'background: {{VALUE}};',
                ],
            ]
        );
        $this->add_control(
            'hover_category_border_color',
            [
                'label'     => esc_html__('Border Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus .product-category a:hover' => 'border-color: {{VALUE}};',
                ],
            ]
        );


        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->end_controls_section();
        $this->start_controls_section(
            'section_style_pagination',
            [
                'label'     => esc_html__('Pagination', 'gridify-plus'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => [
                    'pagination_type' => 'numbers',
                ],
            ]
        );
        $this->start_controls_tabs(
            'pagination_normal'
        );
        $this->start_controls_tab(
            'pagination_tab_active',
            [
                'label' => esc_html__('Active', 'gridify-plus'),
            ]
        );
        $this->add_control(
            'active_pagination_color',
            [
                'label'     => esc_html__('Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-pagination .gridify-plus-active a' => 'color: {{VALUE}};',
                ],
            ]
        );
        $this->add_control(
            'active_pagination_background',
            [
                'label'     => esc_html__('Background', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-pagination .gridify-plus-active a' => 'background:{{VALUE}};',
                ],
            ]
        );
        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'      => 'active_pagination_border',
                'label'     => esc_html__('Border', 'gridify-plus'),
                'selector'  => '{{WRAPPER}} .gridify-plus-pagination .gridify-plus-active a',
            ]
        );
        $this->add_control(
            'pagination_alignment',
            [
                'label'     => esc_html__('Alignment', 'gridify-plus'),
                'type'      => Controls_Manager::CHOOSE,
                'options'   => [
                    'flex-start' => [
                        'title' => esc_html__('Left', 'gridify-plus'),
                        'icon'  => 'eicon-h-align-left',
                    ],
                    'center'     => [
                        'title' => esc_html__('Center', 'gridify-plus'),
                        'icon'  => 'eicon-h-align-center',
                    ],
                    'flex-end'   => [
                        'title' => esc_html__('Right', 'gridify-plus'),
                        'icon'  => 'eicon-h-align-right',
                    ],
                ],
                'default'   => 'center',
                'toggle'    => false,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-pagination' => 'justify-content: {{VALUE}};',
                ],
                'separator' => 'before',
            ]
        );
        $this->add_control(
            'pagination_padding',
            [
                'label'                 => __('Padding', 'gridify-plus'),
                'type'                  => Controls_Manager::DIMENSIONS,
                'size_units'            => ['px', '%', 'em'],
                'selectors'             => [
                    '{{WRAPPER}} .gridify-plus-pagination  li a'    => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        $this->add_responsive_control(
            'pagination_spacing_top',
            [
                'label'     => esc_html__('Top Spacing', 'gridify-plus'),
                'type'      => Controls_Manager::SLIDER,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-pagination' => 'margin-top: {{SIZE}}px;',
                ],
            ]
        );
        $this->add_responsive_control(
            'pagination_spacing',
            [
                'label'         => esc_html__('Space Between', 'gridify-plus'),
                'type'          => Controls_Manager::SLIDER,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-pagination li' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'pagination_typography',
                'label'    => esc_html__('Typography', 'gridify-plus'),
                'selector' => '{{WRAPPER}} .gridify-plus-pagination li a,
                    {{WRAPPER}} .gridify-plus-pagination li span',
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Elementor Group_Control API key, not WP_Query exclusion.
                'exclude'  => ['line_height', 'letter_spacing'],
            ]
        );
        $this->end_controls_tab();
        $this->start_controls_tab(
            'pagination_tab_normal',
            [
                'label' => esc_html__('Normal', 'gridify-plus'),
            ]
        );
        $this->add_control(
            'pagination_color',
            [
                'label'     => esc_html__('Color', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-pagination li:not(.gridify-plus-active) a' => 'color: {{VALUE}};',
                ],
            ]
        );
        $this->add_control(
            'pagination_background',
            [
                'label'     => esc_html__('Background', 'gridify-plus'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .gridify-plus-pagination li:not(.gridify-plus-active) a' => 'background-color: {{VALUE}};',
                ],
            ]
        );
        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'      => 'pagination_border',
                'label'     => esc_html__('Border', 'gridify-plus'),
                'selector'  => '{{WRAPPER}} .gridify-plus-pagination li:not(.gridify-plus-active) a',
            ]
        );
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->end_controls_section();
    }


    /**
     * @param \WP_Query            $wp_query Loop query.
     * @param array<string, mixed> $settings Widget settings.
     */
    protected function render_product_loop(\WP_Query $wp_query, array $settings) {
        while ($wp_query->have_posts()) :
            $wp_query->the_post();
            gridifyplus_render_wc_product_card($settings);
        endwhile;
        wp_reset_postdata();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $pagination_type = gridifyplus_resolve_pagination_type($settings);
        // A slider never scrolls its button away, so scroll loading would fetch every page at once.
        if ('scroll' === $pagination_type && 'slider' === ($settings['gp_layout'] ?? 'grid')) {
            $pagination_type = 'load_more';
        }
        $wp_query = gridifyplus_posts_get_query($settings);

        $snapshot = gridifyplus_sanitize_product_grid_settings_ajax($settings);
        ?>
        <div class="gridify-plus"<?php
        if (in_array($pagination_type, ['load_more', 'scroll'], true) && $wp_query->max_num_pages > 1) {
            gridifyplus_print_grid_ajax_attrs('product', 2, (int) $wp_query->max_num_pages, $snapshot);
            if ('scroll' === $pagination_type) {
                echo ' data-gridify-auto="1"';
            }
        }
        ?>>
            <?php gridifyplus_render_filter_bar($settings, gridifyplus_collect_filter_terms($wp_query->posts, 'product_cat'), count($wp_query->posts)); ?>
            <div<?php gridifyplus_print_card_grid_attrs('product-grid', $settings); ?>>
                <?php
                if ($wp_query->have_posts()) {
                    $this->render_product_loop($wp_query, $settings);
                }
                ?>
            </div>
            <?php if ('numbers' === $pagination_type && $wp_query->max_num_pages > 1) : ?>
                <?php gridifyplus_pagination($wp_query); ?>
            <?php elseif (in_array($pagination_type, ['load_more', 'scroll'], true) && $wp_query->max_num_pages > 1) : ?>
                <div class="gridify-plus-load-more-wrap">
                    <button type="button" class="gridify-plus-load-more-button">
                        <?php echo esc_html(!empty($settings['load_more_button_text']) ? $settings['load_more_button_text'] : __('Load more', 'gridify-plus')); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}
