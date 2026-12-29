<?php
/**
 * Site header (Design 2): <head> (with wp_head() for Rank Math), the black
 * top bar (hours, phone, email, "Free quote →"), then the sticky header:
 * the red-carpet brand (inc/helpers.php eob_logo()), the menu with
 * dropdowns (inc/menu.php) and the gold "Free quote" button. Under 1100px:
 * a burger button. Empty contact fields are left out.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#121214">
	<?php
	// The site icon = Customize → Site Identity → Site Icon (WordPress prints
	// it in wp_head and uses it in the admin bar). Only while none is set,
	// the theme's copy of the new icon (the symbol of the official logo,
	// v0.12.1). The theme never forces an icon over the Site Icon.
	if ( ! has_site_icon() ) :
		?>
		<link rel="icon" href="<?php echo esc_url( add_query_arg( 'v', (string) filemtime( EOB_DIR . '/assets/img/eob-site-icon-32.png' ), eob_asset_url( 'assets/img/eob-site-icon-32.png' ) ) ); ?>" sizes="32x32" type="image/png">
		<link rel="apple-touch-icon" href="<?php echo esc_url( eob_apple_icon_url() ); ?>">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'eob' ); ?></a>

<div class="topbar" data-eob-location="top_bar">
	<div class="wrap topbar__in">
		<?php if ( '' !== eob_contact( 'eob_hours' ) ) : ?>
			<span class="tb-item tb-item--hours"><?php echo eob_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( eob_contact( 'eob_hours' ) ); ?></span>
		<?php endif; ?>
		<?php eob_phone_link( 'top_bar', 'tb-item', true ); ?>
		<?php eob_email_link( 'top_bar', 'tb-item hide-sm', true ); ?>
		<?php eob_quote_link( 'top_bar', 'tb-quote', __( 'Free quote →', 'eob' ) ); ?>
	</div>
</div>

<header class="site-header">
	<div class="wrap site-header__in">
		<?php eob_logo(); ?>
		<button class="burger js-only" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?php esc_attr_e( 'Open menu', 'eob' ); ?>" data-label-open="<?php esc_attr_e( 'Open menu', 'eob' ); ?>" data-label-close="<?php esc_attr_e( 'Close menu', 'eob' ); ?>"><span></span><span></span><span></span></button>
		<nav id="site-nav" class="site-nav" aria-label="<?php esc_attr_e( 'Main', 'eob' ); ?>" data-eob-location="header">
			<?php eob_header_nav(); ?>
			<?php eob_quote_link( 'header', 'btn btn--gold site-nav__cta' ); ?>
		</nav>
	</div>
</header>
