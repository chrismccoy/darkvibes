<?php
/**
 * 404 Not Found template.
 */

get_header();
?>

<main class="mx-auto max-w-7xl px-4 py-6" id="main-content">
    <div class="flex flex-col lg:flex-row gap-6">

        <?php get_sidebar(); ?>

        <div class="flex-1 min-w-0 order-1 lg:order-2">

            <div class="rounded-sharp border border-subtle bg-panel p-8 text-center">

                <div class="mb-6">
                    <p class="text-[10px] font-black uppercase tracking-widest text-muted mb-2">
                        <?php esc_html_e( 'exit status', 'darkvibes' ); ?>
                    </p>
                    <p class="text-7xl font-black text-pop leading-none">404</p>
                </div>

                <h1 class="text-lg font-black text-bright mb-2">
                    <span class="text-pop">$</span> <?php esc_html_e( 'page not found', 'darkvibes' ); ?>
                </h1>

                <p class="text-[13px] font-semibold text-muted leading-relaxed mb-6 max-w-md mx-auto">
                    <?php esc_html_e( 'The file you requested doesn\'t exist or has been moved. Try searching for what you need, or head back home.', 'darkvibes' ); ?>
                </p>

                <div class="prose-code rounded-sharp border border-subtle bg-surface overflow-hidden mb-6 text-left max-w-sm mx-auto">
                    <div class="flex items-center border-b border-subtle px-3 py-1.5">
                        <span class="text-[10px] font-black uppercase tracking-wider text-muted">
                            <i class="fa-solid fa-terminal text-[8px] text-pop mr-1.5"></i>shell
                        </span>
                    </div>
                    <?php
                    /*
                     * The requested path is deliberately not echoed here. Doing so
                     * makes every 404 URL render unique HTML, so a full-page cache
                     * stores a separate entry per bogus URL — and 404s are exactly
                     * what scanners and bots generate in volume. Keeping this block
                     * static means all 404s share one cache entry.
                     */
                    ?>
                    <pre class="px-4 py-3 text-[11px] leading-relaxed text-accent"><code><span class="text-pop">$</span> curl -I "$REQUEST_URI"

<span class="text-warm">HTTP/1.1 404 Not Found</span>
<span class="text-muted"># The requested path does not exist.</span></code></pre>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>"
                       class="focus-mono inline-flex items-center gap-2 rounded-sharp bg-pop px-4 py-2.5 text-[11px] font-black uppercase tracking-wider text-surface hover:bg-cyan-300 active:bg-cyan-400 transition-colors">
                        <i class="fa-solid fa-house text-[9px]"></i>
                        <?php esc_html_e( 'go home', 'darkvibes' ); ?>
                    </a>
                    <a href="javascript:history.back()"
                       class="focus-mono inline-flex items-center gap-2 rounded-sharp border border-subtle bg-surface px-4 py-2.5 text-[11px] font-black uppercase tracking-wider text-accent hover:text-pop hover:border-pop/30 transition-colors">
                        <i class="fa-solid fa-arrow-left text-[9px]"></i>
                        <?php esc_html_e( 'go back', 'darkvibes' ); ?>
                    </a>
                </div>

            </div>

            <div class="mt-4 rounded-sharp border border-subtle bg-panel p-4">
                <p class="text-[11px] font-black uppercase tracking-wider text-muted mb-3">
                    <span class="text-pop">$</span> <?php esc_html_e( 'try searching', 'darkvibes' ); ?>
                </p>
                <form role="search" method="GET" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                    <div class="flex gap-2">
                        <label class="sr-only" for="darkvibes-404-search"><?php esc_html_e( 'Search', 'darkvibes' ); ?></label>
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                            </span>
                            <input
                                id="darkvibes-404-search"
                                name="s"
                                placeholder="<?php esc_attr_e( 'search articles...', 'darkvibes' ); ?>"
                                class="focus-mono w-full rounded-sharp border border-subtle bg-surface px-10 py-2 text-sm font-semibold text-bright placeholder:text-muted"
                                type="search"
                                autocomplete="off"
                            />
                        </div>
                        <button type="submit"
                                class="focus-mono inline-flex items-center justify-center gap-2 rounded-sharp bg-pop px-4 py-2 text-xs font-black uppercase tracking-wider text-surface hover:bg-cyan-300 active:bg-cyan-400 transition-colors">
                            <i class="fa-solid fa-arrow-right-long text-[10px]"></i>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    <?php get_footer(); ?>
