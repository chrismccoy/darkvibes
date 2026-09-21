<?php
/**
 * Primary sidebar — used on index, archive, and search pages.
 */

if ( ! is_active_sidebar( 'darkvibes-primary-sidebar' ) ) {
    return;
}
?>
<aside class="w-full lg:w-72 flex-none order-2 lg:order-1" role="complementary" aria-label="<?php esc_attr_e( 'Primary sidebar', 'darkvibes' ); ?>">
    <div class="sidebar-sticky space-y-4">
        <?php dynamic_sidebar( 'darkvibes-primary-sidebar' ); ?>
    </div>
</aside>
