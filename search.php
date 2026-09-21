<?php
/**
 * Search results template.
 */

get_header();
get_template_part( 'template-parts/hero' );
?>

<main class="mx-auto max-w-7xl px-4 py-6" id="main-content">
    <div class="flex flex-col lg:flex-row gap-6">

        <?php get_sidebar(); ?>

        <div class="flex-1 min-w-0 order-1 lg:order-2">

            <section class="rounded-sharp border border-subtle bg-panel p-4 mb-4">
                <div>
                    <h1 class="text-sm font-black text-bright">
                        <span class="text-pop">$</span> grep <span class="text-muted">
                            -r &ldquo;<?php echo esc_html( get_search_query() ); ?>&rdquo;
                        </span>
                    </h1>
                    <p class="mt-0.5 text-[11px] font-semibold text-muted">
                        <?php
                        global $wp_query;
                        printf(
                            _n( '%1$d result for &ldquo;%2$s&rdquo;', '%1$d results for &ldquo;%2$s&rdquo;', $wp_query->found_posts, 'darkvibes' ),
                            (int) $wp_query->found_posts,
                            esc_html( get_search_query() )
                        );
                        ?>
                    </p>
                </div>
            </section>

            <?php if ( have_posts() ) : ?>
            <div class="space-y-3">
                <?php while ( have_posts() ) : the_post(); ?>
                    <?php get_template_part( 'template-parts/content' ); ?>
                <?php endwhile; ?>
            </div>

            <?php darkvibes_pagination(); ?>

            <?php else : ?>
            <div class="rounded-sharp border border-subtle bg-panel p-8 text-center">
                <p class="text-sm font-black text-muted mb-3">
                    <span class="text-pop">$</span> <?php esc_html_e( 'no results found', 'darkvibes' ); ?>
                </p>
                <p class="text-[12px] font-semibold text-muted mb-4">
                    <?php esc_html_e( 'Try a different search term or browse by category.', 'darkvibes' ); ?>
                </p>
            </div>
            <?php endif; ?>

        </div>
    <?php get_footer(); ?>
