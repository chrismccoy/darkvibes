<?php
/**
 * Breadcrumb bar shown on single post pages.
 */

$crumbs = [];

$crumbs[] = [
    'url'   => home_url( '/' ),
    'label' => esc_html__( 'home', 'darkvibes' ),
    'icon'  => 'fa-solid fa-house text-[8px] mr-1',
];

if ( is_single() ) {
    $cats = get_the_category();
    if ( ! empty( $cats ) ) {
        $crumbs[] = [
            'url'   => get_category_link( $cats[0]->term_id ),
            'label' => esc_html( strtolower( $cats[0]->name ) ),
            'icon'  => '',
        ];
    }
    $crumbs[] = [
        'url'   => '',
        'label' => esc_html( get_post_field( 'post_name', get_the_ID() ) ),
        'icon'  => '',
    ];
} elseif ( is_page() ) {
    $crumbs[] = [
        'url'   => '',
        'label' => esc_html( get_the_title() ),
        'icon'  => '',
    ];
}
?>
<div class="border-b border-subtle">
    <div class="mx-auto max-w-7xl px-4 py-2.5">
        <ol class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold" itemscope itemtype="https://schema.org/BreadcrumbList">
            <?php foreach ( $crumbs as $i => $crumb ) :
                $is_last = ( $i === count( $crumbs ) - 1 );
            ?>
            <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                <?php if ( ! $is_last && $crumb['url'] ) : ?>
                    <a href="<?php echo esc_url( $crumb['url'] ); ?>" class="text-muted hover:text-pop transition-colors" itemprop="item">
                        <?php if ( $crumb['icon'] ) : ?><i class="<?php echo esc_attr( $crumb['icon'] ); ?>"></i><?php endif; ?>
                        <span itemprop="name"><?php echo $crumb['label']; ?></span>
                    </a>
                <?php else : ?>
                    <span class="text-accent" itemprop="name"><?php echo $crumb['label']; ?></span>
                <?php endif; ?>
                <meta itemprop="position" content="<?php echo esc_attr( $i + 1 ); ?>" />
            </li>
            <?php if ( ! $is_last ) : ?>
            <li class="text-subtle" aria-hidden="true">/</li>
            <?php endif; ?>
            <?php endforeach; ?>
        </ol>
    </div>
</div>
