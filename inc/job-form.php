<?php
/**
 * Hiring forms (v0.18.0) without a plugin, on the BTH form engine (like the
 * quote form, inc/contact-form.php): /hiring-event-staff-bangkok/ (For
 * Managers) and /for-performers/ (For Performers). Layout: "Option 2: Side
 * panel + form" of design-reference/forms/EOB-hiring-for-*-4-options.html.
 *
 * Questions: word for word, same choices, order and required marks as the
 * live Elementor forms (eob_job_forms()); grouped in 4 parts (About you,
 * The role, Your documents, Confirm).
 *
 * Sending: posts to admin-post.php (multipart). Server checks: nonce,
 * honeypot, 3-second minimum, one application per 30 s per visitor (IP
 * hashed), required fields, email / URL / date format, choices from the
 * list. Uploads: pdf, doc, docx, jpg, png only, 5 MB max each, the real
 * type checked from the file's first bytes (not only its name); the files
 * are copied to the server's private temp folder (never the public uploads
 * folder), attached to the email, then deleted. ONE email goes To: every
 * valid address of the form's own setting, Customize → EOB contact →
 * "Hiring email – Managers" / "Hiring email – Performers" (comma lists,
 * empty by default: then the visitor sees a friendly error and nothing is
 * sent or lost), Reply-To the applicant. After an error the typed answers come back (kept 15 minutes;
 * files must be chosen again: browsers do not allow refilling them). After
 * a success: the thank-you box, and the GTM event "job_application" (form
 * = managers / performers; no personal data). These pages are never cached
 * (the form carries a nonce).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Max size of each uploaded file (bytes). */
const EOB_JOB_MAX_BYTES = 5 * 1024 * 1024;

/**
 * The forms: page slug => form. Each field: key, label (word for word),
 * type (text, email, tel, date, url, textarea, select, radio, checkbox,
 * file), required, part (1–4), options, placeholder, full (whole row).
 *
 * @return array<string,array>
 */
function eob_job_forms() {
	$f = static function ( $key, $label, $type, $required, $part, $extra = array() ) {
		return array_merge(
			array(
				'key'         => $key,
				'label'       => $label,
				'type'        => $type,
				'required'    => $required,
				'part'        => $part,
				'options'     => array(),
				'placeholder' => '',
				'full'        => in_array( $type, array( 'textarea', 'radio', 'checkbox', 'file' ), true ),
			),
			$extra
		);
	};
	$yes_no = array( 'Yes', 'No' );
	return array(
		'hiring-event-staff-bangkok' => array(
			'id'     => 'managers',
			'label'  => 'For Managers',
			'mail'   => 'eob_hiring_email_managers', // Customize → EOB contact → Hiring email – Managers.
			'fields' => array(
				$f( 'name', 'Full Name', 'text', true, 1, array( 'placeholder' => 'Name' ) ),
				$f( 'email', 'Email Address', 'email', true, 1, array( 'placeholder' => 'Email' ) ),
				$f( 'phone', 'Phone number (with Country code)', 'tel', true, 1, array( 'placeholder' => 'Phone number' ) ),
				$f( 'nationality', 'Nationality', 'text', true, 1, array( 'placeholder' => 'Nationality' ) ),
				$f( 'based', 'Are you currently based in Bangkok? (Yes/No)', 'radio', true, 1, array( 'options' => $yes_no ) ),
				$f( 'position', 'Which position are you applying for?', 'select', true, 2, array( 'options' => array( 'Corporate Event Organizer', 'Business Development/ Sales' ) ) ),
				$f( 'start', 'Preferred Start Date', 'date', true, 2, array( 'placeholder' => 'Choose Date' ) ),
				$f( 'experience', 'Do you have any experience in events, sales, or customer-facing roles?', 'select', true, 2, array( 'options' => $yes_no, 'full' => true ) ),
				$f( 'languages', 'What languages do you speak?', 'text', true, 2 ),
				$f( 'legal', 'Are you legally allowed to work in Thailand? (Yes/No)', 'select', true, 2, array( 'options' => $yes_no, 'full' => true ) ),
				$f( 'why', 'Why do you want to work with us?', 'textarea', true, 2 ),
				$f( 'cv', 'Upload your CV here', 'file', true, 3 ),
				$f( 'cover', 'Upload Cover Letter or Portfolio', 'file', false, 3 ),
				$f( 'linkedin', 'LinkedIn Profile or Website (URL field)', 'url', false, 3 ),
				$f( 'accurate', 'I confirm all information provided is accurate', 'checkbox', true, 4 ),
				$f( 'consent', 'I consent to be contacted by your team regarding this application', 'checkbox', true, 4 ),
			),
		),
		'for-performers'             => array(
			'id'     => 'performers',
			'label'  => 'For Performers',
			'mail'   => 'eob_hiring_email_performers', // Customize → EOB contact → Hiring email – Performers.
			'fields' => array(
				$f( 'name', 'Full Name', 'text', true, 1, array( 'placeholder' => 'Name' ) ),
				$f( 'email', 'Email Address', 'email', true, 1, array( 'placeholder' => 'Email' ) ),
				$f( 'phone', 'Phone number (with Country code)', 'tel', true, 1 ),
				$f( 'nationality', 'Nationality', 'text', true, 1 ),
				$f( 'based', 'Are you currently based in Bangkok?', 'checkbox', true, 1 ),
				$f( 'role', 'For Freelancing Roles', 'select', true, 2, array( 'options' => array( 'Speaker / Host', 'DJ', 'Photographer / Videographer', "Security / Private\u{2011}Security" ) ) ),
				$f( 'languages', 'What languages do you speak?', 'text', true, 2 ),
				$f( 'legal', 'Are you legally allowed to work in Thailand? (Yes/No)', 'select', true, 2, array( 'options' => $yes_no, 'full' => true ) ),
				$f( 'why', 'Why do you want to work with us?', 'textarea', true, 2 ),
				$f( 'skills', 'What qualifications and skills make you a strong candidate for this role?', 'textarea', true, 2 ),
				$f( 'cv', 'Upload your CV here', 'file', true, 3 ),
				$f( 'cover', 'Upload Cover Letter or Portfolio', 'file', false, 3 ),
				$f( 'linkedin', 'LinkedIn Profile or Website (URL field)', 'url', false, 3 ),
				$f( 'accurate', 'I confirm all information provided is accurate', 'checkbox', true, 4 ),
				$f( 'consent', 'I consent to be contacted by your team regarding this application', 'checkbox', true, 4 ),
			),
		),
	);
}

/**
 * The names of the 4 parts.
 *
 * @return string[]
 */
function eob_job_parts() {
	return array(
		1 => __( 'About you', 'eob' ),
		2 => __( 'The role', 'eob' ),
		3 => __( 'Your documents', 'eob' ),
		4 => __( 'Confirm', 'eob' ),
	);
}

/**
 * The form of a page, or null.
 *
 * @param WP_Post|int $post Page.
 * @return array|null
 */
function eob_job_form_of( $post ) {
	$post  = get_post( $post );
	$forms = eob_job_forms();
	return $post && 'page' === $post->post_type && isset( $forms[ $post->post_name ] ) ? $forms[ $post->post_name ] : null;
}

/**
 * Who receives the applications of a form: its own setting, Customize →
 * EOB contact → "Hiring email – Managers" or "Hiring email – Performers"
 * (v0.19.2; they no longer share one "Hiring email").
 *
 * @param array $form Form (eob_job_forms()).
 * @return string[]
 */
function eob_job_recipients( $form ) {
	return empty( $form['mail'] ) ? array() : eob_form_email_list( $form['mail'] );
}

add_action(
	'template_redirect',
	static function () {
		if ( is_page() && eob_job_form_of( get_queried_object_id() ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // Breeze: the form carries a nonce.
			}
			nocache_headers(); // Varnish.
		}
	}
);

/**
 * Allowed uploads: extension => [MIME for the email, test of the first bytes].
 *
 * @return array<string,array{0:string,1:string}>
 */
function eob_job_file_types() {
	return array(
		'pdf'  => array( 'application/pdf', '%PDF' ),
		'doc'  => array( 'application/msword', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" ),
		'docx' => array( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', "PK\x03\x04" ),
		'jpg'  => array( 'image/jpeg', "\xFF\xD8\xFF" ),
		'jpeg' => array( 'image/jpeg', "\xFF\xD8\xFF" ),
		'png'  => array( 'image/png', "\x89PNG\r\n\x1A\n" ),
	);
}

/**
 * Checks one uploaded file. '' = no file; a WP_Error = refused; else the
 * file array (tmp, name).
 *
 * @param array $file An entry of $_FILES.
 * @return string|WP_Error|array
 */
function eob_job_check_file( $file ) {
	$error = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
	if ( UPLOAD_ERR_NO_FILE === $error ) {
		return '';
	}
	if ( in_array( $error, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || (int) ( $file['size'] ?? 0 ) > EOB_JOB_MAX_BYTES ) {
		return new WP_Error( 'size', __( 'is larger than 5 MB', 'eob' ) );
	}
	if ( UPLOAD_ERR_OK !== $error || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'upload', __( 'could not be uploaded', 'eob' ) );
	}
	$name  = sanitize_file_name( wp_basename( (string) $file['name'] ) );
	$ext   = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	$types = eob_job_file_types();
	if ( ! isset( $types[ $ext ] ) ) {
		return new WP_Error( 'type', __( 'must be a PDF, DOC, DOCX, JPG or PNG file', 'eob' ) );
	}
	// The real type: the first bytes of the file must match its extension.
	$head = (string) file_get_contents( $file['tmp_name'], false, null, 0, 8 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local temp file.
	if ( 0 !== strpos( $head, $types[ $ext ][1] ) ) {
		return new WP_Error( 'type', __( 'is not really a PDF, DOC, DOCX, JPG or PNG file', 'eob' ) );
	}
	return array(
		'tmp'  => (string) $file['tmp_name'],
		'name' => '' !== $name ? $name : 'file.' . $ext,
	);
}

/** Page meta: the H1 shown on the page (box "Display H1"; empty = the default below, else the page title). */
define( 'EOB_DISPLAY_H1_META', '_eob_display_h1' );

/**
 * The H1 shown on a hiring page (v0.18.1). Only the visible H1: the page
 * title, the slug, the menu labels and the Rank Math title / description
 * stay as they are. Box "Display H1" in the page editor, else the default
 * (client, 13 Nov 2026), else the page title.
 *
 * @param int $page_id Page ID.
 * @return string
 */
function eob_display_h1( $page_id ) {
	$own = trim( (string) get_post_meta( $page_id, EOB_DISPLAY_H1_META, true ) );
	if ( '' !== $own ) {
		return $own;
	}
	$defaults = (array) apply_filters(
		'eob_display_h1_defaults',
		array(
			'hiring-event-staff-bangkok' => 'Hiring – For Managers',
			'for-performers'             => 'Hiring – For Performers',
		)
	);
	$slug = (string) get_post_field( 'post_name', $page_id );
	return $defaults[ $slug ] ?? eob_title( $page_id );
}

add_action(
	'add_meta_boxes_page',
	static function ( $post ) {
		if ( eob_job_form_of( $post ) ) {
			add_meta_box( 'eob-display-h1', __( 'Display H1', 'eob' ), 'eob_display_h1_box', 'page', 'side', 'high' );
		}
	}
);

/**
 * The box: the H1 shown on the page (the page title stays for menus / SEO).
 *
 * @param WP_Post $post Page.
 */
function eob_display_h1_box( $post ) {
	wp_nonce_field( 'eob_display_h1', 'eob_display_h1_nonce' );
	$value = (string) get_post_meta( $post->ID, EOB_DISPLAY_H1_META, true );
	?>
	<p><?php esc_html_e( 'The big title shown on the page. The page title above (menus, browser tab, SEO) does not change.', 'eob' ); ?></p>
	<input type="text" class="widefat" name="eob_display_h1" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( eob_display_h1( $post->ID ) ); ?>">
	<p class="description"><?php esc_html_e( 'Empty = the grey text.', 'eob' ); ?></p>
	<?php
}

add_action(
	'save_post_page',
	static function ( $post_id ) {
		if ( ! isset( $_POST['eob_display_h1_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eob_display_h1_nonce'] ) ), 'eob_display_h1' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$value = isset( $_POST['eob_display_h1'] ) ? sanitize_text_field( wp_unslash( $_POST['eob_display_h1'] ) ) : '';
		if ( '' !== $value ) {
			update_post_meta( $post_id, EOB_DISPLAY_H1_META, $value );
		} else {
			delete_post_meta( $post_id, EOB_DISPLAY_H1_META );
		}
	}
);

/**
 * Prints the page (inside the loop): the page's display H1, then
 * the dark side panel (the page's own text: its headings) and the form.
 */
function eob_job_render() {
	$form = eob_job_form_of( get_the_ID() );
	$html = (string) apply_filters( 'the_content', get_the_content() );
	// phpcs:disable WordPress.Security.EscapeOutput -- page text (the_content output), printed as it is.
	?>
	<div class="jf-page" id="apply">
		<div class="wrap jf-head"><h1 class="page-title jf-title"><?php echo esc_html( eob_display_h1( get_the_ID() ) ); ?></h1></div>
		<div class="wrap jf-grid">
			<aside class="jf-pan">
				<p class="jf-eb"><?php echo esc_html( __( 'We hire', 'eob' ) . ' · ' . $form['label'] ); ?></p>
				<div class="jf-pan__text"><?php echo $html; ?></div>
				<ol class="jf-steps">
					<?php foreach ( eob_job_parts() as $part ) : ?>
						<li><?php echo esc_html( $part ); ?></li>
					<?php endforeach; ?>
				</ol>
			</aside>
			<div class="jf-main"><?php eob_job_form( $form ); ?></div>
		</div>
	</div>
	<?php
	// phpcs:enable
}

/**
 * Prints the form, or the thank-you box after a sent application.
 *
 * @param array $form Form (eob_job_forms()).
 */
function eob_job_form( $form ) {
	$status = isset( $_GET['eob_job'] ) ? sanitize_key( wp_unslash( $_GET['eob_job'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'sent' === $status ) {
		?>
		<div class="jf-card jf-thanks" id="eob-job-success" role="status" tabindex="-1" data-eob-job="<?php echo esc_attr( $form['id'] ); ?>">
			<h2 class="jf-thanks__title"><?php esc_html_e( 'Thank you!', 'eob' ); ?></h2>
			<p><?php esc_html_e( 'We got your application and will contact you soon.', 'eob' ); ?></p>
		</div>
		<?php
		return;
	}
	// After an error: the typed answers and the problems (kept 15 minutes).
	$kept = array();
	$bad  = array();
	$why  = '';
	if ( 'error' === $status && isset( $_GET['eob_jk'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$token = sanitize_key( wp_unslash( $_GET['eob_jk'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$saved = get_transient( 'eob_job_' . $token );
		if ( is_array( $saved ) ) {
			$kept = (array) ( $saved['values'] ?? array() );
			$bad  = (array) ( $saved['bad'] ?? array() );
			$why  = (string) ( $saved['why'] ?? '' );
			delete_transient( 'eob_job_' . $token );
		}
	}
	$req = '<span class="jf-rq" aria-hidden="true">*</span>';
	?>
	<form class="jf-card" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-eob-location="job_form_<?php echo esc_attr( $form['id'] ); ?>" data-jf>
		<?php if ( 'error' === $status ) : ?>
			<div class="jf-error" role="alert" tabindex="-1" data-jf-error>
				<p><strong><?php esc_html_e( 'Sorry, your application could not be sent.', 'eob' ); ?></strong>
				<?php echo esc_html( '' !== $why ? $why : __( 'Please check the fields and send again.', 'eob' ) ); ?></p>
				<?php if ( $bad ) : ?>
					<ul>
						<?php foreach ( $bad as $problem ) : ?>
							<li><?php echo esc_html( $problem ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php $reason = eob_quote_admin_reason(); ?>
				<?php if ( '' !== $reason ) : ?>
					<p><small><strong><?php esc_html_e( 'Admin only:', 'eob' ); ?></strong> <?php echo esc_html( $reason ); ?></small></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<input type="hidden" name="action" value="eob_job">
		<input type="hidden" name="eob_form" value="<?php echo esc_attr( (string) get_post_field( 'post_name', get_the_ID() ) ); ?>">
		<input type="hidden" name="eob_ts" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="eob_back" value="<?php echo esc_url( get_permalink() ); ?>">
		<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo esc_attr( EOB_JOB_MAX_BYTES ); ?>">
		<?php wp_nonce_field( 'eob_job', 'eob_job_nonce' ); ?>
		<div class="field--hp" aria-hidden="true">
			<label for="eob-job-website"><?php esc_html_e( 'Leave this empty', 'eob' ); ?></label>
			<input type="text" id="eob-job-website" name="eob_website" tabindex="-1" autocomplete="off" aria-hidden="true">
		</div>
		<?php foreach ( eob_job_parts() as $p => $part ) : ?>
			<fieldset class="jf-grp">
				<legend><span class="jf-gn" aria-hidden="true"><?php echo (int) $p; ?></span><?php echo esc_html( $part ); ?></legend>
				<div class="jf-fg">
					<?php
					foreach ( $form['fields'] as $field ) {
						if ( (int) $field['part'] === $p ) {
							eob_job_field( $form['id'], $field, $kept[ $field['key'] ] ?? '', $req );
						}
					}
					?>
				</div>
			</fieldset>
		<?php endforeach; ?>
		<p class="jf-note"><?php echo $req; // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Required', 'eob' ); ?></p>
		<button class="jf-send" type="submit"><?php esc_html_e( 'Send', 'eob' ); ?></button>
	</form>
	<?php
}

/**
 * Prints one field.
 *
 * @param string $form  Form id.
 * @param array  $field Field.
 * @param string $value Typed value (after an error).
 * @param string $req   The required mark.
 */
function eob_job_field( $form, $field, $value, $req ) {
	$id    = 'jf-' . $form . '-' . $field['key'];
	$name  = 'jf_' . $field['key'];
	$mark  = $field['required'] ? ' ' . $req : '';
	$must  = $field['required'] ? ' required aria-required="true"' : '';
	$class = 'jf-fld' . ( $field['full'] ? ' jf-full' : '' );
	$label = esc_html( $field['label'] );
	// phpcs:disable WordPress.Security.EscapeOutput -- built escaped.
	switch ( $field['type'] ) {
		case 'textarea':
			echo '<div class="' . $class . '"><label for="' . esc_attr( $id ) . '">' . $label . $mark . '</label><textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" maxlength="5000"' . $must . '>' . esc_textarea( $value ) . '</textarea></div>';
			break;
		case 'select':
			echo '<div class="' . $class . '"><label for="' . esc_attr( $id ) . '">' . $label . $mark . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $must . '>';
			foreach ( $field['options'] as $opt ) {
				echo '<option' . selected( $value, $opt, false ) . '>' . esc_html( $opt ) . '</option>';
			}
			echo '</select></div>';
			break;
		case 'radio':
			echo '<fieldset class="' . $class . ' jf-radio"><legend class="jf-lb">' . $label . $mark . '</legend><div class="jf-rad">';
			foreach ( $field['options'] as $n => $opt ) {
				echo '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $opt ) . '"' . checked( $value, $opt, false ) . ( 0 === $n ? $must : '' ) . '> ' . esc_html( $opt ) . '</label>';
			}
			echo '</div></fieldset>';
			break;
		case 'checkbox':
			echo '<div class="' . $class . '"><label class="jf-ck" for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $value, '1', false ) . $must . '> <span>' . $label . $mark . '</span></label></div>';
			break;
		case 'file':
			echo '<div class="' . $class . '"><label class="jf-lb" for="' . esc_attr( $id ) . '">' . $label . $mark . '</label>'
				. '<label class="jf-drop" for="' . esc_attr( $id ) . '"><input class="jf-file" type="file" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"' . $must . '>'
				. '<span class="jf-drop__ic" aria-hidden="true">⇪</span><b>' . esc_html__( 'Choose file', 'eob' ) . '</b><span class="jf-drop__name" aria-live="polite"></span><small>' . esc_html__( 'PDF, DOC or image', 'eob' ) . '</small></label></div>';
			break;
		default:
			$types = array(
				'email' => 'email',
				'tel'   => 'tel',
				'date'  => 'date',
				'url'   => 'url',
			);
			$auto  = array(
				'name'  => 'name',
				'email' => 'email',
				'phone' => 'tel',
			);
			echo '<div class="' . $class . '"><label for="' . esc_attr( $id ) . '">' . $label . $mark . '</label><input type="' . esc_attr( $types[ $field['type'] ] ?? 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"'
				. ( '' !== $field['placeholder'] ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '' )
				. ( isset( $auto[ $field['key'] ] ) ? ' autocomplete="' . esc_attr( $auto[ $field['key'] ] ) . '"' : '' )
				. ' maxlength="300"' . $must . '></div>';
	}
	// phpcs:enable
}

add_action( 'admin_post_nopriv_eob_job', 'eob_handle_job' );
add_action( 'admin_post_eob_job', 'eob_handle_job' );
/**
 * Checks and sends an application, then goes back to the page.
 */
function eob_handle_job() {
	// phpcs:disable WordPress.Security.NonceVerification -- the nonce is checked below, before anything is used.
	$back  = isset( $_POST['eob_back'] ) ? esc_url_raw( wp_unslash( $_POST['eob_back'] ) ) : home_url( '/' );
	$back  = wp_validate_redirect( $back, home_url( '/' ) );
	$forms = eob_job_forms();
	$slug  = isset( $_POST['eob_form'] ) ? sanitize_key( wp_unslash( $_POST['eob_form'] ) ) : '';
	$form  = $forms[ $slug ] ?? null;
	$base  = remove_query_arg( array( 'eob_job', 'eob_jk' ), $back );
	$values = array();

	$redirect = static function ( $status, $token = '' ) use ( $base ) {
		$args = array( 'eob_job' => $status );
		if ( '' !== $token ) {
			$args['eob_jk'] = $token;
		}
		wp_safe_redirect( add_query_arg( $args, $base ) . '#apply' );
		exit;
	};
	// An error: the typed answers and the problems are kept 15 minutes for the form.
	$fail = static function ( $why, $bad = array(), $admin = '' ) use ( $redirect, &$values ) {
		$token = strtolower( wp_generate_password( 20, false ) );
		set_transient(
			'eob_job_' . $token,
			array(
				'values' => $values,
				'bad'    => $bad,
				'why'    => $why,
			),
			15 * MINUTE_IN_SECONDS
		);
		if ( '' !== $admin && current_user_can( 'manage_options' ) ) {
			set_transient( 'eob_qf_reason_' . get_current_user_id(), $admin, 10 * MINUTE_IN_SECONDS );
		}
		$redirect( 'error', $token );
	};

	// Bots: honeypot filled or sent in under 3 seconds → pretend it worked.
	$ts = isset( $_POST['eob_ts'] ) ? (int) $_POST['eob_ts'] : 0;
	if ( ! empty( $_POST['eob_website'] ) || ( time() - $ts ) < 3 || ! $form ) {
		$redirect( 'sent' );
	}
	// The typed answers (texts only).
	foreach ( $form['fields'] as $field ) {
		if ( 'file' === $field['type'] ) {
			continue;
		}
		$raw = wp_unslash( $_POST[ 'jf_' . $field['key'] ] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized here.
		$values[ $field['key'] ] = 'textarea' === $field['type'] ? trim( sanitize_textarea_field( (string) $raw ) ) : eob_quote_plain( sanitize_text_field( (string) $raw ) );
	}
	if ( ! isset( $_POST['eob_job_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['eob_job_nonce'] ) ), 'eob_job' ) ) {
		$fail( __( 'The page was open too long. Please send again.', 'eob' ), array(), __( 'The form’s security token (nonce) has expired or is missing; if it keeps happening, the page is cached (Breeze / Varnish).', 'eob' ) );
	}
	// phpcs:enable

	// Required, formats, choices.
	$bad = array();
	foreach ( $form['fields'] as $field ) {
		if ( 'file' === $field['type'] ) {
			continue;
		}
		$v = $values[ $field['key'] ];
		if ( $field['required'] && '' === $v ) {
			/* translators: %s: question. */
			$bad[] = sprintf( __( '%s: please answer.', 'eob' ), $field['label'] );
			continue;
		}
		if ( '' === $v ) {
			continue;
		}
		$ok = true;
		switch ( $field['type'] ) {
			case 'email':
				$ok = (bool) is_email( $v );
				break;
			case 'url':
				$ok = (bool) wp_http_validate_url( preg_match( '#^https?://#i', $v ) ? $v : 'https://' . $v );
				break;
			case 'date':
				$ok = (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v );
				break;
			case 'select':
			case 'radio':
				$ok = in_array( $v, $field['options'], true );
				break;
			case 'checkbox':
				$ok = '1' === $v;
				break;
		}
		if ( ! $ok ) {
			/* translators: %s: question. */
			$bad[] = sprintf( __( '%s: please check this answer.', 'eob' ), $field['label'] );
		}
	}
	// Uploads.
	$files = array();
	foreach ( $form['fields'] as $field ) {
		if ( 'file' !== $field['type'] ) {
			continue;
		}
		$check = eob_job_check_file( $_FILES[ 'jf_' . $field['key'] ] ?? array() ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the file is checked in eob_job_check_file().
		if ( is_wp_error( $check ) ) {
			/* translators: 1: question, 2: problem. */
			$bad[] = sprintf( __( '%1$s: the file %2$s.', 'eob' ), $field['label'], $check->get_error_message() );
		} elseif ( '' === $check && $field['required'] ) {
			/* translators: %s: question. */
			$bad[] = sprintf( __( '%s: please choose a file.', 'eob' ), $field['label'] );
		} elseif ( is_array( $check ) ) {
			$files[ $field['key'] ] = $check;
		}
	}
	if ( $bad ) {
		$fail( __( 'Please check these answers (files must be chosen again):', 'eob' ), $bad );
	}
	$to = eob_job_recipients( $form ); // One email, To: every valid address of this form's setting.
	if ( ! $to ) {
		$fail( __( 'Applications cannot be received right now. Please try again later, or contact us on WhatsApp.', 'eob' ), array(), sprintf( /* translators: %s: setting name. */ __( 'No recipient: set Customize → EOB contact → %s.', 'eob' ), 'eob_hiring_email_performers' === ( $form['mail'] ?? '' ) ? 'Hiring email – Performers' : 'Hiring email – Managers' ) );
	}
	// One application per 30 s per visitor (IP hashed, never stored as-is).
	$key = 'eob_jf_' . md5( eob_visitor_ip() . wp_salt() );
	if ( get_transient( $key ) ) {
		$fail( __( 'Please wait 30 seconds and send again.', 'eob' ) );
	}
	set_transient( $key, 1, 30 );

	// The files: copied to a private temp folder (not the public uploads), attached, then deleted.
	$dir   = trailingslashit( get_temp_dir() ) . 'eob-job-' . strtolower( wp_generate_password( 16, false ) );
	$attach = array();
	if ( $files && wp_mkdir_p( $dir ) ) {
		foreach ( $files as $k => $file ) {
			$dest = $dir . '/' . $k . '-' . $file['name'];
			if ( copy( $file['tmp'], $dest ) ) {
				$attach[] = $dest;
			}
		}
	}
	// The email: every question and answer, word for word.
	$lines = array();
	foreach ( $form['fields'] as $field ) {
		if ( 'file' === $field['type'] ) {
			$v = isset( $files[ $field['key'] ] ) ? $files[ $field['key'] ]['name'] . ' ' . __( '(attached)', 'eob' ) : '-';
		} elseif ( 'checkbox' === $field['type'] ) {
			$v = '1' === $values[ $field['key'] ] ? __( 'Yes', 'eob' ) : __( 'No', 'eob' );
		} else {
			$v = '' !== $values[ $field['key'] ] ? $values[ $field['key'] ] : '-';
		}
		$lines[] = $field['label'] . "\n" . $v . "\n";
	}
	$lines[] = __( 'Page:', 'eob' ) . ' ' . $back;
	$name    = $values['name'];
	$email   = sanitize_email( $values['email'] );
	$subject = '[EOB] Job application – ' . $form['label'] . ' – ' . $name;
	$subject = mb_strlen( $subject ) > 150 ? rtrim( mb_substr( $subject, 0, 149 ) ) . '…' : $subject;
	$headers = array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', ',' ), '', $name ) . ' <' . $email . '>' );

	$from_name  = static function () {
		return 'Event Organizers Bangkok';
	};
	$mail_error = '';
	$on_error   = static function ( $error ) use ( &$mail_error ) {
		$mail_error = is_wp_error( $error ) ? $error->get_error_message() : '';
	};
	add_filter( 'wp_mail_from_name', $from_name, 99 );
	add_action( 'wp_mail_failed', $on_error );
	$sent = wp_mail( $to, $subject, implode( "\n", $lines ), $headers, $attach );
	remove_filter( 'wp_mail_from_name', $from_name, 99 );
	remove_action( 'wp_mail_failed', $on_error );
	foreach ( $attach as $path ) {
		wp_delete_file( $path );
	}
	if ( is_dir( $dir ) ) {
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- our own empty temp folder.
	}
	if ( $sent ) {
		$redirect( 'sent' );
	}
	delete_transient( $key ); // Not sent: the visitor may try again at once.
	/* translators: %s: the mailer's error. */
	$fail( __( 'Please try again in a moment, or contact us on WhatsApp.', 'eob' ), array(), sprintf( __( 'wp_mail() failed: %s', 'eob' ), '' !== $mail_error ? $mail_error : __( 'no error message (check WP Mail SMTP → Email Log).', 'eob' ) ) );
}
