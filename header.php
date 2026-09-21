<?php
/**
 * Site header
 */
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover" />
    <meta name="theme-color" content="#09090b" />
    <?php wp_head(); ?>
</head>

<body <?php body_class( 'min-h-screen bg-surface font-mono text-bright scanline' ); ?>>
<?php wp_body_open(); ?>

<nav class="sticky top-0 z-50 border-b border-subtle bg-surface/90 backdrop-blur-md" aria-label="<?php esc_attr_e( 'Primary navigation', 'darkvibes' ); ?>">
    <div class="mx-auto max-w-7xl px-4">
        <div class="flex items-center justify-between py-3">

            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"
               title="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"
               class="group inline-flex items-center gap-3 w-fit">
                <?php if ( has_custom_logo() ) : ?>
                    <?php echo wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'full', false, [ 'class' => 'custom-logo h-8 w-auto max-w-none rounded-sharp', 'alt' => '' ] ); ?>
                <?php else : ?>
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-sharp bg-pop text-surface text-xs font-black">
                    <?php echo esc_html( mb_strtoupper( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ) ); ?>
                </span>
                <?php endif; ?>
                <span class="text-lg sm:text-xl font-black tracking-tighter">
                    <?php
                    $site_name = get_bloginfo( 'name' );
                    $dot_pos   = strpos( $site_name, '.' );
                    if ( false !== $dot_pos ) {
                        echo '<span class="text-bright">' . esc_html( substr( $site_name, 0, $dot_pos ) ) . '</span>';
                        echo '<span class="text-pop">' . esc_html( substr( $site_name, $dot_pos ) ) . '</span>';
                    } else {
                        echo '<span class="text-bright">' . esc_html( $site_name ) . '</span>';
                    }
                    ?>
                </span>
                <span class="hidden sm:inline-block h-1.5 w-1.5 rounded-full bg-pop animate-pulse"></span>
            </a>

            <?php
            wp_nav_menu( [
                'theme_location' => 'primary',
                'menu_id'        => 'primary-menu',
                'container'      => false,
                'items_wrap'     => '<ul id="%1$s" class="flex flex-wrap items-center gap-1.5">%3$s</ul>',
                'walker'         => new Darkvibes_Nav_Walker(),
                'fallback_cb'    => 'darkvibes_primary_nav_fallback',
            ] );
            ?>

        </div>
    </div>
</nav>
