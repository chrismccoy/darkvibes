<?php
/**
 * WP-CLI commands for DarkVibes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * Primes the derived per-post data that the theme normally writes on save_post.
 *
 * Both the reading-time estimate and the table of contents have on-demand
 * fallbacks for posts that pre-date those primers. The fallbacks are cached, but
 * they still cost a word count or a full block render the first time each post
 * is viewed after the cache rotates. Running this once after upgrading the theme
 * retires the fallbacks entirely:
 *
 *     wp darkvibes backfill
 *     wp darkvibes backfill --batch=250
 */
function darkvibes_cli_backfill( array $args, array $assoc_args ): void {
    $batch_size = max( 1, (int) ( $assoc_args['batch'] ?? 100 ) );
    $paged      = 1;
    $total      = 0;

    while ( true ) {
        $query = new WP_Query( [
            'post_type'              => 'post',
            'post_status'            => [ 'publish', 'future', 'draft', 'pending', 'private' ],
            'posts_per_page'         => $batch_size,
            'paged'                  => $paged,
            'fields'                 => 'ids',
            'orderby'                => 'ID',
            'order'                  => 'ASC',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ] );

        if ( empty( $query->posts ) ) {
            break;
        }

        foreach ( $query->posts as $post_id ) {
            darkvibes_prime_reading_time_cache( (int) $post_id );
            darkvibes_prime_toc_cache( (int) $post_id );
            ++$total;
        }

        darkvibes_cli_free_memory();

        WP_CLI::log( sprintf( 'Primed %d posts...', $total ) );
        ++$paged;
    }

    WP_CLI::success( sprintf( 'Backfilled derived data for %d posts.', $total ) );
}

/**
 * Drops the runtime caches that grow across a long-running CLI loop.
 */
function darkvibes_cli_free_memory(): void {
    global $wpdb, $wp_object_cache;

    if ( isset( $wpdb->queries ) ) {
        $wpdb->queries = [];
    }

    if ( ! is_object( $wp_object_cache ) ) {
        return;
    }

    foreach ( [ 'cache', 'group_ops', 'stats', 'memcache_debug' ] as $property ) {
        if ( property_exists( $wp_object_cache, $property ) ) {
            $wp_object_cache->$property = [];
        }
    }

    if ( method_exists( $wp_object_cache, '__remoteset' ) ) {
        $wp_object_cache->__remoteset();
    }
}

WP_CLI::add_command( 'darkvibes backfill', 'darkvibes_cli_backfill' );
