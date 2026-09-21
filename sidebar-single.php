<?php
/**
 * Single post sidebar.
 */

if ( ! is_active_sidebar( 'darkvibes-single-sidebar' ) ) {
    return;
}
?>
<aside class="w-full lg:w-72 flex-none order-2 lg:order-1" role="complementary" aria-label="<?php esc_attr_e( 'Post sidebar', 'darkvibes' ); ?>">
    <div class="sidebar-sticky space-y-4">
        <?php dynamic_sidebar( 'darkvibes-single-sidebar' ); ?>
    </div>
</aside>
