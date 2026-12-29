<?php
/**
 * A single blog post (inc/blog.php): breadcrumb Home / Blog / title, the
 * title as the only H1, date and category, featured image, the post text
 * word for word, "Back to Blog", then 3 "More articles" cards.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		if ( eob_is_elementor_page() ) :
			the_content();
		else :
			eob_single_render();
		endif;
	endwhile;
	?>
</main>
<?php
get_footer();
