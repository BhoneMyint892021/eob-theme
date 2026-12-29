<?php
/**
 * Quote form without a plugin (from BTH's inc/contact-form.php; Design 2
 * sample design-reference/design2/contact.html).
 *
 * Fields: Name*, Email*, Phone / WhatsApp, Type of event (dropdown), Date,
 * Number of guests, Company name (optional; only for Corporate event, Team
 * building, Treasure hunt: v0.20.1), Your message. Email subject:
 * "[EOB] Quote request – Name – Company name" (corporate types with a
 * company) or "– Name – Type of event"; date and guests in the body only. The form posts to admin-post.php; the
 * request is sent with wp_mail() as ONE email, To: every valid address of
 * Customize → EOB contact → "Contact / Quote email" (a comma list; empty =
 * the site's admin email), Reply-To the visitor; then the visitor goes back to the page with
 * ?eob_quote=sent (the thank-you box, and the GTM event
 * "generate_lead_contact_form") or =error.
 *
 * Anti-spam: WordPress nonce, hidden honeypot field, 3-second minimum fill
 * time, one request per 30 seconds per visitor (IP hashed, never stored).
 * The contact page is never cached (eob_quote_no_cache()), so the nonce is
 * always fresh. A logged-in admin sees the exact reason of a failed request
 * under the error; visitors see the friendly message only.
 *
 * client still confirms the final fields and recipients (the project rules "Waiting
 * for client").
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Type of event" choices (the sample's list).
 *
 * @return string[]
 */
function eob_quote_types() {
	return array(
		__( 'Corporate event', 'eob' ),
		__( 'Team building', 'eob' ),
		__( 'Treasure hunt', 'eob' ),
		__( 'Birthday party', 'eob' ),
		__( 'Bachelor party', 'eob' ),
		__( 'Bachelorette party', 'eob' ),
		__( 'Boat party', 'eob' ),
		__( 'Wedding', 'eob' ),
		__( 'Other', 'eob' ),
	);
}

/**
 * The "Type of event" choices that show the "Company name" field and put
 * the company in the email subject (v0.20.1): Corporate event, Team
 * building, Treasure hunt. Taken from eob_quote_types() by value, so a
 * changed order of the list does not matter.
 *
 * @return string[]
 */
function eob_quote_company_types() {
	$wanted = array( __( 'Corporate event', 'eob' ), __( 'Team building', 'eob' ), __( 'Treasure hunt', 'eob' ) );
	return array_values( array_intersect( eob_quote_types(), $wanted ) );
}

/**
 * Who receives the form (v0.20.2: 2 lists by type of event):
 * - Corporate event, Team building, Treasure hunt → Customize → EOB contact
 *   → "Quote email – Corporate event / Team building / Treasure hunt"
 *   (eob_form_emails_corporate); no valid address there → the next line;
 * - every type → "Contact / Quote email" (eob_form_emails);
 * - none of them → the site's admin email (Settings → General).
 * No address is written in the code. One email, all recipients in To:.
 *
 * @param string $type Type of event ('' = unknown: the Contact / Quote email).
 * @return string[]
 */
function eob_form_recipients( $type = '' ) {
	$list = in_array( $type, eob_quote_company_types(), true ) ? eob_form_email_list( 'eob_form_emails_corporate' ) : array();
	if ( ! $list ) {
		$list = eob_form_email_list( 'eob_form_emails' ); // "Contact / Quote email".
	}
	if ( ! $list && is_email( get_option( 'admin_email' ) ) ) {
		$list = array( (string) get_option( 'admin_email' ) );
	}
	return $list;
}

/**
 * Is this the contact page (Contact template, or /event-organizer-contact/)?
 *
 * @return bool
 */
function eob_is_contact_page() {
	if ( ! is_page() ) {
		return false;
	}
	$page = get_queried_object();
	return is_page_template( EOB_CONTACT_TEMPLATE ) || ( $page && EOB_CONTACT_SLUG === $page->post_name );
}

add_action( 'template_redirect', 'eob_quote_no_cache' );
/**
 * The contact page is never cached (its form carries a nonce): no-cache
 * headers (Varnish) and DONOTCACHEPAGE (Breeze).
 */
function eob_quote_no_cache() {
	if ( eob_is_contact_page() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}

/**
 * Prints the quote form, or the thank-you box after a sent request.
 */
function eob_quote_form() {
	$status = isset( $_GET['eob_quote'] ) ? sanitize_key( wp_unslash( $_GET['eob_quote'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'sent' === $status ) {
		$type = sanitize_text_field( wp_unslash( $_GET['eob_t'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="quote-thanks" id="eob-quote-success" role="status" data-eob-type="<?php echo esc_attr( $type ); ?>">
			<h3 class="quote-thanks__title"><?php esc_html_e( 'Thank you!', 'eob' ); ?></h3>
			<p><?php esc_html_e( 'We got your request and will reply soon. Need an answer now? Chat with us on WhatsApp.', 'eob' ); ?></p>
			<p class="quote-thanks__actions">
				<?php eob_whatsapp_link( 'contact_thanks', 'wa-btn' ); ?>
				<a class="btn btn--ghost-dark" href="<?php echo esc_url( get_permalink() ); ?>#quote"><?php esc_html_e( 'Send another request', 'eob' ); ?></a>
			</p>
		</div>
		<?php
		return;
	}
	?>
	<form class="qform" id="quote" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-eob-location="contact_form">
		<?php if ( 'error' === $status ) : ?>
			<p class="qform__error" role="alert">
				<?php esc_html_e( 'Sorry, the request could not be sent. Please check the fields, or chat with us on WhatsApp.', 'eob' ); ?>
				<?php $reason = eob_quote_admin_reason(); ?>
				<?php if ( '' !== $reason ) : ?>
					<br><small><strong><?php esc_html_e( 'Admin only:', 'eob' ); ?></strong> <?php echo esc_html( $reason ); ?></small>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<input type="hidden" name="action" value="eob_quote">
		<input type="hidden" name="eob_ts" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="eob_back" value="<?php echo esc_url( get_permalink() ); ?>">
		<?php wp_nonce_field( 'eob_quote', 'eob_quote_nonce' ); ?>
		<div class="field--hp" aria-hidden="true">
			<label for="eob-website"><?php esc_html_e( 'Leave this empty', 'eob' ); ?></label>
			<input type="text" id="eob-website" name="eob_website" tabindex="-1" autocomplete="off" aria-hidden="true">
		</div>
		<div class="f2">
			<label><?php esc_html_e( 'Name', 'eob' ); ?><input name="eob_name" required autocomplete="name" maxlength="150"></label>
			<label><?php esc_html_e( 'Email', 'eob' ); ?><input type="email" name="eob_email" required autocomplete="email" maxlength="150"></label>
		</div>
		<div class="f2">
			<label><?php esc_html_e( 'Phone / WhatsApp', 'eob' ); ?><input type="tel" name="eob_phone" autocomplete="tel" maxlength="60"></label>
			<label><?php esc_html_e( 'Type of event', 'eob' ); ?>
				<select name="eob_type">
					<?php foreach ( eob_quote_types() as $type ) : ?>
						<option><?php echo esc_html( $type ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</div>
		<div class="f2">
			<label><?php esc_html_e( 'Date', 'eob' ); ?><input type="date" name="eob_date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label>
			<label><?php esc_html_e( 'Number of guests', 'eob' ); ?><input type="number" name="eob_guests" min="1" max="10000" inputmode="numeric"></label>
		</div>
		<?php // Only for the corporate types (main.js hides and disables it for the others; without JS it shows). ?>
		<label class="qform__company" data-eob-company="<?php echo esc_attr( wp_json_encode( eob_quote_company_types() ) ); ?>"><?php esc_html_e( 'Company name (optional)', 'eob' ); ?><input name="eob_company" maxlength="150" autocomplete="organization"></label>
		<label><?php esc_html_e( 'Your message', 'eob' ); ?><textarea name="eob_message" rows="5" maxlength="3000" placeholder="<?php esc_attr_e( 'Tell us about your event ideas', 'eob' ); ?>"></textarea></label>
		<button class="btn btn--gold" type="submit"><?php esc_html_e( 'Send', 'eob' ); ?></button>
	</form>
	<?php
}

/**
 * Visitor IP: Cloudflare's CF-Connecting-IP header first, then REMOTE_ADDR.
 *
 * @return string Valid IP, or ''.
 */
function eob_visitor_ip() {
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}
		$ip = filter_var( trim( wp_unslash( $_SERVER[ $header ] ) ), FILTER_VALIDATE_IP ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( $ip ) {
			return $ip;
		}
	}
	return '';
}

/**
 * A value for the email: entities decoded, no tags, no line breaks.
 *
 * @param string $value Value.
 * @return string
 */
function eob_quote_plain( $value ) {
	$value = html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', str_replace( array( "\r", "\n", "\t" ), ' ', $value ) ) );
}

add_action( 'admin_post_nopriv_eob_quote', 'eob_handle_quote' );
add_action( 'admin_post_eob_quote', 'eob_handle_quote' );
/**
 * Validates and sends the quote form, then redirects back.
 */
function eob_handle_quote() {
	$back = isset( $_POST['eob_back'] ) ? esc_url_raw( wp_unslash( $_POST['eob_back'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification -- checked below.
	$back = wp_validate_redirect( $back, home_url( '/' ) );

	$redirect = static function ( $status, $type = '' ) use ( $back ) {
		$url  = remove_query_arg( array( 'eob_quote', 'eob_t' ), $back );
		$args = array( 'eob_quote' => $status );
		if ( '' !== $type ) {
			$args['eob_t'] = rawurlencode( $type );
		}
		wp_safe_redirect( add_query_arg( $args, $url ) . '#quote' );
		exit;
	};
	$fail = static function ( $reason ) use ( $redirect ) {
		if ( current_user_can( 'manage_options' ) ) {
			set_transient( 'eob_qf_reason_' . get_current_user_id(), $reason, 10 * MINUTE_IN_SECONDS );
		}
		$redirect( 'error' );
	};

	// Bots fill the honeypot or submit in under 3 seconds: pretend it worked.
	$ts = isset( $_POST['eob_ts'] ) ? (int) $_POST['eob_ts'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_POST['eob_website'] ) || ( time() - $ts ) < 3 ) { // phpcs:ignore WordPress.Security.NonceVerification
		$redirect( 'sent' );
	}
	if ( ! isset( $_POST['eob_quote_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['eob_quote_nonce'] ) ), 'eob_quote' ) ) {
		$fail( __( 'The form’s security token (nonce) has expired or is missing. Reload the contact page and send again; if it keeps happening, the page is cached (Breeze / Varnish).', 'eob' ) );
	}

	$get    = static function ( $key, $multi = false ) {
		$value = wp_unslash( $_POST[ $key ] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- nonce checked above, sanitized here.
		$value = $multi ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
		return $multi ? trim( html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ) ) : eob_quote_plain( $value );
	};
	$name   = $get( 'eob_name' );
	$email  = sanitize_email( $get( 'eob_email' ) );
	$phone  = $get( 'eob_phone' );
	$type   = in_array( $get( 'eob_type' ), eob_quote_types(), true ) ? $get( 'eob_type' ) : '';
	$date   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $get( 'eob_date' ) ) ? $get( 'eob_date' ) : '';
	$guests = absint( $get( 'eob_guests' ) );
	$corp    = in_array( $type, eob_quote_company_types(), true );
	$company = $corp ? mb_substr( $get( 'eob_company' ), 0, 150 ) : ''; // Only for the corporate types.
	$to      = eob_form_recipients( $type ); // Corporate types → their own list (v0.20.2).

	if ( ! $to ) {
		$fail( __( 'No recipient: set Customize → EOB contact → Contact / Quote email (or a valid admin email).', 'eob' ) );
	}
	if ( '' === $name ) {
		$fail( __( 'The name is empty.', 'eob' ) );
	}
	if ( ! is_email( $email ) ) {
		$fail( __( 'The email address is not valid.', 'eob' ) );
	}

	// One request per 30 s per visitor (IP hashed, never stored as-is).
	$key = 'eob_qf_' . md5( eob_visitor_ip() . wp_salt() );
	if ( get_transient( $key ) ) {
		$fail( __( 'Only one request per 30 seconds per visitor: wait a little and send again.', 'eob' ) );
	}
	set_transient( $key, 1, 30 );

	$day     = '' !== $date ? DateTime::createFromFormat( '!Y-m-d', $date ) : false;
	$nice    = $day ? $day->format( 'j M Y' ) : '';
	// v0.20.1: "[EOB] Quote request – Name – Company name" for the corporate
	// types (when filled), else "– Name – Type of event". Date and guests stay
	// in the body only.
	$subject = implode(
		' – ',
		array_filter(
			array(
				'[EOB] Quote request',
				$name,
				'' !== $company ? $company : $type,
			)
		)
	);
	$subject = mb_strlen( $subject ) > 150 ? rtrim( mb_substr( $subject, 0, 149 ) ) . '…' : $subject;
	$line    = static function ( $label, $value ) {
		return $label . ' ' . ( '' !== (string) $value ? $value : '-' );
	};
	$lines   = array(
		$line( __( 'Name:', 'eob' ), $name ),
		$line( __( 'Email:', 'eob' ), $email ),
		$line( __( 'Phone / WhatsApp:', 'eob' ), $phone ),
		$line( __( 'Type of event:', 'eob' ), $type ),
	);
	if ( '' !== $company ) {
		$lines[] = $line( __( 'Company name:', 'eob' ), $company );
	}
	$body    = implode(
		"\n",
		array_merge(
			$lines,
			array(
				$line( __( 'Date:', 'eob' ), $nice ),
				$line( __( 'Number of guests:', 'eob' ), $guests ? (string) $guests : '' ),
				$line( __( 'Page:', 'eob' ), $back ),
				'',
				'' !== $get( 'eob_message', true ) ? $get( 'eob_message', true ) : __( '(no message)', 'eob' ),
			)
		)
	);
	$headers = array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', ',' ), '', $name ) . ' <' . $email . '>' );

	// Sender name for this email only (WP Mail SMTP keeps its From address); the mailer's error, if any.
	$from_name  = static function () {
		return 'Event Organizers Bangkok';
	};
	$mail_error = '';
	$on_error   = static function ( $error ) use ( &$mail_error ) {
		$mail_error = is_wp_error( $error ) ? $error->get_error_message() : '';
	};
	add_filter( 'wp_mail_from_name', $from_name, 99 );
	add_action( 'wp_mail_failed', $on_error );
	$sent = wp_mail( $to, $subject, $body, $headers );
	remove_filter( 'wp_mail_from_name', $from_name, 99 );
	remove_action( 'wp_mail_failed', $on_error );

	if ( $sent ) {
		$redirect( 'sent', $type );
	}
	delete_transient( $key ); // Not sent: the visitor may try again at once.
	/* translators: %s: the mailer's error. */
	$fail( sprintf( __( 'wp_mail() failed: %s', 'eob' ), '' !== $mail_error ? $mail_error : __( 'no error message (check WP Mail SMTP → Email Log / Tools → Email Test).', 'eob' ) ) );
}

/**
 * The exact reason of the last failed request, for a logged-in admin
 * (shown once).
 *
 * @return string
 */
function eob_quote_admin_reason() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	$key    = 'eob_qf_reason_' . get_current_user_id();
	$reason = (string) get_transient( $key );
	delete_transient( $key );
	return $reason;
}
