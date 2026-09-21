<?php
/**
 * Category archive template.
 */

$darkvibes_archive_template = locate_template( 'archive.php' );

if ( $darkvibes_archive_template ) {
    require $darkvibes_archive_template;
}
