<?php
/**
 * Site footer (Design 2): the black / burgundy band "Let us take care of
 * your next epic event!" (Free quote + WhatsApp), then the black footer:
 * logo and line · Menu (top-level items) · Address · Contacts (all phones,
 * all emails, hours); bottom line: © year company · payment line.
 * Empty settings are left out (Customize → EOB contact / EOB logo & footer).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

$eob_address = eob_contact( 'eob_address' );
$eob_phones  = eob_phones();
$eob_emails  = eob_emails();
$eob_line    = eob_contact( 'eob_footer_line' );
$eob_payment = eob_contact( 'eob_payment' );
?>
<section class="cta-band" data-eob-location="cta_band" aria-labelledby="cta-band-title">
	<div class="wrap cta-band__in">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Free quote', 'eob' ); ?></p>
			<h2 class="cta-band__title" id="cta-band-title"><?php esc_html_e( 'Let us take care of your next epic event!', 'eob' ); ?></h2>
		</div>
		<div class="cta-band__btns">
			<?php eob_quote_link( 'cta_band', 'btn btn--gold', __( 'Get a free quote', 'eob' ) ); ?>
			<?php eob_whatsapp_link( 'cta_band', 'btn btn--ghost' ); ?>
		</div>
	</div>
</section>

<footer class="site-footer" data-eob-location="footer">
	<div class="wrap foot-grid">
		<div class="foot-brand">
			<?php eob_footer_logo(); ?>
			<?php if ( '' !== $eob_line ) : ?>
				<p><?php echo esc_html( $eob_line ); ?></p>
			<?php endif; ?>
		</div>
		<nav class="foot-col" aria-labelledby="foot-menu">
			<h2 class="foot-title" id="foot-menu"><?php esc_html_e( 'Menu', 'eob' ); ?></h2>
			<ul class="foot-list" role="list">
				<?php foreach ( eob_footer_menu() as $eob_item ) : ?>
					<li><?php echo eob_menu_anchor( $eob_item, '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in eob_menu_anchor(). ?></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php if ( '' !== $eob_address ) : ?>
			<div class="foot-col">
				<h2 class="foot-title"><?php esc_html_e( 'Address', 'eob' ); ?></h2>
				<address><?php echo nl2br( esc_html( $eob_address ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped first. ?></address>
			</div>
		<?php endif; ?>
		<?php if ( $eob_phones || $eob_emails || '' !== eob_whatsapp_number() || '' !== eob_contact( 'eob_hours' ) ) : ?>
			<div class="foot-col">
				<h2 class="foot-title"><?php esc_html_e( 'Contacts', 'eob' ); ?></h2>
				<ul class="foot-list" role="list">
					<?php foreach ( $eob_phones as $eob_phone ) : ?>
						<li><?php eob_phone_link( 'footer', '', false, $eob_phone ); ?></li>
					<?php endforeach; ?>
					<?php foreach ( $eob_emails as $eob_email ) : ?>
						<li><?php eob_email_link( 'footer', '', false, $eob_email ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( '' !== eob_contact( 'eob_hours' ) ) : ?>
					<p class="foot-hours"><?php echo esc_html( eob_contact( 'eob_hours' ) ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<div class="wrap foot-bottom">
		<span>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . ( '' !== eob_contact( 'eob_company' ) ? eob_contact( 'eob_company' ) : eob_site_name() ) ); ?></span>
		<?php if ( '' !== $eob_payment ) : ?>
			<span><?php echo esc_html( $eob_payment ); ?></span>
		<?php endif; ?>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
