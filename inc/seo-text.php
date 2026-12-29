<?php
/**
 * Tools → EOB tools → 10. SEO text changes (v0.20.0): Preview → Apply → Undo.
 *
 * Writes the Rank Math SEO titles and meta descriptions client approved
 * (design-reference/seo/eob-seo-text-changes-approved.csv, 33 rows, copied
 * below because design-reference is not on the server), plus the 4 titles
 * that still start with a small letter (first letter as a capital only).
 * Only 2 fields change: rank_math_title and rank_math_description. Page
 * titles, slugs, URLs, H1s and page texts are never touched.
 *
 * - Preview: each row with what the site shows NOW (the page's own Rank
 *   Math field, or Rank Math's default when the field is empty), the new
 *   text and its length. A row whose current text is not the approved "old"
 *   text is flagged and never applied (someone changed it since).
 * - Apply: for each ready row, saves the current field (exact value, and
 *   whether it existed) in the run (option eob_seo_text_runs) and once in
 *   the page (_eob_seo_backup_title / _eob_seo_backup_description, with the
 *   date: the value before the first Apply), then writes the new text.
 * - Undo: puts back exactly what was there before the last Apply (a field
 *   changed again since that Apply is left alone and listed).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/** Option: the Apply runs (the last one is undone first). */
define( 'EOB_SEO_TEXT_RUNS', 'eob_seo_text_runs' );

/**
 * the client's approved changes: [sheet row, URL path, page, field, old text now
 * on the site, new text]. Word for word from the CSV of 18 Nov 2026.
 *
 * @return array[]
 */
function eob_seo_text_rows() {
		return array(
			array( 3, '/boat-party/', 'Boat party', 'description',
				'Organize your boat party in Thailand with the #1 boat party planner. more than 90 event boats, at ANY location, for ANY kid of event! ask your free quote now!',
				'Organize your boat party in Thailand with the #1 boat party planner. More than 90 event boats, at ANY location, for ANY kind of event! Ask your free quote now!' ),
			array( 4, '/birthday-party-planner/', 'Birthday party planner', 'description',
				'need help with the planning of your birthday party? Hire the #1 birthday party planner in Bangkok to bring your birthday party to the next level!',
				'Need help with the planning of your birthday party? Hire the #1 birthday party planner in Bangkok to bring your birthday party to the next level!' ),
			array( 6, '/event-stages-and-backdrops/', 'Event stages and backdrops', 'title',
				'event stages and backdrops',
				'Event stages and backdrops' ),
			array( 7, '/event-mc-and-speaker/', 'Event MC and speaker', 'title',
				'event MC and speaker',
				'Event MC and speaker' ),
			array( 8, '/bangkok-event-organizer/', 'Bangkok Event Organizer', 'title',
				'7 Powerful Reasons to Hire the Best Bangkok Event Organizer for Your Next Unforgettable Event',
				'Bangkok Event Organizer: 7 Reasons to Hire the Best' ),
			array( 9, '/uncategorized/event-concierge-thailand/', 'Event Concierge Thailand (post)', 'title',
				'Event Concierge Thailand: Unleash Extraordinary Experiences for Your Event',
				'Event Concierge Thailand: Extraordinary Event Experiences' ),
			array( 10, '/uncategorized/event-planner-in-thailand/', 'Event Planner Thailand (post)', 'title',
				'Best Event Planner in Thailand | Weddings and Corporate Events',
				'Best Event Planner in Thailand | Weddings & Corporate Events' ),
			array( 11, '/blog/', 'Blog', 'description',
				'Latest News Home - Blog',
				'Latest news from Bangkok Event Organizers: event planning tips, venues, team building, parties and private events in Bangkok and Thailand.' ),
			array( 12, '/uncategorized/best-bangkok-event-organizer/', 'Best Bangkok event organizer (post)', 'description',
				'best Bangkok event organizer',
				'Looking for the best Bangkok event organizer? Learn how to choose the right partner for corporate events, parties and private events in Thailand.' ),
			array( 13, '/amazing-race-bangkok/', 'Amazing race Bangkok', 'description',
				'Check the videos of our Amazing race Bangkok last jobs to grab the atmosphere of our events. Contact us know to learn more about our unique treasure hunts in Bangkok!',
				'Check the videos of our Amazing race Bangkok events and feel the atmosphere. Contact us now to learn more about our unique treasure hunts in Bangkok!' ),
			array( 14, '/bachelorette-party-bangkok/', 'Bachelorette party Bangkok (videos)', 'description',
				'Check the videos of our bachelorette party Bangkok to grab the atmosphere of our events. Sexy male strippers, Stretch limousine, VIP pampering session and much more!',
				'Check the videos of our bachelorette party Bangkok events: sexy male strippers, stretch limousine, VIP pampering session and much more!' ),
			array( 15, '/birthday-party/', 'Birthday party', 'description',
				'Organize your birthday party in Thailand with the #1 birthday party planner. Unique birthday venues, birthday shows, birthday decorations, get your free quote now!',
				'Organize your birthday party in Thailand with the #1 birthday party planner. Unique venues, shows and decorations. Get your free quote now!' ),
			array( 16, '/boat-party-thailand/', 'Boat party Thailand (videos)', 'description',
				'Check the videos of our boat party Thailand to grab the atmosphere of our events. Yachts, party boats, barges, catamaran, sailing boats, pirate ships in Thailand for your private event!',
				'Check the videos of our boat party Thailand events: yachts, party boats, barges, catamarans, sailing boats and pirate ships for your private event!' ),
			array( 17, '/event-organizer-contact/', 'Contact Us', 'description',
				'Take your event to the next level with the best event organizer in Bangkok. Bangkok event organizer brings your event ideas to life. Contact us for a free quote!',
				'Take your event to the next level with the best event organizer in Bangkok. We bring your event ideas to life. Contact us for a free quote!' ),
			array( 18, '/corporate-event/', 'Corporate event', 'description',
				'Organize your corporate event in Thailand with the #1 corporate event planner. Company gala dinners, team building activities, corporate conferences, seminars and much more!',
				'Organize your corporate event in Thailand with the #1 corporate event planner: gala dinners, team building, conferences, seminars and more!' ),
			array( 19, '/event-accommodation/', 'Event accommodation', 'description',
				'Finding an event accommodation or a party friendly accommodation in Bangkok and in Thailand is not an easy task. That is why we selected for you the only party friendly and event accommodation for you!',
				'Find a party friendly event accommodation in Bangkok and Thailand. We selected the best party-friendly accommodation for your event. Get your free quote now!' ),
			array( 20, '/event-animations/', 'Event animations', 'description',
				'Most unique and exclusive event animations for your celebration in Bangkok! Corporate event shows, gala dinner shows, fire shows, cultural shows, kid birthday shows and much more!',
				'Unique event animations for your celebration in Bangkok: corporate shows, gala dinner shows, fire shows, cultural shows, kids birthday shows and more!' ),
			array( 21, '/event-performers/', 'Event performers', 'description',
				'Most unique and exclusive event performers for your celebrations in Bangkok! Corporate event shows, gala dinner shows, fire shows, cultural shows, kid birthday shows and much more!',
				'Unique event performers for your celebrations in Bangkok: corporate shows, gala dinner shows, fire shows, cultural shows, kids birthday shows and more!' ),
			array( 22, '/bangkok-event-planner/', 'Events', 'description',
				'Find the best Bangkok event planner from 1 click with Event organizers Bangkok! Corporate events, wedding planner, birthday party planner, bachelor parties and much more!',
				'Find the best Bangkok event planner in 1 click: corporate events, wedding planner, birthday party planner, bachelor parties and much more!' ),
			array( 23, '/', 'Home', 'description',
				'Select the best event organizers in Bangkok with unique venues, friendly animation team, event transportations, amazing performers, original shows, VIP event accommodations, event equipment rentals and much more!',
				'Select the best event organizers in Bangkok: unique venues, animation team, transportation, performers, shows, VIP accommodation and equipment rentals.' ),
			array( 24, '/lighting-system-rental/', 'Lighting system rental', 'description',
				'Opt for the lighting sound system rental services in Bangkok and in Thailand with Bangkok event Organizers. Let us take care of your lighting system rental, delivery, assembly, setup so you can focus on your event.',
				'Lighting system rental in Bangkok and Thailand with Bangkok Event Organizers. We deliver, assemble and set up, so you can focus on your event.' ),
			array( 25, '/party-bus/', 'Party bus', 'description',
				'Board into our unique and only party bus in Thailand with Event Organizers Bangkok. Ideal for birthday party, wedding party, bachelor party, corporate event, company party and much more, contact us now for a free quote!',
				'Board the one and only party bus in Thailand! Ideal for birthdays, weddings, bachelor parties and corporate events. Contact us now for a free quote!' ),
			array( 26, '/party-transportation/', 'Party transportation', 'description',
				'Most VIP and exclusive party transportations in Bangkok, We own the Party bus, Stretch Limousines, etc so you won\'t find cheaper anywhere else. Don\'t use an agent, get our vehicles at the source!',
				'VIP party transportation in Bangkok: we own the party bus and stretch limousines, so you get the best price at the source. No agent needed!' ),
			array( 27, '/party-transportations/', 'Party transportations (videos)', 'description',
				'Check the videos of our party transportations to grab the atmosphere of our events. Party bus, stretch limousine, party minivan, disco tuktuk, luxury sport car and much more!',
				'Check the videos of our party transportations: party bus, stretch limousine, party minivan, disco tuktuk, luxury sports car and much more!' ),
			array( 28, '/party-vehicles/', 'Party vehicles', 'description',
				'Board into our party vehicles in Thailand with Event Organizers Bangkok. Ideal for birthday party, wedding party, bachelor party, corporate event, company party and much more, contact us now for a free quote!',
				'Board our party vehicles in Thailand! Ideal for birthdays, weddings, bachelor parties and corporate events. Contact us now for a free quote!' ),
			array( 29, '/event-services/', 'Services', 'description',
				'Best event services in Bangkok with unique venues, friendly animation team, event transportations, amazing performers, original shows, VIP event accommodations, event equipment rentals and much more!',
				'Best event services in Bangkok: unique venues, animation team, transportation, performers, shows, VIP accommodation and event equipment rentals.' ),
			array( 30, '/shows-for-your-event/', 'Shows for your event', 'description',
				'Most unique and exclusive shows for your event in Bangkok! Corporate event shows, gala dinner shows, fire shows, cultural shows, kid birthday shows and much more!',
				'Unique shows for your event in Bangkok: corporate event shows, gala dinner shows, fire shows, cultural shows, kids birthday shows and more!' ),
			array( 31, '/sound-system-rental/', 'Sound system rental', 'description',
				'Opt for the best sound system rental services in Bangkok and in Thailand with Bangkok event Organizers. Let us take care of your sound system rental, delivery, assembly, setup so you can focus on your event.',
				'Sound system rental in Bangkok and Thailand with Bangkok Event Organizers. We deliver, assemble and set up, so you can focus on your event.' ),
			array( 32, '/team-building-event/', 'Team building event', 'description',
				'Organize your team building event in Thailand with the #1 team building event planner. Company gala dinners, team building activities, team cohesion, ice breaking, company outing and much more!',
				'Organize your team building event in Thailand with the #1 team building planner: gala dinners, activities, ice breaking, company outings and more!' ),
			array( 33, '/team-building-thailand/', 'Team Building videos', 'description',
				'Check the videos of our team building Thailand last jobs to grab the atmosphere of our events. Corporates events, team building activities, treasure hunts, boat parties, CSR events, and much more!',
				'Check the videos of our team building Thailand events: corporate events, team building activities, treasure hunts, boat parties, CSR events and more!' ),
			array( 34, '/event-planner-bangkok/', 'Video gallery', 'description',
				'Check the videos of our event planner Bangkok last jobs to grab the atmosphere of our events. Corporates events, team building activities, treasure hunts, bachelor parties, boat parties, CSR events, promotional events, birthday parties and much more!',
				'Check the videos of our event planner Bangkok jobs: corporate events, team building, treasure hunts, bachelor and boat parties, birthdays and more!' ),
			array( 35, '/virtual-reality-event/', 'Virtual reality event', 'description',
				'Get the best and most convenient VR equipment for your virtual reality event in Bangkok! Highest resolution on the market, without any bulky computer or cables required!',
				'Get the best VR equipment for your virtual reality event in Bangkok! Highest resolution on the market, with no bulky computer or cables needed!' ),
			array( 36, '/wedding-planner-2/', 'Wedding Planner in Bangkok', 'description',
				'Plan your dream wedding with our wedding planner in Bangkok. From venue selection to vendor management, we tailor every detail to your vision for a perfect celebration.',
				'Plan your dream wedding with our wedding planner in Bangkok. From venue to vendors, we tailor every detail to your vision for a perfect celebration.' ),
		);
}

/**
 * The 4 titles client approved earlier (17 Nov): first letter as a capital,
 * only while they still start with a small letter.
 *
 * @return array<string,string> URL path => page.
 */
function eob_seo_capital_pages() {
	return array(
		'/why-we-stand-out/'           => 'Why we stand out',
		'/hiring-event-staff-bangkok/' => 'Hiring (For Managers)',
		'/lighting-system-rental/'     => 'Lighting system rental',
		'/sound-system-rental/'        => 'Sound system rental',
	);
}

/**
 * Page or post ID of a URL path ('/' = the front page).
 *
 * @param string $path URL path.
 * @return int
 */
function eob_seo_post_id( $path ) {
	if ( '/' === $path ) {
		return (int) get_option( 'page_on_front' );
	}
	$id = (int) url_to_postid( home_url( $path ) );
	if ( ! $id ) {
		$p  = get_page_by_path( trim( $path, '/' ), OBJECT, array( 'page', 'post' ) );
		$id = $p ? (int) $p->ID : 0;
	}
	return $id;
}

/**
 * The Rank Math meta key of a field.
 *
 * @param string $field title|description.
 * @return string
 */
function eob_seo_meta_key( $field ) {
	return 'title' === $field ? 'rank_math_title' : 'rank_math_description';
}

/**
 * Text compared as shown: tags out, entities decoded, spaces joined.
 *
 * @param string $s Text.
 * @return string
 */
function eob_seo_norm( $s ) {
	$s = html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' );
	return trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $s ) );
}

/**
 * What the site shows now for a field: the page's own Rank Math field
 * (its variables filled in), else Rank Math's default for that post type.
 *
 * @param int    $id    Post ID.
 * @param string $field title|description.
 * @return array{raw:string,existed:bool,shown:string,from:string}
 */
function eob_seo_current( $id, $field ) {
	$key     = eob_seo_meta_key( $field );
	$existed = metadata_exists( 'post', $id, $key );
	$raw     = (string) get_post_meta( $id, $key, true );
	$from    = __( 'page setting', 'eob' );
	$tpl     = $raw;
	if ( '' === trim( $raw ) ) {
		$opts = get_option( 'rank-math-options-titles', array() );
		$type = (string) get_post_type( $id );
		$tpl  = (string) ( $opts[ 'pt_' . $type . '_' . $field ] ?? ( 'title' === $field ? '%title% %sep% %sitename%' : '%excerpt%' ) );
		$from = __( 'Rank Math default (field empty)', 'eob' );
	}
	$shown = $tpl;
	if ( false !== strpos( $tpl, '%' ) && class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'replace_vars' ) ) {
		$shown = \RankMath\Helper::replace_vars( $tpl, get_post( $id ) );
	}
	return array(
		'raw'     => $raw,
		'existed' => $existed,
		'shown'   => eob_seo_norm( $shown ),
		'from'    => $from,
	);
}

/**
 * The plan: every row with its page, what it shows now and its state
 * (ready, changed since, already done, not found).
 *
 * @return array[]
 */
function eob_seo_text_plan() {
	$plan = array();
	foreach ( eob_seo_text_rows() as $r ) {
		list( $row, $path, $page, $field, $old, $new ) = $r;
		$plan[] = array(
			'key'   => 'r' . $row,
			'row'   => $row,
			'path'  => $path,
			'page'  => $page,
			'field' => $field,
			'old'   => $old,
			'new'   => $new,
		);
	}
	foreach ( eob_seo_capital_pages() as $path => $page ) {
		$plan[] = array(
			'key'     => 'c' . md5( $path ),
			'row'     => 'client 17 Nov',
			'path'    => $path,
			'page'    => $page,
			'field'   => 'title',
			'old'     => null, // Whatever it shows now, if it starts with a small letter.
			'new'     => null,
			'capital' => true,
		);
	}
	foreach ( $plan as &$p ) {
		$p['id'] = eob_seo_post_id( $p['path'] );
		if ( ! $p['id'] ) {
			$p['state'] = 'not found';
			$p['now']   = '';
			continue;
		}
		$cur      = eob_seo_current( $p['id'], $p['field'] );
		$p['now'] = $cur['shown'];
		$p['from'] = $cur['from'];
		if ( ! empty( $p['capital'] ) ) {
			$p['old'] = $cur['shown'];
			$p['new'] = function_exists( 'eob_ucfirst' ) ? eob_ucfirst( $cur['shown'] ) : $cur['shown'];
			$p['state'] = $p['new'] === $cur['shown'] ? 'done' : 'ready';
			continue;
		}
		if ( eob_seo_norm( $p['new'] ) === $cur['shown'] ) {
			$p['state'] = 'done';
		} elseif ( eob_seo_norm( $p['old'] ) === $cur['shown'] ) {
			$p['state'] = 'ready';
		} elseif ( '' === trim( $cur['raw'] ) ) {
			// The page's field is still empty: nobody changed it since the approval
			// (Rank Math shows its automatic text, which may differ slightly here).
			$p['state'] = 'ready';
			$p['from'] .= ' ' . __( '(field empty: nobody changed it)', 'eob' );
		} else {
			$p['state'] = 'changed';
		}
	}
	unset( $p );
	return $plan;
}

/**
 * Apply: writes every ready row (backup first).
 *
 * @return string[] Result lines.
 */
function eob_seo_text_apply() {
	$run   = array(
		'date'  => current_time( 'mysql' ),
		'items' => array(),
	);
	$lines = array();
	foreach ( eob_seo_text_plan() as $p ) {
		if ( 'ready' !== $p['state'] ) {
			continue;
		}
		$key = eob_seo_meta_key( $p['field'] );
		$cur = eob_seo_current( $p['id'], $p['field'] );
		$bk  = '_eob_seo_backup_' . $p['field'];
		if ( ! metadata_exists( 'post', $p['id'], $bk ) ) {
			// The value before the FIRST Apply, kept for good (the run below holds each Apply's own).
			add_post_meta(
				$p['id'],
				$bk,
				wp_slash(
					array(
						'value'   => $cur['raw'],
						'existed' => $cur['existed'],
						'date'    => current_time( 'mysql' ),
					)
				),
				true
			);
		}
		update_post_meta( $p['id'], $key, wp_slash( $p['new'] ) );
		$run['items'][] = array(
			'id'      => (int) $p['id'],
			'field'   => $p['field'],
			'before'  => $cur['raw'],
			'existed' => $cur['existed'],
			'written' => $p['new'],
		);
		/* translators: 1: page, 2: field, 3: new text. */
		$lines[] = sprintf( __( '%1$s (%2$s): "%3$s"', 'eob' ), $p['page'], $p['field'], $p['new'] );
	}
	if ( $run['items'] ) {
		$runs   = get_option( EOB_SEO_TEXT_RUNS, array() );
		$runs   = is_array( $runs ) ? $runs : array();
		$runs[] = $run;
		update_option( EOB_SEO_TEXT_RUNS, $runs, false );
		if ( function_exists( 'eob_convert_purge' ) ) {
			$lines[] = eob_convert_purge();
		}
	}
	/* translators: %d: rows. */
	array_unshift( $lines, sprintf( _n( '%d SEO text written (backup saved first).', '%d SEO texts written (backup saved first).', count( $run['items'] ), 'eob' ), count( $run['items'] ) ) );
	return $lines;
}

/**
 * Undo: puts back exactly what was there before the last Apply.
 *
 * @return string[] Result lines.
 */
function eob_seo_text_undo() {
	$runs = get_option( EOB_SEO_TEXT_RUNS, array() );
	if ( ! is_array( $runs ) || ! $runs ) {
		return array( __( 'Nothing to undo.', 'eob' ) );
	}
	$run   = array_pop( $runs );
	$lines = array();
	$n     = 0;
	foreach ( (array) $run['items'] as $it ) {
		$key   = eob_seo_meta_key( $it['field'] );
		$title = get_the_title( (int) $it['id'] );
		if ( (string) get_post_meta( (int) $it['id'], $key, true ) !== (string) $it['written'] ) {
			/* translators: 1: page, 2: field. */
			$lines[] = sprintf( __( '%1$s (%2$s): changed again since that Apply, left as it is.', 'eob' ), $title, $it['field'] );
			continue;
		}
		if ( $it['existed'] ) {
			update_post_meta( (int) $it['id'], $key, wp_slash( (string) $it['before'] ) );
		} else {
			delete_post_meta( (int) $it['id'], $key );
		}
		$n++;
	}
	if ( $runs ) {
		update_option( EOB_SEO_TEXT_RUNS, $runs, false );
	} else {
		delete_option( EOB_SEO_TEXT_RUNS );
	}
	if ( function_exists( 'eob_convert_purge' ) ) {
		$lines[] = eob_convert_purge();
	}
	/* translators: 1: count, 2: date. */
	array_unshift( $lines, sprintf( __( '%1$d SEO texts put back as they were before the Apply of %2$s.', 'eob' ), $n, $run['date'] ) );
	return $lines;
}

/**
 * The section in Tools → EOB tools.
 */
function eob_seo_text_section() {
	$lines = array();
	$show  = false;
	if ( isset( $_POST['eob_seot_preview'] ) ) {
		check_admin_referer( 'eob_seo_text', 'eob_seot_nonce' );
		$show = true;
	} elseif ( isset( $_POST['eob_seot_apply'] ) ) {
		check_admin_referer( 'eob_seo_text', 'eob_seot_nonce' );
		$lines = eob_seo_text_apply();
		$show  = true;
	} elseif ( isset( $_POST['eob_seot_undo'] ) ) {
		check_admin_referer( 'eob_seo_text', 'eob_seot_nonce' );
		$lines = eob_seo_text_undo();
		$show  = true;
	}
	$runs  = get_option( EOB_SEO_TEXT_RUNS, array() );
	$rm    = class_exists( '\RankMath\Helper' );
	$names = array(
		'ready'     => __( 'ready', 'eob' ),
		'done'      => __( 'already done', 'eob' ),
		'changed'   => __( 'CHANGED since: not applied', 'eob' ),
		'not found' => __( 'PAGE NOT FOUND', 'eob' ),
	);
	?>
	<h2 id="eob-seotext"><?php esc_html_e( '10. SEO text changes (Rank Math titles and descriptions)', 'eob' ); ?></h2>
	<p><?php esc_html_e( 'The 33 SEO titles / meta descriptions client approved (18 Nov 2026) and the 4 titles that must start with a capital. Only the Rank Math SEO title and meta description change: page titles, slugs, URLs, H1s and page texts are never touched. Preview shows what each page has now and the new text. A row whose current text is not the approved "old" text is flagged and never applied. Apply saves the current value first; Undo puts back exactly what was there before the last Apply.', 'eob' ); ?></p>
	<?php if ( ! $rm ) : ?>
		<p><strong><?php esc_html_e( 'Rank Math is not active: "now" shows the raw field only.', 'eob' ); ?></strong></p>
	<?php endif; ?>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $line ) : ?><p><?php echo esc_html( $line ); ?></p><?php endforeach; ?></div>
	<?php endif; ?>
	<form method="post" action="#eob-seotext">
		<?php wp_nonce_field( 'eob_seo_text', 'eob_seot_nonce' ); ?>
		<p>
			<?php submit_button( __( 'Preview', 'eob' ), 'secondary', 'eob_seot_preview', false ); ?>
			<?php if ( $runs ) : ?>
				<?php
				$last = end( $runs );
				/* translators: %s: date of the last Apply. */
				submit_button( sprintf( __( 'Undo last SEO Apply (%s)', 'eob' ), $last['date'] ), 'secondary', 'eob_seot_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put back the SEO titles / descriptions as they were before the last Apply?', 'eob' ) ) . "');" ) );
				?>
			<?php endif; ?>
		</p>
		<?php if ( $show ) : ?>
			<?php
			$plan  = eob_seo_text_plan();
			$count = array_count_values( wp_list_pluck( $plan, 'state' ) );
			?>
			<p><strong><?php echo esc_html( implode( ' · ', array_map( static function ( $k, $v ) use ( $names ) { return ( $names[ $k ] ?? $k ) . ': ' . $v; }, array_keys( $count ), $count ) ) ); ?></strong></p>
			<table class="widefat striped" style="font-size:12px">
				<thead><tr>
					<th><?php esc_html_e( 'Row', 'eob' ); ?></th>
					<th><?php esc_html_e( 'Page', 'eob' ); ?></th>
					<th><?php esc_html_e( 'Field', 'eob' ); ?></th>
					<th><?php esc_html_e( 'Now on the site', 'eob' ); ?></th>
					<th><?php esc_html_e( 'New text (length)', 'eob' ); ?></th>
					<th><?php esc_html_e( 'State', 'eob' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $plan as $p ) : ?>
					<tr>
						<td><?php echo esc_html( (string) $p['row'] ); ?></td>
						<td><?php if ( $p['id'] ) : ?><a href="<?php echo esc_url( get_permalink( $p['id'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $p['page'] ); ?></a><?php else : ?><?php echo esc_html( $p['page'] ); ?><?php endif; ?><br><small><?php echo esc_html( $p['path'] ); ?></small></td>
						<td><?php echo esc_html( 'title' === $p['field'] ? __( 'SEO title', 'eob' ) : __( 'Meta description', 'eob' ) ); ?></td>
						<td><?php echo esc_html( $p['now'] ); ?><?php if ( ! empty( $p['from'] ) ) : ?><br><small><?php echo esc_html( $p['from'] ); ?></small><?php endif; ?>
							<?php if ( 'changed' === $p['state'] ) : ?><br><small style="color:#b91c1c"><?php echo esc_html( __( 'Approved old text:', 'eob' ) . ' ' . $p['old'] ); ?></small><?php endif; ?></td>
						<td><?php echo esc_html( (string) $p['new'] ); ?> <small>(<?php echo (int) mb_strlen( (string) $p['new'] ); ?>)</small></td>
						<td style="font-weight:700;color:<?php echo esc_attr( 'ready' === $p['state'] ? '#1a7f37' : ( 'done' === $p['state'] ? '#555' : '#b91c1c' ) ); ?>"><?php echo esc_html( $names[ $p['state'] ] ?? $p['state'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( ! empty( $count['ready'] ) ) : ?>
				<p>
					<?php
					/* translators: %d: rows. */
					submit_button( sprintf( _n( 'Apply: write %d SEO text', 'Apply: write %d SEO texts', (int) $count['ready'], 'eob' ), (int) $count['ready'] ), 'primary', 'eob_seot_apply', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Write the ready SEO texts now? The current values are saved first (Undo puts them back).', 'eob' ) ) . "');" ) );
					?>
				</p>
			<?php endif; ?>
		<?php endif; ?>
	</form>
	<?php
}
