<?php
/**
 * Base widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Opens the standard widget panel wrapper <div>.
 */
function darkvibes_widget_open( string $border_class = 'border-subtle' ): void {
    echo '<div class="rounded-sharp border ' . esc_attr( $border_class ) . ' bg-panel p-4">';
}

/**
 * Closes the standard widget panel wrapper <div>.
 */
function darkvibes_widget_close(): void {
    echo '</div>';
}

/**
 * Abstract base class for all DarkVibes custom widgets.
 */
abstract class Darkvibes_Base_Widget extends WP_Widget {

    /**
     * Unique slug identifier registered with WordPress for this widget.
     */
    protected string $widget_id;

    /**
     * Human-readable widget name shown in the Widgets admin screen.
     */
    protected string $widget_name;

    /**
     * Short description of the widget's purpose shown below its name in the admin.
     */
    protected string $widget_description;

    /**
     * Initialises the widget
     */
    public function __construct() {
        parent::__construct(
            $this->widget_id,
            esc_html__( $this->widget_name, 'darkvibes' ),
            [ 'description' => esc_html__( $this->widget_description, 'darkvibes' ) ]
        );
    }
}
