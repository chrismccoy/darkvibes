<?php
/**
 * Theme wide constants for DarkVibes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Theme version. Doubles as the asset cache-busting key in production, so it
// must be bumped on every deploy that changes a file in assets/.
define( 'DARKVIBES_VERSION', '1.0.0' );

// Vendored Font Awesome bundle, relative to the theme root. When this file is
// absent the CDN copy of the same version is used instead.
define( 'DARKVIBES_FONTAWESOME_PATH', 'assets/css/fontawesome.min.css' );
define( 'DARKVIBES_FONTAWESOME_VERSION', '6.5.1' );

// Maximum pixel width of post content
define( 'DARKVIBES_CONTENT_WIDTH', 800 );

// Average adult reading speed
define( 'DARKVIBES_WORDS_PER_MINUTE', 200 );

// View count is abbreviated with a 'k' suffix above this threshold
define( 'DARKVIBES_VIEW_K_THRESHOLD', 1000 );

// Maximum numbered page links shown at once (posts and comments alike)
define( 'DARKVIBES_MAX_PAGINATION_LINKS', 8 );

// Comments loaded per page. The theme renders comment pagination, so it also
// forces the matching Discussion settings on the frontend; without that,
// comments_template() loads every comment on the post in one query.
define( 'DARKVIBES_COMMENTS_PER_PAGE', 10 );

// Word count for auto-generated post excerpts.
define( 'DARKVIBES_EXCERPT_WORDS', 30 );

// Custom logo registered dimensions
define( 'DARKVIBES_LOGO_WIDTH',  32 );
define( 'DARKVIBES_LOGO_HEIGHT', 32 );

// Transient TTL for the Archive widget DB query cache
define( 'DARKVIBES_ARCHIVE_CACHE_TTL', HOUR_IN_SECONDS );

// Maximum months allowed in the Archive widget (matches the admin form's max).
define( 'DARKVIBES_ARCHIVE_MAX_MONTHS', 24 );

// Per-IP view dedup window (postmeta only increments once per window per IP/post).
// Only used when a persistent object cache is available to hold the dedup keys.
define( 'DARKVIBES_VIEW_DEDUP_TTL', HOUR_IN_SECONDS );

// Sampling divisor used for view counting when there is NO persistent object
// cache. 1 in N views is recorded and counted as N, keeping the write rate at a
// fraction of the pageview rate. Set to 1 to record every view (more accurate,
// but one wp_options write per uncached pageview).
define( 'DARKVIBES_VIEW_SAMPLE_RATE', 10 );

// How long derived per-post data (TOC headings, reading time, adjacent post IDs)
// is held in the object cache when it has not been primed on save_post.
define( 'DARKVIBES_DERIVED_CACHE_TTL', DAY_IN_SECONDS );

// Object-cache buffer flushes to postmeta every N buffered increments (whichever fires first).
define( 'DARKVIBES_VIEW_FLUSH_THRESHOLD', 25 );

// Cron interval for flushing the buffered view counter to postmeta.
define( 'DARKVIBES_VIEW_FLUSH_HOOK', 'darkvibes_flush_view_buffer' );

// Maximum attachments rendered by the gallery shortcode in one pass.
define( 'DARKVIBES_GALLERY_MAX_ITEMS', 100 );
