# Dark Vibes: demo content

`demo/demo-import.php` fills an empty site (this theme active) with a demo blog: 50 posts rotating through articles, galleries, reviews, videos, and captioned images, plus categories, tags, six authors, threaded comments, view counts, About/Contact/Privacy pages, the primary menu, both sidebars, and every Customizer setting. Run it with WP-CLI from the WordPress root:

```
wp eval-file wp-content/themes/darkvibes/demo/demo-import.php            # import (seed=1)
wp eval-file wp-content/themes/darkvibes/demo/demo-import.php reset      # delete demo content, then import again
wp eval-file wp-content/themes/darkvibes/demo/demo-import.php purge      # delete demo content and restore settings
wp eval-file wp-content/themes/darkvibes/demo/demo-import.php verify     # check the demo data, change nothing
```

Arguments (positional, combinable): `reset`, `purge`, `verify`, `no-comments` (skip comments), `count=N` (import only the first N posts; pages, menus, and settings are always created), `seed=N` (repeatable random choices; default 1).

Images are downloaded from picsum.photos and cached in `$TMPDIR/darkvibes-demo-cache`. Everything the importer creates is flagged with `_darkvibes_demo`, and the settings it changes are backed up in `_darkvibes_demo_settings_backup` and restored by `reset` and `purge`. Multisite is not supported.
