<?php
/**
 * Single post template.
 */

get_header();
get_template_part( 'template-parts/breadcrumb' );
?>

<main class="mx-auto max-w-7xl px-4 py-6" id="main-content">
    <div class="flex flex-col lg:flex-row gap-6">

        <?php get_sidebar( 'single' ); ?>

        <div class="flex-1 min-w-0 order-1 lg:order-2">
            <?php
            while ( have_posts() ) :
                the_post();
                get_template_part( 'template-parts/content', 'single' );
                comments_template();
            endwhile;
            ?>
        </div>

    <?php get_footer(); ?>

