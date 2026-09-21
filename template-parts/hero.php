<?php
/**
 * Hero section with search form and category badges.
 * Shown on the blog index and archive pages.
 */
?>
<header class="border-b border-subtle">
    <div class="mx-auto max-w-7xl px-4 py-6">
        <div class="mx-auto max-w-2xl text-center">

            <?php
            $color_map = [
                'accent' => 'text-accent',
                'pop'    => 'text-pop',
                'warm'   => 'text-warm',
            ];

            $badges = [];
            for ( $i = 1; $i <= 4; $i++ ) {
                $label = get_theme_mod( "darkvibes_badge_{$i}_label", [ 'guides', 'reviews', 'tutorials', '' ][ $i - 1 ] );
                if ( '' === trim( $label ) ) continue;
                $badges[] = [
                    'label' => $label,
                    'color' => get_theme_mod( "darkvibes_badge_{$i}_color", [ 'accent', 'pop', 'warm', 'accent' ][ $i - 1 ] ),
                    'icon'  => get_theme_mod( "darkvibes_badge_{$i}_icon",  [ '', 'bolt', 'wand-magic-sparkles', '' ][ $i - 1 ] ),
                ];
            }

            if ( $badges ) :
            ?>
            <div class="inline-flex flex-wrap items-center justify-center gap-1.5 text-muted mb-4">
                <?php foreach ( $badges as $idx => $badge ) :
                    $color_class = $color_map[ $badge['color'] ] ?? 'text-accent';
                    if ( $idx > 0 ) echo '<span class="text-subtle text-xs">/</span>';
                ?>
                <span class="rounded-sharp bg-panel border border-subtle px-2 py-1 text-[10px] font-bold uppercase tracking-widest <?php echo esc_attr( $color_class ); ?>">
                    <?php if ( $badge['icon'] ) : ?>
                    <i class="fa-solid fa-<?php echo esc_attr( $badge['icon'] ); ?> mr-1 text-[8px]"></i>
                    <?php endif; ?>
                    <?php echo esc_html( $badge['label'] ); ?>
                </span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form role="search" method="GET" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                <div class="flex flex-col gap-2 sm:flex-row sm:gap-2">
                    <label class="sr-only" for="darkvibes-hero-search"><?php esc_html_e( 'Search', 'darkvibes' ); ?></label>
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input
                            id="darkvibes-hero-search"
                            name="s"
                            placeholder="<?php esc_attr_e( 'search articles...', 'darkvibes' ); ?>"
                            class="focus-mono w-full rounded-sharp border border-subtle bg-panel px-10 py-2.5 text-sm font-semibold text-bright placeholder:text-muted"
                            type="search"
                            value="<?php echo esc_attr( get_search_query() ); ?>"
                            autocomplete="off"
                        />
                    </div>
                    <button
                        type="submit"
                        class="focus-mono inline-flex items-center justify-center gap-2 rounded-sharp bg-pop px-5 py-2.5 text-xs font-black uppercase tracking-wider text-surface hover:bg-cyan-300 active:bg-cyan-400 transition-colors"
                    >
                        <i class="fa-solid fa-arrow-right-long text-[10px]"></i>
                        <?php esc_html_e( 'search', 'darkvibes' ); ?>
                    </button>
                </div>
            </form>

        </div>
    </div>
</header>
