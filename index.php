<?php
/**
 * Main blog index template.
 */

get_header();
get_template_part( 'template-parts/hero' );
?>

<main class="mx-auto max-w-7xl px-4 py-6" id="main-content">
    <div class="flex flex-col lg:flex-row gap-6">

        <?php get_sidebar(); ?>

        <div class="flex-1 min-w-0 order-1 lg:order-2">

            <section class="rounded-sharp border border-subtle bg-panel p-4 mb-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-sm font-black text-bright">
                            <span class="text-pop">$</span> ls <span class="text-muted">/blog/latest</span>
                        </h1>
                        <p class="mt-0.5 text-[11px] font-semibold text-muted">
                            <?php
                            $total_posts = darkvibes_published_post_count();
                            printf( esc_html( _n( '%d article published', '%d articles published', $total_posts, 'darkvibes' ) ), $total_posts );
                            ?>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <a href="<?php echo esc_url( home_url( '/' ) ); ?>"
                           class="focus-mono inline-flex items-center gap-2 rounded-sharp bg-pop px-3 py-1.5 text-[11px] font-black uppercase tracking-wider text-surface">
                            <i class="fa-solid fa-clock text-[9px]"></i>
                            <?php esc_html_e( 'latest', 'darkvibes' ); ?>
                        </a>
                    </div>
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
                <p class="text-sm font-black text-muted mb-2">
                    <span class="text-pop">$</span> <?php esc_html_e( 'no posts found', 'darkvibes' ); ?>
                </p>
                <p class="text-[12px] font-semibold text-muted">
                    <?php esc_html_e( 'Nothing has been published yet. Check back soon!', 'darkvibes' ); ?>
                </p>
            </div>

            <?php endif; ?>

        </div>

    <?php get_footer(); ?>
