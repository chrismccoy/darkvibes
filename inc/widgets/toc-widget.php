<?php
/**
 * TOC widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Meta key holding the pre-parsed table of contents for a post.
 */
const DARKVIBES_TOC_META_KEY = '_darkvibes_toc';

/**
 * Parses H2 headings out of raw post content.
 */
function darkvibes_parse_toc_headings( string $post_content ): array {
    $content = do_blocks( $post_content );

    if ( empty( $content ) ) {
        return [];
    }

    $dom = new DOMDocument();
    libxml_use_internal_errors( true );
    $dom->loadHTML( '<?xml encoding="UTF-8">' . $content );
    libxml_clear_errors();

    $toc_items = [];
    foreach ( $dom->getElementsByTagName( 'h2' ) as $heading ) {
        $raw_text = wp_strip_all_tags( $heading->textContent );
        $text     = trim( preg_replace( '/^#\s*/', '', $raw_text ) );

        if ( '' === $text ) {
            continue;
        }

        $toc_items[] = [
            'anchor' => $heading->getAttribute( 'id' ),
            'text'   => $text,
        ];
    }

    return $toc_items;
}

/**
 * Returns the table of contents for a post without parsing it on the frontend.
 */
function darkvibes_get_toc_items( WP_Post $post ): array {
    $hash   = md5( $post->post_content );
    $stored = get_post_meta( $post->ID, DARKVIBES_TOC_META_KEY, true );

    if ( is_array( $stored )
        && isset( $stored['hash'], $stored['items'] )
        && $stored['hash'] === $hash
    ) {
        return (array) $stored['items'];
    }

    $cache_key = 'toc_' . $post->ID . '_' . $hash;
    $cached    = wp_cache_get( $cache_key, 'darkvibes_derived' );

    if ( is_array( $cached ) ) {
        return $cached;
    }

    $items = darkvibes_parse_toc_headings( $post->post_content );

    wp_cache_set( $cache_key, $items, 'darkvibes_derived', DARKVIBES_DERIVED_CACHE_TTL );

    return $items;
}

/**
 * Parses and stores a post's table of contents when it is saved, so the widget
 * never has to render the block tree on a frontend request.
 */
function darkvibes_prime_toc_cache( int $post_id ): void {
    if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
        return;
    }

    $post = get_post( $post_id );
    if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
        return;
    }

    $hash   = md5( $post->post_content );
    $stored = get_post_meta( $post_id, DARKVIBES_TOC_META_KEY, true );

    if ( is_array( $stored ) && ( $stored['hash'] ?? '' ) === $hash ) {
        return;
    }

    update_post_meta(
        $post_id,
        DARKVIBES_TOC_META_KEY,
        [
            'hash'  => $hash,
            'items' => darkvibes_parse_toc_headings( $post->post_content ),
        ]
    );
}

add_action( 'save_post', 'darkvibes_prime_toc_cache' );

class Darkvibes_TOC_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_toc';
    protected string $widget_name        = 'DarkVibes — Table of Contents';
    protected string $widget_description = 'Auto-generates TOC from post H2 headings ($ cat toc.md). Use in Single Sidebar.';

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

        $toc_items = darkvibes_get_toc_items( $post );

        if ( empty( $toc_items ) ) {
            return;
        }

        echo $args['before_widget'];
        darkvibes_widget_open();
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-pop mb-3">
            <span class="text-muted">$</span> cat <span class="text-accent">toc.md</span>
        </h3>
        <ul class="space-y-1">
            <?php foreach ( $toc_items as $item ) : ?>
            <li>
                <?php if ( $item['anchor'] ) : ?>
                <a href="#<?php echo esc_attr( $item['anchor'] ); ?>"
                   class="flex items-center gap-2 rounded-sharp px-2 py-1.5 text-[11px] font-bold text-accent hover:text-pop hover:bg-surface transition-colors">
                    <i class="fa-solid fa-angle-right text-[8px] text-muted"></i>
                    <?php echo esc_html( $item['text'] ); ?>
                </a>
                <?php else : ?>
                <span class="flex items-center gap-2 px-2 py-1.5 text-[11px] font-bold text-muted">
                    <i class="fa-solid fa-angle-right text-[8px]"></i>
                    <?php echo esc_html( $item['text'] ); ?>
                </span>
                <?php endif; ?>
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
        echo '<p>' . esc_html__( 'Auto-generates from H2 headings that have an id="" attribute. Add to the Single Post Sidebar.', 'darkvibes' ) . '</p>';
    }

    /**
     * Returns the existing instance unchanged — this widget has no saved settings.
     */
    public function update( $new_instance, $old_instance ): array {
        return $old_instance;
    }
}
