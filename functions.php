<?php
/**
 * DarkVibes theme functions.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once get_template_directory() . '/inc/constants.php';
require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/user-profile.php';
require_once get_template_directory() . '/inc/class-darkvibes-nav-walker.php';
require_once get_template_directory() . '/inc/register-widgets.php';
require_once get_template_directory() . '/inc/shortcodes.php';
require_once get_template_directory() . '/inc/cli.php';

/**
 * Returns a cache-busting version string for a theme asset.
 */
function darkvibes_asset_version( string $relative_path, string $fallback = DARKVIBES_VERSION ): string {
    $absolute = get_template_directory() . '/' . ltrim( $relative_path, '/' );
    if ( file_exists( $absolute ) ) {
        $mtime = filemtime( $absolute );
        if ( false !== $mtime ) {
            return (string) $mtime;
        }
    }
    return $fallback;
}

/**
 * Whether a vendored copy of Font Awesome is present in the theme.
 */
function darkvibes_has_local_fontawesome(): bool {
    static $exists = null;

    if ( null === $exists ) {
        $exists = file_exists( get_template_directory() . '/' . DARKVIBES_FONTAWESOME_PATH );
    }

    return $exists;
}

/**
 * Performs initial theme setup
 */
function darkvibes_setup(): void {
    $GLOBALS['content_width'] = DARKVIBES_CONTENT_WIDTH;

    load_theme_textdomain( 'darkvibes', get_template_directory() . '/languages' );

    add_theme_support( 'title-tag' );

    add_theme_support( 'post-thumbnails' );

    add_theme_support( 'html5', [
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
        'navigation-widgets',
    ] );

    add_theme_support( 'automatic-feed-links' );

    add_theme_support( 'custom-logo', [
        'height'      => DARKVIBES_LOGO_HEIGHT,
        'width'       => DARKVIBES_LOGO_WIDTH,
        'flex-width'  => true,
        'flex-height' => true,
    ] );

    register_nav_menus( [
        'primary' => esc_html__( 'Primary Navigation', 'darkvibes' ),
    ] );
}

add_action( 'after_setup_theme', 'darkvibes_setup' );

/**
 * Enqueues all front-end styles and scripts.
 */
function darkvibes_enqueue_assets(): void {

    wp_enqueue_style(
        'darkvibes-style',
        get_template_directory_uri() . '/assets/css/style.css',
        [],
        darkvibes_asset_version( 'assets/css/style.css' )
    );

    if ( darkvibes_has_local_fontawesome() ) {
        wp_enqueue_style(
            'darkvibes-fontawesome',
            get_template_directory_uri() . '/' . DARKVIBES_FONTAWESOME_PATH,
            [],
            darkvibes_asset_version( DARKVIBES_FONTAWESOME_PATH, DARKVIBES_FONTAWESOME_VERSION )
        );
    } else {
        wp_enqueue_style(
            'darkvibes-fontawesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/' . DARKVIBES_FONTAWESOME_VERSION . '/css/all.min.css',
            [],
            DARKVIBES_FONTAWESOME_VERSION
        );
        add_filter( 'style_loader_tag', 'darkvibes_async_fontawesome', 10, 2 );
    }

    wp_enqueue_script(
        'darkvibes-theme',
        get_template_directory_uri() . '/assets/js/theme.js',
        [],
        darkvibes_asset_version( 'assets/js/theme.js' ),
        [
            'strategy'  => 'defer',
            'in_footer' => true,
        ]
    );

    if ( is_singular() && comments_open() ) {
        wp_enqueue_script( 'comment-reply' );
    }
}

add_action( 'wp_enqueue_scripts', 'darkvibes_enqueue_assets' );

/**
 * Rewrites the Font Awesome <link> tag to load asynchronously with a noscript fallback.
 */
function darkvibes_async_fontawesome( string $tag, string $handle ): string {
    if ( 'darkvibes-fontawesome' !== $handle ) {
        return $tag;
    }

    $async_tag = preg_replace(
        '/(\s)rel=(["\'])stylesheet\2/',
        '$1rel=$2stylesheet$2 media=$2print$2 onload="this.media=\'all\'"',
        $tag,
        1
    );

    if ( null === $async_tag || $async_tag === $tag ) {
        return $tag;
    }

    return $async_tag . '<noscript>' . $tag . '</noscript>';
}

/**
 * Adds a preconnect hint for the Font Awesome CDN when it is in use.
 */
function darkvibes_resource_hints( array $urls, string $relation ): array {
    if ( 'preconnect' !== $relation ) {
        return $urls;
    }
    if ( ! wp_style_is( 'darkvibes-fontawesome', 'enqueued' ) ) {
        return $urls;
    }

    $registered = wp_styles()->registered ?? [];
    if ( ! isset( $registered['darkvibes-fontawesome']->src ) ) {
        return $urls;
    }

    if ( false !== strpos( (string) $registered['darkvibes-fontawesome']->src, 'cdnjs.cloudflare.com' ) ) {
        $urls[] = [
            'href'        => 'https://cdnjs.cloudflare.com',
            'crossorigin' => 'anonymous',
        ];
    }

    return $urls;
}
add_filter( 'wp_resource_hints', 'darkvibes_resource_hints', 10, 2 );

/**
 * Schedules the hourly cron event that flushes buffered view counts.
 */
function darkvibes_schedule_view_flush(): void {
    if ( ! wp_next_scheduled( DARKVIBES_VIEW_FLUSH_HOOK ) ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', DARKVIBES_VIEW_FLUSH_HOOK );
    }
}
add_action( 'after_switch_theme', 'darkvibes_schedule_view_flush' );

/**
 * Removes the scheduled flush event when the theme is switched away.
 */
function darkvibes_unschedule_view_flush(): void {
    $timestamp = wp_next_scheduled( DARKVIBES_VIEW_FLUSH_HOOK );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, DARKVIBES_VIEW_FLUSH_HOOK );
    }
}
add_action( 'switch_theme', 'darkvibes_unschedule_view_flush' );

/**
 * Registers the theme's widget areas
 */
function darkvibes_register_sidebars(): void {

    register_sidebar( [
        'id'            => 'darkvibes-primary-sidebar',
        'name'          => esc_html__( 'Primary Sidebar', 'darkvibes' ),
        'description'   => esc_html__( 'Widgets shown on the blog index, archive, and search pages (left column).', 'darkvibes' ),
        'before_widget' => '',
        'after_widget'  => '',
        'before_title'  => '',
        'after_title'   => '',
    ] );

    register_sidebar( [
        'id'            => 'darkvibes-single-sidebar',
        'name'          => esc_html__( 'Single Post Sidebar', 'darkvibes' ),
        'description'   => esc_html__( 'Widgets shown on individual post pages (left column). Recommended: TOC, Author Bio, Related Posts, Tags, Newsletter.', 'darkvibes' ),
        'before_widget' => '',
        'after_widget'  => '',
        'before_title'  => '',
        'after_title'   => '',
    ] );
}

add_action( 'widgets_init', 'darkvibes_register_sidebars' );

/**
 * Forces comment pagination on for front-end requests.
 */
function darkvibes_force_comment_paging( $value ) {
    return is_admin() ? $value : true;
}

add_filter( 'option_page_comments', 'darkvibes_force_comment_paging' );

/**
 * Supplies a sane comments-per-page value on the front end.
 */
function darkvibes_comments_per_page( $value ) {
    if ( is_admin() ) {
        return $value;
    }

    return (int) $value > 0 ? (int) $value : DARKVIBES_COMMENTS_PER_PAGE;
}

add_filter( 'option_comments_per_page', 'darkvibes_comments_per_page' );

/**
 * Renders a single comment as a themed card.
 */
function darkvibes_comment_callback( WP_Comment $comment, array $args, int $depth ): void {
    $author         = get_comment_author( $comment );
    $author_url     = get_comment_author_url( $comment );
    $date           = get_comment_date( 'M j, Y', $comment ) . ' · ' . get_comment_time( 'g:i A', false, false, $comment );
    $post_author_id = (int) get_post_field( 'post_author', get_queried_object_id() );
    $is_author      = ( (int) $comment->user_id && (int) $comment->user_id === $post_author_id );
    $colour         = darkvibes_avatar_color( $author );
    $initial        = strtoupper( mb_substr( $author, 0, 1 ) );
    $is_child       = $depth > 1;
    $border_class   = $is_author ? 'border-warm/30' : 'border-subtle';
    ?>
    <div <?php comment_class( '', $comment ); ?> id="comment-<?php comment_ID(); ?>">
        <?php if ( $is_child ) : ?>
        <div class="ml-6 sm:ml-10 mt-2">
        <?php endif; ?>
        <div class="rounded-sharp border <?php echo esc_attr( $border_class ); ?> bg-panel p-3 hover:border-pop/15 transition-colors">
            <div class="flex items-start gap-3">
                <div class="h-8 w-8 flex-none rounded-sharp <?php echo esc_attr( $colour ); ?> flex items-center justify-center text-surface text-xs font-black">
                    <?php echo esc_html( $initial ); ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <?php if ( $author_url ) : ?>
                        <a href="<?php echo esc_url( $author_url ); ?>" class="text-[12px] font-black text-bright hover:text-pop transition-colors"><?php echo esc_html( $author ); ?></a>
                        <?php else : ?>
                        <span class="text-[12px] font-black text-bright"><?php echo esc_html( $author ); ?></span>
                        <?php endif; ?>

                        <?php if ( $is_author ) : ?>
                        <span class="rounded-sharp bg-warm/20 border border-warm/30 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-warm"><?php esc_html_e( 'author', 'darkvibes' ); ?></span>
                        <?php endif; ?>

                        <?php if ( '0' === $comment->comment_approved ) : ?>
                        <span class="rounded-sharp bg-surface border border-subtle px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-muted"><?php esc_html_e( 'pending', 'darkvibes' ); ?></span>
                        <?php endif; ?>

                        <span class="text-[10px] font-semibold text-muted">
                            <i class="fa-regular fa-clock text-[8px] mr-1"></i><?php echo esc_html( $date ); ?>
                        </span>
                    </div>

                    <div class="mt-2 text-[12px] font-semibold text-accent leading-relaxed">
                        <?php comment_text(); ?>
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center gap-3">
                        <?php
                        comment_reply_link( array_merge( $args, [
                            'reply_text' => '<i class="fa-solid fa-reply text-[9px]"></i> ' . esc_html__( 'reply', 'darkvibes' ),
                            'before'     => '',
                            'after'      => '',
                            'depth'      => $depth,
                            'max_depth'  => $args['max_depth'] ?? get_option( 'thread_comments_depth', 5 ),
                            'add_below'  => 'comment',
                            'respond_id' => 'reply',
                            'class'      => 'inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider text-muted hover:text-pop transition-colors',
                        ] ), $comment );
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <?php if ( $is_child ) : ?>
        </div>
        <?php endif; ?>
    <?php
}

/**
 * Appends DarkVibes-specific classes to the <body> element.
 */
function darkvibes_body_classes( array $classes ): array {
    if ( is_singular() ) {
        $classes[] = 'darkvibes-singular';
    }
    if ( is_single() ) {
        $classes[] = 'darkvibes-single';
    }
    if ( is_archive() || is_home() ) {
        $classes[] = 'darkvibes-archive';
    }
    return $classes;
}

add_filter( 'body_class', 'darkvibes_body_classes' );

/**
 * Returns the word count used when auto-generating post excerpts.
 */
function darkvibes_excerpt_length(): int {
    return DARKVIBES_EXCERPT_WORDS;
}

add_filter( 'excerpt_length', 'darkvibes_excerpt_length' );

/**
 * Returns the string appended to auto-generated excerpts when content is trimmed.
 */
function darkvibes_excerpt_more(): string {
    return '&hellip;';
}

add_filter( 'excerpt_more', 'darkvibes_excerpt_more' );

add_filter( 'the_excerpt',     'strip_shortcodes' );
add_filter( 'get_the_excerpt', 'strip_shortcodes' );

/**
 * Outputs a minimal fallback navigation when no primary menu has been assigned.
 */
function darkvibes_primary_nav_fallback(): void {
    ?>
    <ul class="flex flex-wrap items-center gap-1.5">
        <li>
            <a class="inline-flex items-center gap-2 rounded-sharp bg-pop px-3 py-1.5 text-[11px] font-black uppercase tracking-wider text-surface"
               href="<?php echo esc_url( home_url( '/' ) ); ?>">
                <i class="fa-solid fa-house text-[9px]"></i>
                <?php esc_html_e( 'home', 'darkvibes' ); ?>
            </a>
        </li>
    </ul>
    <?php
}

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
