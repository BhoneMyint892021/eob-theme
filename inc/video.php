<?php
/**
 * [eob_video id="YouTubeID" title="…"]: a click-to-play YouTube box (from
 * BTH). The converter writes it for each Elementor video. The page shows
 * the video's poster and a play button; the youtube-nocookie.com player
 * loads only after the click (assets/js/main.js, which also sends the
 * "video_play" event to GTM). Without JavaScript the box is a link to the
 * video on YouTube.
 *
 * The poster is YouTube's own thumbnail of the video (i.ytimg.com): hq,
 * and the sharper maxres one in srcset (eob_yt_img(), v0.19.5).
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'eob_video', 'eob_video_shortcode' );
/**
 * The [eob_video] shortcode.
 *
 * @param array $atts id, title.
 * @return string
 */
function eob_video_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'    => '',
			'title' => '',
		),
		$atts,
		'eob_video'
	);
	$id   = preg_match( '/^[A-Za-z0-9_-]{11}$/', (string) $atts['id'] ) ? $atts['id'] : '';
	if ( '' === $id ) {
		return '';
	}
	$title = '' !== trim( (string) $atts['title'] ) ? trim( (string) $atts['title'] ) : __( 'Watch the video', 'eob' );
	return sprintf(
		'<div class="video" data-video="%1$s" data-video-title="%2$s"><a class="video__play" href="%3$s" target="_blank" rel="noopener">%4$s<span class="video__btn" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" focusable="false"><path fill="currentColor" d="M8 5.5v13l11-6.5z"/></svg></span><span class="screen-reader-text">%2$s</span></a></div>',
		esc_attr( $id ),
		esc_attr( $title ),
		esc_url( 'https://www.youtube.com/watch?v=' . $id ),
		eob_yt_img( $id, '(max-width: 860px) 92vw, 820px', array( 'class' => 'video__poster' ) ) // Sharp on retina (maxres via srcset).
	);
}
