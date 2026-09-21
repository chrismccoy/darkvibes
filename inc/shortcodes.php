<?php
/**
 * Shortcodes and content filters for DarkVibes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Renders a styled code block for the [code_block] shortcode.
 */
function darkvibes_code_block_shortcode( array $atts, ?string $content = '' ): string {

    $atts = shortcode_atts(
        [
            'filename' => '',
            'lang'     => '',
            'copy'     => 'true',
        ],
        $atts,
        'code_block'
    );

    $filename    = sanitize_text_field( $atts['filename'] ) ?: esc_html__( 'code', 'darkvibes' );
    $show_copy   = filter_var( $atts['copy'], FILTER_VALIDATE_BOOLEAN );

    $raw_code = html_entity_decode(
        trim( (string) $content ),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );

    $display_code = str_replace( [ '<br />', '<br>' ], '', $raw_code );

    ob_start();
    ?>
    <div class="prose-code rounded-sharp border border-subtle bg-surface overflow-hidden">
        <div class="flex items-center justify-between border-b border-subtle px-3 py-1.5 bg-surface">
            <span class="text-[10px] font-black uppercase tracking-wider text-muted">
                <i class="fa-solid fa-code text-[8px] text-pop mr-1.5"></i><?php echo esc_html( $filename ); ?>
            </span>
            <?php if ( $show_copy ) : ?>
            <button type="button"
                    class="copy-btn text-[10px] font-black uppercase tracking-wider text-muted hover:text-pop transition-colors"
                    data-code="<?php echo esc_attr( $raw_code ); ?>">
                <i class="fa-regular fa-clipboard text-[9px] mr-1"></i><?php esc_html_e( 'copy', 'darkvibes' ); ?>
            </button>
            <?php endif; ?>
        </div>
    	<pre class="px-4 py-3 text-[11px] leading-relaxed text-accent overflow-x-auto"><code><?php echo esc_html( $display_code ); ?></code></pre>
    </div>
    <?php
    return ob_get_clean();
}

add_shortcode( 'code_block', 'darkvibes_code_block_shortcode' );

/**
 * Replaces the default WordPress gallery output with the DarkVibes grid layout.
 */
function darkvibes_gallery_filter( string $output, array $attr ): string {

    $post = get_post();
    if ( ! empty( $attr['ids'] ) ) {
        $ids = array_map( 'absint', explode( ',', $attr['ids'] ) );
    } elseif ( $post ) {
        $attachments = get_children( [
            'post_parent'            => $post->ID,
            'post_status'            => 'inherit',
            'post_type'              => 'attachment',
            'post_mime_type'         => 'image',
            'orderby'                => 'menu_order',
            'order'                  => 'ASC',
            'numberposts'            => DARKVIBES_GALLERY_MAX_ITEMS,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ] );
        $ids = array_keys( $attachments );
    } else {
        return '';
    }

    if ( empty( $ids ) ) {
        return '';
    }

    if ( count( $ids ) > DARKVIBES_GALLERY_MAX_ITEMS ) {
        $ids = array_slice( $ids, 0, DARKVIBES_GALLERY_MAX_ITEMS );
    }

    $size        = ! empty( $attr['size'] )     ? sanitize_key( $attr['size'] )      : 'large';
    $show_cap    = ! isset( $attr['caption'] )  || filter_var( $attr['caption'],  FILTER_VALIDATE_BOOLEAN );
    $use_lb      = ! isset( $attr['lightbox'] ) || filter_var( $attr['lightbox'], FILTER_VALIDATE_BOOLEAN );

    ob_start();
    ?>
    <div class="darkvibes-gallery">
        <div class="gallery-grid">
            <?php foreach ( $ids as $id ) :
                $full_src  = wp_get_attachment_image_src( $id, 'full' );
                $thumb_src = wp_get_attachment_image_src( $id, $size );
                $alt       = trim( get_post_meta( $id, '_wp_attachment_image_alt', true ) )
                             ?: get_the_title( $id );
                $caption   = wp_get_attachment_caption( $id );

                if ( ! $thumb_src ) {
                    continue;
                }

                $lightbox_url = $full_src ? esc_url( $full_src[0] ) : esc_url( $thumb_src[0] );
                ?>
                <figure
                    class="group/img rounded-sharp border border-subtle bg-surface overflow-hidden<?php echo $use_lb ? ' cursor-zoom-in' : ''; ?>"
                    <?php if ( $use_lb ) : ?>
                    data-lightbox="<?php echo $lightbox_url; ?>"
                    data-alt="<?php echo esc_attr( $alt ); ?>"
                    <?php endif; ?>
                >
                    <img
                        src="<?php echo esc_url( $thumb_src[0] ); ?>"
                        alt="<?php echo esc_attr( $alt ); ?>"
                        width="<?php echo absint( $thumb_src[1] ); ?>"
                        height="<?php echo absint( $thumb_src[2] ); ?>"
                        class="transition-transform group-hover/img:scale-105"
                        loading="lazy"
                    />
                    <?php if ( $show_cap && $caption ) : ?>
                    <figcaption class="px-2 py-1.5 text-[10px] font-bold text-muted">
                        <i class="fa-solid fa-image text-[8px] text-pop mr-1"></i><?php echo esc_html( $caption ); ?>
                    </figcaption>
                    <?php elseif ( $show_cap ) : ?>
                    <figcaption class="px-2 py-1.5 text-[10px] font-bold text-muted">
                        <i class="fa-solid fa-image text-[8px] text-pop mr-1"></i><?php echo esc_html( $alt ); ?>
                    </figcaption>
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </div>
        <?php if ( $use_lb ) : ?>
        <p class="mt-2 text-[10px] font-semibold text-muted text-center">
            <i class="fa-solid fa-magnifying-glass-plus text-[8px] mr-1"></i><?php esc_html_e( 'Click any image to enlarge', 'darkvibes' ); ?>
        </p>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

add_filter( 'post_gallery', 'darkvibes_gallery_filter', 10, 2 );

/**
 * Checks for the core/gallery block and applies the gallery filter
 */
function darkvibes_render_block_gallery( string $block_content, array $block ): string {

    $ids = [];
    if ( ! empty( $block['innerBlocks'] ) ) {
        foreach ( $block['innerBlocks'] as $inner ) {
            if ( isset( $inner['attrs']['id'] ) ) {
                $ids[] = absint( $inner['attrs']['id'] );
            }
        }
    }

    if ( empty( $ids ) ) {
        return $block_content;
    }

    $attr = [
        'ids'      => implode( ',', $ids ),
        'size'     => $block['attrs']['sizeSlug'] ?? 'large',
        'caption'  => 'true',
        'lightbox' => 'true',
    ];

    $custom = darkvibes_gallery_filter( '', $attr );

    return $custom ?: $block_content;
}

add_filter( 'render_block_core/gallery', 'darkvibes_render_block_gallery', 10, 2 );

/**
 * Renders a review rating box for the [rating] shortcode.
 */
function darkvibes_rating_shortcode( array $atts, ?string $content = '' ): string {

    $atts = shortcode_atts(
        [
            'score' => '0',
            'label' => get_bloginfo( 'name' ) . ' ' . esc_html__( 'Rating', 'darkvibes' ),
        ],
        $atts,
        'rating'
    );

    $score = sanitize_text_field( $atts['score'] );
    $label = sanitize_text_field( $atts['label'] );
    $body  = wp_kses_post( do_shortcode( (string) $content ) );

    ob_start();
    ?>
    <div class="rounded-sharp border border-pop/40 bg-surface p-4">
        <p class="text-sm font-black text-pop mb-1">
            <i class="fa-solid fa-trophy text-xs mr-1.5"></i><?php echo esc_html( $label ); ?>: <?php echo esc_html( $score ); ?> / 10
        </p>
        <?php if ( $body ) : ?>
        <p class="text-[12px] font-semibold text-accent leading-relaxed"><?php echo $body; ?></p>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

add_shortcode( 'rating', 'darkvibes_rating_shortcode' );

/**
 * Renders a callout box for the [callout] shortcode.
 */
function darkvibes_callout_shortcode( array $atts, ?string $content = '' ): string {

    $atts = shortcode_atts( [ 'type' => 'info' ], $atts, 'callout' );

    $type_map = [
        'info'    => [ 'icon' => 'fa-solid fa-circle-info',    'colour' => 'text-pop',    'border' => 'border-pop/30' ],
        'warning' => [ 'icon' => 'fa-solid fa-triangle-exclamation', 'colour' => 'text-warm', 'border' => 'border-warm/30' ],
        'tip'     => [ 'icon' => 'fa-solid fa-lightbulb',      'colour' => 'text-green-400', 'border' => 'border-green-400/30' ],
    ];

    $type   = array_key_exists( $atts['type'], $type_map ) ? $atts['type'] : 'info';
    $config = $type_map[ $type ];
    $body   = wp_kses_post( do_shortcode( (string) $content ) );

    ob_start();
    ?>
    <div class="rounded-sharp border <?php echo esc_attr( $config['border'] ); ?> bg-surface p-4 flex gap-3">
        <i class="<?php echo esc_attr( $config['icon'] ); ?> <?php echo esc_attr( $config['colour'] ); ?> mt-0.5 flex-none text-sm"></i>
        <div class="text-[13px] font-semibold text-accent leading-relaxed min-w-0"><?php echo $body; ?></div>
    </div>
    <?php
    return ob_get_clean();
}

add_shortcode( 'callout', 'darkvibes_callout_shortcode' );
