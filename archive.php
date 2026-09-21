<?php
/**
 * Archive template — date, category, tag, author archives.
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
                        <span class="text-pop">$</span> ls
                        <span class="text-muted">
                            <?php
                            if ( is_category() ) {
                                $path = '/' . strtolower( single_cat_title( '', false ) );
                            } elseif ( is_tag() ) {
                                $path = '/' . strtolower( single_tag_title( '', false ) );
                            } elseif ( is_author() ) {
                                $path = '/' . strtolower( get_the_author() );
                            } elseif ( is_year() ) {
                                $path = '/' . get_the_date( 'Y' );
                            } elseif ( is_month() ) {
                                $path = '/' . get_the_date( 'Y/m' );
                            } elseif ( is_day() ) {
                                $path = '/' . get_the_date( 'Y/m/d' );
                            } else {
                                $path = '/' . strtolower( wp_strip_all_tags( get_the_archive_title() ) );
                            }
                            echo esc_html( $path );
                            ?>
                        </span>
                    </h1>
                    <?php
                    $description = get_the_archive_description();
                    if ( $description ) :
                    ?>
                    <p class="mt-0.5 text-[11px] font-semibold text-muted">
                        <?php echo wp_kses_post( $description ); ?>
                    </p>
                    <?php endif; ?>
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
                <p class="text-sm font-black text-muted">
                    <span class="text-pop">$</span> <?php esc_html_e( 'no posts found', 'darkvibes' ); ?>
                </p>
            </div>
            <?php endif; ?>

        </div>
    <?php get_footer(); ?>
