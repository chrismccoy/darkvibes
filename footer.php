<?php
/**
 * Site footer
 */
?>
    </div>
</main>

<footer class="border-t border-subtle bg-panel mt-6" role="contentinfo">
    <div class="mx-auto max-w-7xl px-4 py-6">
        <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p class="text-[11px] font-semibold text-muted">
                &copy; <?php echo esc_html( date( 'Y' ) ); ?>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="font-black text-accent hover:text-pop transition-colors">
                    <?php bloginfo( 'name' ); ?>
                </a>
                &mdash; <?php esc_html_e( 'all rights reserved', 'darkvibes' ); ?>
            </p>
            <div class="flex items-center gap-3 text-muted">
                <?php $twitter_url = get_theme_mod( 'darkvibes_twitter_url', '' ); if ( $twitter_url ) : ?>
                <a class="hover:text-bright transition-colors" href="<?php echo esc_url( $twitter_url ); ?>" aria-label="<?php esc_attr_e( 'X (Twitter)', 'darkvibes' ); ?>" rel="noopener noreferrer">
                    <i class="fa-brands fa-x-twitter text-sm"></i>
                </a>
                <?php endif; ?>
                <?php $github_url = get_theme_mod( 'darkvibes_github_url', '' ); if ( $github_url ) : ?>
                <a class="hover:text-bright transition-colors" href="<?php echo esc_url( $github_url ); ?>" aria-label="<?php esc_attr_e( 'GitHub', 'darkvibes' ); ?>" rel="noopener noreferrer">
                    <i class="fa-brands fa-github text-sm"></i>
                </a>
                <?php endif; ?>
                <?php $mastodon_url = get_theme_mod( 'darkvibes_mastodon_url', '' ); if ( $mastodon_url ) : ?>
                <a class="hover:text-bright transition-colors" href="<?php echo esc_url( $mastodon_url ); ?>" aria-label="<?php esc_attr_e( 'Mastodon', 'darkvibes' ); ?>" rel="noopener noreferrer me">
                    <i class="fa-brands fa-mastodon text-sm"></i>
                </a>
                <?php endif; ?>
                <a class="hover:text-orange-400 transition-colors" href="<?php bloginfo( 'rss2_url' ); ?>" aria-label="<?php esc_attr_e( 'RSS Feed', 'darkvibes' ); ?>">
                    <i class="fa-solid fa-rss text-sm"></i>
                </a>
            </div>
        </div>
    </div>
</footer>

<div class="lightbox-overlay" id="darkvibes-lightbox" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Image lightbox', 'darkvibes' ); ?>">
    <button
        class="absolute top-4 right-4 text-muted hover:text-bright transition-colors z-10"
        id="darkvibes-lightbox-close"
        aria-label="<?php esc_attr_e( 'Close lightbox', 'darkvibes' ); ?>"
    >
        <i class="fa-solid fa-xmark text-2xl"></i>
    </button>
    <img id="darkvibes-lightbox-img" src="" alt="" />
</div>

<?php wp_footer(); ?>
</body>
</html>
