<?php
/**
 * Custom nav walker for the Dark Vibes primary navigation.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Custom nav walker that renders the primary menu as flat Tailwind-styled buttons.
 */
class Darkvibes_Nav_Walker extends Walker_Nav_Menu {

    /**
     * Maps lowercased menu item titles to their Font Awesome icon class.
     */
    private array $icon_map = [
        'home'     => 'fa-solid fa-house',
        'articles' => 'fa-solid fa-pen-nib',
        'topics'   => 'fa-solid fa-tags',
        'about'    => 'fa-solid fa-circle-info',
        'contact'  => 'fa-solid fa-envelope',
        'rss'      => 'fa-solid fa-rss',
    ];

    /**
     * Lowercased item titles that are hidden on small screens by default.
     */
    private array $mobile_hidden = [ 'topics', 'about', 'contact' ];

    /**
     * Sub-menu opening wrapper is suppressed.
     */
    public function start_lvl( &$output, $depth = 0, $args = null ): void {}

    /**
     * Sub-menu closing wrapper is suppressed.
     */
    public function end_lvl( &$output, $depth = 0, $args = null ): void {}

    /**
     * Renders a single navigation menu item as a styled pill anchor inside a <li>.
     */
    public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ): void {

        $classes     = array_map( 'trim', (array) $item->classes );
        $title_lower = strtolower( strip_tags( $item->title ) );

        $icon_class = $this->icon_map[ $title_lower ] ?? '';

        foreach ( $classes as $c ) {
            if ( preg_match( '/^menu-icon-(.+)$/', $c, $m ) ) {
                $icon_class = 'fa-solid fa-' . $m[1];
            }
        }

        $hover_classes = 'hover:text-pop hover:border-pop/30';

        if ( in_array( 'menu-hover-warm', $classes, true ) || $title_lower === 'contact' ) {
            $hover_classes = 'hover:text-warm hover:border-warm/30';
        } elseif ( in_array( 'menu-hover-orange', $classes, true ) || $title_lower === 'rss' ) {
            $hover_classes = 'hover:text-orange-400 hover:border-orange-400/30';
        }

        $is_current = (bool) array_intersect(
            [ 'current-menu-item', 'current_page_item', 'current-menu-ancestor', 'current-menu-parent' ],
            $classes
        );

        if ( $is_current ) {
            $a_class = 'inline-flex items-center gap-2 rounded-sharp bg-pop px-3 py-1.5 text-[11px] font-black uppercase tracking-wider text-surface';
        } else {
            $a_class = 'inline-flex items-center gap-2 rounded-sharp border border-subtle bg-panel px-3 py-1.5 text-[11px] font-black uppercase tracking-wider text-accent ' . $hover_classes . ' transition-colors';
        }

        $li_class = '';

        if (
            in_array( 'menu-hidden-mobile', $classes, true ) ||
            in_array( $title_lower, $this->mobile_hidden, true )
        ) {
            $li_class = ' class="hidden sm:block"';
        }

        $icon_html = '';

        if ( $icon_class ) {
            $icon_colour = ( $title_lower === 'rss' ) ? ' text-orange-500' : '';
            $icon_html   = '<i class="' . esc_attr( $icon_class ) . ' text-[9px]' . $icon_colour . '"></i> ';
        }

        if ( $title_lower === 'rss' ) {
            $title_html = '<span class="hidden sm:inline">' . esc_html( $item->title ) . '</span>';
        } else {
            $title_html = esc_html( $item->title );
        }

        $output .= '<li' . $li_class . '>';
        $output .= '<a class="' . esc_attr( $a_class ) . '" href="' . esc_url( $item->url ) . '"'
                 . ( $item->target ? ' target="' . esc_attr( $item->target ) . '"' : '' )
                 . ( $item->xfn    ? ' rel="' . esc_attr( $item->xfn ) . '"' : '' )
                 . '>';
        $output .= $icon_html . $title_html;
        $output .= '</a>';
    }

    /**
     * Appends the closing </li> tag for the current nav menu item.
     */
    public function end_el( &$output, $item, $depth = 0, $args = null ): void {
        $output .= '</li>';
    }
}
