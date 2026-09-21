<?php
/**
 * Archive widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Darkvibes_Archive_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_archive';
    protected string $widget_name        = 'DarkVibes — Archive';
    protected string $widget_description = 'Monthly archive list ($ ls /archive).';

    /**
     * Outputs the widget's front-end HTML.
     */
    public function widget( $args, $instance ): void {
        $limit   = ! empty( $instance['limit'] ) ? absint( $instance['limit'] ) : 6;
        $results = $this->get_archive_counts( $limit );

        if ( empty( $results ) ) {
            return;
        }

        echo $args['before_widget'];
        darkvibes_widget_open();
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-pop mb-3">
            <span class="text-muted">$</span> ls <span class="text-accent">/archive</span>
        </h3>
        <ul class="space-y-1">
            <?php foreach ( $results as $row ) :
                $url   = get_month_link( $row->year, $row->month );
                $label = date_i18n( 'F Y', mktime( 0, 0, 0, $row->month, 1, $row->year ) );
            ?>
            <li>
                <a href="<?php echo esc_url( $url ); ?>"
                   class="flex items-center justify-between rounded-sharp px-2 py-1.5 text-[11px] font-bold text-accent hover:text-pop hover:bg-surface transition-colors">
                    <span class="inline-flex items-center gap-2">
                        <i class="fa-regular fa-folder text-[9px] text-muted"></i>
                        <?php echo esc_html( $label ); ?>
                    </span>
                    <span class="rounded-sharp bg-surface border border-subtle px-1.5 py-0.5 text-[10px] font-black text-muted">
                        <?php echo absint( $row->count ); ?>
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
     * Returns monthly post counts, with results cached in a transient to
     * avoid a DB query on every page load that includes this widget.
     *
     * The cache key is namespaced with a monotonically increasing version so
     * a single option write invalidates every variant (limit=1 through limit=N)
     * instead of having to delete each candidate key.
     *
     * The SQL window restricts the scan to a bounded date range using the
     * indexed post_date column. The window is 3x the requested month count so
     * sparsely-posted blogs still surface enough months to fill the widget;
     * the LIMIT clause selects the most-recent N months after grouping.
     */
    private function get_archive_counts( int $limit ): array {
        // Key prefix differs from the theme's previous scheme so an upgrade
        // cannot read a transient left over from the old version counter.
        $cache_key = 'darkvibes_archive_c' . darkvibes_content_cache_version() . '_' . $limit;
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $window_months = max( 12, $limit * 3 );
        $results       = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT YEAR(post_date) AS year, MONTH(post_date) AS month, COUNT(*) AS count
                 FROM {$wpdb->posts}
                 WHERE post_status = 'publish'
                   AND post_type = 'post'
                   AND post_date >= DATE_SUB( CURDATE(), INTERVAL %d MONTH )
                 GROUP BY year, month
                 ORDER BY year DESC, month DESC
                 LIMIT %d",
                $window_months,
                $limit
            )
        );

        $results = $results ?: [];
        set_transient( $cache_key, $results, DARKVIBES_ARCHIVE_CACHE_TTL );

        return $results;
    }

    /**
     * Renders the widget settings form in the Widgets admin screen.
     */
    public function form( $instance ): void {
        $limit = ! empty( $instance['limit'] ) ? absint( $instance['limit'] ) : 6;
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'limit' ) ) . '">' . esc_html__( 'Months to show:', 'darkvibes' ) . '</label>';
        echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'limit' ) ) . '" name="' . esc_attr( $this->get_field_name( 'limit' ) ) . '" type="number" min="1" max="24" value="' . esc_attr( $limit ) . '" /></p>';
    }

    /**
     * Sanitizes and returns the widget settings before they are saved.
     */
    public function update( $new_instance, $old_instance ): array {
        return [ 'limit' => absint( $new_instance['limit'] ?? 6 ) ];
    }
}

/*
 * Cache invalidation is handled by the shared content version in
 * inc/template-tags.php (darkvibes_content_cache_version). Bumping it makes
 * every previously-cached variant unreachable in a single O(1) write, whatever
 * limit values were cached, and the same version also guards the cached
 * previous/next post adjacency.
 */
