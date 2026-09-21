<?php
/**
 * Recent Posts widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Darkvibes_Recent_Posts_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_recent_posts';
    protected string $widget_name        = 'DarkVibes — Recent Posts';
    protected string $widget_description = 'Recent posts list ($ tail -n5 recent.log).';

    /**
     * Outputs the widget's front-end HTML.
     */
    public function widget( $args, $instance ): void {
        $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 5;
        $posts  = get_posts( [
            'numberposts'            => $number,
            'post_status'            => 'publish',
            'suppress_filters'       => false,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => darkvibes_permalinks_need_terms(),
            'ignore_sticky_posts'    => true,
        ] );

        if ( empty( $posts ) ) {
            return;
        }

        echo $args['before_widget'];
        darkvibes_widget_open();
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-pop mb-3">
            <span class="text-muted">$</span> tail <span class="text-accent">-n<?php echo absint( $number ); ?> recent.log</span>
        </h3>
        <ul class="space-y-2.5">
            <?php foreach ( $posts as $recent_post ) : ?>
            <li class="group/recent">
                <a href="<?php echo esc_url( get_permalink( $recent_post ) ); ?>" class="block">
                    <p class="text-[11px] font-black text-accent leading-snug group-hover/recent:text-pop transition-colors line-clamp-2">
                        <?php echo esc_html( get_the_title( $recent_post ) ); ?>
                    </p>
                    <p class="mt-0.5 text-[10px] font-semibold text-muted">
                        <i class="fa-regular fa-calendar text-[8px] mr-1"></i><?php echo esc_html( get_the_date( 'M j, Y', $recent_post ) ); ?>
                    </p>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php
        darkvibes_widget_close();
        echo $args['after_widget'];
    }

    /**
     * Renders the widget settings form in the Widgets admin screen.
     */
    public function form( $instance ): void {
        $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 5;
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'number' ) ) . '">' . esc_html__( 'Number of posts to show:', 'darkvibes' ) . '</label>';
        echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'number' ) ) . '" name="' . esc_attr( $this->get_field_name( 'number' ) ) . '" type="number" min="1" max="20" value="' . esc_attr( $number ) . '" /></p>';
    }

    /**
     * Sanitizes and returns the widget settings before they are saved.
     */
    public function update( $new_instance, $old_instance ): array {
        return [ 'number' => absint( $new_instance['number'] ?? 5 ) ];
    }
}
