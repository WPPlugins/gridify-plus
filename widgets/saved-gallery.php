<?php

namespace GridifyPlus\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

defined('ABSPATH') || exit;

/**
 * Shows a gallery built on the Gridify Plus screen. To build a gallery
 * directly inside Elementor, use the Image Gallery widget instead.
 */
class Saved_Gallery extends Widget_Base {

    public function get_name() {
        return 'gridify-plus-saved-gallery';
    }

    public function get_title() {
        return esc_html__('Saved Gallery', 'gridify-plus');
    }

    public function get_icon() {
        return 'eicon-gallery-masonry';
    }

    public function get_categories() {
        return ['gridify-plus'];
    }

    public function get_keywords() {
        return ['gallery', 'image', 'photo', 'saved', 'shortcode', 'gridify'];
    }

    public function get_style_depends() {
        return gridifyplus_get_gallery_asset_handles()['styles'];
    }

    public function get_script_depends() {
        return gridifyplus_get_gallery_asset_handles()['scripts'];
    }

    protected function register_controls() {
        $this->start_controls_section(
            'gp_section_saved',
            [
                'label' => esc_html__('Gallery', 'gridify-plus'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'gp_saved_id',
            [
                'label'       => esc_html__('Gallery', 'gridify-plus'),
                'type'        => Controls_Manager::SELECT,
                'default'     => '',
                'options'     => $this->get_gallery_options(),
                'description' => esc_html__('Galleries are created and edited on the Gridify Plus screen in the WordPress admin. Changes there show up here automatically.', 'gridify-plus'),
            ]
        );

        $this->add_control(
            'gp_saved_manage',
            [
                'type' => Controls_Manager::RAW_HTML,
                'raw'  => sprintf(
                    '<a href="%s" target="_blank" rel="noopener">%s</a>',
                    esc_url(admin_url('admin.php?page=gridify-plus')),
                    esc_html__('Create or edit galleries', 'gridify-plus')
                ),
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Published galleries for the dropdown, newest change first.
     *
     * @return array<string, string>
     */
    protected function get_gallery_options() {
        $options = ['' => esc_html__('Choose a gallery…', 'gridify-plus')];

        $galleries = get_posts(
            [
                'post_type'      => 'gridifyplus_gallery',
                'post_status'    => 'publish',
                'posts_per_page' => 200,
                'orderby'        => 'modified',
                'order'          => 'DESC',
            ]
        );
        foreach ($galleries as $gallery) {
            $title = '' !== $gallery->post_title ? $gallery->post_title : esc_html__('Untitled gallery', 'gridify-plus');
            $options[(string) $gallery->ID] = $title;
        }

        return $options;
    }

    protected function render() {
        $settings   = $this->get_settings_for_display();
        $gallery_id = isset($settings['gp_saved_id']) ? absint($settings['gp_saved_id']) : 0;
        $html       = $gallery_id ? gridifyplus_render_saved_gallery($gallery_id) : '';

        if ('' !== $html) {
            echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped by gridifyplus_render_gallery().
            return;
        }

        // Editor only: say what to do. Visitors see nothing.
        $elementor = \Elementor\Plugin::$instance;
        if ($elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode()) {
            printf(
                '<p class="gridify-plus-gallery-empty-note">%s</p>',
                $gallery_id
                    ? esc_html__('This gallery has no images yet, or was deleted.', 'gridify-plus')
                    : esc_html__('Choose a gallery in the panel.', 'gridify-plus')
            );
        }
    }
}
