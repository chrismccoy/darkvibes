<?php
/**
 * Template tags
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Returns a monotonically increasing version number that changes whenever the
 * set of published posts changes.
 */
function darkvibes_content_cache_version(): int {
    return (int) get_option( 'darkvibes_content_version', 1 );
}

/**
 * Bumps the content cache version, invalidating every dependent cache entry.
 */
function darkvibes_bump_content_version( $post_id = 0 ): void {
    static $bumped = false;

    if ( $bumped ) {
        return;
    }

    if ( $post_id ) {
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }
        if ( 'post' !== get_post_type( $post_id ) ) {
            return;
        }
    }

    if ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) {
        return;
    }

    $bumped = true;

    update_option( 'darkvibes_content_version', darkvibes_content_cache_version() + 1, true );
}

add_action( 'save_post',   'darkvibes_bump_content_version' );
add_action( 'delete_post', 'darkvibes_bump_content_version' );

function darkvibes_bump_content_version_after_import(): void {
    update_option( 'darkvibes_content_version', darkvibes_content_cache_version() + 1, true );
}

add_action( 'import_end', 'darkvibes_bump_content_version_after_import' );

/**
 * Bumps the content version on any post status change.
 */
function darkvibes_bump_content_version_on_transition( string $new_status, string $old_status, WP_Post $post ): void {
    if ( $new_status === $old_status || 'post' !== $post->post_type ) {
        return;
    }
    darkvibes_bump_content_version();
}

add_action( 'transition_post_status', 'darkvibes_bump_content_version_on_transition', 10, 3 );

/**
 * Returns the number of published posts, cached under the content version.
 */
function darkvibes_published_post_count(): int {
    $cache_key = 'darkvibes_post_count_c' . darkvibes_content_cache_version();
    $count     = get_transient( $cache_key );

    if ( false === $count ) {
        $count = (int) wp_count_posts()->publish;
        set_transient( $cache_key, $count, DARKVIBES_DERIVED_CACHE_TTL );
    }

    return (int) $count;
}

/**
 * Whether the site's permalink structure forces get_permalink() to resolve a
 * post's terms.
 */
function darkvibes_permalinks_need_terms(): bool {
    return false !== strpos( (string) get_option( 'permalink_structure' ), '%category%' );
}

/**
 * Computes the reading-time estimate for a post and returns it in minutes.
 */
function darkvibes_compute_reading_minutes( int $post_id ): int {
    $post = get_post( $post_id );
    if ( ! $post ) {
        return 1;
    }

    $cache_key = 'reading_' . $post_id . '_' . $post->post_modified_gmt;
    $cached    = wp_cache_get( $cache_key, 'darkvibes_derived' );
    if ( false !== $cached ) {
        return (int) $cached;
    }

    $word_count = str_word_count( wp_strip_all_tags( (string) $post->post_content ) );
    $minutes    = max( 1, (int) ceil( $word_count / DARKVIBES_WORDS_PER_MINUTE ) );

    wp_cache_set( $cache_key, $minutes, 'darkvibes_derived', DARKVIBES_DERIVED_CACHE_TTL );

    return $minutes;
}

/**
 * Returns a formatted reading-time estimate for a post.
 */
function darkvibes_reading_time( int $post_id = 0 ): string {
    if ( ! $post_id ) {
        $post_id = get_the_ID();
    }
    if ( ! $post_id ) {
        return sprintf( _n( '%d min read', '%d mins read', 1, 'darkvibes' ), 1 );
    }

    $minutes = (int) get_post_meta( $post_id, '_darkvibes_reading_minutes', true );
    if ( $minutes <= 0 ) {
        $minutes = darkvibes_compute_reading_minutes( $post_id );
    }

    return sprintf( _n( '%d min read', '%d mins read', $minutes, 'darkvibes' ), $minutes );
}

/**
 * Computes and stores the reading-time estimate when a post is saved, so the
 * frontend template tag never has to perform a write.
 */
function darkvibes_prime_reading_time_cache( int $post_id ): void {
    if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
        return;
    }
    if ( 'post' !== get_post_type( $post_id ) ) {
        return;
    }
    update_post_meta( $post_id, '_darkvibes_reading_minutes', darkvibes_compute_reading_minutes( $post_id ) );
}
add_action( 'save_post', 'darkvibes_prime_reading_time_cache' );

/**
 * Returns a hashed visitor IP suitable for per-visitor dedup keys.
 */
function darkvibes_visitor_ip_hash(): string {
    $trust_proxy = defined( 'DARKVIBES_TRUST_PROXY' ) && DARKVIBES_TRUST_PROXY;

    $headers = $trust_proxy
        ? [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' ]
        : [ 'REMOTE_ADDR' ];

    $raw = '';

    foreach ( $headers as $header ) {
        if ( empty( $_SERVER[ $header ] ) ) {
            continue;
        }
        $candidate = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
        $parts     = explode( ',', $candidate, 2 );
        $candidate = trim( $parts[0] );
        if ( '' !== $candidate && false !== filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
            $raw = $candidate;
            break;
        }
    }

    return md5( $raw ?: 'unknown' );
}

/**
 * Increments the view counter for a post on non-logged-in page loads.
 */
function darkvibes_track_view( int $post_id ): void {
    if ( $post_id <= 0 || is_user_logged_in() || wp_doing_cron() || wp_doing_ajax() ) {
        return;
    }
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return;
    }
    if ( function_exists( 'wp_is_xml_request' ) && wp_is_xml_request() ) {
        return;
    }

    if ( ! wp_using_ext_object_cache() ) {
        $rate = max( 1, (int) DARKVIBES_VIEW_SAMPLE_RATE );
        if ( $rate > 1 && 1 !== wp_rand( 1, $rate ) ) {
            return;
        }
        darkvibes_buffer_view_increment( $post_id, $rate );
        return;
    }

    $dedup_key = 'view_' . $post_id . '_' . darkvibes_visitor_ip_hash();

    if ( false !== wp_cache_get( $dedup_key, 'darkvibes_views' ) ) {
        return;
    }
    wp_cache_set( $dedup_key, 1, 'darkvibes_views', DARKVIBES_VIEW_DEDUP_TTL );

    darkvibes_buffer_view_increment( $post_id );
}

/**
 * Adds a pending view increment to the buffer and persists to postmeta only
 * once the per-post threshold is reached.
 */
function darkvibes_buffer_view_increment( int $post_id, int $delta = 1 ): void {
    $delta      = max( 1, $delta );
    $buffer_key = 'pending_' . $post_id;

    if ( wp_using_ext_object_cache() ) {
        $current = wp_cache_incr( $buffer_key, $delta, 'darkvibes_view_buffer' );
        if ( false === $current ) {
            wp_cache_set( $buffer_key, $delta, 'darkvibes_view_buffer', DAY_IN_SECONDS );
            $current = $delta;
        }

        darkvibes_register_pending_post( $post_id );

        if ( $current >= DARKVIBES_VIEW_FLUSH_THRESHOLD ) {
            darkvibes_flush_view_buffer_for_post( $post_id );
        }
        return;
    }

    $transient_key = 'darkvibes_view_count_' . $post_id;
    $current       = (int) get_transient( $transient_key ) + $delta;

    if ( $current >= DARKVIBES_VIEW_FLUSH_THRESHOLD ) {
        delete_transient( $transient_key );
        darkvibes_persist_view_delta( $post_id, $current );
        return;
    }

    set_transient( $transient_key, $current, DAY_IN_SECONDS );
}

/**
 * Tracks which post IDs have buffered increments so the cron flush can find them.
 */
function darkvibes_register_pending_post( int $post_id ): void {
    if ( ! wp_using_ext_object_cache() ) {
        return;
    }
    $pending = (array) wp_cache_get( 'pending_ids', 'darkvibes_view_buffer' );
    if ( ! isset( $pending[ $post_id ] ) ) {
        $pending[ $post_id ] = 1;
        wp_cache_set( 'pending_ids', $pending, 'darkvibes_view_buffer', DAY_IN_SECONDS );
    }
}

/**
 * Writes the buffered view count for a single post into postmeta and resets the buffer.
 */
function darkvibes_flush_view_buffer_for_post( int $post_id ): void {
    if ( ! wp_using_ext_object_cache() ) {
        return;
    }
    $buffer_key = 'pending_' . $post_id;
    $delta      = (int) wp_cache_get( $buffer_key, 'darkvibes_view_buffer' );
    if ( $delta <= 0 ) {
        return;
    }
    wp_cache_delete( $buffer_key, 'darkvibes_view_buffer' );

    $pending = (array) wp_cache_get( 'pending_ids', 'darkvibes_view_buffer' );
    unset( $pending[ $post_id ] );
    wp_cache_set( 'pending_ids', $pending, 'darkvibes_view_buffer', DAY_IN_SECONDS );

    darkvibes_persist_view_delta( $post_id, $delta );
}

/**
 * Persists a view-count delta to the post's _darkvibes_views meta.
 */
function darkvibes_persist_view_delta( int $post_id, int $delta ): void {
    if ( $post_id <= 0 || $delta <= 0 ) {
        return;
    }
    $views = (int) get_post_meta( $post_id, '_darkvibes_views', true );
    update_post_meta( $post_id, '_darkvibes_views', $views + $delta );
}

/**
 * Hourly cron callback that drains the buffered view counter for every pending post.
 */
function darkvibes_flush_view_buffer(): void {
    if ( wp_using_ext_object_cache() ) {
        $pending = (array) wp_cache_get( 'pending_ids', 'darkvibes_view_buffer' );
        foreach ( array_keys( $pending ) as $post_id ) {
            darkvibes_flush_view_buffer_for_post( (int) $post_id );
        }
        return;
    }

    global $wpdb;
    $prefix = '_transient_darkvibes_view_count_';
    $rows   = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT option_name, option_value
             FROM {$wpdb->options}
             WHERE option_name LIKE %s",
            $wpdb->esc_like( $prefix ) . '%'
        )
    );

    foreach ( (array) $rows as $row ) {
        $post_id = (int) substr( $row->option_name, strlen( $prefix ) );
        $delta   = (int) $row->option_value;
        if ( $post_id > 0 && $delta > 0 ) {
            delete_transient( 'darkvibes_view_count_' . $post_id );
            darkvibes_persist_view_delta( $post_id, $delta );
        }
    }
}
add_action( DARKVIBES_VIEW_FLUSH_HOOK, 'darkvibes_flush_view_buffer' );

/**
 * Returns a formatted view count string for a post.
 */
function darkvibes_get_views( int $post_id ): string {
    $views = (int) get_post_meta( $post_id, '_darkvibes_views', true );
    if ( $views >= DARKVIBES_VIEW_K_THRESHOLD ) {
        return round( $views / DARKVIBES_VIEW_K_THRESHOLD, 1 ) . 'k';
    }
    return (string) $views;
}

/**
 * Returns the previous and next posts for the current single-post view.
 */
function darkvibes_adjacent_posts(): array {
    $post_id = (int) get_the_ID();

    if ( $post_id <= 0 ) {
        return [ 'prev' => null, 'next' => null ];
    }

    $cache_key = 'adjacent_' . $post_id . '_v' . darkvibes_content_cache_version();
    $ids       = wp_cache_get( $cache_key, 'darkvibes_derived' );

    if ( ! is_array( $ids ) ) {
        $prev = get_previous_post();
        $next = get_next_post();

        $ids = [
            'prev' => $prev instanceof WP_Post ? $prev->ID : 0,
            'next' => $next instanceof WP_Post ? $next->ID : 0,
        ];

        wp_cache_set( $cache_key, $ids, 'darkvibes_derived', DARKVIBES_DERIVED_CACHE_TTL );
    }

    return [
        'prev' => $ids['prev'] ? get_post( $ids['prev'] ) : null,
        'next' => $ids['next'] ? get_post( $ids['next'] ) : null,
    ];
}

/**
 * Returns an avatar <div> displaying the first letter of a name.
 */
function darkvibes_avatar_initial( string $name, string $bg_class = 'bg-pop' ): string {
    $initial = strtoupper( mb_substr( trim( $name ), 0, 1 ) );
    return sprintf(
        '<div class="h-8 w-8 flex-none rounded-sharp %s flex items-center justify-center text-surface text-xs font-black">%s</div>',
        esc_attr( $bg_class ),
        esc_html( $initial )
    );
}

/**
 * Maps a display name to a Tailwind background-colour class.
 */
function darkvibes_avatar_color( string $name ): string {
    $colors = [
        'bg-pop',
        'bg-warm',
        'bg-cyan-700',
        'bg-purple-600',
        'bg-green-700',
        'bg-orange-600',
        'bg-yellow-700',
        'bg-red-600',
        'bg-indigo-600',
        'bg-teal-700',
    ];
    $char_sum = array_sum( array_map( 'ord', str_split( strtolower( $name ) ) ) );
    return $colors[ $char_sum % count( $colors ) ];
}

/**
 * Backward-compatible alias for darkvibes_avatar_color().
 */
function darkvibes_avatar_colour( string $name ): string {
    return darkvibes_avatar_color( $name );
}

/**
 * Outputs themed tag pill links for a post directly to the page buffer.
 */
function darkvibes_the_tag_links( int $post_id = 0, int $limit = 0 ): void {
    $tags = get_the_tags( $post_id ?: get_the_ID() );
    if ( ! $tags ) {
        return;
    }

    $display_tags = ( $limit > 0 ) ? array_slice( $tags, 0, $limit ) : $tags;

    foreach ( $display_tags as $tag ) {
        printf(
            '<a href="%s" class="rounded-sharp border border-subtle bg-surface px-2 py-0.5 text-[10px] font-bold text-muted hover:text-pop hover:border-pop/30 transition-colors"><i class="fa-solid fa-hashtag text-[7px] mr-0.5"></i>%s</a>',
            esc_url( get_tag_link( $tag->term_id ) ),
            esc_html( $tag->name )
        );
    }
}

/**
 * Calculates the window of page numbers to display in the pagination bar.
 */
function darkvibes_pagination_pages( int $current, int $total ): array {
    $count = min( $total, DARKVIBES_MAX_PAGINATION_LINKS );
    $start = max( 1, $current - (int) floor( $count / 2 ) );
    $end   = min( $total, $start + $count - 1 );
    $start = max( 1, $end - $count + 1 );
    return range( $start, $end );
}

/**
 * Builds the HTML for a single pagination list item.
 */
function darkvibes_pagination_item( int $page, int $current ): string {
    if ( $page === $current ) {
        return sprintf(
            '<li><span class="inline-flex h-8 w-8 items-center justify-center rounded-sharp bg-pop text-[11px] font-black text-surface" aria-current="page">%d</span></li>',
            $page
        );
    }
    return sprintf(
        '<li><a class="inline-flex h-8 w-8 items-center justify-center rounded-sharp border border-subtle bg-panel text-[11px] font-black text-accent hover:text-pop hover:border-pop/30 transition-colors" href="%s">%d</a></li>',
        esc_url( get_pagenum_link( $page ) ),
        $page
    );
}

/**
 * Outputs the comment pagination bar.
 */
function darkvibes_comment_pagination(): void {
    $total = (int) get_comment_pages_count();

    if ( $total <= 1 ) {
        return;
    }

    $current   = max( 1, (int) get_query_var( 'cpage' ) );
    $page_set  = darkvibes_pagination_pages( $current, $total );
    $prev_page = null;
    ?>
    <nav class="mt-4 flex items-center justify-center gap-1"
         aria-label="<?php esc_attr_e( 'Comment pagination', 'darkvibes' ); ?>">
        <?php
        foreach ( $page_set as $page ) {
            if ( null !== $prev_page && $page > $prev_page + 1 ) {
                echo '<span class="px-1 text-[11px] font-black text-muted">&hellip;</span>';
            }

            if ( $page === $current ) {
                printf(
                    '<span class="inline-flex h-8 w-8 items-center justify-center rounded-sharp bg-pop text-[11px] font-black text-surface" aria-current="page">%d</span>',
                    $page
                );
            } else {
                printf(
                    '<a class="inline-flex h-8 w-8 items-center justify-center rounded-sharp border border-subtle bg-panel text-[11px] font-black text-accent hover:text-pop hover:border-pop/30 transition-colors" href="%s">%d</a>',
                    esc_url( get_comments_pagenum_link( $page ) ),
                    $page
                );
            }

            $prev_page = $page;
        }
        ?>
    </nav>
    <?php
}

/**
 * Outputs the theme's full pagination navigation bar.
 */
function darkvibes_pagination( ?WP_Query $query = null ): void {
    if ( null === $query ) {
        global $wp_query;
        $query = $wp_query;
    }

    $total   = (int) $query->max_num_pages;
    $current = max( 1, get_query_var( 'paged' ) );

    if ( $total <= 1 ) {
        return;
    }

    $page_set = darkvibes_pagination_pages( $current, $total );
    $prev_url = $current > 1      ? get_pagenum_link( $current - 1 ) : null;
    $next_url = $current < $total ? get_pagenum_link( $current + 1 ) : null;
    ?>
    <nav class="mt-6 flex flex-col items-center justify-between gap-3 sm:flex-row"
         aria-label="<?php esc_attr_e( 'Page navigation', 'darkvibes' ); ?>">

        <?php if ( $prev_url ) : ?>
        <a class="focus-mono inline-flex items-center gap-2 rounded-sharp border border-subtle bg-panel px-3 py-1.5 text-[11px] font-black uppercase tracking-wider text-accent hover:text-pop hover:border-pop/30 transition-colors"
           href="<?php echo esc_url( $prev_url ); ?>">
            <i class="fa-solid fa-arrow-left text-[9px]"></i>
            <?php esc_html_e( 'prev', 'darkvibes' ); ?>
        </a>
        <?php else : ?>
        <span class="pointer-events-none inline-flex items-center gap-2 rounded-sharp border border-subtle bg-panel px-3 py-1.5 text-[11px] font-black uppercase tracking-wider text-muted"
              aria-disabled="true">
            <i class="fa-solid fa-arrow-left text-[9px]"></i>
            <?php esc_html_e( 'prev', 'darkvibes' ); ?>
        </span>
        <?php endif; ?>

        <ul class="flex flex-wrap items-center justify-center gap-1">
            <?php
            $prev_page = null;
            foreach ( $page_set as $page ) {
                if ( null !== $prev_page && $page > $prev_page + 1 ) {
                    echo '<li><span class="px-1 text-[11px] font-black text-muted">&hellip;</span></li>';
                }
                echo darkvibes_pagination_item( $page, $current );
                $prev_page = $page;
            }
            ?>
        </ul>

        <?php if ( $next_url ) : ?>
        <a class="focus-mono inline-flex items-center gap-2 rounded-sharp border border-subtle bg-panel px-3 py-1.5 text-[11px] font-black uppercase tracking-wider text-accent hover:text-pop hover:border-pop/30 transition-colors"
           href="<?php echo esc_url( $next_url ); ?>">
            <?php esc_html_e( 'next', 'darkvibes' ); ?>
            <i class="fa-solid fa-arrow-right text-[9px]"></i>
        </a>
        <?php else : ?>
        <span class="pointer-events-none inline-flex items-center gap-2 rounded-sharp border border-subtle bg-panel px-3 py-1.5 text-[11px] font-black uppercase tracking-wider text-muted"
              aria-disabled="true">
            <?php esc_html_e( 'next', 'darkvibes' ); ?>
            <i class="fa-solid fa-arrow-right text-[9px]"></i>
        </span>
        <?php endif; ?>

    </nav>
    <?php
}
