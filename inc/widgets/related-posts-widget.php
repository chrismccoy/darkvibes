<?php
/**
 * Related Post widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Darkvibes_Related_Posts_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_related_posts';
    protected string $widget_name        = 'DarkVibes — Related Posts';
    protected string $widget_description = 'Posts in same category as current post ($ ls /related). Use in Single Sidebar.';

    /**
     * Outputs the widget's front-end HTML.
     */
    public function widget( $args, $instance ): void {
        if ( ! is_singular( 'post' ) ) {
            return;
        }

        global $post;
        if ( ! $post ) {
            return;
        }

        $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 4;
        $cats   = wp_get_post_categories( $post->ID );

        if ( empty( $cats ) ) {
            return;
        }

        $related = get_posts( [
            'category__in'           => $cats,
            'numberposts'            => $number,
            'post__not_in'           => [ $post->ID ],
            'suppress_filters'       => false,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => darkvibes_permalinks_need_terms(),
            'ignore_sticky_posts'    => true,
        ] );

        if ( empty( $related ) ) {
            return;
        }

        echo $args['before_widget'];
        darkvibes_widget_open();
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-pop mb-3">
            <span class="text-muted">$</span> ls <span class="text-accent">/related</span>
        </h3>
        <ul class="space-y-2.5">
            <?php foreach ( $related as $rpost ) : ?>
            <li class="group/rp">
                <a href="<?php echo esc_url( get_permalink( $rpost ) ); ?>" class="block">
                    <p class="text-[11px] font-black text-accent leading-snug group-hover/rp:text-pop transition-colors">
                        <?php echo esc_html( get_the_title( $rpost ) ); ?>
                    </p>
                    <p class="mt-0.5 text-[10px] font-semibold text-muted">
                        <i class="fa-regular fa-calendar text-[8px] mr-1"></i><?php echo esc_html( get_the_date( 'M j, Y', $rpost ) ); ?>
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
        $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 4;
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'number' ) ) . '">' . esc_html__( 'Posts to show:', 'darkvibes' ) . '</label>';
        echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'number' ) ) . '" name="' . esc_attr( $this->get_field_name( 'number' ) ) . '" type="number" min="1" max="10" value="' . esc_attr( $number ) . '" /></p>';
    }

    /**
     * Sanitizes and returns the widget settings before they are saved.
     */
    public function update( $new_instance, $old_instance ): array {
        return [ 'number' => absint( $new_instance['number'] ?? 4 ) ];
    }
}
