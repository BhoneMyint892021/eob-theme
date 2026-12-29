<?php
/**
 * The posts list when a page is set as "Posts page" in Settings → Reading.
 * Today /blog/ is a normal page (page.php shows the list there); this file
 * only makes the list look the same if that setting is ever used.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

global $wp_query;

get_header();
?>
<main id="main" class="site-main">
	<?php eob_blog_render( $wp_query ); ?>
</main>
<?php
get_footer();
