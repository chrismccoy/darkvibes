<?php
/**
 * Post card used in the blog index, archive, and search loops.
 */

$is_sticky  = is_sticky( get_the_ID() );
$cats       = get_the_category();
$first_cat  = ! empty( $cats ) ? $cats[0] : null;
$has_tags   = (bool) get_the_tags();
$excerpt    = has_excerpt() ? get_the_excerpt() : wp_trim_words( strip_shortcodes( get_the_content() ), DARKVIBES_EXCERPT_WORDS, '&hellip;' );
$read_time  = darkvibes_reading_time( get_the_ID() );
$comment_count = (int) get_comments_number();
?>
<article <?php post_class( 'group rounded-sharp border border-subtle bg-panel p-4 hover:border-pop/20 transition-colors' ); ?> id="post-<?php the_ID(); ?>">

    <?php if ( $is_sticky ) : ?>
    <div class="mb-2">
        <span class="inline-flex items-center gap-1.5 rounded-sharp border border-warm/30 bg-surface px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-warm">
            <i class="fa-solid fa-thumbtack text-[8px]"></i>
            <?php esc_html_e( 'pinned', 'darkvibes' ); ?>
        </span>
    </div>
    <?php endif; ?>

    <?php if ( has_post_thumbnail() ) : ?>
    <a href="<?php the_permalink(); ?>" class="block mb-3 overflow-hidden rounded-sharp border border-subtle" tabindex="-1" aria-hidden="true">
        <?php the_post_thumbnail( 'medium_large', [ 'class' => 'block w-full h-auto', 'alt' => '' ] ); ?>
    </a>
    <?php endif; ?>

    <h2 class="text-base font-black text-bright leading-snug">
        <a href="<?php the_permalink(); ?>" class="hover:text-pop transition-colors">
            <?php the_title(); ?>
        </a>
    </h2>

    <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5">
        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
            <i class="fa-solid fa-user text-[9px] text-pop"></i>
            <span class="text-accent"><?php the_author(); ?></span>
        </span>
        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
            <i class="fa-regular fa-calendar text-[9px] text-pop"></i>
            <span class="text-accent"><?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></span>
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
        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-muted">
            <i class="fa-regular fa-comment text-[9px] text-pop"></i>
            <span class="text-accent"><?php echo esc_html( $comment_count ); ?></span>
        </span>
    </div>

    <p class="mt-3 text-[12px] font-semibold text-muted leading-relaxed line-clamp-3">
        <?php echo esc_html( $excerpt ); ?>
    </p>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
        <?php if ( $has_tags ) : ?>
        <div class="flex flex-wrap gap-1.5">
            <?php darkvibes_the_tag_links( get_the_ID(), 3 ); ?>
        </div>
        <?php else : ?>
        <div></div>
        <?php endif; ?>

        <a href="<?php the_permalink(); ?>"
           class="focus-mono inline-flex items-center gap-1.5 rounded-sharp bg-pop px-3 py-1.5 text-[10px] font-black uppercase tracking-wider text-surface hover:bg-cyan-300 transition-colors">
            <?php esc_html_e( 'read more', 'darkvibes' ); ?>
            <i class="fa-solid fa-arrow-right text-[8px]"></i>
        </a>
    </div>

</article>
