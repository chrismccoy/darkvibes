<?php
/**
 * Register the Custom widgets for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers all DarkVibes custom widget classes
 */
function darkvibes_register_widgets(): void {
    $widget_classes = [
        'Darkvibes_About_Widget',
        'Darkvibes_Categories_Widget',
        'Darkvibes_Tags_Widget',
        'Darkvibes_Recent_Posts_Widget',
        'Darkvibes_Newsletter_Widget',
        'Darkvibes_Archive_Widget',
        'Darkvibes_TOC_Widget',
        'Darkvibes_Author_Widget',
        'Darkvibes_Related_Posts_Widget',
    ];

    foreach ( $widget_classes as $class ) {
        register_widget( $class );
    }
}

add_action( 'widgets_init', 'darkvibes_register_widgets' );

require_once get_template_directory() . '/inc/widgets/base-widget.php';
require_once get_template_directory() . '/inc/widgets/archive-widget.php';
require_once get_template_directory() . '/inc/widgets/category-widget.php';
require_once get_template_directory() . '/inc/widgets/tags-widget.php';
require_once get_template_directory() . '/inc/widgets/author-widget.php';
require_once get_template_directory() . '/inc/widgets/toc-widget.php';
require_once get_template_directory() . '/inc/widgets/recent-posts-widget.php';
require_once get_template_directory() . '/inc/widgets/related-posts-widget.php';
require_once get_template_directory() . '/inc/widgets/about-widget.php';
require_once get_template_directory() . '/inc/widgets/newsletter-widget.php';
