<?php
/**
 * Fallback template: search results, 404 (and anything without its own
 * template). Blog: home.php, single.php, archive.php (inc/blog.php).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<?php if ( is_singular() && have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			if ( eob_is_elementor_page() ) :
				the_content();
			else :
				?>
				<article <?php post_class( 'container page-body' ); ?>>
					<h1 class="page-title"><?php echo esc_html( eob_title() ); ?></h1>
					<div class="prose">
						<?php the_content(); ?>
					</div>
				</article>
				<?php
			endif;
		endwhile;
		?>
	<?php else : ?>
		<div class="container page-body">
			<h1 class="page-title">
				<?php
				if ( is_404() ) {
					esc_html_e( 'Page not found', 'eob' );
				} elseif ( is_search() ) {
					/* translators: %s: search words. */
					printf( esc_html__( 'Search results for “%s”', 'eob' ), esc_html( get_search_query() ) );
				} elseif ( is_archive() ) {
					echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
				} else {
					esc_html_e( 'Blog', 'eob' );
				}
				?>
			</h1>
			<?php if ( have_posts() ) : ?>
				<ul class="post-list" role="list">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<li class="post-list__item">
							<h2 class="post-list__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 30 ) ); ?></p>
						</li>
					<?php endwhile; ?>
				</ul>
				<?php the_posts_pagination(); ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Nothing here. Try the menu above, or go back to the homepage.', 'eob' ); ?></p>
				<p><a class="btn btn--navy" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Homepage', 'eob' ); ?></a></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
