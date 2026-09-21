<?php
/**
 * Categories widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Darkvibes_Categories_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_categories';
    protected string $widget_name        = 'DarkVibes — Categories';
    protected string $widget_description = 'Category list with post counts ($ ls /categories).';

    /**
     * Outputs the widget's front-end HTML.
     */
    public function widget( $args, $instance ): void {
        $icon_map = [
            'reviews'     => 'fa-solid fa-star',
            'tutorials'   => 'fa-solid fa-graduation-cap',
            'guides'      => 'fa-solid fa-book',
            'comparisons' => 'fa-solid fa-code-compare',
            'news'        => 'fa-solid fa-newspaper',
        ];

        $limit = ! empty( $instance['limit'] ) ? absint( $instance['limit'] ) : 10;

        $cats = get_categories( [
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => $limit,
            'hide_empty' => false,
        ] );

        if ( empty( $cats ) ) {
            return;
        }

        echo $args['before_widget'];
        darkvibes_widget_open();
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-pop mb-3">
            <span class="text-muted">$</span> ls <span class="text-accent">/categories</span>
        </h3>
        <ul class="space-y-1">
            <?php foreach ( $cats as $cat ) :
                $icon = $icon_map[ $cat->slug ] ?? 'fa-solid fa-folder';
            ?>
            <li>
                <a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>"
                   class="flex items-center justify-between rounded-sharp px-2 py-1.5 text-[11px] font-bold text-accent hover:text-pop hover:bg-surface transition-colors group/cat">
                    <span class="inline-flex items-center gap-2">
                        <i class="<?php echo esc_attr( $icon ); ?> text-[9px] text-muted group-hover/cat:text-pop transition-colors"></i>
                        <?php echo esc_html( $cat->name ); ?>
                    </span>
                    <span class="rounded-sharp bg-surface border border-subtle px-1.5 py-0.5 text-[10px] font-black text-muted">
                        <?php echo absint( $cat->count ); ?>
                    </span>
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
        $limit = ! empty( $instance['limit'] ) ? absint( $instance['limit'] ) : 10;
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'limit' ) ) . '">' . esc_html__( 'Max categories to show:', 'darkvibes' ) . '</label>';
        echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'limit' ) ) . '" name="' . esc_attr( $this->get_field_name( 'limit' ) ) . '" type="number" min="1" max="50" value="' . esc_attr( $limit ) . '" /></p>';
        echo '<p><em>' . esc_html__( 'Ordered by post count, highest first.', 'darkvibes' ) . '</em></p>';
    }

    /**
     * Sanitizes and returns the widget settings before they are saved.
     */
    public function update( $new_instance, $old_instance ): array {
        return [ 'limit' => absint( $new_instance['limit'] ?? 10 ) ];
    }
}
