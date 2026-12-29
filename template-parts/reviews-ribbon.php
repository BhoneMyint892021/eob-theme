<?php
/**
 * Home reviews: the "moving review ribbon"
 * (design-reference/reviews/EOB-reviews-option7-ribbon.html).
 *
 * Label "Reviews", H2 "Our clients say it best", a white rating pill
 * (rating, 5 stars, "N Google reviews", "Read all reviews on Google" in a
 * new tab, gold "Get a free quote"), then two moving rows: "From our
 * clients" (the site's testimonials, cream cards) and "From our Google
 * profile" (white cards, "Google review" under the name), moving the
 * opposite way. Texts: inc/reviews-data.php (word for word). Rating, count
 * and link: Customize → EOB Reviews.
 *
 * Each row shows its cards twice so the loop is seamless; the repeated copy
 * has aria-hidden="true" and its buttons tabindex="-1" (screen readers read
 * every review once). The rows pause on hover and on keyboard focus, and do
 * not move with prefers-reduced-motion (they scroll sideways instead).
 * "Read more" (assets/js/main.js) shows only on reviews longer than 4 lines;
 * on short ones it stays hidden but keeps its space (equal card heights).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

$eob_reviews = eob_reviews_data();
$eob_rating  = eob_contact( 'eob_google_rating' );
$eob_count   = (int) preg_replace( '/\D+/', '', eob_contact( 'eob_google_count' ) );
$eob_gurl    = eob_contact( 'eob_google_url' );
$eob_rows    = array(
	array(
		'key'   => 'clients',
		'label' => __( 'From our clients', 'eob' ),
		'aria'  => __( 'Client reviews', 'eob' ),
		'rev'   => false,
	),
	array(
		'key'   => 'google',
		'label' => __( 'From our Google profile', 'eob' ),
		'aria'  => __( 'Google reviews', 'eob' ),
		'rev'   => true,
	),
);
?>
<section class="ribbon" data-eob-location="home_reviews" aria-labelledby="ribbon-title">
	<div class="wrap ribbon__head">
		<p class="eyebrow"><?php esc_html_e( 'Reviews', 'eob' ); ?></p>
		<h2 class="ribbon__title" id="ribbon-title"><?php esc_html_e( 'Our clients say it best', 'eob' ); ?></h2>
		<div class="ribbon__pill">
			<span class="ribbon__rating"><?php echo esc_html( $eob_rating ); ?></span>
			<span class="ribbon__stars ribbon__stars--lg" aria-hidden="true">★★★★★</span>
			<span class="ribbon__pc">
				<?php if ( $eob_count ) : ?>
					<b>
						<?php
						/* translators: %d: number of Google reviews. */
						echo esc_html( sprintf( _n( '%d Google review', '%d Google reviews', $eob_count, 'eob' ), $eob_count ) );
						?>
					</b><br>
				<?php endif; ?>
				<small><?php esc_html_e( 'Reviews from our Google profile', 'eob' ); ?></small>
			</span>
			<?php if ( '' !== $eob_gurl ) : ?>
				<a class="ribbon__btn ribbon__btn--out" href="<?php echo esc_url( $eob_gurl ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read all reviews on Google', 'eob' ); ?></a>
			<?php endif; ?>
			<?php eob_quote_link( 'home_reviews', 'ribbon__btn ribbon__btn--gold', __( 'Get a free quote', 'eob' ) ); ?>
		</div>
	</div>

	<?php foreach ( $eob_rows as $eob_row ) : ?>
		<?php
		$eob_list = $eob_reviews[ $eob_row['key'] ] ?? array();
		if ( ! $eob_list ) {
			continue;
		}
		$eob_google = 'google' === $eob_row['key'];
		?>
		<p class="wrap ribbon__label"><?php echo esc_html( $eob_row['label'] ); ?></p>
		<div class="ribbon__row<?php echo $eob_row['rev'] ? ' ribbon__row--rev' : ''; ?>" role="region" aria-label="<?php echo esc_attr( $eob_row['aria'] ); ?>">
			<div class="ribbon__track">
				<?php foreach ( array( false, true ) as $eob_copy ) : // The 2nd pass = the repeated copy (seamless loop). ?>
					<?php foreach ( $eob_list as $eob_r ) : ?>
						<figure class="ribbon__card<?php echo $eob_google ? ' ribbon__card--google' : ''; ?>"<?php echo $eob_copy ? ' aria-hidden="true"' : ''; ?>>
							<span class="ribbon__stars" aria-hidden="true">★★★★★</span>
							<blockquote class="ribbon__text"><p><?php echo wp_kses( $eob_r['text'], array( 'br' => array() ) ); ?></p></blockquote>
							<button class="ribbon__more" type="button" aria-expanded="false"<?php echo $eob_copy ? ' tabindex="-1"' : ''; ?>><?php esc_html_e( 'Read more', 'eob' ); ?></button>
							<figcaption class="ribbon__who">
								<span class="ribbon__av" aria-hidden="true"><?php echo esc_html( $eob_r['initials'] ); ?></span>
								<?php if ( $eob_google ) : ?>
									<span class="ribbon__gn"><b><?php echo esc_html( $eob_r['name'] ); ?></b><span class="ribbon__gl"><?php esc_html_e( 'Google review', 'eob' ); ?></span></span>
								<?php else : ?>
									<b><?php echo esc_html( $eob_r['name'] ); ?></b>
								<?php endif; ?>
							</figcaption>
						</figure>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
