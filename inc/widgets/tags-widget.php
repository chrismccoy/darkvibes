<?php
/**
 * Tags widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Darkvibes_Tags_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_tags';
    protected string $widget_name        = 'DarkVibes — Tags';
    protected string $widget_description = 'Tag cloud with hashtag icons ($ ls /tags).';

    /**
     * Outputs the widget's front-end HTML.
     */
    public function widget( $args, $instance ): void {
        $limit = ! empty( $instance['limit'] ) ? absint( $instance['limit'] ) : 20;
        $tags  = get_tags( [
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => $limit,
            'hide_empty' => true,
        ] );

        if ( empty( $tags ) ) {
            return;
        }

        echo $args['before_widget'];
        darkvibes_widget_open();
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-pop mb-3">
            <span class="text-muted">$</span> ls <span class="text-accent">/tags</span>
        </h3>
        <div class="flex flex-wrap gap-1.5">
            <?php foreach ( $tags as $tag ) : ?>
            <a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>"
               class="rounded-sharp border border-subtle bg-surface px-2 py-0.5 text-[10px] font-bold text-muted hover:text-pop hover:border-pop/30 transition-colors">
                <i class="fa-solid fa-hashtag text-[7px] mr-0.5"></i><?php echo esc_html( $tag->name ); ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php
        darkvibes_widget_close();
        echo $args['after_widget'];
    }

    /**
     * Renders the widget settings form in the Widgets admin screen.
     */
    public function form( $instance ): void {
        $limit = ! empty( $instance['limit'] ) ? absint( $instance['limit'] ) : 20;
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'limit' ) ) . '">' . esc_html__( 'Max tags to show:', 'darkvibes' ) . '</label>';
        echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'limit' ) ) . '" name="' . esc_attr( $this->get_field_name( 'limit' ) ) . '" type="number" min="1" max="50" value="' . esc_attr( $limit ) . '" /></p>';
    }

    /**
     * Sanitizes and returns the widget settings before they are saved.
     */
    public function update( $new_instance, $old_instance ): array {
        return [ 'limit' => absint( $new_instance['limit'] ?? 20 ) ];
    }
}
