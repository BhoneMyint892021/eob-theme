<?php
/**
 * Blog (v0.19.0): the /blog/ page lists the posts, the single posts and the
 * category / date / author archives use the same white post cards (the look
 * of the video cards, section 19 of main.css).
 *
 * /blog/ is a normal page (Settings → Reading has no Posts page; the old
 * Elementor posts widget was left out by the converter). The theme prints,
 * under the page's own text, every published post, newest first, 12 per
 * page (?pg=2 …; a normal page cannot use /page/2/). New posts show by
 * themselves. If /blog/ is ever made the Posts page, home.php shows the
 * same list.
 *
 * Card (eob_post_card()): the post's featured image (16:9, lazy), else its
 * first image, else a cream box with the gold logo icon; gold category
 * label; title (2 lines); date; a short excerpt (3 lines); "Read more ▸".
 * The whole card is one link. Post texts, titles, slugs, dates, categories
 * and Rank Math are never changed.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Posts per list page. */
const EOB_BLOG_PER_PAGE = 12;

/**
 * The Blog page (by slug), or null.
 *
 * @return WP_Post|null
 */
function eob_blog_page() {
	$posts_page = (int) get_option( 'page_for_posts' );
	return $posts_page ? get_post( $posts_page ) : eob_page_by_slug( 'blog' );
}

/**
 * Is this page the Blog page?
 *
 * @param WP_Post|int $post Page.
 * @return bool
 */
function eob_is_blog_page( $post ) {
	$post = get_post( $post );
	$blog = eob_blog_page();
	return $post && $blog && (int) $post->ID === (int) $blog->ID;
}

/**
 * The picture of a post card: featured image, else the first image of its
 * text, else a cream box with the gold logo icon.
 *
 * @param WP_Post $post  Post.
 * @param string  $size  Image size.
 * @param string  $sizes The sizes attribute.
 * @param bool    $eager Load at once (top of a single post).
 * @return string
 */
function eob_post_picture( $post, $size = 'medium_large', $sizes = '(max-width: 600px) 92vw, (max-width: 900px) 45vw, 380px', $eager = false ) {
	$attr = array(
		'loading'  => $eager ? 'eager' : 'lazy',
		'decoding' => 'async',
		'sizes'    => $sizes,
		'alt'      => '',
	);
	if ( $eager ) {
		$attr['fetchpriority'] = 'high'; // The first big image at the top of a post.
	}
	$id   = (int) get_post_thumbnail_id( $post );
	if ( ! $id && preg_match( '/wp-image-(\d+)/', (string) $post->post_content, $m ) ) {
		$id = (int) $m[1];
	}
	if ( $id ) {
		if ( '' !== (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
			unset( $attr['alt'] ); // Its own alt text.
		}
		$img = wp_get_attachment_image( $id, $size, false, $attr );
		if ( '' !== $img ) {
			return $img;
		}
	}
	if ( preg_match( '#<img\b[^>]*\bsrc="([^"]+)"#i', (string) $post->post_content, $m ) ) {
		return '<img src="' . esc_url( eob_fix_url( html_entity_decode( $m[1] ) ) ) . '" alt="" loading="' . ( $eager ? 'eager' : 'lazy' ) . '" decoding="async">';
	}
	return '<span class="bl-noimg"><img src="' . esc_url( eob_asset_url( EOB_ICON_FILE ) ) . '" alt="" width="240" height="165" loading="lazy" decoding="async"></span>';
}

/**
 * The gold label of a post: its first category (e.g. "Events").
 *
 * @param WP_Post $post Post.
 * @return string
 */
function eob_post_label( $post ) {
	$cats = get_the_category( $post->ID );
	return $cats ? (string) $cats[0]->name : '';
}

/**
 * One post card (<li>).
 *
 * @param WP_Post $post Post.
 * @return string
 */
function eob_post_card( $post ) {
	$label   = eob_post_label( $post );
	$excerpt = wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_the_excerpt( $post ) ) ), 32, '…' );
	return '<li class="vg-card bl-card"><a class="vg-c bl-c" href="' . esc_url( get_permalink( $post ) ) . '">'
		. '<span class="vg-th bl-th">' . eob_post_picture( $post ) . '</span>'
		. '<span class="vg-body">'
		. ( '' !== $label ? '<small class="vg-lab">' . esc_html( $label ) . '</small>' : '' )
		. '<b class="vg-tt bl-tt">' . esc_html( wp_strip_all_tags( eob_title( $post ) ) ) . '</b>'
		. '<time class="bl-date" datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time>'
		. ( '' !== $excerpt ? '<span class="bl-ex">' . esc_html( $excerpt ) . '</span>' : '' )
		. '<span class="vg-w" aria-hidden="true">' . esc_html__( 'Read more', 'eob' ) . ' ▸</span>'
		. '</span></a></li>';
}

/**
 * The grid of cards of some posts.
 *
 * @param WP_Post[] $posts Posts.
 * @return string
 */
function eob_post_grid( $posts ) {
	$out = '';
	foreach ( $posts as $post ) {
		$out .= eob_post_card( $post );
	}
	return '<ul class="vg-grid bl-grid" role="list">' . $out . '</ul>';
}

/**
 * The page numbers of a list.
 *
 * @param int    $current Current page.
 * @param int    $total   Number of pages.
 * @param string $base    paginate_links() base (with %#%).
 * @param string $format  paginate_links() format.
 * @return string
 */
function eob_post_pages( $current, $total, $base, $format ) {
	if ( $total < 2 ) {
		return '';
	}
	$links = paginate_links(
		array(
			'base'      => $base,
			'format'    => $format,
			'current'   => max( 1, $current ),
			'total'     => $total,
			'prev_text' => '‹ ' . __( 'Newer', 'eob' ),
			'next_text' => __( 'Older', 'eob' ) . ' ›',
			'type'      => 'list',
		)
	);
	return $links ? '<nav class="bl-pages" aria-label="' . esc_attr__( 'Blog pages', 'eob' ) . '">' . $links . '</nav>' : '';
}

/**
 * The breadcrumb of the blog pages: Home / Blog [/ last].
 *
 * @param string $last Last crumb ('' = the Blog page itself).
 */
function eob_blog_crumbs( $last = '' ) {
	$blog = eob_blog_page();
	?>
	<nav class="crumbs bl-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eob' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eob' ); ?></a>
		<span aria-hidden="true">/</span>
		<?php if ( '' === $last ) : ?>
			<span aria-current="page"><?php echo esc_html( $blog ? eob_title( $blog ) : __( 'Blog', 'eob' ) ); ?></span>
		<?php else : ?>
			<?php if ( $blog ) : ?>
				<a href="<?php echo esc_url( get_permalink( $blog ) ); ?>"><?php echo esc_html( eob_title( $blog ) ); ?></a>
				<span aria-hidden="true">/</span>
			<?php endif; ?>
			<span aria-current="page"><?php echo esc_html( $last ); ?></span>
		<?php endif; ?>
	</nav>
	<?php
}

/**
 * The Blog page (inside the loop of page.php): breadcrumb, H1, the page's
 * own text ("Latest News" as the H2 of the list; the old "Home – Blog"
 * breadcrumb heading becomes the real breadcrumb), then the post cards.
 *
 * @param WP_Query|null $query The posts (null = a new query, ?pg=N).
 */
function eob_blog_render( $query = null ) {
	$page  = eob_blog_page();
	$own   = null === $query;
	$paged = $own ? max( 1, absint( $_GET['pg'] ?? 1 ) ) : max( 1, (int) get_query_var( 'paged' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- a page number.
	if ( $own ) {
		$query = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => EOB_BLOG_PER_PAGE,
				'paged'               => $paged,
				'ignore_sticky_posts' => true,
				'orderby'             => 'date',
				'order'               => 'DESC',
			)
		);
	}
	// The page's own text: every piece kept, the old breadcrumb heading out.
	$html  = $page ? (string) apply_filters( 'the_content', $page->post_content ) : '';
	$nodes = function_exists( 'eob_ctext_nodes' ) ? eob_ctext_nodes( $html ) : array();
	$text  = '';
	$news  = false; // Has the page its own "Latest News" heading?
	foreach ( $nodes as $n ) {
		$news = $news || ( preg_match( '/^h[1-6]$/', $n['tag'] ) && preg_match( '/^latest\s+news$/iu', $n['text'] ) );
		if ( preg_match( '/^h[1-6]$/', $n['tag'] ) && preg_match( '/^home[\s\x{00A0}]*[-–—\/|»>]?[\s\x{00A0}]*blog$/iu', $n['text'] ) ) {
			continue; // "Home – Blog" = the old breadcrumb: shown as the real breadcrumb above.
		}
		$text .= $n['html'];
	}
	if ( ! $news ) {
		$text .= '<h2>' . esc_html__( 'Latest News', 'eob' ) . '</h2>'; // The heading of the list (page not converted yet, or no heading).
	}
	$base   = $page ? get_permalink( $page ) : home_url( '/blog/' );
	// phpcs:disable WordPress.Security.EscapeOutput -- page text (the_content output) and cards built escaped.
	?>
	<div class="bl">
		<section class="bl-top">
			<div class="wrap">
				<?php eob_blog_crumbs(); ?>
				<h1 class="bl-title"><?php echo esc_html( $page ? eob_title( $page ) : __( 'Blog', 'eob' ) ); ?></h1>
			</div>
		</section>
		<section class="wrap bl-list" data-eob-location="blog_list">
			<?php if ( '' !== trim( $text ) ) : ?>
				<div class="bl-intro"><?php echo $text; ?></div>
			<?php endif; ?>
			<?php if ( $query->have_posts() ) : ?>
				<?php echo eob_post_grid( $query->posts ); ?>
				<?php
				echo $own
					? eob_post_pages( $paged, (int) $query->max_num_pages, esc_url_raw( add_query_arg( 'pg', '%#%', $base ) ), '' )
					: eob_post_pages( $paged, (int) $query->max_num_pages, str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) ), '' );
				?>
			<?php else : ?>
				<p class="bl-none"><?php esc_html_e( 'No articles yet.', 'eob' ); ?></p>
			<?php endif; ?>
		</section>
	</div>
	<?php
	// phpcs:enable
	wp_reset_postdata();
}

/**
 * A category / tag / date / author archive (archive.php): breadcrumb,
 * H1 (the category name), its description, the post cards, page numbers.
 */
function eob_archive_render() {
	global $wp_query;
	$title = is_category() || is_tag() || is_tax() ? single_term_title( '', false ) : wp_strip_all_tags( get_the_archive_title() );
	$desc  = get_the_archive_description();
	// phpcs:disable WordPress.Security.EscapeOutput -- built escaped / WordPress output.
	?>
	<div class="bl">
		<section class="bl-top">
			<div class="wrap">
				<?php eob_blog_crumbs( $title ); ?>
				<h1 class="bl-title"><?php echo esc_html( $title ); ?></h1>
				<?php if ( '' !== trim( (string) $desc ) ) : ?>
					<div class="bl-desc"><?php echo wp_kses_post( $desc ); ?></div>
				<?php endif; ?>
			</div>
		</section>
		<section class="wrap bl-list">
			<?php if ( have_posts() ) : ?>
				<?php echo eob_post_grid( $wp_query->posts ); ?>
				<?php echo eob_post_pages( max( 1, (int) get_query_var( 'paged' ) ), (int) $wp_query->max_num_pages, str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) ), '' ); ?>
			<?php else : ?>
				<p class="bl-none"><?php esc_html_e( 'No articles yet.', 'eob' ); ?></p>
			<?php endif; ?>
		</section>
	</div>
	<?php
	// phpcs:enable
}

/**
 * A single post (single.php, inside the loop): breadcrumb, H1, date and
 * category, the featured image (unless the text already starts with it),
 * the text word for word, "Back to Blog", then 3 "More articles" cards.
 */
function eob_single_render() {
	$post   = get_post();
	$thumb  = (int) get_post_thumbnail_id( $post );
	$inside = $thumb && false !== strpos( (string) $post->post_content, 'wp-image-' . $thumb );
	$label  = eob_post_label( $post );
	$cats   = get_the_category( $post->ID );
	$blog   = eob_blog_page();
	$more   = get_posts(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 3,
			'post__not_in'        => array( $post->ID ),
			'ignore_sticky_posts' => true,
		)
	);
	// phpcs:disable WordPress.Security.EscapeOutput -- built escaped / the_content output.
	?>
	<article <?php post_class( 'bl-post' ); ?>>
		<section class="bl-top bl-top--post">
			<div class="wrap bl-narrow">
				<?php eob_blog_crumbs( wp_strip_all_tags( eob_title() ) ); ?>
				<h1 class="bl-title bl-title--post"><?php echo esc_html( eob_title() ); ?></h1>
				<p class="bl-meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<?php if ( '' !== $label && $cats ) : ?>
						<span aria-hidden="true">·</span> <a class="bl-meta__cat" href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endif; ?>
				</p>
			</div>
		</section>
		<div class="wrap bl-narrow bl-body">
			<?php if ( $thumb && ! $inside ) : ?>
				<figure class="bl-hero"><?php echo eob_post_picture( $post, 'large', '(max-width: 860px) 92vw, 820px', true ); ?></figure>
			<?php endif; ?>
			<div class="prose bl-prose"><?php the_content(); ?></div>
			<?php if ( $blog ) : ?>
				<p class="bl-back"><a href="<?php echo esc_url( get_permalink( $blog ) ); ?>">‹ <?php esc_html_e( 'Back to Blog', 'eob' ); ?></a></p>
			<?php endif; ?>
		</div>
	</article>
	<?php if ( $more ) : ?>
		<section class="bl-more">
			<div class="wrap">
				<h2 class="bl-more__h"><?php esc_html_e( 'More articles', 'eob' ); ?></h2>
				<?php echo eob_post_grid( $more ); ?>
			</div>
		</section>
	<?php endif; ?>
	<?php
	// phpcs:enable
}
