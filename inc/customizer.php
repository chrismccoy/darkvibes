<?php
/**
 * Theme Customizer settings for DarkVibes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers all Customizer sections, settings, and controls for the theme.
 */
function darkvibes_customize_register( WP_Customize_Manager $wp_customize ): void {

    $wp_customize->add_section( 'darkvibes_hero_badges', [
        'title'    => esc_html__( 'Hero Badges', 'darkvibes' ),
        'priority' => 110,
    ] );

    $badge_defaults = [
        1 => [ 'label' => 'guides',    'color' => 'accent', 'icon' => '' ],
        2 => [ 'label' => 'reviews',   'color' => 'pop',    'icon' => 'bolt' ],
        3 => [ 'label' => 'tutorials', 'color' => 'warm',   'icon' => 'wand-magic-sparkles' ],
        4 => [ 'label' => '',          'color' => 'accent', 'icon' => '' ],
    ];

    $color_choices = [
        'accent' => esc_html__( 'Accent (muted cyan)', 'darkvibes' ),
        'pop'    => esc_html__( 'Pop (bright cyan)', 'darkvibes' ),
        'warm'   => esc_html__( 'Warm (pink)', 'darkvibes' ),
    ];

    for ( $i = 1; $i <= 4; $i++ ) {
        $d = $badge_defaults[ $i ];

        $wp_customize->add_setting( "darkvibes_badge_{$i}_label", [
            'default'           => $d['label'],
            'sanitize_callback' => 'sanitize_text_field',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "darkvibes_badge_{$i}_label", [
            'label'       => sprintf( esc_html__( 'Badge %d — Label', 'darkvibes' ), $i ),
            'description' => esc_html__( 'Leave blank to hide this badge.', 'darkvibes' ),
            'section'     => 'darkvibes_hero_badges',
            'type'        => 'text',
        ] );

        $wp_customize->add_setting( "darkvibes_badge_{$i}_color", [
            'default'           => $d['color'],
            'sanitize_callback' => 'sanitize_key',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "darkvibes_badge_{$i}_color", [
            'label'   => sprintf( esc_html__( 'Badge %d — Color', 'darkvibes' ), $i ),
            'section' => 'darkvibes_hero_badges',
            'type'    => 'select',
            'choices' => $color_choices,
        ] );

        $wp_customize->add_setting( "darkvibes_badge_{$i}_icon", [
            'default'           => $d['icon'],
            'sanitize_callback' => 'sanitize_key',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "darkvibes_badge_{$i}_icon", [
            'label'       => sprintf( esc_html__( 'Badge %d — Icon', 'darkvibes' ), $i ),
            'description' => esc_html__( 'Font Awesome icon name, e.g. bolt, star, wand-magic-sparkles. Leave blank for no icon.', 'darkvibes' ),
            'section'     => 'darkvibes_hero_badges',
            'type'        => 'text',
        ] );
    }

    $wp_customize->add_section( 'darkvibes_social', [
        'title'    => esc_html__( 'Social Links', 'darkvibes' ),
        'priority' => 120,
    ] );

    $social_fields = [
        'darkvibes_twitter_url'  => esc_html__( 'X (Twitter) URL', 'darkvibes' ),
        'darkvibes_github_url'   => esc_html__( 'GitHub URL', 'darkvibes' ),
        'darkvibes_mastodon_url' => esc_html__( 'Mastodon URL', 'darkvibes' ),
    ];

    foreach ( $social_fields as $id => $label ) {
        $wp_customize->add_setting( $id, [
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( $id, [
            'label'   => $label,
            'section' => 'darkvibes_social',
            'type'    => 'url',
        ] );
    }
}

add_action( 'customize_register', 'darkvibes_customize_register' );
