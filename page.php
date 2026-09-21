<?php
/**
 * Static page template.
 */

get_header();
get_template_part( 'template-parts/breadcrumb' );
?>

<main class="mx-auto max-w-7xl px-4 py-6" id="main-content">
    <div class="flex flex-col lg:flex-row gap-6">

        <?php get_sidebar(); ?>

        <div class="flex-1 min-w-0 order-1 lg:order-2">
            <?php while ( have_posts() ) : the_post(); ?>

            <article <?php post_class( 'rounded-sharp border border-subtle bg-panel' ); ?> id="post-<?php the_ID(); ?>">

                <header class="p-5 border-b border-subtle">
                    <h1 class="text-xl sm:text-2xl font-black text-bright leading-tight">
                        <?php the_title(); ?>
                    </h1>
                </header>

                <div class="p-5 space-y-4 prose-content">
                    <?php the_content(); ?>

                    <?php
                    wp_link_pages( [
                        'before' => '<div class="mt-4 flex flex-wrap gap-1.5"><span class="text-[11px] font-black uppercase tracking-wider text-muted mr-2">' . esc_html__( 'Pages:', 'darkvibes' ) . '</span>',
                        'after'  => '</div>',
                        'link_before' => '<span class="inline-flex h-8 w-8 items-center justify-center rounded-sharp border border-subtle bg-panel text-[11px] font-black text-accent hover:text-pop hover:border-pop/30 transition-colors">',
                        'link_after'  => '</span>',
                    ] );
                    ?>
                </div>

            </article>

            <?php if ( comments_open() || get_comments_number() ) :
                comments_template();
            endif; ?>

            <?php endwhile; ?>
        </div>

    <?php get_footer(); ?>
