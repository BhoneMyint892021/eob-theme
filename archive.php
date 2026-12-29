<?php
/**
 * Category, tag, date and author archives (e.g. /category/uncategorized/):
 * breadcrumb, H1, then the same post cards as /blog/ (inc/blog.php).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<?php eob_archive_render(); ?>
</main>
<?php
get_footer();
