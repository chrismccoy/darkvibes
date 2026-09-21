<?php
/**
 * Single post content markup.
 */

darkvibes_track_view( get_the_ID() );

$is_sticky     = is_sticky( get_the_ID() );
$cats          = get_the_category();
$first_cat     = ! empty( $cats ) ? $cats[0] : null;
$has_tags      = (bool) get_the_tags();
$read_time     = darkvibes_reading_time( get_the_ID() );
$comment_count = (int) get_comments_number();
$views         = darkvibes_get_views( get_the_ID() );
$is_featured   = has_tag( 'featured' );

$adjacent  = darkvibes_adjacent_posts();
$prev_post = $adjacent['prev'];
$next_post = $adjacent['next'];
?>
<article <?php post_class(); ?> id="post-<?php the_ID(); ?>">

    <header class="rounded-sharp border border-subtle bg-panel p-5 mb-4">

        <?php if ( $is_sticky || $is_featured ) : ?>
        <div class="mb-3 flex flex-wrap gap-1.5">
            <?php if ( $is_sticky ) : ?>
            <span class="inline-flex items-center gap-1.5 rounded-sharp border border-warm/30 bg-surface px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-warm">
                <i class="fa-solid fa-thumbtack text-[8px]"></i>
                <?php esc_html_e( 'pinned', 'darkvibes' ); ?>
            </span>
            <?php endif; ?>
            <?php if ( $is_featured ) : ?>
            <span class="inline-flex items-center gap-1.5 rounded-sharp border border-pop/30 bg-surface px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-pop">
                <i class="fa-solid fa-star text-[8px]"></i>
                <?php esc_html_e( 'featured', 'darkvibes' ); ?>
            </span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <h1 class="text-xl sm:text-2xl font-black text-bright leading-tight">
            <?php the_title(); ?>
        </h1>

        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
                <i class="fa-solid fa-user text-[9px] text-pop"></i>
                <a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"
                   class="text-accent hover:text-pop transition-colors">
                    <?php the_author(); ?>
                </a>
            </span>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
                <i class="fa-regular fa-calendar text-[9px] text-pop"></i>
                <time class="text-accent" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                    <?php echo esc_html( get_the_date( 'M j, Y' ) ); ?>
                </time>
            </span>
            <?php if ( $first_cat ) : ?>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
                <i class="fa-solid fa-folder text-[9px] text-warm"></i>
                <a href="<?php echo esc_url( get_category_link( $first_cat->term_id ) ); ?>"
                   class="text-accent hover:text-warm transition-colors">
                    <?php echo esc_html( $first_cat->name ); ?>
                </a>
            </span>
            <?php endif; ?>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
                <i class="fa-regular fa-clock text-[9px] text-pop"></i>
                <span class="text-accent"><?php echo esc_html( $read_time ); ?></span>
            </span>
            <?php if ( comments_open() || $comment_count > 0 ) : ?>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
                <i class="fa-regular fa-comment text-[9px] text-pop"></i>
                <a href="#comments" class="text-accent hover:text-pop transition-colors">
                    <?php
                    printf( esc_html( _n( '%d comment', '%d comments', $comment_count, 'darkvibes' ) ), $comment_count );
                    ?>
                </a>
            </span>
            <?php endif; ?>
            <?php if ( $views ) : ?>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
                <i class="fa-solid fa-eye text-[9px] text-pop"></i>
                <span class="text-accent"><?php echo esc_html( $views ); ?> <?php esc_html_e( 'views', 'darkvibes' ); ?></span>
            </span>
            <?php endif; ?>
        </div>

        <?php if ( $has_tags ) : ?>
        <div class="mt-3 flex flex-wrap gap-1.5">
            <?php darkvibes_the_tag_links( get_the_ID() ); ?>
        </div>
        <?php endif; ?>

    </header>

    <?php if ( has_post_thumbnail() ) : ?>
    <div class="mb-4 overflow-hidden rounded-sharp border border-subtle bg-panel">
        <?php the_post_thumbnail( 'large', [ 'class' => 'block w-full h-auto' ] ); ?>
    </div>
    <?php endif; ?>

    <div class="rounded-sharp border border-subtle bg-panel p-5 space-y-6 prose-content">
        <?php
        the_content();

        wp_link_pages( [
            'before'           => '<div class="mt-4 pt-4 border-t border-subtle flex flex-wrap items-center gap-1.5"><span class="text-[11px] font-black uppercase tracking-wider text-muted mr-2">' . esc_html__( 'pages:', 'darkvibes' ) . '</span>',
            'after'            => '</div>',
            'link_before'      => '<span class="inline-flex h-8 w-8 items-center justify-center rounded-sharp border border-subtle bg-surface text-[11px] font-black text-accent hover:text-pop hover:border-pop/30 transition-colors">',
            'link_after'       => '</span>',
            'next_or_number'   => 'number',
            'separator'        => '',
            'pagelink'         => '%',
            'echo'             => true,
        ] );
        ?>
    </div>

    <div class="mt-4 rounded-sharp border border-subtle bg-panel p-4 flex flex-col sm:flex-row items-center justify-between gap-3">

        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[11px] font-black uppercase tracking-wider text-muted mr-2">
                <?php esc_html_e( 'share:', 'darkvibes' ); ?>
            </span>
            <a href="https://x.com/intent/post?url=<?php echo rawurlencode( get_permalink() ); ?>&text=<?php echo rawurlencode( get_the_title() ); ?>"
               target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-sharp border border-subtle bg-surface px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-accent hover:text-pop hover:border-pop/30 transition-colors">
                <i class="fa-brands fa-x-twitter text-[9px]"></i>
                <?php esc_html_e( 'post', 'darkvibes' ); ?>
            </a>
            <a href="https://mastodonshare.com/?text=<?php echo rawurlencode( get_the_title() . ' ' . get_permalink() ); ?>"
               target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-sharp border border-subtle bg-surface px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-accent hover:text-blue-400 hover:border-blue-400/30 transition-colors">
                <i class="fa-brands fa-mastodon text-[9px]"></i>
                <?php esc_html_e( 'toot', 'darkvibes' ); ?>
            </a>
            <button type="button" onclick="navigator.clipboard && navigator.clipboard.writeText('<?php echo esc_js( get_permalink() ); ?>')"
                class="inline-flex items-center gap-1.5 rounded-sharp border border-subtle bg-surface px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-accent hover:text-green-400 hover:border-green-400/30 transition-colors">
                <i class="fa-solid fa-link text-[9px]"></i>
                <?php esc_html_e( 'copy', 'darkvibes' ); ?>
            </button>
            <a href="<?php bloginfo( 'rss2_url' ); ?>"
               class="inline-flex items-center gap-1.5 rounded-sharp border border-subtle bg-surface px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-accent hover:text-orange-400 hover:border-orange-400/30 transition-colors">
                <i class="fa-solid fa-rss text-[9px]"></i>
                <?php esc_html_e( 'rss', 'darkvibes' ); ?>
            </a>
        </div>

        <div class="flex gap-1.5">
            <?php if ( $prev_post ) : ?>
            <a href="<?php echo esc_url( get_permalink( $prev_post ) ); ?>"
               class="focus-mono inline-flex items-center gap-1.5 rounded-sharp border border-subtle bg-surface px-3 py-1.5 text-[10px] font-black uppercase tracking-wider text-accent hover:text-pop hover:border-pop/30 transition-colors">
                <i class="fa-solid fa-arrow-left text-[8px]"></i>
                <?php esc_html_e( 'prev post', 'darkvibes' ); ?>
            </a>
            <?php endif; ?>
            <?php if ( $next_post ) : ?>
            <a href="<?php echo esc_url( get_permalink( $next_post ) ); ?>"
               class="focus-mono inline-flex items-center gap-1.5 rounded-sharp border border-subtle bg-surface px-3 py-1.5 text-[10px] font-black uppercase tracking-wider text-accent hover:text-pop hover:border-pop/30 transition-colors">
                <?php esc_html_e( 'next post', 'darkvibes' ); ?>
                <i class="fa-solid fa-arrow-right text-[8px]"></i>
            </a>
            <?php endif; ?>
        </div>

    </div>

</article>
