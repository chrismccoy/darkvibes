<?php
/**
 * Demo content importer for DarkVibes.
 *
 * Usage: wp eval-file wp-content/themes/darkvibes/demo/demo-import.php [reset|purge|verify] [count=N] [seed=N] [no-comments]
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    exit;
}

/**
 * Imports, verifies, and removes the DarkVibes demo content.
 */
final class Darkvibes_Demo_Importer {

    const FLAG        = '_darkvibes_demo';
    const BACKUP      = '_darkvibes_demo_settings_backup';
    const STATE       = '_darkvibes_demo_state';
    const TARGET      = 50;
    const PICSUM      = 'https://picsum.photos/seed/%s/%d/%d.jpg';
    const MISSING     = '__darkvibes_demo_missing__';
    const BIG_THREAD  = 10;
    const STICKY      = [ 5, 21 ];
    const KINDS       = [ 'standard', 'gallery', 'review', 'video', 'image' ];
    const WIDGET_BASE = [
        'darkvibes_about'         => 'Darkvibes_About_Widget',
        'darkvibes_categories'    => 'Darkvibes_Categories_Widget',
        'darkvibes_tags'          => 'Darkvibes_Tags_Widget',
        'darkvibes_recent_posts'  => 'Darkvibes_Recent_Posts_Widget',
        'darkvibes_archive'       => 'Darkvibes_Archive_Widget',
        'darkvibes_newsletter'    => 'Darkvibes_Newsletter_Widget',
        'darkvibes_toc'           => 'Darkvibes_TOC_Widget',
        'darkvibes_author'        => 'Darkvibes_Author_Widget',
        'darkvibes_related_posts' => 'Darkvibes_Related_Posts_Widget',
    ];

    /**
     * Parsed command-line switches.
     *
     * @var array
     */
    private array $opts = [
        'reset'       => false,
        'purge'       => false,
        'verify'      => false,
        'no-comments' => false,
        'count'       => self::TARGET,
        'seed'        => 1,
    ];

    private int $anchor   = 0;
    private array $users  = [];
    private array $cats   = [];
    private array $tags   = [];
    private array $pages  = [];
    private array $posts  = [];
    private array $dates  = [];
    private array $hashes = [];
    private array $state  = [];
    private int $images   = 0;
    private int $failed   = 0;
    private int $comments = 0;

    /**
     * Stores the raw eval-file arguments.
     */
    public function __construct( array $args ) {
        foreach ( $args as $arg ) {
            $arg = (string) $arg;
            if ( in_array( $arg, [ 'reset', 'purge', 'verify', 'no-comments' ], true ) ) {
                $this->opts[ $arg ] = true;
            } elseif ( preg_match( '/^(count|seed)=(\d+)$/', $arg, $m ) ) {
                $this->opts[ $m[1] ] = (int) $m[2];
            } else {
                WP_CLI::error( sprintf( 'Unknown argument "%s". Use reset, purge, verify, no-comments, count=N, or seed=N.', $arg ) );
            }
        }
        $this->opts['count'] = max( 1, min( self::TARGET, $this->opts['count'] ) );
        $this->anchor        = (int) strtotime( gmdate( 'Y-m-d 00:00:00' ) . ' UTC' );
    }

    /**
     * Entry point: dispatches to import, reset, purge, or verify.
     */
    public function run(): void {
        if ( is_multisite() ) {
            WP_CLI::error( 'Multisite is not supported: demo users are network-wide and cannot be removed from one site cleanly.' );
        }

        $this->bootstrap();

        if ( $this->opts['verify'] ) {
            $this->verify();
            return;
        }

        if ( $this->opts['purge'] ) {
            $this->purge();
            WP_CLI::success( 'Demo content purged and settings restored.' );
            return;
        }

        if ( $this->demo_exists() ) {
            if ( ! $this->opts['reset'] ) {
                WP_CLI::error( 'Demo content already exists. Pass "reset" to delete it and import again, or "purge" to delete it and stop.' );
            }
            $this->purge();
        }

        $this->import();
    }

    /**
     * Loads admin includes, defines WP_IMPORTING, and picks an administrator.
     */
    private function bootstrap(): void {
        if ( ! defined( 'WP_IMPORTING' ) ) {
            define( 'WP_IMPORTING', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core constant that suppresses pings and enclosures.
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/user.php';

        if ( ! get_current_user_id() ) {
            $admins = get_users(
                [
                    'role'    => 'administrator',
                    'number'  => 1,
                    'orderby' => 'ID',
                    'order'   => 'ASC',
                    'fields'  => 'ID',
                ]
            );
            if ( empty( $admins ) ) {
                WP_CLI::error( 'No administrator account found.' );
            }
            wp_set_current_user( (int) $admins[0] );
        }

        add_filter( 'pre_wp_mail', '__return_false' );
    }

    /**
     * Runs every import step in order.
     */
    private function import(): void {
        $start = microtime( true );

        wp_defer_term_counting( true );
        wp_defer_comment_counting( true );

        $this->state = [
            'seed'    => $this->opts['seed'],
            'count'   => $this->opts['count'],
            'anchor'  => $this->anchor,
            'posts'   => [],
            'widgets' => [],
            'sticky'  => [],
            'cron'    => $this->theme_cron_hooks(),
        ];
        $this->save_state();

        $this->backup_settings();
        $this->remove_default_content();
        $this->create_users();
        $this->create_terms();
        $this->create_pages();
        $this->create_posts();
        $this->create_media();
        $this->create_meta();
        if ( ! $this->opts['no-comments'] ) {
            $this->create_comments();
        }
        $this->create_menus();
        $this->create_widgets();
        $this->apply_customizer();

        wp_defer_term_counting( false );
        wp_defer_comment_counting( false );

        $this->clear_caches( array_values( $this->posts ) );
        $this->save_state();

        WP_CLI::success(
            sprintf(
                'Imported %d posts, %d images, %d comments (%d failed downloads) in %.1fs with seed=%d.',
                count( $this->posts ),
                $this->images,
                $this->comments,
                $this->failed,
                microtime( true ) - $start,
                $this->opts['seed']
            )
        );
    }

    /**
     * Seeds the random generator for one item and discards the first draw.
     */
    private function seed( string $type, $index ): void {
        mt_srand( crc32( "{$this->opts['seed']}:{$type}:{$index}" ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_seeding_mt_srand -- Repeatable demo data needs a seeded generator.
        mt_rand(); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- Discards the biased first draw.
    }

    /**
     * Returns a seeded random integer.
     */
    private function rand( int $min, int $max ): int {
        return mt_rand( $min, $max ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- Seeded for repeatable demo data.
    }

    /**
     * Returns a seeded shuffle of an array.
     */
    private function shuffle( array $items ): array {
        $items = array_values( $items );
        for ( $i = count( $items ) - 1; $i > 0; $i-- ) {
            $j           = $this->rand( 0, $i );
            $tmp         = $items[ $i ];
            $items[ $i ] = $items[ $j ];
            $items[ $j ] = $tmp;
        }
        return $items;
    }

    /**
     * Persists the importer's bookkeeping option.
     */
    private function save_state(): void {
        update_option( self::STATE, $this->state, false );
    }

    /**
     * Whether any demo content or bookkeeping exists.
     */
    private function demo_exists(): bool {
        if ( false !== get_option( self::STATE ) || false !== get_option( self::BACKUP ) ) {
            return true;
        }
        return ! empty( $this->all_flagged_posts() ) || ! empty( $this->flagged_user_ids() ) || ! empty( $this->flagged_term_ids() );
    }

    /**
     * Returns every flagged post ID, merged across both queries.
     */
    private function all_flagged_posts(): array {
        $first  = get_posts(
            [
                'post_type'        => 'any',
                'post_status'      => 'any',
                'numberposts'      => -1,
                'fields'           => 'ids',
                'meta_key'         => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo flag lookup.
                'suppress_filters' => true,
            ]
        );
        $second = get_posts(
            [
                'post_type'        => [ 'attachment', 'nav_menu_item' ],
                'post_status'      => [ 'inherit', 'publish', 'draft', 'trash', 'auto-draft', 'private' ],
                'numberposts'      => -1,
                'fields'           => 'ids',
                'meta_key'         => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo flag lookup.
                'suppress_filters' => true,
            ]
        );
        return array_values( array_unique( array_map( 'intval', array_merge( $first, $second ) ) ) );
    }

    /**
     * Returns the IDs of every flagged user.
     */
    private function flagged_user_ids(): array {
        return array_map(
            'intval',
            get_users(
                [
                    'meta_key' => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo flag lookup.
                    'fields'   => 'ID',
                ]
            )
        );
    }

    /**
     * Returns flagged term IDs keyed by term ID with their taxonomy.
     */
    private function flagged_term_ids(): array {
        $terms = get_terms(
            [
                'taxonomy'   => [ 'category', 'post_tag', 'nav_menu' ],
                'hide_empty' => false,
                'meta_key'   => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo flag lookup.
            ]
        );
        $out   = [];
        if ( is_array( $terms ) ) {
            foreach ( $terms as $term ) {
                $out[ (int) $term->term_id ] = $term->taxonomy;
            }
        }
        return $out;
    }

    /**
     * Lists the option names the settings backup covers.
     */
    private function backup_keys(): array {
        $keys = [
            'theme_mods_' . get_stylesheet(),
            'site_logo',
            'sidebars_widgets',
            'blogname',
            'blogdescription',
            'site_icon',
            'show_on_front',
            'page_on_front',
            'page_for_posts',
            'sticky_posts',
        ];
        foreach ( array_keys( self::WIDGET_BASE ) as $base ) {
            $keys[] = 'widget_' . $base;
        }
        return $keys;
    }

    /**
     * Saves every setting the import changes, unless a backup already exists.
     */
    private function backup_settings(): void {
        if ( false !== get_option( self::BACKUP ) ) {
            return;
        }
        $backup = [];
        foreach ( $this->backup_keys() as $key ) {
            $value          = get_option( $key, self::MISSING );
            $backup[ $key ] = [
                'exists' => self::MISSING !== $value,
                'value'  => self::MISSING !== $value ? $value : null,
            ];
        }
        add_option( self::BACKUP, $backup, '', false );
    }

    /**
     * Restores one backed-up option exactly, or deletes it if it did not exist.
     */
    private function restore_option( string $key, array $entry ): void {
        if ( $entry['exists'] ) {
            update_option( $key, $entry['value'] );
        } else {
            delete_option( $key );
        }
    }

    /**
     * Restores the settings backup and deletes it.
     */
    private function restore_settings(): void {
        $backup = get_option( self::BACKUP );
        if ( ! is_array( $backup ) ) {
            return;
        }
        $mods_key = 'theme_mods_' . get_stylesheet();

        if ( isset( $backup[ $mods_key ] ) ) {
            $this->restore_option( $mods_key, $backup[ $mods_key ] );
        }
        if ( isset( $backup['site_logo'] ) ) {
            $this->restore_option( 'site_logo', $backup['site_logo'] );
        }
        if ( isset( $backup[ $mods_key ] ) ) {
            $this->restore_option( $mods_key, $backup[ $mods_key ] );
        }
        foreach ( $backup as $key => $entry ) {
            if ( $key === $mods_key || 'site_logo' === $key ) {
                continue;
            }
            $this->restore_option( (string) $key, $entry );
        }
        delete_option( self::BACKUP );
    }

    /**
     * Returns the theme's own cron hooks that are currently scheduled.
     */
    private function theme_cron_hooks(): array {
        $hooks = [];
        foreach ( (array) _get_cron_array() as $events ) {
            foreach ( (array) $events as $hook => $unused ) {
                if ( 0 === strpos( (string) $hook, 'darkvibes' ) ) {
                    $hooks[] = (string) $hook;
                }
            }
        }
        return array_values( array_unique( $hooks ) );
    }

    /**
     * Deletes all flagged content, restores settings, and removes bookkeeping.
     */
    private function purge(): void {
        $state = get_option( self::STATE );
        $state = is_array( $state ) ? $state : [];
        $ids   = $this->all_flagged_posts();

        $progress = WP_CLI\Utils\make_progress_bar( 'Deleting demo content', count( $ids ) );
        foreach ( $ids as $id ) {
            if ( 'attachment' === get_post_type( $id ) ) {
                wp_delete_attachment( $id, true );
            } else {
                wp_delete_post( $id, true );
            }
            delete_transient( 'darkvibes_view_count_' . $id );
            $progress->tick();
        }
        $progress->finish();

        foreach ( $this->flagged_term_ids() as $term_id => $taxonomy ) {
            if ( 'nav_menu' === $taxonomy ) {
                wp_delete_nav_menu( $term_id );
            } else {
                wp_delete_term( $term_id, $taxonomy );
            }
        }

        foreach ( $this->flagged_user_ids() as $user_id ) {
            wp_delete_user( $user_id );
        }

        foreach ( (array) ( $state['widgets'] ?? [] ) as $widget_id ) {
            if ( preg_match( '/^(.+)-(\d+)$/', (string) $widget_id, $m ) ) {
                $option = get_option( 'widget_' . $m[1] );
                if ( is_array( $option ) && isset( $option[ (int) $m[2] ] ) ) {
                    unset( $option[ (int) $m[2] ] );
                    update_option( 'widget_' . $m[1], $option );
                }
            }
        }

        foreach ( (array) ( $state['sticky'] ?? [] ) as $sticky_id ) {
            unstick_post( (int) $sticky_id );
        }

        $this->purge_cron( $ids, (array) ( $state['cron'] ?? [] ) );
        $this->restore_settings();
        delete_option( self::STATE );
        $this->clear_caches( $ids );
    }

    /**
     * Unschedules cron events that name demo items or were added by the import.
     */
    private function purge_cron( array $ids, array $before ): void {
        $ids = array_flip( $ids );
        foreach ( (array) _get_cron_array() as $timestamp => $events ) {
            foreach ( (array) $events as $hook => $instances ) {
                foreach ( (array) $instances as $instance ) {
                    $args     = (array) ( $instance['args'] ?? [] );
                    $names_id = isset( $args[0] ) && is_int( $args[0] ) && isset( $ids[ $args[0] ] );
                    $is_new   = 0 === strpos( (string) $hook, 'darkvibes' ) && ! in_array( $hook, $before, true );
                    if ( $names_id || $is_new ) {
                        wp_unschedule_event( (int) $timestamp, (string) $hook, $args );
                    }
                }
            }
        }
    }

    /**
     * Permanently deletes core's untouched default post, page, and comment.
     */
    private function remove_default_content(): void {
        $defaults = [
            [ 'hello-world', 'post', 'Hello world!' ],
            [ 'sample-page', 'page', 'Sample Page' ],
        ];
        foreach ( $defaults as $default ) {
            $post = get_page_by_path( $default[0], OBJECT, $default[1] );
            if ( ! $post instanceof WP_Post || $default[2] !== $post->post_title || get_post_meta( $post->ID, self::FLAG, true ) ) {
                continue;
            }
            if ( $post->post_modified_gmt !== $post->post_date_gmt ) {
                continue;
            }
            $comments = get_comments(
                [
                    'post_id' => $post->ID,
                    'fields'  => 'ids',
                ]
            );
            foreach ( $comments as $comment_id ) {
                wp_delete_comment( (int) $comment_id, true );
            }
            wp_delete_post( $post->ID, true );
        }
    }

    /**
     * Brand profile shared by pages, widgets, and Customizer settings.
     */
    private function brand(): array {
        return [
            'name'     => 'brewlog.dev',
            'tagline'  => 'macOS apps, terminal tools and VMs, reviewed from the command line',
            'about'    => 'brewlog.dev is an independent Mac blog run by six developers who live in the terminal. We review utilities, benchmark virtual machines, and write the guides we wished existed when we set up our own Macs.',
            'email'    => 'hello@example.com',
            'tips'     => 'tips@example.com',
            'phone'    => '555-0142',
            'address'  => '404 Kernel Panic Lane, Suite 127, Localhost, CA 90000',
            'hours'    => 'Monday to Friday, 09:00–17:00 Pacific',
            'twitter'  => 'https://x.com/brewlogdev',
            'github'   => 'https://github.com/brewlogdev',
            'mastodon' => 'https://mastodon.social/@brewlogdev',
            'color'    => '#22d3ee',
            'ink'      => '#09090b',
        ];
    }

    /**
     * Demo authors with bios and optional social profiles.
     */
    private function author_data(): array {
        return [
            'maya'  => [ 'Maya', 'Okafor', 'Reviews editor. Has installed every clipboard manager ever shipped and uninstalled most of them. Scores apps on a strict 10-point scale.', [ 'twitter', 'github', 'mastodon' ] ],
            'theo'  => [ 'Theo', 'Lindqvist', 'Terminal and Homebrew beat. Maintains a Brewfile older than some of our readers and a zsh config that loads in 38 ms.', [ 'twitter', 'github' ] ],
            'priya' => [ 'Priya', 'Raman', 'Virtualization and hardware. Runs more VMs on a MacBook Air than is strictly sensible and keeps the thermal graphs to prove it.', [ 'github' ] ],
            'diego' => [ 'Diego', 'Alvarez', 'Automation writer. If a task happens twice, Diego has already written a launchd job, a Shortcut, and a Raycast script for it.', [] ],
            'hana'  => [ 'Hana', 'Sato', 'Security and privacy guides. Reads Gatekeeper logs for fun and will ask whether your backups have ever been restored.', [ 'mastodon' ] ],
            'sam'   => [ 'Sam', 'Whitaker', 'News desk. Tracks macOS point releases, developer tool updates, and the changelogs nobody else reads.', [] ],
        ];
    }

    /**
     * Creates the demo authors.
     */
    private function create_users(): void {
        $index = 0;
        foreach ( $this->author_data() as $login => $data ) {
            $this->seed( 'user', $index++ );
            $user_id = wp_insert_user(
                [
                    'user_login'   => 'demo-' . $login,
                    'user_pass'    => wp_generate_password( 24 ),
                    'user_email'   => $login . '@example.com',
                    'first_name'   => $data[0],
                    'last_name'    => $data[1],
                    'nickname'     => $data[0],
                    'display_name' => $data[0] . ' ' . $data[1],
                    'description'  => $data[2],
                    'role'         => 'author',
                ]
            );
            if ( is_wp_error( $user_id ) ) {
                WP_CLI::warning( 'Could not create user ' . $login . ': ' . $user_id->get_error_message() );
                continue;
            }
            update_user_meta( $user_id, self::FLAG, 1 );
            $handle = strtolower( $data[0] . $data[1][0] );
            $urls   = [
                'twitter'  => 'https://x.com/' . $handle,
                'github'   => 'https://github.com/' . $handle,
                'mastodon' => 'https://mastodon.social/@' . $handle,
            ];
            foreach ( $data[3] as $network ) {
                update_user_meta( $user_id, 'darkvibes_' . $network, esc_url_raw( $urls[ $network ] ) );
            }
            $this->users[ $login ] = (int) $user_id;
        }
    }

    /**
     * Categories with descriptions and the author who usually covers them.
     */
    private function category_data(): array {
        return [
            'reviews'        => [ 'Reviews', 'Hands-on reviews of Mac apps and utilities, scored out of ten.', 'maya' ],
            'tutorials'      => [ 'Tutorials', 'Step-by-step walkthroughs you can follow in a terminal window.', 'diego' ],
            'guides'         => [ 'Guides', 'Longer explainers on how macOS works and how to bend it to your will.', 'hana' ],
            'comparisons'    => [ 'Comparisons', 'Two or more tools, one benchmark, and a straight answer.', 'maya' ],
            'news'           => [ 'News', 'macOS releases, developer tool updates, and changelog highlights.', 'sam' ],
            'homebrew'       => [ 'Homebrew', 'Formulae, casks, taps, and Brewfiles.', 'theo' ],
            'virtualization' => [ 'Virtualization', 'VMs, containers, and emulation on Apple silicon.', 'priya' ],
            'terminal'       => [ 'Terminal', 'Shells, prompts, emulators, and multiplexers.', 'theo' ],
            'automation'     => [ 'Automation', 'launchd, Shortcuts, AppleScript, and scripts that do the boring work.', 'diego' ],
            'security'       => [ 'Security', 'FileVault, Gatekeeper, firewalls, and keeping secrets secret.', 'hana' ],
            'dev-tools'      => [ 'Dev Tools', 'Editors, language toolchains, and the utilities around them.', 'theo' ],
            'hardware'       => [ 'Hardware', 'M-series chips, displays, thermals, and the desk around them.', 'priya' ],
            'wallpapers'     => [ 'Wallpapers', 'Wallpaper packs and weekly picks tuned for dark mode.', 'sam' ],
        ];
    }

    /**
     * Tag names (50).
     */
    private function tag_data(): array {
        return [
            'featured',
			'Homebrew',
			'zsh',
			'fish',
			'iTerm2',
			'Ghostty',
			'WezTerm',
			'tmux',
			'Neovim',
			'VS Code',
            'git',
			'Docker',
			'Colima',
			'OrbStack',
			'UTM',
			'Parallels',
			'QEMU',
			'Apple silicon',
			'M-series',
			'Rosetta',
            'Raycast',
			'Alfred',
			'Hammerspoon',
			'Shortcuts',
			'AppleScript',
			'launchd',
			'Keyboard Maestro',
			'1Password',
			'FileVault',
			'Gatekeeper',
            'Little Snitch',
			'Tailscale',
			'ssh',
			'rsync',
			'Time Machine',
			'backups',
			'menu bar',
			'window management',
			'Rectangle',
			'AeroSpace',
            'IINA',
			'ffmpeg',
			'HEVC',
			'wallpapers',
			'dark mode',
			'dotfiles',
			'Python',
			'Rust',
			'benchmarks',
			'macOS Sequoia',
        ];
    }

    /**
     * Creates categories and tags.
     */
    private function create_terms(): void {
        $index = 0;
        foreach ( $this->category_data() as $slug => $data ) {
            $this->seed( 'term', $index++ );
            $term = wp_insert_term(
                $data[0],
                'category',
                [
                    'slug'        => $slug,
                    'description' => $data[1],
                ]
            );
            if ( is_wp_error( $term ) ) {
                WP_CLI::warning( 'Could not create category ' . $slug . ': ' . $term->get_error_message() );
                continue;
            }
            update_term_meta( $term['term_id'], self::FLAG, 1 );
            $this->cats[ $slug ] = (int) $term['term_id'];
        }
        foreach ( $this->tag_data() as $name ) {
            $this->seed( 'term', $index++ );
            $slug = sanitize_title( $name );
            $term = wp_insert_term( $name, 'post_tag', [ 'slug' => $slug ] );
            if ( is_wp_error( $term ) ) {
                WP_CLI::warning( 'Could not create tag ' . $slug . ': ' . $term->get_error_message() );
                continue;
            }
            update_term_meta( $term['term_id'], self::FLAG, 1 );
            $this->tags[ $slug ] = (int) $term['term_id'];
        }
    }

    /**
     * Creates the About, Contact, and Privacy pages.
     */
    private function create_pages(): void {
        $b     = $this->brand();
        $pages = [
            'about'   => [
                'About',
                'Who writes brewlog.dev, how we test, and how we pay for it.',
                '<p>' . esc_html( $b['about'] ) . '</p>'
                . '<h2 id="how-we-test">How we test</h2>'
                . '<p>Every review is written after at least two weeks of daily use on our own machines: an M1 MacBook Air, an M3 Pro MacBook Pro, and a Mac mini that doubles as a build box. Benchmarks are run three times on a freshly booted machine and we publish the median.</p>'
                . '<ul><li>No sponsored reviews, ever.</li><li>We buy our own licenses; review copies are disclosed at the top of the post.</li><li>Scores are out of ten and we are not afraid to use the bottom half of the scale.</li></ul>'
                . '<h2 id="the-team">The team</h2>'
                . '<p>Six writers, one shared Brewfile, and a Slack channel that is mostly screenshots of <code>htop</code>. You can find each author on their byline and in the sidebar of every post.</p>'
                . '<blockquote><p>Write programs that do one thing and do it well.</p><cite>Doug McIlroy, as summarised in Peter H. Salus, <em>A Quarter Century of Unix</em> (1994)</cite></blockquote>',
            ],
            'contact' => [
                'Contact',
                'Tips, corrections, and review requests: how to reach the brewlog.dev team.',
                '<p>We read everything. Corrections get fixed the same day, and good tips get credited.</p>'
                . '<h2 id="email">Email</h2>'
                . '<ul><li>General: <a href="mailto:' . esc_attr( $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a></li>'
                . '<li>Tips and corrections: <a href="mailto:' . esc_attr( $b['tips'] ) . '">' . esc_html( $b['tips'] ) . '</a></li>'
                . '<li>Phone (voicemail only): ' . esc_html( $b['phone'] ) . '</li></ul>'
                . '<h2 id="post">Post</h2>'
                . '<p>' . esc_html( $b['address'] ) . '</p>'
                . '<p>We answer mail ' . esc_html( $b['hours'] ) . '.</p>'
                . '<h2 id="elsewhere">Elsewhere</h2>'
                . '<p>Follow along on <a href="' . esc_url( $b['twitter'] ) . '">X</a>, <a href="' . esc_url( $b['mastodon'] ) . '">Mastodon</a>, or browse our dotfiles on <a href="' . esc_url( $b['github'] ) . '">GitHub</a>.</p>',
            ],
            'privacy' => [
                'Privacy',
                'What brewlog.dev collects (very little) and why.',
                '<p>brewlog.dev does not run third-party analytics or advertising trackers.</p>'
                . '<h2 id="what-we-store">What we store</h2>'
                . '<ul><li>Comments you post, with the name and email you provide.</li><li>A hashed, sampled view count per article, with no personal data attached.</li><li>Your newsletter address, if you subscribe, until you unsubscribe.</li></ul>'
                . '<h2 id="contact-privacy">Questions</h2>'
                . '<p>Email <a href="mailto:' . esc_attr( $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a> and we will reply within five working days.</p>',
            ],
        ];
        $admin = get_current_user_id();
        $index = 0;
        foreach ( $pages as $slug => $page ) {
            $this->seed( 'page', $index );
            $gmt = $this->anchor - ( 800 + $index ) * DAY_IN_SECONDS;
            $id  = wp_insert_post(
                [
                    'post_type'      => 'page',
                    'post_status'    => 'publish',
                    'post_name'      => $slug,
                    'post_title'     => $page[0],
                    'post_excerpt'   => $page[1],
                    'post_content'   => $page[2],
                    'post_author'    => $admin,
                    'menu_order'     => $index++,
                    'comment_status' => 'closed',
                    'ping_status'    => 'closed',
                    'post_date'      => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $gmt ) ),
                    'post_date_gmt'  => gmdate( 'Y-m-d H:i:s', $gmt ),
                ],
                true
            );
            if ( is_wp_error( $id ) ) {
                WP_CLI::warning( 'Could not create page ' . $slug . ': ' . $id->get_error_message() );
                continue;
            }
            update_post_meta( $id, self::FLAG, 1 );
            $this->pages[ $slug ] = (int) $id;
        }
    }

    /**
     * Real quotations with citations for standard posts.
     */
    private function quotes(): array {
        return [
            [ 'Premature optimization is the root of all evil.', 'Donald Knuth, <em>Structured Programming with go to Statements</em> (1974)' ],
            [ 'Programs must be written for people to read, and only incidentally for machines to execute.', 'Harold Abelson and Gerald Jay Sussman, <em>Structure and Interpretation of Computer Programs</em> (1985)' ],
            [ 'Simplicity is prerequisite for reliability.', 'Edsger W. Dijkstra, EWD498 (1975)' ],
            [ 'There are only two hard things in Computer Science: cache invalidation and naming things.', 'Phil Karlton, as quoted by Tim Bray' ],
            [ 'Unix is simple. It just takes a genius to understand its simplicity.', 'Dennis Ritchie' ],
            [ 'Talk is cheap. Show me the code.', 'Linus Torvalds, linux-kernel mailing list (2000)' ],
            [ 'Any sufficiently advanced technology is indistinguishable from magic.', 'Arthur C. Clarke, <em>Profiles of the Future</em> (1973 revision)' ],
            [ 'The best way to predict the future is to invent it.', 'Alan Kay (1971)' ],
            [ 'Real artists ship.', 'Steve Jobs (1983), as recounted by Andy Hertzfeld in <em>Revolution in the Valley</em>' ],
            [ 'Weeks of coding can save you hours of planning.', 'Anonymous, widely circulated programmer proverb' ],
        ];
    }

    /**
     * The 50 demo posts, in kind-rotation order.
     */
    private function post_data(): array {
        return [
            // 0 standard.
            [
                't'    => 'A zsh setup that starts in under 50 ms',
                'c'    => 'terminal',
                'x'    => 'Profile your shell, lazy-load the slow parts, and get a new tab before your fingers leave the keyboard.',
                'tg'   => [ 'zsh', 'dotfiles' ],
                'l'    => 'A new terminal tab should be instant. Ours took 640 ms until we measured it, and most of that time went on three plugins we barely used.',
                's'    => [
                    [ 'Measure before you cut', 'Add zprof to the top of your .zshrc, open a new tab, and read the table. The top three entries are almost always nvm, a completion system that rebuilds its cache on every start, and a prompt that shells out to git.' ],
                    [ 'Lazy-load the heavy hitters', 'Language version managers do not need to load until you run node or python. A tiny wrapper function that sources the real script on first use cuts hundreds of milliseconds without changing how you work.' ],
                    [ 'Cache completions once a day', 'compinit only needs a full security check when the dump file is older than a day. Checking the file age first is the single biggest win on a Mac with many Homebrew completions.' ],
                ],
                'ul'   => [ 'Run zprof after every plugin you add.', 'Prefer a compiled prompt such as Starship over a pure-zsh theme.', 'Keep PATH edits in .zprofile so they run once per login.' ],
                'code' => [ '.zshrc', 'zsh', "autoload -Uz compinit\nif [[ -n \${ZDOTDIR:-\$HOME}/.zcompdump(#qN.mh+24) ]]; then\n  compinit\nelse\n  compinit -C\nfi" ],
                'co'   => [ 'tip', 'Run <code>hyperfine \'zsh -i -c exit\'</code> before and after each change so you are measuring, not guessing.' ],
            ],
            // 1 gallery.
            [
                't'   => 'Dark Desktop pack: wallpapers that behave under a dark menu bar',
                'c'   => 'wallpapers',
                'x'   => 'Low-contrast photos picked so menu bar icons stay readable and the notch disappears into the frame.',
                'tg'  => [ 'wallpapers', 'dark mode' ],
                'l'   => 'The menu bar in dark mode is translucent, so a bright sky behind it makes every icon harder to read. This pack keeps the top of each frame dark and quiet.',
                's'   => [
                    [ 'How we picked them', 'Each image was checked at the size of a 14-inch display with the menu bar showing. Anything with a bright band along the top was cut, which ruled out about two thirds of our shortlist.' ],
                ],
                'cap' => 'Dark Desktop',
            ],
            // 2 review.
            [
                't'     => 'Tidepool review: a GPU terminal that finally feels native',
                'c'     => 'reviews',
                'x'     => 'Fast, faithful to macOS conventions, and configured with one plain text file. Tidepool is the new default on our machines.',
                'tg'    => [ 'Ghostty', 'benchmarks' ],
                'l'     => 'Tidepool renders on the GPU like the other fast terminals, but it also respects native tabs, the macOS secure keyboard entry setting, and system font smoothing.',
                's'     => [
                    [ 'What it gets right', 'Input latency measured at 4 ms on an M3 Pro, split panes that follow the macOS window tabbing model, and a config file that reloads on save. Ligatures and emoji render correctly out of the box.' ],
                    [ 'What could be better', 'There is no built-in session restore yet, so tmux users will keep using tmux, and the settings window is a read-only view of the config file.' ],
                ],
                'score' => '9.2',
                'label' => 'brewlog verdict',
                'pros'  => [ 'Lowest input latency we have measured', 'Native tabs and full-screen behaviour', 'Plain-text config that reloads live' ],
                'cons'  => [ 'No session restore', 'Settings window is read-only' ],
                'v'     => 'The best terminal on macOS right now, and the first GPU terminal that does not feel like a port.',
            ],
            // 3 video.
            [
                't'  => 'IINA hands-on: 4K60 playback on Apple silicon without the fans',
                'c'  => 'hardware',
                'x'  => 'We played the 4K60 Big Buck Bunny master on three Macs and watched power draw, dropped frames, and thermals.',
                'tg' => [ 'IINA', 'Apple silicon' ],
                'l'  => 'Big Buck Bunny is the default test clip for a reason: it is freely licensed, colourful, and full of fast motion that exposes dropped frames.',
                's'  => [
                    [ 'What we measured', 'Package power from powermetrics, dropped frames from the IINA statistics overlay, and fan speed from the SMC. Each run was ten minutes on battery with the display at 50 percent.' ],
                ],
                'ul' => [ 'M1 Air: 0 dropped frames, 1.9 W average', 'M3 Pro: 0 dropped frames, 2.4 W average', 'Intel i7 (2019): 212 dropped frames, fans at 4,100 rpm' ],
                'v'  => [ 'yt', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ],
            ],
            // 4 image.
            [
                't'   => 'Wallpaper of the week #41: a 16:10 crop for the 14-inch display',
                'c'   => 'wallpapers',
                'x'   => 'This week\'s pick, cropped to the exact ratio of the 14-inch MacBook Pro so nothing important hides behind the notch.',
                'tg'  => [ 'wallpapers', 'M-series' ],
                'l'   => 'The 14-inch MacBook Pro display is 3024 by 1964 pixels, which is close to 16:10 once you subtract the menu bar. Crop to that and the notch stops eating the subject of the photo.',
                's'   => [
                    [ 'Setting it from the terminal', 'The desktoppr command-line tool sets the wallpaper on every display in one go, which is handy when you are scripting a new machine from a Brewfile.' ],
                ],
                'r'   => 'landscape',
                'cap' => 'Wallpaper of the week #41, cropped to 16:10 for the 14-inch MacBook Pro.',
            ],
            // 5 standard.
            [
                't'    => 'Brewfile workflows: rebuild a Mac from one text file',
                'c'    => 'homebrew',
                'x'    => 'brew bundle turns a fresh macOS install into your machine in about twenty minutes. Here is how we structure ours.',
                'tg'   => [ 'Homebrew', 'dotfiles' ],
                'l'    => 'A Brewfile is a plain list of formulae, casks, Mac App Store apps, and VS Code extensions. Commit it next to your dotfiles and a new Mac becomes a single command.',
                's'    => [
                    [ 'Dump what you already have', 'brew bundle dump --describe writes every installed package with a one-line comment. Delete what you do not recognise; that pruning alone is worth the exercise.' ],
                    [ 'Split work and personal', 'Homebrew reads HOMEBREW_BUNDLE_FILE, so a small shell function can install a shared base file and then a work or home overlay on top.' ],
                    [ 'Keep it honest', 'Run brew bundle check in a weekly launchd job. If something was installed by hand, the check fails and you find out before the next fresh install does.' ],
                ],
                'ul'   => [ 'Use --describe so future you knows why a package is there.', 'Pin fragile casks with a version comment.', 'Run brew bundle cleanup --force only after a dry run.' ],
                'code' => [ 'Brewfile', 'ruby', "tap \"homebrew/bundle\"\nbrew \"git\"\nbrew \"neovim\"\nbrew \"ripgrep\"\ncask \"ghostty\"\ncask \"raycast\"\nmas \"Xcode\", id: 497799835" ],
                'co'   => [ 'info', 'Mac App Store entries need the <code>mas</code> formula and a signed-in App Store account before <code>brew bundle</code> runs.' ],
            ],
            // 6 gallery.
            [
                't'   => 'Late Shift pack: night-time wallpapers for long compiles',
                'c'   => 'wallpapers',
                'x'   => 'Deep shadows, a little colour, nothing that glares at 2 a.m. when the build is still running.',
                'tg'  => [ 'wallpapers', 'dark mode' ],
                'l'   => 'These frames were chosen for their shadows. They sit well behind a translucent terminal and do not fight with syntax highlighting.',
                's'   => [
                    [ 'Pair it with Night Shift', 'Warm colour temperature shifts cool photos towards grey. If you run Night Shift all evening, the warmer images in this pack hold up best.' ],
                ],
                'cap' => 'Late Shift',
            ],
            // 7 review.
            [
                't'     => 'Hatchery VM review: free virtualization with rough edges',
                'c'     => 'reviews',
                'x'     => 'Hatchery runs Linux and macOS guests on Apple silicon for free. It is capable, occasionally baffling, and worth the price.',
                'tg'    => [ 'UTM', 'QEMU' ],
                'l'     => 'Hatchery wraps Apple\'s Virtualization framework and QEMU behind one interface, so the same app runs a native ARM Linux guest and an emulated x86 one.',
                's'     => [
                    [ 'Where it shines', 'ARM Linux guests boot in under ten seconds and share folders through VirtioFS. Snapshots work, and the gallery of pre-built images saves an afternoon of ISO hunting.' ],
                    [ 'Where it stumbles', 'x86 emulation is slow enough that we would not run a desktop in it, and the network settings hide the bridged mode two menus deep.' ],
                ],
                'score' => '7.5',
                'pros'  => [ 'Free and open source', 'Fast ARM guests via the Virtualization framework', 'Pre-built image gallery' ],
                'cons'  => [ 'x86 emulation is slow', 'Networking options are buried' ],
                'v'     => 'The best free VM app on the Mac, as long as your guests are ARM.',
            ],
            // 8 video.
            [
                't'  => 'Trim a clip without re-encoding: ffmpeg stream copy in 60 seconds',
                'c'  => 'tutorials',
                'x'  => 'Cut the first ten seconds off a video instantly and losslessly, using the Big Buck Bunny trailer as the example.',
                'tg' => [ 'ffmpeg', 'HEVC' ],
                'l'  => 'Re-encoding a video to trim it wastes time and quality. With stream copy, ffmpeg just rewrites the container, which takes a fraction of a second.',
                's'  => [
                    [ 'The command', 'ffmpeg -ss 10 -i trailer.mp4 -c copy trimmed.mp4 cuts from the nearest keyframe after ten seconds. Put -ss before -i for speed; after it for accuracy at the cost of a slower seek.' ],
                ],
                'ul' => [ 'Stream copy cannot cut between keyframes.', 'Check keyframes with ffprobe -show_frames.', 'Use -avoid_negative_ts make_zero if players show a black first frame.' ],
                'v'  => [ 'mp4', 'https://media.w3.org/2010/05/bunny/trailer.mp4' ],
            ],
            // 9 image.
            [
                't'   => 'Wallpaper of the week #42: a portrait pick for the vertical monitor',
                'c'   => 'wallpapers',
                'x'   => 'A tall 4:5 frame for the rotated display next to your laptop, where code and logs live.',
                'tg'  => [ 'wallpapers', 'window management' ],
                'l'   => 'Plenty of readers run a second display in portrait for logs and pull requests. Landscape wallpapers get cropped to a sliver there, so this week we picked a tall one.',
                's'   => [
                    [ 'Per-display wallpapers', 'System Settings lets you set a different wallpaper for each display. Choose the display from the thumbnail row first, or macOS will apply the change to all of them.' ],
                ],
                'r'   => 'portrait',
                'cap' => 'Wallpaper of the week #42, a 4:5 portrait crop for a rotated 27-inch display.',
            ],
            // 10 standard.
            [
                't'    => 'Colima vs Docker Desktop: memory, battery and cold-start numbers',
                'c'    => 'virtualization',
                'x'    => 'We ran the same Compose stack on both for a week. Colima used half the memory; Docker Desktop was friendlier. Numbers inside.',
                'tg'   => [ 'Colima', 'Docker' ],
                'l'    => 'Both tools run containers in a lightweight Linux VM. The difference is everything around that VM: the GUI, the file sharing, and how much RAM sits reserved while you are not using it.',
                's'    => [
                    [ 'Cold start', 'Colima started a 4 GB VM in 11 seconds; Docker Desktop took 19 seconds to reach a green whale. Both were faster on the second start of the day.' ],
                    [ 'Memory and battery', 'With a Postgres, Redis, and Rails stack idling, Colima\'s VM used 1.6 GB and Docker Desktop 3.1 GB. Over a four-hour battery test the gap was about 25 minutes of runtime.' ],
                    [ 'File sharing', 'Both now use VirtioFS. Rails boot times were within a second of each other, which was not true two years ago.' ],
                ],
                'ul'   => [ 'Pick Colima if you live in the terminal.', 'Pick Docker Desktop if your team needs the GUI and extensions.', 'Either way, set a memory cap.' ],
                'code' => [ 'terminal', 'bash', "colima start --cpu 4 --memory 4 --vm-type vz --vz-rosetta --mount-type virtiofs\ndocker context use colima" ],
                'co'   => [ 'warning', 'Switching between the two changes the active Docker context. Run <code>docker context ls</code> if images seem to have vanished.' ],
            ],
            // 11 gallery.
            [
                't'   => 'Low Light pack: eight quiet photos for a calmer desktop',
                'c'   => 'wallpapers',
                'x'   => 'Muted colour, soft edges, and no bright spots behind your Dock.',
                'tg'  => [ 'wallpapers', 'menu bar' ],
                'l'   => 'The Low Light pack is our answer to readers who asked for something softer than the high-contrast packs.',
                's'   => [
                    [ 'Dock and menu bar', 'We checked every frame with the Dock pinned at the bottom and auto-hide off. None of them put a highlight where the Dock sits.' ],
                ],
                'cap' => 'Low Light',
            ],
            // 12 review.
            [
                't'     => 'Snapgrid review: window tiling that fights the menu bar',
                'c'     => 'reviews',
                'x'     => 'Snapgrid promises effortless tiling. In practice it misplaces windows on external displays and ignores the notch.',
                'tg'    => [ 'window management', 'Rectangle' ],
                'l'     => 'Snapgrid is a paid tiling manager with a grid editor and per-app layouts. The idea is good; the execution needs another year.',
                's'     => [
                    [ 'What works', 'The grid editor is pleasant, and saved layouts restore correctly on the built-in display.' ],
                    [ 'What does not', 'On a second monitor windows land a few pixels off-grid, layouts ignore the notch area, and the app lost its accessibility permission twice after macOS updates.' ],
                ],
                'score' => '4.5',
                'pros'  => [ 'Nice grid editor', 'Per-app layouts' ],
                'cons'  => [ 'Off-grid placement on external displays', 'Ignores the notch', 'Loses permissions after updates' ],
                'v'     => 'Stick with a free tiler until Snapgrid fixes multi-display placement.',
            ],
            // 13 video.
            [
                't'  => 'Sintel as a subtitle torture test: styling .ass files in IINA',
                'c'  => 'guides',
                'x'  => 'Sintel ships with subtitles in a dozen languages, which makes it perfect for testing fonts, positioning, and right-to-left text.',
                'tg' => [ 'IINA', 'dark mode' ],
                'l'  => 'Advanced SubStation Alpha subtitles carry their own fonts and positions. IINA honours most of it, and the few gaps are easy to fix in preferences.',
                's'  => [
                    [ 'Settings that matter', 'Turn off "Override ASS styles" to see the author\'s styling, set a fallback font that covers CJK and Arabic, and raise the subtitle position a little so it clears the on-screen controls.' ],
                ],
                'ul' => [ 'Use a font with wide script coverage as the fallback.', 'Check right-to-left lines for punctuation placement.', 'Save a per-file subtitle delay with Command-Shift-D.' ],
                'v'  => [ 'yt', 'https://www.youtube.com/watch?v=eRsGyueVLvQ' ],
            ],
            // 14 image.
            [
                't'   => 'Wallpaper of the week #43: a square crop for Stage Manager',
                'c'   => 'wallpapers',
                'x'   => 'Stage Manager thumbnails and the Lock Screen both centre-crop hard. A square source survives both.',
                'tg'  => [ 'wallpapers', 'macOS Sequoia' ],
                'l'   => 'Stage Manager shrinks the desktop into a strip, and the Lock Screen blurs it. A square image with the subject in the middle is the safest choice for both.',
                's'   => [
                    [ 'Why square', 'macOS scales wallpapers to fill, so a square image on a 16:10 display loses its top and bottom. Keep the subject central and that loss never shows.' ],
                ],
                'r'   => 'square',
                'cap' => 'Wallpaper of the week #43, a 1:1 crop that survives Stage Manager and the Lock Screen.',
            ],
            // 15 standard.
            [
                't'    => 'launchd, not cron: scheduling jobs the way macOS wants',
                'c'    => 'automation',
                'x'    => 'cron still works on macOS, but launchd survives sleep, logs properly, and restarts jobs that crash. Here is a minimal agent.',
                'tg'   => [ 'launchd', 'backups' ],
                'l'    => 'A laptop that sleeps through 3 a.m. never runs a 3 a.m. cron job. A launchd agent with StartCalendarInterval runs it as soon as the Mac wakes.',
                's'    => [
                    [ 'Agents and daemons', 'User agents live in ~/Library/LaunchAgents and run as you when you are logged in. Daemons live in /Library/LaunchDaemons and run as root at boot. Almost everything personal belongs in an agent.' ],
                    [ 'Loading the job', 'launchctl bootstrap gui/$(id -u) path/to/plist loads it for the current session; bootout removes it. The older load and unload verbs still work but print deprecation warnings.' ],
                    [ 'Logs', 'Point StandardOutPath and StandardErrorPath at files in ~/Library/Logs and Console.app will show them next to system logs.' ],
                ],
                'ul'   => [ 'Label jobs with reverse-DNS names.', 'Use absolute paths; launchd has a minimal PATH.', 'Test with launchctl kickstart -k.' ],
                'code' => [ 'dev.brewlog.brew-update.plist', 'xml', "<key>Label</key>\n<string>dev.brewlog.brew-update</string>\n<key>ProgramArguments</key>\n<array><string>/opt/homebrew/bin/brew</string><string>update</string></array>\n<key>StartCalendarInterval</key>\n<dict><key>Hour</key><integer>9</integer></dict>" ],
                'co'   => [ 'warning', 'A plist with a syntax error fails silently. Run <code>plutil -lint</code> on it before loading.' ],
            ],
            // 16 gallery.
            [
                't'   => 'Coastline pack: wallpapers for the notch era',
                'c'   => 'wallpapers',
                'x'   => 'Wide horizons with plenty of headroom, so the notch sits in empty space instead of cutting through the subject.',
                'tg'  => [ 'wallpapers', 'M-series' ],
                'l'   => 'The notch is only a problem when something interesting sits behind it. Every frame in this pack keeps the top centre empty.',
                's'   => [
                    [ 'Testing on real hardware', 'We previewed each photo on a 14-inch and a 16-inch MacBook Pro with the menu bar set to always show.' ],
                ],
                'cap' => 'Coastline',
            ],
            // 17 review.
            [
                't'     => 'Cask Commander review: a GUI for Homebrew that earns its menu bar spot',
                'c'     => 'reviews',
                'x'     => 'Cask Commander shows outdated formulae, pending casks, and services in one menu. It never hides what brew is actually doing.',
                'tg'    => [ 'Homebrew', 'menu bar' ],
                'l'     => 'Most Homebrew GUIs try to replace the command line. Cask Commander just watches it, shows you what is outdated, and runs the exact brew command you would have typed.',
                's'     => [
                    [ 'Good defaults', 'It checks for updates once a day, never auto-upgrades, and shows the full brew output in a log pane. Services started with brew services appear with start and stop toggles.' ],
                    [ 'Minor gripes', 'The menu gets long with more than 200 packages installed, and there is no search yet.' ],
                ],
                'score' => '8.5',
                'pros'  => [ 'Shows the real brew commands', 'Never upgrades without asking', 'brew services integration' ],
                'cons'  => [ 'Long menus on big installs', 'No search' ],
                'v'     => 'A menu bar app that makes Homebrew more visible without hiding the terminal from you.',
            ],
            // 18 video.
            [
                't'  => 'Encoding the Sintel trailer three ways: VideoToolbox vs x264 vs x265',
                'c'  => 'comparisons',
                'x'  => 'Hardware encoding is fast. Is it good? We encoded the Sintel trailer at the same bitrate three ways and compared.',
                'tg' => [ 'ffmpeg', 'HEVC' ],
                'l'  => 'VideoToolbox uses the media engine in Apple silicon. It is dramatically faster than software encoders, but it has historically needed more bitrate for the same quality.',
                's'  => [
                    [ 'Results', 'At 4 Mbps, x265 scored highest on VMAF, x264 close behind, and hevc_videotoolbox about four points lower. VideoToolbox finished in 6 seconds; x265 took 94.' ],
                ],
                'ul' => [ 'hevc_videotoolbox: 6 s, VMAF 88.1', 'libx264 medium: 41 s, VMAF 91.0', 'libx265 medium: 94 s, VMAF 92.3' ],
                'v'  => [ 'mp4', 'https://media.w3.org/2010/05/sintel/trailer.mp4' ],
            ],
            // 19 image.
            [
                't'   => 'Wallpaper of the week #44: widescreen for the ultrawide crowd',
                'c'   => 'wallpapers',
                'x'   => 'A wide landscape pick that still looks right when macOS stretches it across a 34-inch ultrawide.',
                'tg'  => [ 'wallpapers', 'dark mode' ],
                'l'   => 'Ultrawide displays crop the top and bottom of a 16:10 wallpaper. This week\'s frame has its interest in the middle band, so the crop costs nothing.',
                's'   => [
                    [ 'Fill or fit', 'Choose "Fill Screen" rather than "Fit to Screen" on ultrawides, or you will get black bars on both sides.' ],
                ],
                'r'   => 'landscape',
                'cap' => 'Wallpaper of the week #44, a wide landscape frame that crops cleanly on ultrawide displays.',
            ],
            // 20 standard.
            [
                't'    => 'FileVault, Gatekeeper and XProtect: what each one actually stops',
                'c'    => 'security',
                'x'    => 'Three built-in protections, three different threats. A plain-English map of what macOS already does for you.',
                'tg'   => [ 'FileVault', 'Gatekeeper' ],
                'l'    => 'macOS security features are often lumped together, but they guard different doors. Knowing which is which tells you what you still need to handle yourself.',
                's'    => [
                    [ 'FileVault: a stolen laptop', 'FileVault encrypts the startup disk. It protects data on a Mac that is powered off. Once you are logged in, it does nothing against malware.' ],
                    [ 'Gatekeeper: an unknown app', 'Gatekeeper checks that downloaded apps are signed and notarised before first launch. It is a first-run check, not an ongoing scanner.' ],
                    [ 'XProtect: known malware', 'XProtect matches files against Apple\'s signature list and updates silently. It catches known families, not new ones.' ],
                ],
                'ul'   => [ 'Turn on FileVault and store the recovery key offline.', 'Do not disable Gatekeeper globally; allow single apps instead.', 'Keep automatic security updates on.' ],
                'code' => [ 'terminal', 'bash', "fdesetup status\nspctl --status\nsystem_profiler SPInstallHistoryDataType | grep -A2 XProtect" ],
                'co'   => [ 'info', 'None of these protect you from a phishing page. A password manager that refuses to autofill on the wrong domain does.' ],
            ],
            // 21 gallery.
            [
                't'   => 'Monochrome pack: black-and-white wallpapers for focus mode',
                'c'   => 'wallpapers',
                'x'   => 'Colour is a distraction when you are trying to finish something. Pair these with a Focus filter and a quiet Dock.',
                'tg'  => [ 'wallpapers', 'Shortcuts' ],
                'l'   => 'Focus modes can change your wallpaper automatically. This pack is built for a Work focus: grey, calm, and easy on the eyes.',
                's'   => [
                    [ 'Automate the switch', 'In System Settings, open Focus, choose a focus, and add a wallpaper under Focus filters. The change happens the moment the focus turns on.' ],
                ],
                'cap' => 'Monochrome',
            ],
            // 22 review.
            [
                't'     => 'ClipStack 2 review: a clipboard manager that forgets things',
                'c'     => 'reviews',
                'x'     => 'A clipboard manager has one job. ClipStack 2 dropped entries, leaked passwords into history, and crashed on large images.',
                'tg'    => [ '1Password', 'menu bar' ],
                'l'     => 'ClipStack 2 is a paid upgrade with a new interface and sync. We used it for two weeks and went back to the free alternative.',
                's'     => [
                    [ 'The problems', 'History lost entries after sleep, it ignored the concealed-type flag that password managers set, so copied passwords appeared in history, and copying a large screenshot crashed it three times.' ],
                    [ 'Anything good?', 'The new pinboard view is nice, and sync between two Macs worked when the app was running.' ],
                ],
                'score' => '2.5',
                'pros'  => [ 'Pleasant pinboard view' ],
                'cons'  => [ 'Loses history after sleep', 'Stores copied passwords', 'Crashes on large images' ],
                'v'     => 'Avoid until the password leak is fixed. Clipboard history that records secrets is worse than none.',
            ],
            // 23 video.
            [
                't'  => 'Tears of Steel HDR check: what your MacBook display actually shows',
                'c'  => 'hardware',
                'x'  => 'The Tears of Steel HDR grade is a great way to see what XDR brightness does, and where SDR displays clip.',
                'tg' => [ 'HEVC', 'M-series' ],
                'l'  => 'Tears of Steel was graded for HDR, with bright practical lights and deep shadows in the same frame. It is an honest test of a display\'s range.',
                's'  => [
                    [ 'What to look for', 'Watch the highlights in the lab scene. On an XDR panel they stay detailed; on an SDR external display they clip to flat white.' ],
                ],
                'ul' => [ 'Set the display preset to "Apple XDR Display".', 'Turn off True Tone for accurate colour.', 'Compare with the same scene on an SDR monitor.' ],
                'v'  => [ 'yt', 'https://www.youtube.com/watch?v=R6MlUcmOul8' ],
            ],
            // 24 image.
            [
                't'   => 'Wallpaper of the week #45: a tall frame for the iPad in Sidecar',
                'c'   => 'wallpapers',
                'x'   => 'Sidecar uses your Mac\'s wallpaper on the iPad. In portrait that means a 3:4 crop, so this week\'s pick is tall.',
                'tg'  => [ 'wallpapers', 'Apple silicon' ],
                'l'   => 'Sidecar mirrors the Mac\'s wallpaper to the iPad, then crops it. With the iPad on a stand in portrait, a tall image keeps its subject intact.',
                's'   => [
                    [ 'Sidecar tips', 'Sidecar works best over a cable if your Wi-Fi is busy. Turn on "Show Touch Bar" only if you actually use it; it takes a chunk of screen.' ],
                ],
                'r'   => 'portrait',
                'cap' => 'Wallpaper of the week #45, a 4:5 frame that fits an iPad in portrait under Sidecar.',
            ],
            // 25 standard.
            [
                't'    => 'Neovim on Apple silicon: a config that survives macOS updates',
                'c'    => 'dev-tools',
                'x'    => 'Pin your plugin manager, keep language servers in Homebrew, and stop fixing your editor after every point release.',
                'tg'   => [ 'Neovim', 'Homebrew' ],
                'l'    => 'Most broken Neovim setups after a macOS update are really broken toolchains: a language server built against an old SDK, or a treesitter parser compiled for the wrong architecture.',
                's'    => [
                    [ 'Let Homebrew own the binaries', 'Install language servers and formatters with brew instead of a plugin-managed installer. Homebrew rebuilds them when the SDK changes.' ],
                    [ 'Lock your plugins', 'lazy.nvim writes a lockfile. Commit it, and update deliberately with :Lazy update when you have time to read the changelogs.' ],
                    [ 'Rebuild parsers', 'After Xcode command line tools update, run :TSUpdate once. Stale parsers are the most common cause of sudden highlight errors.' ],
                ],
                'ul'   => [ 'Commit lazy-lock.json.', 'Install LSPs with brew.', 'Run :checkhealth after every macOS update.' ],
                'code' => [ 'init.lua', 'lua', "vim.opt.number = true\nvim.opt.relativenumber = true\nrequire('lazy').setup('plugins', {\n  change_detection = { notify = false },\n  checker = { enabled = false },\n})" ],
                'co'   => [ 'tip', 'Keep <code>checker.enabled</code> off so plugin updates happen when you choose, not when you open a file.' ],
            ],
            // 26 gallery.
            [
                't'   => 'Neon Night pack: saturated colour for OLED-style contrast',
                'c'   => 'wallpapers',
                'x'   => 'For readers who asked for more colour: vivid frames that still leave the menu bar readable.',
                'tg'  => [ 'wallpapers', 'dark mode' ],
                'l'   => 'Not everyone wants grey. The Neon Night pack keeps a dark top edge but lets colour through everywhere else.',
                's'   => [
                    [ 'Reduce transparency', 'If a colourful wallpaper bleeds into your menu bar, turn on Reduce transparency in Accessibility settings. The bar becomes solid and the wallpaper stays.' ],
                ],
                'cap' => 'Neon Night',
            ],
            // 27 review.
            [
                't'     => 'Lanterna review: the best Mac backup app we have tested',
                'c'     => 'reviews',
                'x'     => 'Versioned, encrypted, verifiable, and it restores. Lanterna is the first backup app to score a perfect ten here.',
                'tg'    => [ 'backups', 'Time Machine' ],
                'l'     => 'We judge backup apps by restores, not backups. Lanterna restored every file in our test set from three destinations, and told us exactly what it was doing along the way.',
                's'     => [
                    [ 'Restores first', 'Lanterna runs a scheduled test restore of random files and reports the result. It is the feature every backup app should have.' ],
                    [ 'Everything else', 'Client-side encryption, deduplication across machines, and a command-line tool that mirrors the app, so it scripts cleanly.' ],
                ],
                'score' => '10',
                'label' => 'brewlog verdict',
                'pros'  => [ 'Automatic test restores', 'Client-side encryption', 'Full CLI' ],
                'cons'  => [ 'Setup assistant asks a lot of questions' ],
                'v'     => 'If your data matters, this is the backup app to buy.',
            ],
            // 28 video.
            [
                't'  => 'Making a looping hero video for your homepage with ffmpeg',
                'c'  => 'tutorials',
                'x'  => 'A five-second loop, no audio, under 500 KB. Here is the ffmpeg recipe, using a CC0 flower clip.',
                'tg' => [ 'ffmpeg', 'HEVC' ],
                'l'  => 'Background videos only work if they are tiny and loop without a jump. Both are one ffmpeg command away.',
                's'  => [
                    [ 'The recipe', 'Trim to a whole number of seconds, strip audio with -an, scale to 1280 wide, and encode with a high CRF. Then crossfade the last half second into the first for a seamless loop.' ],
                ],
                'ul' => [ 'Always strip audio with -an.', 'Use -movflags +faststart so it plays before it finishes downloading.', 'Add muted and playsinline for autoplay on phones.' ],
                'v'  => [ 'mp4', 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4' ],
            ],
            // 29 image.
            [
                't'   => 'Wallpaper of the week #46: a square pick for the Studio Display',
                'c'   => 'wallpapers',
                'x'   => 'Square sources scale cleanly to 5K. This week\'s is centred, so the crop to 16:9 loses nothing.',
                'tg'  => [ 'wallpapers', 'Apple silicon' ],
                'l'   => 'A 5K display shows every compression artefact. We picked a clean square source this week so the upscale stays sharp.',
                's'   => [
                    [ 'Resolution matters', 'On a 5K display a wallpaper needs at least 5120 pixels on its long edge to avoid visible softening. Our pick was downloaded at full size.' ],
                ],
                'r'   => 'square',
                'cap' => 'Wallpaper of the week #46, a centred square frame for a 5K Studio Display.',
            ],
            // 30 standard.
            [
                't'    => 'The SSH config every Mac developer should steal',
                'c'    => 'guides',
                'x'    => 'Keychain integration, connection sharing, and per-host keys in twenty lines of ~/.ssh/config.',
                'tg'   => [ 'ssh', '1Password' ],
                'l'    => 'Most people type long ssh commands they could have written once in ~/.ssh/config. A few lines give you short host names, faster reconnects, and keys that unlock with Touch ID.',
                's'    => [
                    [ 'Use the Keychain', 'UseKeychain yes and AddKeysToAgent yes store your passphrase in the macOS Keychain, so you type it once per login rather than once per connection.' ],
                    [ 'Share connections', 'ControlMaster auto with a ControlPersist timeout reuses one TCP connection for every session to the same host. Git over SSH becomes noticeably faster.' ],
                    [ 'One key per host', 'IdentitiesOnly yes stops the agent offering every key to every server, which avoids "too many authentication failures" errors.' ],
                ],
                'ul'   => [ 'Keep private keys in a password manager agent if you can.', 'Use Include to split work and personal hosts.', 'Never commit your config if it names internal hosts.' ],
                'code' => [ '~/.ssh/config', '', "Host *\n  UseKeychain yes\n  AddKeysToAgent yes\n  IdentitiesOnly yes\n  ControlMaster auto\n  ControlPath ~/.ssh/cm-%r@%h:%p\n  ControlPersist 10m" ],
                'co'   => [ 'tip', 'Run <code>ssh -G hostname</code> to print the final configuration ssh will use for a host.' ],
            ],
            // 31 gallery.
            [
                't'   => 'Blue Hour pack: cool tones for cool-headed debugging',
                'c'   => 'wallpapers',
                'x'   => 'Blue and teal frames that sit well behind a cyan-accented terminal theme.',
                'tg'  => [ 'wallpapers', 'iTerm2' ],
                'l'   => 'If your terminal theme leans cyan, a warm wallpaper clashes. This pack matches the cooler palettes most of us run.',
                's'   => [
                    [ 'Match your theme', 'Pick the wallpaper after the terminal theme, not before. It is much easier to find a photo that suits a palette than the other way around.' ],
                ],
                'cap' => 'Blue Hour',
            ],
            // 32 review.
            [
                't'     => 'Portside review: an SSH client with good ideas and odd defaults',
                'c'     => 'reviews',
                'x'     => 'Portside has a lovely host browser and SFTP pane, but it ignores your ssh config and stores keys its own way.',
                'tg'    => [ 'ssh', 'Tailscale' ],
                'l'     => 'Portside is a native SSH client with tabs, a host sidebar, and a built-in SFTP browser. It looks great, and then it asks you to import your keys.',
                's'     => [
                    [ 'The good', 'Host groups, colour-coded tabs, and drag-and-drop SFTP. Tailscale hosts are discovered automatically.' ],
                    [ 'The odd', 'It does not read ~/.ssh/config by default and keeps imported keys in its own vault. Both can be changed, but the defaults push you away from standard tooling.' ],
                ],
                'score' => '6',
                'pros'  => [ 'Beautiful host browser', 'Built-in SFTP', 'Tailscale discovery' ],
                'cons'  => [ 'Ignores ssh config by default', 'Own key vault' ],
                'v'     => 'Good for people new to SSH; power users will fight the defaults.',
            ],
            // 33 video.
            [
                't'  => 'Elephants Dream at twenty: why we still use it to test video pipelines',
                'c'  => 'news',
                'x'  => 'The first Blender open movie is two decades old and still the clip we reach for when a player misbehaves.',
                'tg' => [ 'IINA', 'ffmpeg' ],
                'l'  => 'Elephants Dream was released under an open licence, with every source file available. That makes it reproducible in a way commercial test footage never is.',
                's'  => [
                    [ 'Why it still matters', 'Its dark, detailed interiors stress banding and deblocking. If a new encoder setting makes Elephants Dream look worse, it will make your footage look worse too.' ],
                ],
                'ul' => [ 'Open licence, full source available.', 'Dark scenes expose banding.', 'Short enough to encode many times.' ],
                'v'  => [ 'yt', 'https://www.youtube.com/watch?v=TLkA0RELQ1g' ],
            ],
            // 34 image.
            [
                't'   => 'Wallpaper of the week #47: a landscape pick for the 16-inch',
                'c'   => 'wallpapers',
                'x'   => 'The 16-inch MacBook Pro has room to breathe. This week\'s pick uses it, with a low horizon and lots of sky.',
                'tg'  => [ 'wallpapers', 'M-series' ],
                'l'   => 'A bigger display means a bigger menu bar area to keep dark. This frame keeps its detail in the lower half.',
                's'   => [
                    [ 'Dynamic Desktop', 'You can build your own light and dark variant as a HEIC with the free wallpapper tool. Pair this frame with a brighter edit for daytime.' ],
                ],
                'r'   => 'landscape',
                'cap' => 'Wallpaper of the week #47, a low-horizon landscape for the 16-inch MacBook Pro.',
            ],
            // 35 standard.
            [
                't'    => 'What changed for developers in the latest macOS point releases',
                'c'    => 'news',
                'x'    => 'Command line tools, Python, and a quiet change to how launchd reports failures. The release notes, translated.',
                'tg'   => [ 'macOS Sequoia', 'Python' ],
                'l'    => 'Point releases rarely get headlines, but they are where developer-facing changes land. We read the release notes so you do not have to.',
                's'    => [
                    [ 'Command line tools', 'A new CLT build ships with an updated clang and a refreshed SDK. Rebuild native gems and Python wheels if you see linker warnings.' ],
                    [ 'Python', 'The system python3 stub still prompts to install the CLT. Use a Homebrew or uv-managed Python for anything real.' ],
                    [ 'launchd', 'launchctl print now shows the last exit reason for failed jobs, which makes debugging agents much less painful.' ],
                ],
                'ul'   => [ 'Rebuild native extensions after a CLT update.', 'Do not depend on the system Python.', 'Use launchctl print to debug agents.' ],
                'code' => [ 'terminal', 'bash', "sw_vers\nxcode-select -p\npkgutil --pkg-info=com.apple.pkg.CLTools_Executables | grep version" ],
                'co'   => [ 'info', 'Check the CLT version before filing a bug: many "macOS broke my build" issues are really CLT updates.' ],
            ],
            // 36 gallery.
            [
                't'   => 'Grain pack: film-look wallpapers with real texture',
                'c'   => 'wallpapers',
                'x'   => 'Photos with visible grain hide banding on gradient-heavy displays and feel less clinical than clean digital frames.',
                'tg'  => [ 'wallpapers', 'dark mode' ],
                'l'   => 'Smooth gradients show banding on 8-bit panels. A little grain dithers it away, which is why this pack leans into texture.',
                's'   => [
                    [ 'On external displays', 'Many external monitors are 8-bit. If you see stripes in dark gradients, a grainy wallpaper is the easiest fix.' ],
                ],
                'cap' => 'Grain',
            ],
            // 37 review.
            [
                't'     => 'Dockside review: a Dock replacement nobody asked for',
                'c'     => 'reviews',
                'x'     => 'Dockside replaces the macOS Dock with a floating shelf. It is slower, less stable, and breaks drag and drop.',
                'tg'    => [ 'menu bar', 'window management' ],
                'l'     => 'Dockside hides the system Dock and draws its own. The idea is more customisation; the result is a slower Dock with fewer features.',
                's'     => [
                    [ 'Problems', 'Drag and drop onto Dockside icons fails for about half of apps, it adds a noticeable delay on hover, and it reappeared over full-screen apps in our testing.' ],
                    [ 'Upsides', 'The theming options are extensive and the per-space layouts are clever.' ],
                ],
                'score' => '3',
                'pros'  => [ 'Extensive theming', 'Per-space layouts' ],
                'cons'  => [ 'Broken drag and drop', 'Hover delay', 'Shows over full-screen apps' ],
                'v'     => 'The system Dock is better at being a Dock.',
            ],
            // 38 video.
            [
                't'  => 'Hardware decode on the M-series: watching Activity Monitor while Sintel plays',
                'c'  => 'hardware',
                'x'  => 'The media engine does the work, the CPU idles. Here is what that looks like in Activity Monitor and powermetrics.',
                'tg' => [ 'M-series', 'benchmarks' ],
                'l'  => 'Hardware decoding is easy to talk about and hard to see. Playing the Sintel trailer with powermetrics open makes it obvious.',
                's'  => [
                    [ 'Reading the numbers', 'With hardware decode on, CPU usage sits under 5 percent and the ANE and media engine rows carry the load. Force software decode and CPU jumps above 60 percent on an M1.' ],
                ],
                'ul' => [ 'Run sudo powermetrics --samplers gpu_power,ane_power.', 'Toggle hardware decoding in IINA preferences.', 'Compare battery drain over ten minutes.' ],
                'v'  => [ 'mp4', 'https://download.blender.org/durian/trailer/sintel_trailer-480p.mp4' ],
            ],
            // 39 image.
            [
                't'   => 'Wallpaper of the week #48: a portrait crop for the phone on your desk',
                'c'   => 'wallpapers',
                'x'   => 'A matching tall crop for your phone, so the desk looks like it was planned.',
                'tg'  => [ 'wallpapers', 'dark mode' ],
                'l'   => 'Readers asked for matching phone crops. This week\'s pick comes as a tall 4:5 frame that works as a Lock Screen with the clock on top.',
                's'   => [
                    [ 'Depth effect', 'The Lock Screen depth effect needs a clear subject. Tall frames with space at the top give the clock room to sit behind it.' ],
                ],
                'r'   => 'portrait',
                'cap' => 'Wallpaper of the week #48, a tall crop that doubles as a phone Lock Screen.',
            ],
            // 40 standard.
            [
                't'    => 'Raycast script commands: five we run every day',
                'c'    => 'automation',
                'x'    => 'Tiny shell scripts with a comment header become searchable commands. These five save us minutes every day.',
                'tg'   => [ 'Raycast', 'Shortcuts' ],
                'l'    => 'A Raycast script command is just a script with a few metadata comments at the top. If you can write a shell one-liner, you can write one.',
                's'    => [
                    [ 'Our five', 'Toggle dark mode, copy the current Git branch, restart the Colima VM, open the Brewfile in Neovim, and flush the DNS cache.' ],
                    [ 'Arguments', 'Add an argument metadata line and Raycast shows an input field. Our "new branch" command takes a ticket number and does the rest.' ],
                    [ 'Sharing', 'Keep scripts in your dotfiles repository and point Raycast at the folder. A new Mac gets all of them at once.' ],
                ],
                'ul'   => [ 'Use silent mode for scripts with no output.', 'Set a refresh time for inline scripts.', 'Keep scripts in version control.' ],
                'code' => [ 'toggle-dark-mode.sh', 'bash', "#!/bin/bash\n# @raycast.schemaVersion 1\n# @raycast.title Toggle Dark Mode\n# @raycast.mode silent\nosascript -e 'tell application \"System Events\" to tell appearance preferences to set dark mode to not dark mode'" ],
                'co'   => [ 'tip', 'Scripts run with a minimal PATH. Use absolute paths such as <code>/opt/homebrew/bin/colima</code>.' ],
            ],
            // 41 gallery.
            [
                't'   => 'Summit pack: mountain-scale wallpapers for big displays',
                'c'   => 'wallpapers',
                'x'   => 'High-resolution frames with enough detail to hold up on a 6K display.',
                'tg'  => [ 'wallpapers', 'Apple silicon' ],
                'l'   => 'Large displays punish small wallpapers. Every source image in this pack is at least 5000 pixels wide.',
                's'   => [
                    [ 'Storage', 'Custom wallpapers live in ~/Library/Application Support. Keep a copy in your dotfiles backup so a restore brings them back.' ],
                ],
                'cap' => 'Summit',
            ],
            // 42 review.
            [
                't'     => 'Keyloom review: keyboard macros without the learning cliff',
                'c'     => 'reviews',
                'x'     => 'Keyloom records what you do and turns it into an editable macro. Less powerful than the veterans, much easier to start with.',
                'tg'    => [ 'Keyboard Maestro', 'Hammerspoon' ],
                'l'     => 'Macro tools usually start with an empty canvas. Keyloom starts with a record button and lets you tidy the result afterwards.',
                's'     => [
                    [ 'Strengths', 'Recording is reliable, the editor explains each step in plain English, and macros can be triggered by hotkeys, typed strings, or app launches.' ],
                    [ 'Limits', 'There are no variables or loops yet, so complex automations still need a more powerful tool.' ],
                ],
                'score' => '7',
                'pros'  => [ 'Record-first workflow', 'Readable editor', 'Flexible triggers' ],
                'cons'  => [ 'No variables or loops' ],
                'v'     => 'The best first macro app; you may outgrow it.',
            ],
            // 43 video.
            [
                't'  => 'Spring on a MacBook Air: fanless playback and thermals',
                'c'  => 'hardware',
                'x'  => 'Blender\'s Spring is a beautiful stress test. We played it on loop on a fanless Air for an hour and logged the temperatures.',
                'tg' => [ 'Apple silicon', 'benchmarks' ],
                'l'  => 'A fanless laptop has to throttle eventually. Video playback should not be the thing that makes it, and with hardware decode it is not.',
                's'  => [
                    [ 'The results', 'After an hour of 4K playback the Air\'s SoC settled at 41 °C with no throttling. The bottom case was warm, never hot.' ],
                ],
                'ul' => [ 'Peak SoC temperature: 41 °C', 'Battery used: 9 percent', 'Dropped frames: 0' ],
                'v'  => [ 'yt', 'https://www.youtube.com/watch?v=WhWc3b3KhnY' ],
            ],
            // 44 image.
            [
                't'   => 'Wallpaper of the week #49: a square crop for the menu bar weather app',
                'c'   => 'wallpapers',
                'x'   => 'Some menu bar apps borrow your wallpaper for their background. Square frames look best in their little popovers.',
                'tg'  => [ 'wallpapers', 'menu bar' ],
                'l'   => 'A few menu bar utilities show a blurred slice of the wallpaper in their popover. A centred square source keeps that slice interesting.',
                's'   => [
                    [ 'Blur and contrast', 'Popovers blur the background heavily, so pick an image with clear light and dark areas rather than fine detail.' ],
                ],
                'r'   => 'square',
                'cap' => 'Wallpaper of the week #49, a square frame that stays readable under a blurred popover.',
            ],
            // 45 standard.
            [
                't'    => 'Backups that actually restore: Time Machine plus rsync',
                'c'    => 'tutorials',
                'x'    => 'Time Machine for versions, rsync for a plain copy you can read anywhere. Then test the restore.',
                'tg'   => [ 'Time Machine', 'rsync' ],
                'l'    => 'A backup you have never restored is a hope, not a backup. Two independent copies in two formats, tested monthly, is the setup we recommend.',
                's'    => [
                    [ 'Time Machine for history', 'Time Machine keeps hourly, daily, and weekly versions. Point it at an APFS-formatted drive and let it run.' ],
                    [ 'rsync for a plain copy', 'A nightly rsync of your home folder to a second drive gives you files you can open on any computer, with no special software.' ],
                    [ 'Test the restore', 'Once a month, restore a random file from each backup to the desktop and open it. Put it in your calendar.' ],
                ],
                'ul'   => [ 'Keep one backup off-site.', 'Exclude caches to save space.', 'Test restores monthly.' ],
                'code' => [ 'backup.sh', 'bash', "rsync -aH --delete \\\n  --exclude 'Library/Caches' \\\n  ~/ /Volumes/Archive/home/" ],
                'co'   => [ 'warning', '<code>--delete</code> removes files from the destination that no longer exist in the source. Run with <code>-n</code> first.' ],
            ],
            // 46 gallery.
            [
                't'   => 'City Lights pack: urban frames for the late-night terminal',
                'c'   => 'wallpapers',
                'x'   => 'Lights, reflections, and deep blacks for anyone who does their best work after dark.',
                'tg'  => [ 'wallpapers', 'tmux' ],
                'l'   => 'The last pack of the season. Busy frames, but with a dark top edge so the menu bar stays readable.',
                's'   => [
                    [ 'Behind a translucent terminal', 'Set your terminal background opacity to about 90 percent and enable blur. These photos turn into soft colour fields behind your code.' ],
                ],
                'cap' => 'City Lights',
            ],
            // 47 review.
            [
                't'     => 'Quietfan review: fan control that mostly stays out of the way',
                'c'     => 'reviews',
                'x'     => 'Quietfan keeps an Intel MacBook quieter under load, but its Apple silicon support is thin and the helper tool is heavy.',
                'tg'    => [ 'M-series', 'menu bar' ],
                'l'     => 'Fan control apps matter most on older Intel Macs. Quietfan does that job well and does little on Apple silicon, where fans rarely spin anyway.',
                's'     => [
                    [ 'On Intel', 'Custom curves kept a 2019 MacBook Pro 800 rpm quieter during compiles, with temperatures still inside Apple\'s limits.' ],
                    [ 'On Apple silicon', 'The app mostly displays sensors. Its privileged helper stays resident and uses 60 MB of memory for little benefit.' ],
                ],
                'score' => '5.5',
                'pros'  => [ 'Effective curves on Intel', 'Clear sensor display' ],
                'cons'  => [ 'Little use on Apple silicon', 'Heavy helper process' ],
                'v'     => 'Worth it on an Intel Mac, skip it on anything newer.',
            ],
            // 48 video.
            [
                't'  => 'Screen-recording demos that do not stutter: capture settings we use',
                'c'  => 'guides',
                'x'  => 'Frame rate, codec, and cursor settings that keep tutorial recordings smooth and small.',
                'tg' => [ 'ffmpeg', 'Apple silicon' ],
                'l'  => 'Stuttery screen recordings are usually a frame-rate mismatch between the display and the recorder. Fix that and most problems disappear.',
                's'  => [
                    [ 'Our settings', 'Record at the display\'s refresh rate or an even divisor of it, use HEVC with hardware encoding, and turn on cursor highlighting only for demos with lots of clicking.' ],
                ],
                'ul' => [ '60 fps on ProMotion displays, not 30.', 'HEVC hardware encoding for small files.', 'Hide desktop icons before recording.' ],
                'v'  => [ 'mp4', 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/friday.mp4' ],
            ],
            // 49 image.
            [
                't'   => 'Wallpaper of the week #50: the season finale, in 16:10',
                'c'   => 'wallpapers',
                'x'   => 'Fifty weeks, fifty picks. The last one of the season is a wide 16:10 frame for every MacBook.',
                'tg'  => [ 'wallpapers', 'M-series' ],
                'l'   => 'Our fiftieth weekly pick closes the season. Thanks to everyone who sent suggestions; the reader picks will be back next year.',
                's'   => [
                    [ 'Get the whole set', 'Every weekly pick this season is in the archive under the Wallpapers category, sorted newest first.' ],
                ],
                'r'   => 'landscape',
                'cap' => 'Wallpaper of the week #50, a 16:10 frame that fits every current MacBook.',
            ],
        ];
    }

    /**
     * Returns the content kind for a post index.
     */
    private function kind( int $index ): string {
        return self::KINDS[ $index % count( self::KINDS ) ];
    }

    /**
     * Creates the demo posts with dates, authors, terms, and body text.
     */
    private function create_posts(): void {
        $data     = $this->post_data();
        $cats     = $this->category_data();
        $logins   = array_keys( $this->users );
        $tag_keys = array_keys( $this->tags );
        $quotes   = $this->quotes();
        $total    = $this->opts['count'];
        $progress = WP_CLI\Utils\make_progress_bar( 'Creating posts', $total );

        for ( $i = 0; $i < $total; $i++ ) {
            $this->seed( 'post', $i );
            $post = $data[ $i ];
            $kind = $this->kind( $i );

            if ( 0 === $i % 3 ) {
                $offset = $this->rand( 2 * HOUR_IN_SECONDS, 7 * DAY_IN_SECONDS - 1 );
            } else {
                $offset = $this->rand( 7 * DAY_IN_SECONDS, 730 * DAY_IN_SECONDS );
            }
            $gmt_ts = $this->anchor - $offset;
            $gmt    = gmdate( 'Y-m-d H:i:s', $gmt_ts );

            $owner  = $cats[ $post['c'] ][2] ?? 'sam';
            $login  = $this->rand( 1, 10 ) <= 7 || empty( $logins ) ? $owner : $logins[ $this->rand( 0, count( $logins ) - 1 ) ];
            $author = $this->users[ $login ] ?? get_current_user_id();

            $tag_slugs = [];
            foreach ( $post['tg'] as $name ) {
                $tag_slugs[] = sanitize_title( $name );
            }
            if ( 2 === $i % 6 ) {
                array_unshift( $tag_slugs, 'featured' );
            }
            if ( $tag_keys ) {
                $tag_slugs[] = $tag_keys[ 1 + ( $i % ( count( $tag_keys ) - 1 ) ) ];
                $extra       = $this->rand( 0, 1 );
                for ( $e = 0; $e < $extra; $e++ ) {
                    $tag_slugs[] = $tag_keys[ $this->rand( 1, count( $tag_keys ) - 1 ) ];
                }
            }
            $tag_slugs = array_slice( array_values( array_unique( $tag_slugs ) ), 0, 5 );
            $tag_ids   = [];
            foreach ( $tag_slugs as $slug ) {
                if ( isset( $this->tags[ $slug ] ) ) {
                    $tag_ids[] = $this->tags[ $slug ];
                }
            }

            $body = $this->build_body( $kind, $post, $quotes[ intdiv( $i, 5 ) % count( $quotes ) ], $i );

            $id = wp_insert_post(
                [
                    'post_type'      => 'post',
                    'post_status'    => 'publish',
                    'post_title'     => $post['t'],
                    'post_excerpt'   => $post['x'],
                    'post_content'   => $body,
                    'post_author'    => $author,
                    'post_date'      => get_date_from_gmt( $gmt ),
                    'post_date_gmt'  => $gmt,
                    'comment_status' => 'open',
                    'ping_status'    => 'closed',
                    'post_category'  => isset( $this->cats[ $post['c'] ] ) ? [ $this->cats[ $post['c'] ] ] : [],
                    'tags_input'     => $tag_ids,
                    'meta_input'     => [ self::FLAG => 1 ],
                ],
                true
            );

            if ( is_wp_error( $id ) ) {
                WP_CLI::warning( 'Could not create post ' . $i . ': ' . $id->get_error_message() );
                $progress->tick();
                continue;
            }

            $this->posts[ $i ]             = (int) $id;
            $this->dates[ $id ]            = $gmt_ts;
            $slug                          = get_post_field( 'post_name', $id );
            $this->state['posts'][ $slug ] = $kind;

            if ( in_array( $i, self::STICKY, true ) ) {
                stick_post( $id );
                $this->state['sticky'][] = (int) $id;
            }
            $progress->tick();
        }
        $progress->finish();
        $this->save_state();
    }

    /**
     * Builds classic-editor HTML for a post; media tokens are filled in later.
     */
    private function build_body( string $kind, array $post, array $quote, int $index ): string {
        $html = '<p>' . esc_html( $post['l'] ) . '</p>';

        if ( 'gallery' === $kind ) {
            $html .= "\n\n{{gallery}}\n\n";
        } elseif ( 'image' === $kind ) {
            $html .= "\n\n{{image}}\n\n";
        } elseif ( 'video' === $kind ) {
            $html .= "\n\n{{video}}\n\n";
        }

        foreach ( $post['s'] as $section ) {
            $html .= '<h2 id="' . esc_attr( sanitize_title( $section[0] ) ) . '">' . esc_html( $section[0] ) . '</h2>';
            $html .= '<p>' . esc_html( $section[1] ) . '</p>';
        }

        if ( ! empty( $post['ul'] ) ) {
            $html .= '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $post['ul'] ) ) . '</li></ul>';
        }

        if ( 'standard' === $kind ) {
            $code  = $post['code'];
            $attrs = '';
            if ( 0 !== $index % 4 && '' !== $code[0] ) {
                $attrs .= ' filename="' . esc_attr( $code[0] ) . '"';
            }
            if ( '' !== $code[1] ) {
                $attrs .= ' lang="' . esc_attr( $code[1] ) . '"';
            }
            if ( 15 === $index ) {
                $attrs .= ' copy="false"';
            }
            $html .= "\n\n[code_block{$attrs}]" . esc_html( $code[2] ) . "[/code_block]\n\n";
            $html .= '<blockquote><p>' . esc_html( $quote[0] ) . '</p><cite>' . wp_kses( $quote[1], [ 'em' => [] ] ) . '</cite></blockquote>';
            $html .= "\n\n[callout type=\"{$post['co'][0]}\"]" . $post['co'][1] . "[/callout]\n\n";
        }

        if ( 'review' === $kind ) {
            $html .= '<h2 id="pros-and-cons">Pros and cons</h2>';
            $html .= '<ul><li>' . implode( '</li><li>', array_map( fn( $p ) => '<strong>Pro:</strong> ' . esc_html( $p ), $post['pros'] ) ) . '</li>';
            $html .= '<li>' . implode( '</li><li>', array_map( fn( $c ) => '<strong>Con:</strong> ' . esc_html( $c ), $post['cons'] ) ) . '</li></ul>';
            $label = isset( $post['label'] ) ? ' label="' . esc_attr( $post['label'] ) . '"' : '';
            $html .= "\n\n[rating score=\"{$post['score']}\"{$label}]" . esc_html( $post['v'] ) . "[/rating]\n\n";
        }

        if ( 'gallery' === $kind ) {
            $html .= '<p>Click any frame to open it full size, then right-click and choose "Set Desktop Picture". Every photo comes from picsum.photos and is free to use.</p>';
        }

        return $html;
    }

    /**
     * Downloads (or reuses) a picsum image, re-seeding duplicates by file hash.
     */
    private function fetch_image( string $seed, int $w, int $h ): ?array {
        $dir = trailingslashit( sys_get_temp_dir() ) . 'darkvibes-demo-cache';
        if ( ! is_dir( $dir ) ) {
            wp_mkdir_p( $dir );
        }

        for ( $attempt = 0; $attempt < 4; $attempt++ ) {
            $try  = 0 === $attempt ? $seed : $seed . '-r' . $attempt;
            $file = $dir . '/' . $try . '-' . $w . 'x' . $h . '.jpg';

            if ( ! file_exists( $file ) || ! filesize( $file ) ) {
                $url = sprintf( self::PICSUM, rawurlencode( $try ), $w, $h );
                $tmp = null;
                for ( $retry = 0; $retry < 3; $retry++ ) {
                    $tmp = download_url( $url, 60 );
                    if ( ! is_wp_error( $tmp ) ) {
                        break;
                    }
                }
                if ( is_wp_error( $tmp ) ) {
                    WP_CLI::warning( 'Download failed for ' . $url . ': ' . $tmp->get_error_message() );
                    ++$this->failed;
                    return null;
                }
                copy( $tmp, $file );
                wp_delete_file( $tmp );
            }

            $hash = md5_file( $file );
            if ( isset( $this->hashes[ $hash ] ) && $this->hashes[ $hash ] !== $try ) {
                continue;
            }
            $this->hashes[ $hash ] = $try;
            return [
                'file' => $file,
                'seed' => $try,
            ];
        }
        WP_CLI::warning( 'Could not find a unique photo for seed ' . $seed );
        return null;
    }

    /**
     * Sideloads a cached file into the media library and flags it.
     */
    private function sideload( string $file, string $name, int $parent_id, array $data, string $alt ): int {
        $tmp = wp_tempnam( $name );
        if ( ! $tmp || ! copy( $file, $tmp ) ) {
            WP_CLI::warning( 'Could not copy ' . $file . ' for sideloading.' );
            return 0;
        }
        $id = media_handle_sideload(
            [
                'name'     => $name,
                'tmp_name' => $tmp,
            ],
            $parent_id,
            null,
            $data
        );
        if ( is_wp_error( $id ) ) {
            wp_delete_file( $tmp );
            WP_CLI::warning( 'Sideload failed for ' . $name . ': ' . $id->get_error_message() );
            return 0;
        }
        update_post_meta( $id, self::FLAG, 1 );
        update_post_meta( $id, '_wp_attachment_image_alt', $alt );
        ++$this->images;
        return (int) $id;
    }

    /**
     * Sideloads gallery, inline, and poster images, then fills the post bodies.
     */
    private function create_media(): void {
        $data     = $this->post_data();
        $progress = WP_CLI\Utils\make_progress_bar( 'Sideloading media', count( $this->posts ) );
        $pool     = [];
        for ( $p = 1; $p <= 16; $p++ ) {
            $pool[] = 'darkvibes-wall-' . $p;
        }
        $sizes = [
            'landscape' => [ 1600, 1000 ],
            'portrait'  => [ 1200, 1500 ],
            'square'    => [ 1200, 1200 ],
        ];

        foreach ( $this->posts as $i => $post_id ) {
            $this->seed( 'media', $i );
            $post  = $data[ $i ];
            $kind  = $this->kind( $i );
            $token = '';
            $html  = '';

            if ( 'gallery' === $kind ) {
                $token = '{{gallery}}';
                $count = 16 === $i ? 12 : ( $this->rand( 0, 1 ) ? 8 : 4 );
                $picks = array_slice( $this->shuffle( $pool ), 0, $count );
                $ids   = [];
                foreach ( $picks as $n => $seed ) {
                    $img = $this->fetch_image( $seed, 900, 600 );
                    if ( ! $img ) {
                        continue;
                    }
                    $label = sprintf( '%s pack, frame %d', $post['cap'], $n + 1 );
                    $id    = $this->sideload(
                        $img['file'],
                        $img['seed'] . '.jpg',
                        $post_id,
                        [
                            'post_title'   => $label,
                            'post_excerpt' => sprintf( '%s · %d of %d', $post['cap'], $n + 1, $count ),
                            'menu_order'   => $n + 1,
                        ],
                        sprintf( 'Wallpaper %d of %d from the %s pack', $n + 1, $count, $post['cap'] )
                    );
                    if ( $id ) {
                        $ids[] = $id;
                    }
                }
                $extra = '';
                if ( 11 === $i ) {
                    $extra = ' caption="false"';
                } elseif ( 36 === $i ) {
                    $extra = ' lightbox="false"';
                }
                $html = $ids ? '[gallery ids="' . implode( ',', $ids ) . '"' . $extra . ']' : '';
            } elseif ( 'image' === $kind ) {
                $token = '{{image}}';
                $size  = $sizes[ $post['r'] ];
                $img   = $this->fetch_image( 'darkvibes-week-' . $i, $size[0], $size[1] );
                if ( $img ) {
                    $id = $this->sideload(
                        $img['file'],
                        $img['seed'] . '.jpg',
                        $post_id,
                        [
                            'post_title'   => $post['t'],
                            'post_excerpt' => $post['cap'],
                            'menu_order'   => 0,
                        ],
                        $post['cap']
                    );
                    if ( $id ) {
                        $src  = wp_get_attachment_image_src( $id, 'large' );
                        $fit  = wp_constrain_dimensions( (int) $src[1], (int) $src[2], 800 );
                        $html = sprintf(
                            '[caption id="attachment_%1$d" align="aligncenter" width="%2$d"]<img class="size-large wp-image-%1$d" src="%3$s" alt="%4$s" width="%2$d" height="%5$d" /> %6$s[/caption]',
                            $id,
                            (int) $fit[0],
                            esc_url( $src[0] ),
                            esc_attr( $post['cap'] ),
                            (int) $fit[1],
                            esc_html( $post['cap'] )
                        );
                    }
                }
            } elseif ( 'video' === $kind ) {
                $token = '{{video}}';
                if ( 'yt' === $post['v'][0] ) {
                    $html = $post['v'][1];
                } else {
                    $img    = $this->fetch_image( 'darkvibes-poster-' . $i, 1600, 900 );
                    $poster = '';
                    if ( $img ) {
                        $id     = $this->sideload(
                            $img['file'],
                            $img['seed'] . '.jpg',
                            $post_id,
                            [
                                'post_title'   => 'Poster: ' . $post['t'],
                                'post_excerpt' => 'Poster frame for the video in this post.',
                                'menu_order'   => 0,
                            ],
                            'Poster frame for ' . $post['t']
                        );
                        $poster = $id ? (string) wp_get_attachment_url( $id ) : '';
                    }
                    $html = sprintf( '[video mp4="%s"%s width="1600" height="900"][/video]', esc_url( $post['v'][1] ), $poster ? ' poster="' . esc_url( $poster ) . '"' : '' );
                }
            }

            if ( $token ) {
                $content = str_replace( $token, $html, (string) get_post_field( 'post_content', $post_id ) );
                wp_update_post(
                    [
                        'ID'           => $post_id,
                        'post_content' => $content,
                    ]
                );
            }
            $progress->tick();
        }
        $progress->finish();

        $this->create_brand_images();
    }

    /**
     * Draws the logo and site icon with GD and adds them to the media library.
     */
    private function create_brand_images(): void {
        $brand = $this->brand();
        $specs = [
            'logo' => [ 'brewlog-logo', 64, 64, 'BL' ],
            'icon' => [ 'brewlog-site-icon', 512, 512, 'B' ],
        ];
        foreach ( $specs as $key => $spec ) {
            $png = $this->draw_mark( $spec[1], $spec[2], $spec[3], $brand['color'], $brand['ink'] );
            if ( ! $png ) {
                WP_CLI::warning( 'GD could not draw the ' . $key . '.' );
                continue;
            }
            $id = $this->sideload(
                $png,
                $spec[0] . '.png',
                0,
                [
                    'post_title'   => 'brewlog.dev ' . $key,
                    'post_excerpt' => '',
                ],
                'brewlog.dev ' . $key
            );
            wp_delete_file( $png );
            $this->state[ $key ] = $id;
        }
        $this->save_state();
    }

    /**
     * Renders text centred on a solid square and returns a temp PNG path.
     */
    private function draw_mark( int $w, int $h, string $text, string $bg, string $fg ): ?string {
        if ( ! function_exists( 'imagecreatetruecolor' ) ) {
            return null;
        }
        $img  = imagecreatetruecolor( $w, $h );
        $rgb  = sscanf( $bg, '#%02x%02x%02x' );
        $ink  = sscanf( $fg, '#%02x%02x%02x' );
        $back = imagecolorallocate( $img, $rgb[0], $rgb[1], $rgb[2] );
        $fore = imagecolorallocate( $img, $ink[0], $ink[1], $ink[2] );
        imagefilledrectangle( $img, 0, 0, $w, $h, $back );

        $font = '';
        foreach ( [ '/usr/share/fonts/truetype/dejavu/DejaVuSansMono-Bold.ttf', '/usr/share/fonts/truetype/liberation/LiberationMono-Bold.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/System/Library/Fonts/Menlo.ttc', '/Library/Fonts/Arial Bold.ttf' ] as $candidate ) {
            if ( file_exists( $candidate ) ) {
                $font = $candidate;
                break;
            }
        }

        if ( $font && function_exists( 'imagettftext' ) ) {
            $size = $h * ( strlen( $text ) > 1 ? 0.42 : 0.62 );
            $box  = imagettfbbox( $size, 0, $font, $text );
            $tw   = $box[2] - $box[0];
            $th   = $box[1] - $box[7];
            $x    = (int) ( ( $w - $tw ) / 2 - $box[0] );
            $y    = (int) ( ( $h + $th ) / 2 - $box[1] );
            imagettftext( $img, $size, 0, $x, $y, $fore, $font, $text );
        } else {
            $small = imagecreatetruecolor( imagefontwidth( 5 ) * strlen( $text ) + 4, imagefontheight( 5 ) + 4 );
            imagefilledrectangle( $small, 0, 0, imagesx( $small ), imagesy( $small ), imagecolorallocate( $small, $rgb[0], $rgb[1], $rgb[2] ) );
            imagestring( $small, 5, 2, 2, $text, imagecolorallocate( $small, $ink[0], $ink[1], $ink[2] ) );
            $scale = min( $w * 0.7 / imagesx( $small ), $h * 0.7 / imagesy( $small ) );
            $dw    = (int) ( imagesx( $small ) * $scale );
            $dh    = (int) ( imagesy( $small ) * $scale );
            imagecopyresized( $img, $small, (int) ( ( $w - $dw ) / 2 ), (int) ( ( $h - $dh ) / 2 ), 0, 0, $dw, $dh, imagesx( $small ), imagesy( $small ) );
        }

        $path = wp_tempnam( 'darkvibes-mark.png' );
        imagepng( $img, $path );
        return $path && filesize( $path ) ? $path : null;
    }

    /**
     * Writes the view counter with a long-tail skew; brand-new posts stay at zero.
     */
    private function create_meta(): void {
        foreach ( $this->posts as $i => $post_id ) {
            $this->seed( 'views', $i );
            $age_days = ( $this->anchor - $this->dates[ $post_id ] ) / DAY_IN_SECONDS;
            if ( $age_days < 2 ) {
                continue;
            }
            $views = (int) round( exp( $this->rand( 350, 760 ) / 100 ) );
            if ( 0 === $this->rand( 0, 5 ) ) {
                $views *= $this->rand( 3, 9 );
            }
            if ( $age_days < 7 ) {
                $views = (int) ceil( $views / 2 );
            }
            update_post_meta( $post_id, '_darkvibes_views', max( 1, $views ) );
        }
    }

    /**
     * Guest commenters (all example.com).
     */
    private function commenters(): array {
        return [
            [ 'Ana Ferreira', 'ana.ferreira', true ],
            [ 'Jonas Becker', 'jonas.b', false ],
            [ 'Lucy Tran', 'lucytran', false ],
            [ 'Ravi Menon', 'ravi', true ],
            [ 'Ola Nordmann', 'ola.n', false ],
            [ 'Kenji Mori', 'kenji', false ],
            [ 'Fatima Zahra', 'fzahra', false ],
            [ 'Tom Brennan', 'tbrennan', true ],
            [ 'Elif Kaya', 'elif.k', false ],
            [ 'Marco Bellini', 'marco', false ],
            [ 'Sofia Lind', 'sofia.lind', false ],
            [ 'Chidi Eze', 'chidi', true ],
            [ 'Grace Kim', 'gkim', false ],
            [ 'Pablo Ortiz', 'portiz', false ],
            [ 'Nina Petrova', 'nina.p', false ],
            [ 'Owen Hughes', 'owenh', false ],
        ];
    }

    /**
     * Top-level comment texts.
     */
    private function comment_texts(): array {
        return [
            'This is exactly the write-up I needed this week. Bookmarked.',
            'Tried this on an M1 Air and got the same numbers within a few percent.',
            'Any chance you could share the full config in a gist? The snippet is great but I want to see the rest.',
            'I have been doing this the hard way for years. Thank you.',
            'Worth mentioning that this behaves differently on Intel Macs. Took me an hour to figure that out.',
            'Great post. One small correction: the flag is case-sensitive on older versions.',
            'Followed along step by step and it worked first time, which never happens.',
            'Does this survive a macOS point release? Mine broke after the last one.',
            'The benchmark table alone is worth the read.',
            'I would love a follow-up on how this interacts with Time Machine.',
            'Switched after reading this and my battery life noticeably improved.',
            'Clear, short, and no fluff. More of this please.',
            'Saved this to my dotfiles notes. The tip at the end is gold.',
            'Counterpoint: I have had the opposite experience on a Mac mini, but my workload is very different.',
            'How does this compare with the approach in your earlier guide?',
            'Finally someone explains this without assuming I already know it.',
            'Nice pick. Already set it on both displays.',
            'Printed this out and stuck it next to my desk. Old habits.',
            'Would this work with fish instead of zsh?',
            'Small typo in the second paragraph, but otherwise perfect.',
        ];
    }

    /**
     * Reply texts.
     */
    private function reply_texts(): array {
        return [
            'Same here, it made a big difference.',
            'Good question, I would like to know too.',
            'It does, I tested it on the latest release yesterday.',
            'Agreed, the Intel behaviour caught me out as well.',
            'Thanks for the correction, that saved me some head-scratching.',
            'Try clearing the cache first, that fixed it for me.',
        ];
    }

    /**
     * Replies used when the post author answers.
     */
    private function author_replies(): array {
        return [
            'Thanks! Good catch, I have updated the post.',
            'Yes, it works the same way. I will add a note about it.',
            'Great question. I am planning a follow-up that covers exactly this.',
            'Glad it helped. Let me know if anything breaks after the next update.',
        ];
    }

    /**
     * Creates threaded comments dated between each post and the anchor.
     */
    private function create_comments(): void {
        $guests   = $this->commenters();
        $tops     = $this->comment_texts();
        $replies  = $this->reply_texts();
        $answers  = $this->author_replies();
        $progress = WP_CLI\Utils\make_progress_bar( 'Creating comments', count( $this->posts ) );

        foreach ( $this->posts as $i => $post_id ) {
            $this->seed( 'comments', $i );
            $total = self::BIG_THREAD === $i ? 64 : $this->rand( 0, 12 );
            if ( 0 === $total ) {
                $progress->tick();
                continue;
            }
            $reply_count = self::BIG_THREAD === $i ? 10 : intdiv( $total, 3 );
            $top_count   = $total - $reply_count;
            $start       = $this->dates[ $post_id ] + 10 * MINUTE_IN_SECONDS;
            $span        = max( 60, $this->anchor - $start );
            $author_id   = (int) get_post_field( 'post_author', $post_id );
            $author      = get_userdata( $author_id );
            $created     = [];
            $times       = [];

            for ( $c = 0; $c < $top_count; $c++ ) {
                $times[] = $start + $this->rand( 0, $span );
            }
            sort( $times );

            foreach ( $times as $c => $ts ) {
                $guest = $guests[ $this->rand( 0, count( $guests ) - 1 ) ];
                $id    = $this->insert_comment(
                    $post_id,
                    0,
                    $ts,
                    $guest,
                    $tops[ ( $c + $i ) % count( $tops ) ]
                );
                if ( $id ) {
                    $created[] = [ $id, $ts, 1 ];
                }
            }

            for ( $r = 0; $r < $reply_count && $created; $r++ ) {
                $parent = $created[ $this->rand( 0, count( $created ) - 1 ) ];
                if ( $parent[2] >= 3 ) {
                    $parent = $created[0];
                }
                $ts = $parent[1] + $this->rand( 5 * MINUTE_IN_SECONDS, max( 6 * MINUTE_IN_SECONDS, (int) ( ( $this->anchor - $parent[1] ) / 2 ) ) );
                $ts = min( $ts, $this->anchor );
                if ( $author && 0 === $this->rand( 0, 2 ) ) {
                    $id = $this->insert_comment( $post_id, $parent[0], $ts, $author, $answers[ $this->rand( 0, count( $answers ) - 1 ) ] );
                } else {
                    $guest = $guests[ $this->rand( 0, count( $guests ) - 1 ) ];
                    $id    = $this->insert_comment( $post_id, $parent[0], $ts, $guest, $replies[ $this->rand( 0, count( $replies ) - 1 ) ] );
                }
                if ( $id ) {
                    $created[] = [ $id, $ts, $parent[2] + 1 ];
                }
            }
            $progress->tick();
        }
        $progress->finish();
    }

    /**
     * Inserts one approved comment from a guest array or a WP_User.
     */
    private function insert_comment( int $post_id, int $parent_id, int $ts, $who, string $text ): int {
        $gmt = gmdate( 'Y-m-d H:i:s', $ts );
        if ( $who instanceof WP_User ) {
            $name    = $who->display_name;
            $email   = $who->user_email;
            $url     = '';
            $user_id = (int) $who->ID;
        } else {
            $name    = $who[0];
            $email   = $who[1] . '@example.com';
            $url     = $who[2] ? 'https://example.com/~' . $who[1] : '';
            $user_id = 0;
        }
        $id = wp_insert_comment(
            [
                'comment_post_ID'      => $post_id,
                'comment_parent'       => $parent_id,
                'comment_author'       => $name,
                'comment_author_email' => $email,
                'comment_author_url'   => $url,
                'comment_author_IP'    => '127.0.0.1',
                'comment_agent'        => 'brewlog.dev demo importer',
                'comment_content'      => $text,
                'comment_date'         => get_date_from_gmt( $gmt ),
                'comment_date_gmt'     => $gmt,
                'comment_approved'     => 1,
                'comment_type'         => 'comment',
                'user_id'              => $user_id,
            ]
        );
        if ( ! $id ) {
            return 0;
        }
        add_comment_meta( $id, self::FLAG, 1 );
        ++$this->comments;
        return (int) $id;
    }

    /**
     * Builds the primary menu and assigns it when the location is empty.
     */
    private function create_menus(): void {
        $locations = get_nav_menu_locations();
        if ( ! empty( $locations['primary'] ) && wp_get_nav_menu_object( $locations['primary'] ) ) {
            return;
        }
        $menu_id = wp_create_nav_menu( 'brewlog primary' );
        if ( is_wp_error( $menu_id ) ) {
            WP_CLI::warning( 'Could not create the menu: ' . $menu_id->get_error_message() );
            return;
        }
        update_term_meta( $menu_id, self::FLAG, 1 );

        $items    = [
            [ 'Home', 'custom', home_url( '/' ), '' ],
            [ 'Reviews', 'category', 'reviews', 'menu-icon-star' ],
            [ 'Tutorials', 'category', 'tutorials', 'menu-icon-graduation-cap' ],
            [ 'Guides', 'category', 'guides', 'menu-icon-book menu-hidden-mobile' ],
            [ 'About', 'page', 'about', '' ],
            [ 'Contact', 'page', 'contact', '' ],
            [ 'Privacy', 'page', 'privacy', 'menu-icon-shield-halved menu-hover-warm menu-hidden-mobile' ],
            [ 'RSS', 'custom', get_feed_link(), '' ],
        ];
        $position = 1;
        foreach ( $items as $item ) {
            $args = [
                'menu-item-title'    => $item[0],
                'menu-item-status'   => 'publish',
                'menu-item-position' => $position++,
                'menu-item-classes'  => $item[3],
            ];
            if ( 'custom' === $item[1] ) {
                $args['menu-item-type'] = 'custom';
                $args['menu-item-url']  = $item[2];
            } elseif ( 'category' === $item[1] ) {
                if ( empty( $this->cats[ $item[2] ] ) ) {
                    continue;
                }
                $args['menu-item-type']      = 'taxonomy';
                $args['menu-item-object']    = 'category';
                $args['menu-item-object-id'] = $this->cats[ $item[2] ];
            } else {
                if ( empty( $this->pages[ $item[2] ] ) ) {
                    continue;
                }
                $args['menu-item-type']      = 'post_type';
                $args['menu-item-object']    = 'page';
                $args['menu-item-object-id'] = $this->pages[ $item[2] ];
            }
            $item_id = wp_update_nav_menu_item( $menu_id, 0, $args );
            if ( ! is_wp_error( $item_id ) ) {
                update_post_meta( $item_id, self::FLAG, 1 );
            }
        }
        $this->state['menu'] = (int) $menu_id;
        $this->save_state();
    }

    /**
     * Whether a sidebar holds only core's untouched default block widgets.
     */
    private function is_core_default( array $widget_ids ): bool {
        $defaults = [
            '<!-- wp:search /-->',
            '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>Recent Posts</h2><!-- /wp:heading --><!-- wp:latest-posts /--></div><!-- /wp:group -->',
            '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>Recent Comments</h2><!-- /wp:heading --><!-- wp:latest-comments {"displayAvatar":false,"displayDate":false,"displayExcerpt":false} /--></div><!-- /wp:group -->',
            '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>Archives</h2><!-- /wp:heading --><!-- wp:archives /--></div><!-- /wp:group -->',
            '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>Categories</h2><!-- /wp:heading --><!-- wp:categories /--></div><!-- /wp:group -->',
        ];
        $blocks   = (array) get_option( 'widget_block', [] );
        foreach ( $widget_ids as $widget_id ) {
            if ( ! preg_match( '/^block-(\d+)$/', (string) $widget_id, $m ) ) {
                return false;
            }
            $content = $blocks[ (int) $m[1] ]['content'] ?? null;
            if ( ! in_array( $content, $defaults, true ) ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Adds one widget instance through the widget's own update() sanitizer.
     */
    private function add_widget( array &$sidebars, string $sidebar, string $base, array $values ): void {
        $class = self::WIDGET_BASE[ $base ];
        if ( ! class_exists( $class ) ) {
            return;
        }
        $widget   = new $class();
        $option   = get_option( 'widget_' . $base, [] );
        $option   = is_array( $option ) ? $option : [];
        $numbers  = array_filter( array_keys( $option ), 'is_int' );
        $number   = $numbers ? max( $numbers ) + 1 : 2;
        $instance = $widget->update( $values, [] );

        $option[ $number ]      = is_array( $instance ) ? $instance : [];
        $option['_multiwidget'] = 1;
        update_option( 'widget_' . $base, $option );

        $sidebars[ $sidebar ][]   = $base . '-' . $number;
        $this->state['widgets'][] = $base . '-' . $number;
    }

    /**
     * Moves untouched core widgets to Inactive and fills empty sidebars.
     */
    private function create_widgets(): void {
        $brand    = $this->brand();
        $sidebars = get_option( 'sidebars_widgets', [] );
        $sidebars = is_array( $sidebars ) ? $sidebars : [];
        $targets  = [ 'darkvibes-primary-sidebar', 'darkvibes-single-sidebar' ];

        foreach ( $targets as $sidebar ) {
            $current = (array) ( $sidebars[ $sidebar ] ?? [] );
            if ( $current && $this->is_core_default( $current ) ) {
                $sidebars['wp_inactive_widgets'] = array_merge( (array) ( $sidebars['wp_inactive_widgets'] ?? [] ), $current );
                $sidebars[ $sidebar ]            = [];
            }
        }

        $newsletter = [
            'text'        => 'One email every Friday: the week\'s best Mac utilities, terminal tricks, and VM benchmarks. One click to unsubscribe.',
            'form_action' => 'https://example.com/newsletter/subscribe',
        ];

        if ( empty( $sidebars['darkvibes-primary-sidebar'] ) ) {
            $sidebars['darkvibes-primary-sidebar'] = [];
            $this->add_widget(
                $sidebars,
                'darkvibes-primary-sidebar',
                'darkvibes_about',
                [
                    'name'     => $brand['name'],
                    'tagline'  => 'est. 2019 · written in zsh',
                    'bio'      => 'Reviews, benchmarks, and terminal-first guides for people who set up their Macs from a Brewfile. New posts every weekday.',
                    'twitter'  => $brand['twitter'],
                    'github'   => $brand['github'],
                    'mastodon' => $brand['mastodon'],
                ]
            );
            $this->add_widget( $sidebars, 'darkvibes-primary-sidebar', 'darkvibes_categories', [ 'limit' => 13 ] );
            $this->add_widget( $sidebars, 'darkvibes-primary-sidebar', 'darkvibes_recent_posts', [ 'number' => 5 ] );
            $this->add_widget( $sidebars, 'darkvibes-primary-sidebar', 'darkvibes_tags', [ 'limit' => 24 ] );
            $this->add_widget( $sidebars, 'darkvibes-primary-sidebar', 'darkvibes_archive', [ 'limit' => 8 ] );
            $this->add_widget( $sidebars, 'darkvibes-primary-sidebar', 'darkvibes_newsletter', $newsletter );
        }

        if ( empty( $sidebars['darkvibes-single-sidebar'] ) ) {
            $sidebars['darkvibes-single-sidebar'] = [];
            $this->add_widget( $sidebars, 'darkvibes-single-sidebar', 'darkvibes_toc', [] );
            $this->add_widget( $sidebars, 'darkvibes-single-sidebar', 'darkvibes_author', [ 'role_label' => 'Staff writer' ] );
            $this->add_widget( $sidebars, 'darkvibes-single-sidebar', 'darkvibes_related_posts', [ 'number' => 4 ] );
            $this->add_widget( $sidebars, 'darkvibes-single-sidebar', 'darkvibes_tags', [ 'limit' => 12 ] );
            $this->add_widget( $sidebars, 'darkvibes-single-sidebar', 'darkvibes_newsletter', $newsletter );
        }

        update_option( 'sidebars_widgets', $sidebars );
        $this->save_state();
    }

    /**
     * Customizer values: site identity, hero badges, and social links.
     */
    private function customizer_values(): array {
        $brand = $this->brand();
        return [
            'blogname'                => $brand['name'],
            'blogdescription'         => $brand['tagline'],
            'site_icon'               => (int) ( $this->state['icon'] ?? 0 ),
            'custom_logo'             => (int) ( $this->state['logo'] ?? 0 ),
            'darkvibes_badge_1_label' => 'reviews',
            'darkvibes_badge_1_color' => 'pop',
            'darkvibes_badge_1_icon'  => 'star',
            'darkvibes_badge_2_label' => 'tutorials',
            'darkvibes_badge_2_color' => 'warm',
            'darkvibes_badge_2_icon'  => 'graduation-cap',
            'darkvibes_badge_3_label' => 'homebrew',
            'darkvibes_badge_3_color' => 'accent',
            'darkvibes_badge_3_icon'  => 'beer-mug-empty',
            'darkvibes_badge_4_label' => 'virtualization',
            'darkvibes_badge_4_color' => 'pop',
            'darkvibes_badge_4_icon'  => 'server',
            'darkvibes_twitter_url'   => $brand['twitter'],
            'darkvibes_github_url'    => $brand['github'],
            'darkvibes_mastodon_url'  => $brand['mastodon'],
        ];
    }

    /**
     * Writes every Customizer setting through the Customizer's own save path.
     */
    private function apply_customizer(): void {
        require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
        $GLOBALS['wp_customize'] = new WP_Customize_Manager(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Settings are only registered on the global manager.
        $manager                 = $GLOBALS['wp_customize'];
        do_action( 'customize_register', $manager ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook that registers Customizer settings.

        $values = $this->customizer_values();
        if ( ! empty( $this->state['menu'] ) ) {
            $values['nav_menu_locations[primary]'] = (int) $this->state['menu'];
        }

        foreach ( $values as $id => $value ) {
            if ( in_array( $id, [ 'site_icon', 'custom_logo' ], true ) && ! $value ) {
                continue;
            }
            $setting = $manager->get_setting( $id );
            if ( ! $setting ) {
                if ( 0 === strpos( $id, 'darkvibes_' ) ) {
                    set_theme_mod( $id, $value );
                    WP_CLI::log( 'Setting ' . $id . ' has no Customizer control; wrote it with set_theme_mod().' );
                }
                continue;
            }
            $manager->set_post_value( $id, $value );
            $setting->save();
        }
        do_action( 'customize_save_after', $manager ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook themes use to derive values after a save.
    }

    /**
     * Clears the theme's transients and derived caches after a change.
     */
    private function clear_caches( array $post_ids ): void {
        global $wpdb;

        if ( function_exists( 'darkvibes_content_cache_version' ) ) {
            update_option( 'darkvibes_content_version', darkvibes_content_cache_version() + 1, true );
        }

        $names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Transient names have no API lookup.
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $wpdb->esc_like( '_transient_darkvibes_post_count_' ) . '%',
                $wpdb->esc_like( '_transient_darkvibes_archive_' ) . '%'
            )
        );
        foreach ( (array) $names as $name ) {
            delete_transient( substr( (string) $name, strlen( '_transient_' ) ) );
        }
        foreach ( $post_ids as $post_id ) {
            delete_transient( 'darkvibes_view_count_' . (int) $post_id );
            clean_post_cache( (int) $post_id );
        }
        if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
            wp_cache_flush_group( 'darkvibes_derived' );
        }
    }

    /**
     * Checks every demo item against the data model and fails on problems.
     */
    private function verify(): void {
        $errors = [];
        $state  = get_option( self::STATE );
        if ( ! is_array( $state ) ) {
            WP_CLI::error( 'No demo content found (the ' . self::STATE . ' option is missing).' );
        }
        if ( false === get_option( self::BACKUP ) ) {
            $errors[] = 'Settings backup option is missing.';
        }

        $expected = (int) $state['count'];
        $posts    = get_posts(
            [
                'post_type'   => 'post',
                'post_status' => 'publish',
                'numberposts' => -1,
                'meta_key'    => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Demo flag lookup.
            ]
        );
        if ( count( $posts ) !== $expected ) {
            $errors[] = sprintf( 'Expected %d demo posts, found %d.', $expected, count( $posts ) );
        }

        $users   = $this->flagged_user_ids();
        $authors = array_flip( $users );
        $now     = time();

        foreach ( $posts as $post ) {
            $errors = array_merge( $errors, $this->verify_post( $post, (string) ( $state['posts'][ $post->post_name ] ?? '' ), $authors, $now ) );
        }

        foreach ( $this->author_data() as $login => $data ) {
            $user = get_user_by( 'login', 'demo-' . $login );
            if ( ! $user || ! get_user_meta( $user->ID, self::FLAG, true ) ) {
                $errors[] = 'Missing demo user demo-' . $login;
                continue;
            }
            if ( ! in_array( 'author', (array) $user->roles, true ) ) {
                $errors[] = $user->user_login . ': role is not author';
            }
            if ( '' === trim( (string) $user->description ) ) {
                $errors[] = $user->user_login . ': empty bio';
            }
            foreach ( [ 'twitter', 'github', 'mastodon' ] as $network ) {
                $value = (string) get_user_meta( $user->ID, 'darkvibes_' . $network, true );
                $want  = in_array( $network, $data[3], true );
                if ( $want && ( '' === $value || esc_url_raw( $value ) !== $value ) ) {
                    $errors[] = $user->user_login . ': darkvibes_' . $network . ' should hold a valid URL';
                } elseif ( ! $want && '' !== $value ) {
                    $errors[] = $user->user_login . ': darkvibes_' . $network . ' should be empty';
                }
            }
        }

        foreach ( $this->category_data() as $slug => $data ) {
            $term = get_term_by( 'slug', $slug, 'category' );
            if ( ! $term || ! get_term_meta( $term->term_id, self::FLAG, true ) ) {
                $errors[] = 'Missing demo category ' . $slug;
            } elseif ( $data[1] !== $term->description ) {
                $errors[] = 'Category ' . $slug . ' has the wrong description';
            } elseif ( self::TARGET === $expected && (int) $term->count < 1 ) {
                $errors[] = 'Category ' . $slug . ' has no posts';
            }
        }
        foreach ( $this->tag_data() as $name ) {
            $term = get_term_by( 'slug', sanitize_title( $name ), 'post_tag' );
            if ( ! $term || ! get_term_meta( $term->term_id, self::FLAG, true ) ) {
                $errors[] = 'Missing demo tag ' . $name;
            } elseif ( self::TARGET === $expected && (int) $term->count < 1 ) {
                $errors[] = 'Tag ' . $name . ' has no posts';
            }
        }

        foreach ( [ 'about', 'contact', 'privacy' ] as $slug ) {
            $page = get_page_by_path( $slug );
            if ( ! $page || 'publish' !== $page->post_status || ! get_post_meta( $page->ID, self::FLAG, true ) || '' === trim( $page->post_content ) ) {
                $errors[] = 'Page ' . $slug . ' is missing, unpublished, unflagged, or empty';
            }
        }

        foreach ( (array) $state['sticky'] as $sticky_id ) {
            if ( ! is_sticky( (int) $sticky_id ) ) {
                $errors[] = 'Post ' . $sticky_id . ' should be sticky';
            }
        }

        $errors = array_merge( $errors, $this->verify_site( $state ) );

        if ( $errors ) {
            foreach ( $errors as $error ) {
                WP_CLI::log( '  - ' . $error );
            }
            WP_CLI::error( sprintf( 'Verification failed with %d problem(s).', count( $errors ) ) );
        }
        WP_CLI::success( sprintf( 'Verified %d posts, %d users, pages, menus, widgets, and Customizer settings. No problems found.', count( $posts ), count( $users ) ) );
    }

    /**
     * Checks one demo post against the rules for its kind.
     */
    private function verify_post( WP_Post $post, string $kind, array $authors, int $now ): array {
        $errors  = [];
        $label   = $post->post_name;
        $content = (string) $post->post_content;

        if ( '' === $kind ) {
            return [ $label . ': not recorded in the importer state' ];
        }
        if ( '' === trim( $post->post_excerpt ) ) {
            $errors[] = $label . ': empty post_excerpt';
        }
        if ( false !== strpos( $content, '{{' ) ) {
            $errors[] = $label . ': unfilled media token in content';
        }
        if ( ! isset( $authors[ (int) $post->post_author ] ) ) {
            $errors[] = $label . ': author is not a demo user';
        }
        if ( strtotime( $post->post_date_gmt . ' UTC' ) > $now ) {
            $errors[] = $label . ': dated in the future';
        }
        $cats = wp_get_post_categories( $post->ID );
        if ( 1 !== count( $cats ) || ! get_term_meta( $cats[0], self::FLAG, true ) ) {
            $errors[] = $label . ': should have exactly one demo category';
        }
        $tags = wp_get_post_tags( $post->ID, [ 'fields' => 'ids' ] );
        if ( count( $tags ) < 2 || count( $tags ) > 5 ) {
            $errors[] = $label . ': should have 2-5 tags, has ' . count( $tags );
        }

        $views = get_post_meta( $post->ID, '_darkvibes_views', true );
        $age   = ( $now - strtotime( $post->post_date_gmt . ' UTC' ) ) / DAY_IN_SECONDS;
        if ( '' !== $views && ( ! is_numeric( $views ) || (int) $views < 0 ) ) {
            $errors[] = $label . ': _darkvibes_views is not a non-negative integer';
        } elseif ( '' === $views && $age >= 3 ) {
            $errors[] = $label . ': _darkvibes_views missing on a post older than two days';
        }
        if ( (int) get_post_meta( $post->ID, '_darkvibes_reading_minutes', true ) < 1 ) {
            $errors[] = $label . ': theme did not compute _darkvibes_reading_minutes';
        }
        $toc = get_post_meta( $post->ID, '_darkvibes_toc', true );
        if ( ! is_array( $toc ) || ( $toc['hash'] ?? '' ) !== md5( $content ) || empty( $toc['items'] ) ) {
            $errors[] = $label . ': theme TOC cache is missing, stale, or empty';
        }

        if ( 'gallery' === $kind ) {
            if ( ! preg_match( '/\[gallery ids="([\d,]+)"/', $content, $m ) ) {
                $errors[] = $label . ': gallery shortcode with ids missing';
            } else {
                $ids = array_map( 'intval', explode( ',', $m[1] ) );
                if ( ! in_array( count( $ids ), [ 4, 8, 12 ], true ) ) {
                    $errors[] = $label . ': gallery should hold 4, 8, or 12 images (whole rows of 4)';
                }
                foreach ( $ids as $n => $id ) {
                    $errors = array_merge( $errors, $this->verify_attachment( $id, $post->ID, $n + 1, $label ) );
                }
            }
        } elseif ( 'image' === $kind ) {
            if ( ! preg_match( '/\[caption id="attachment_(\d+)"/', $content, $m ) ) {
                $errors[] = $label . ': inline captioned image missing';
            } else {
                $errors = array_merge( $errors, $this->verify_attachment( (int) $m[1], $post->ID, 0, $label ) );
            }
        } elseif ( 'video' === $kind ) {
            if ( preg_match( '/\[video mp4="([^"]+)" poster="([^"]+)"/', $content, $m ) ) {
                $poster = attachment_url_to_postid( $m[2] );
                if ( ! $poster ) {
                    $errors[] = $label . ': video poster is not a media library image';
                } else {
                    $errors = array_merge( $errors, $this->verify_attachment( $poster, $post->ID, 0, $label ) );
                }
            } elseif ( ! preg_match( '#^https://www\.youtube\.com/watch\?v=[\w-]{11}$#m', $content ) ) {
                $errors[] = $label . ': no [video] with poster and no YouTube URL on its own line';
            }
        } elseif ( 'review' === $kind ) {
            if ( ! preg_match( '/\[rating score="([\d.]+)"/', $content, $m ) || (float) $m[1] < 0 || (float) $m[1] > 10 ) {
                $errors[] = $label . ': rating shortcode missing or score outside 0-10';
            }
        } elseif ( 'standard' === $kind ) {
            foreach ( [ '<h2 id=', '<ul>', '<blockquote>', '[code_block', '[callout type=' ] as $needle ) {
                if ( false === strpos( $content, $needle ) ) {
                    $errors[] = $label . ': standard post is missing ' . $needle;
                }
            }
        }

        $comments = get_comments(
            [
                'post_id' => $post->ID,
                'status'  => 'approve',
            ]
        );
        $post_ts  = strtotime( $post->post_date_gmt . ' UTC' );
        foreach ( $comments as $comment ) {
            $ts = strtotime( $comment->comment_date_gmt . ' UTC' );
            if ( $ts <= $post_ts || $ts > $now ) {
                $errors[] = $label . ': comment ' . $comment->comment_ID . ' dated outside the post-to-now window';
            }
            if ( $comment->comment_parent && (int) get_comment( $comment->comment_parent )->comment_post_ID !== $post->ID ) {
                $errors[] = $label . ': comment ' . $comment->comment_ID . ' has a parent on another post';
            }
            if ( ! str_ends_with( $comment->comment_author_email, '@example.com' ) ) {
                $errors[] = $label . ': comment email is not @example.com';
            }
        }
        return $errors;
    }

    /**
     * Checks that an attachment exists, is flagged, has alt text, and belongs to the post.
     */
    private function verify_attachment( int $id, int $parent_id, int $order, string $label ): array {
        $att = get_post( $id );
        if ( ! $att || 'attachment' !== $att->post_type ) {
            return [ $label . ': attachment ' . $id . ' is missing' ];
        }
        $errors = [];
        if ( (int) $att->post_parent !== $parent_id ) {
            $errors[] = $label . ': attachment ' . $id . ' is not attached to the post';
        }
        if ( $order && (int) $att->menu_order !== $order ) {
            $errors[] = $label . ': attachment ' . $id . ' has menu_order ' . $att->menu_order . ', expected ' . $order;
        }
        if ( ! get_post_meta( $id, self::FLAG, true ) ) {
            $errors[] = $label . ': attachment ' . $id . ' is not flagged';
        }
        if ( '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) || '' === trim( $att->post_excerpt ) ) {
            $errors[] = $label . ': attachment ' . $id . ' has no alt text or caption';
        }
        $file = get_attached_file( $id );
        if ( ! $file || ! file_exists( $file ) ) {
            $errors[] = $label . ': attachment ' . $id . ' file is missing';
        }
        return $errors;
    }

    /**
     * Checks menus, widgets, and Customizer settings.
     */
    private function verify_site( array $state ): array {
        $errors = [];

        foreach ( $this->customizer_values() as $id => $value ) {
            if ( 'blogname' === $id || 'blogdescription' === $id ) {
                if ( get_option( $id ) !== sanitize_option( $id, $value ) ) {
                    $errors[] = 'Option ' . $id . ' does not hold the demo value';
                }
            } elseif ( 'site_icon' === $id ) {
                $icon = (int) get_option( 'site_icon' );
                if ( ! $icon || (int) ( $state['icon'] ?? 0 ) !== $icon || ! wp_attachment_is_image( $icon ) ) {
                    $errors[] = 'site_icon does not point at the demo icon';
                }
            } elseif ( 'custom_logo' === $id ) {
                $logo = (int) get_theme_mod( 'custom_logo' );
                if ( ! $logo || (int) ( $state['logo'] ?? 0 ) !== $logo || ! wp_attachment_is_image( $logo ) ) {
                    $errors[] = 'custom_logo does not point at the demo logo';
                }
            } elseif ( get_theme_mod( $id ) !== $value ) {
                $errors[] = 'Theme mod ' . $id . ' is "' . wp_json_encode( get_theme_mod( $id ) ) . '", expected "' . $value . '"';
            }
        }

        if ( ! empty( $state['menu'] ) ) {
            $locations = get_nav_menu_locations();
            if ( (int) ( $locations['primary'] ?? 0 ) !== (int) $state['menu'] ) {
                $errors[] = 'Primary menu location does not point at the demo menu';
            }
            $items = wp_get_nav_menu_items( (int) $state['menu'] );
            if ( ! $items || count( $items ) < 5 ) {
                $errors[] = 'Demo menu has too few items';
            }
            foreach ( (array) $items as $item ) {
                if ( ! empty( $item->_invalid ) ) {
                    $errors[] = 'Menu item "' . $item->title . '" points at missing content';
                }
            }
        }

        $sidebars = get_option( 'sidebars_widgets', [] );
        $placed   = [];
        foreach ( (array) $sidebars as $sidebar => $ids ) {
            if ( 'wp_inactive_widgets' !== $sidebar && is_array( $ids ) ) {
                $placed = array_merge( $placed, $ids );
            }
        }
        foreach ( (array) ( $state['widgets'] ?? [] ) as $widget_id ) {
            if ( ! in_array( $widget_id, $placed, true ) ) {
                $errors[] = 'Widget ' . $widget_id . ' is not in a sidebar';
                continue;
            }
            preg_match( '/^(.+)-(\d+)$/', $widget_id, $m );
            $option = get_option( 'widget_' . $m[1] );
            if ( ! is_array( $option ) || ! isset( $option[ (int) $m[2] ] ) ) {
                $errors[] = 'Widget ' . $widget_id . ' has no stored instance';
                continue;
            }
            foreach ( $option[ (int) $m[2] ] as $key => $value ) {
                if ( '' === (string) $value ) {
                    $errors[] = 'Widget ' . $widget_id . ' field ' . $key . ' is empty';
                }
            }
        }
        return $errors;
    }
}

( new Darkvibes_Demo_Importer( isset( $args ) && is_array( $args ) ? $args : [] ) )->run();
