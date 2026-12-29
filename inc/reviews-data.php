<?php
/**
 * Reviews of the Home "moving review ribbon" (design-reference/reviews/EOB-reviews-option7-ribbon.html).
 *
 * Copied WORD FOR WORD from the design file (the project rules rule 2): do not
 * shorten, fix or edit the texts; <br> = the review's own line breaks;
 * entities (&amp;, &#x27;) as in the design. No job titles, no dates.
 *
 * To add a review later: copy one block of the list it belongs to, change
 * the name, the initials (shown in the round avatar) and the text.
 *
 * @package EOB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The reviews: 'clients' (the site's testimonials, cream cards) and
 * 'google' (from the Google profile, white cards, "Google review" under the
 * name). Each: name, initials, text (HTML: <br> only).
 *
 * @return array{clients:array,google:array}
 */
function eob_reviews_data() {
	return array(
		'clients' => array(
			array(
				'name'     => 'Martin Jeandel',
				'initials' => 'MJ',
				'text'     => '“Excellent experience: smooth service, payment and organization! Friendly staff in a green and relaxing environment. Highly recommended!”',
			),
			array(
				'name'     => 'Jobe Mamun',
				'initials' => 'JM',
				'text'     => '“Difficult to find the right event planner in this jungle of service providers, thanks to the experience and dedication of “Bangkok Event Organizer”, we have been guided to the right direction for our team building event, at no additional cost. Thanks again from our whole team to “Bangkok Event Organizer” and especially to “Team Building Bangkok” who did an excellent job!”',
			),
			array(
				'name'     => 'Arnold Glevitch',
				'initials' => 'AG',
				'text'     => '“I wanted to organize my bachelor party in Thailand but I heard a lot about the scams and didn’t want to trust the organization of this very special event to a company which is not reliable. “Bangkok Event Organizer” explained clearly the difference in service and reliability between all the service providers in the market, we went with “Bachelor Bangkok” who organized for us party friendly accommodation (private pool villa), super fun activities (Jacuzzi party, etc) and an epic party on a superb yacht in Pattaya with Thai and Russian models.”',
			),
			array(
				'name'     => 'Maud Lorentz',
				'initials' => 'ML',
				'text'     => '“So many party services in Bangkok for guys but it comes to entertain a group of crazy girls with original fun activities, this is another story. Luckily enough, we bumped into “Bangkok Event Organizer” who directed us towards “Hen Nights Bangkok”, the only fun &amp; party service provider in Bangkok for girls but that we didn’t find on the web. Excellent choice, thank you for your help!!!”',
			),
			array(
				'name'     => 'Patrick Wurlitzer',
				'initials' => 'PW',
				'text'     => '“I am the SE Asia regional manager and I needed to arrange a corporate event from our managers coming from over Asia to Bangkok for our seminar. So many organizer options, so we contacted “Bangkok Event Organizer” to see what they would recommend, as we needed 3 quotes to compare “Bangkok Event Organizer” directed us towards the 3 most reliable companies, from which we selected the ones fitted our needs the most and it was a success. The following year, I came to Thailand to celebrate my birthday with my mates and once again, “Bangkok Event Organizer” directed us towards the right company and the event was a pure success again. Keep the good work and will contact you again next time I come to Bangkok!”',
			),
		),
		'google' => array(
			array(
				'name'     => 'Martin Bamidele',
				'initials' => 'MB',
				'text'     => '“A spectacular 50th birthday weekend<br>Thank you for helping us create a truly spectacular 50th birthday weekend. Our guests were impressed, and everyone felt very well looked after.<br>There were a couple of things that could have been better. The food quality didn’t quite match the high standard of everything else, and we were surprised by an additional charge for the shuttle transfer that we hadn’t been told about in advance. Clearer communication about extra costs would have made the experience seamless.<br>Overall, though, it was a wonderful celebration. A special thank you to Nan for making it such an amazing experience.”',
			),
			array(
				'name'     => 'Faishal Rahmahdi',
				'initials' => 'FR',
				'text'     => '“We came from Jakarta, Indonesia, to host an incentive trip with a special dinner at a hotel ballroom. We worked with BKK French Touch for the sound and lighting systems, as well as the performers.<br>The entire team was incredibly friendly, professional, and helpful throughout the event. Everything went smoothly, and we really appreciated their support and great teamwork. Highly recommended!”',
			),
			array(
				'name'     => 'Hiten Patel',
				'initials' => 'HP',
				'text'     => '“I would like to thank this amazing team! I&#x27;m from Canada and I contacted them to help me set up a surprise proposal I was doing at an airbnb. They have exceeded my expectations and I am so amazed with the amazing job they have done and delivered everything so perfectly! I would like to thank this team for the professionalism and their amazing service they have provided. I am beyond thankful to have found them to help me achieve the surprise proposal come true. Thank you again for everything and I would highly recommend them!<br>Special thanks to Pchy for giving me all the updates and coordinating all this!”',
			),
			array(
				'name'     => 'Deepanshu Mulchandani',
				'initials' => 'DM',
				'text'     => '“I had a great experience working with Ben! He’s incredibly organized, responsive, and proactive when it comes to planning and managing events. Every detail was taken care of smoothly, and his communication throughout the process made everything stress-free. Highly recommend Ben for anyone looking for a reliable and professional event organiser.”',
			),
			array(
				'name'     => 'María Valladolid',
				'initials' => 'MV',
				'text'     => '“We had an excellent experience working with this event organizer. We hired both a DJ and hostesses through them, and everything ran smoothly from start to finish. The coordination was professional, responsive, and well-organized, which made the entire process stress-free for our team. Most importantly, our clients were very happy with the entertainment and overall atmosphere at the event. We want to extend our thanks to the whole team and we would definitely work with them again and highly recommend their services for any corporate or private event.”',
			),
		),
	);
}
