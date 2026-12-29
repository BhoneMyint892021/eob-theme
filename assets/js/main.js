/**
 * Event Organizers Bangkok theme script (no jQuery, loaded with "defer").
 * Built on the BTH theme script.
 *
 * 1. Phone menu (burger, under 1100px)
 * 2. Dropdowns: the chevron button (or a parent without a page) opens on
 *    click / Enter; Escape and a click outside close; one open at a time.
 *    Desktop hover is CSS only.
 * 3. Tracking events for Google Tag Manager (window.dataLayer.push only)
 * 4. Click-to-play YouTube boxes ([eob_video]) + "video_play" event
 * Also: review "Read more", review sliders, category page filter buttons.
 */
(function () {
	'use strict';

	var cfg = window.EOB || { track: {} };
	var root = document.documentElement;

	function $(sel, scope) { return (scope || document).querySelector(sel); }
	function $$(sel, scope) { return Array.prototype.slice.call((scope || document).querySelectorAll(sel)); }

	var toggle = $('.burger');
	var nav = $('#site-nav');

	// Where the phone menu starts (its max height = the rest of the screen).
	function measure() {
		if (nav) {
			var header = $('.site-header');
			var bottom = header ? header.getBoundingClientRect().bottom : 120;
			root.style.setProperty('--eob-nav-top', Math.max(0, Math.round(bottom)) + 'px');
		}
	}
	measure();
	window.addEventListener('resize', measure, { passive: true });

	/* 1. Phone menu ------------------------------------------------------- */
	function setMenu(open) {
		if (!toggle || !nav) { return; }
		measure();
		nav.classList.toggle('is-open', open);
		root.classList.toggle('nav-open', open); // No page scroll behind the open menu.
		toggle.setAttribute('aria-expanded', String(open));
		toggle.setAttribute('aria-label', toggle.getAttribute(open ? 'data-label-close' : 'data-label-open') || '');
	}
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			setMenu(toggle.getAttribute('aria-expanded') !== 'true');
		});
	}

	/* 2. Dropdowns -------------------------------------------------------- */
	// The chevron buttons next to parent links, and parents without a page.
	var buttons = $$('.sub-toggle[aria-controls], .nav-btn[aria-controls]');
	function panelOf(btn) { return document.getElementById(btn.getAttribute('aria-controls')); }
	function closeAll(except) {
		buttons.forEach(function (btn) {
			if (btn === except) { return; }
			btn.setAttribute('aria-expanded', 'false');
			var panel = panelOf(btn);
			if (panel) { panel.hidden = true; }
		});
	}
	buttons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var open = btn.getAttribute('aria-expanded') !== 'true';
			closeAll(btn);
			btn.setAttribute('aria-expanded', String(open));
			var panel = panelOf(btn);
			if (panel) { panel.hidden = !open; }
		});
	});
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		var openBtn = buttons.filter(function (btn) { return btn.getAttribute('aria-expanded') === 'true'; })[0];
		if (openBtn) {
			closeAll();
			openBtn.focus();
		} else if (nav && nav.classList.contains('is-open')) {
			setMenu(false);
			toggle.focus();
		}
	});
	document.addEventListener('click', function (e) {
		if (!e.target.closest || e.target.closest('.nav-item--drop')) { return; }
		closeAll();
	});
	// Desktop: focus leaving a dropdown (Tab past its last link) closes it.
	$$('.nav-item--drop').forEach(function (item) {
		item.addEventListener('focusout', function (e) {
			var desktop = !toggle || window.getComputedStyle(toggle).display === 'none';
			if (desktop && e.relatedTarget && !item.contains(e.relatedTarget)) {
				closeAll();
			}
		});
	});

	/* 3. Tracking events for Google Tag Manager ----------------------------
	   window.dataLayer.push() only (GTM itself loads only when its ID is set
	   in Customize → EOB contact). One push per click, links are never
	   delayed. Same event names as BTH: whatsapp_click, clic_tel, clic_mail,
	   quote_click. Fields: click_location (data-eob-location of the link or
	   its box, else "other") and page_type. No personal data. */
	function track(event, location, extra) {
		var data = {
			event: event,
			click_location: location || 'other',
			page_type: (cfg.track && cfg.track.page_type) || 'other'
		};
		Object.keys(extra || {}).forEach(function (key) { data[key] = extra[key]; });
		try {
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push(data);
		} catch (err) { /* never stop the click */ }
	}
	function locationOf(el) {
		var box = el.closest('[data-eob-location]');
		return box ? box.getAttribute('data-eob-location') : 'other';
	}
	window.dataLayer = window.dataLayer || [];
	// Capture phase: the push happens before any other click handler.
	document.addEventListener('click', function (e) {
		var el = e.target && e.target.closest ? e.target.closest('a[href]') : null;
		if (!el) { return; }
		var href = el.getAttribute('href') || '';
		var where = locationOf(el);
		if (el.hasAttribute('data-eob-quote')) {
			track('quote_click', where, {});
		} else if (/^(?:https?:)?\/\/(?:www\.)?(?:wa\.me|api\.whatsapp\.com|web\.whatsapp\.com|chat\.whatsapp\.com)(?:\/|\?|$)/i.test(href) || /^whatsapp:/i.test(href)) {
			track('whatsapp_click', where, {});
		} else if (/^tel:/i.test(href)) {
			track('clic_tel', where, {});
		} else if (/^mailto:/i.test(href)) {
			track('clic_mail', where, {});
		}
	}, true);

	// Quote form (inc/contact-form.php): after a successful send the thank-you
	// box is on the page: "generate_lead_contact_form" once (type of event, no
	// personal data); the status leaves the address so a reload does not count again.
	var sent = document.getElementById('eob-quote-success');
	if (sent) {
		track('generate_lead_contact_form', 'contact_form', { event_type: sent.getAttribute('data-eob-type') || '' });
		try {
			var url = new URL(window.location.href);
			['eob_quote', 'eob_t'].forEach(function (p) { url.searchParams.delete(p); });
			window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
		} catch (err) { /* old browser: nothing */ }
	}

	/* Quote form: "Company name (optional)" only for the types listed in its
	   data-eob-company (Corporate event, Team building, Treasure hunt; matched
	   by value). Hidden = also disabled, so it is not sent. Without JS it shows. */
	$$('[data-eob-company]').forEach(function (box) {
		var form = box.closest('form');
		var sel = form && form.querySelector('select[name="eob_type"]');
		var input = box.querySelector('input');
		var types = [];
		try { types = JSON.parse(box.getAttribute('data-eob-company')) || []; } catch (err) { return; }
		if (!sel || !input) { return; }
		function sync() {
			var on = types.indexOf(sel.value) !== -1;
			box.hidden = !on;
			input.disabled = !on;
		}
		sel.addEventListener('change', sync);
		sync();
	});

	/* Hiring forms (inc/job-form.php): the chosen file's name under "Choose
	   file"; after an error the message gets the focus (screen readers read
	   it); after a success "job_application" (form = managers / performers,
	   no personal data) and the status leaves the address. */
	$$('[data-jf] .jf-file').forEach(function (input) {
		input.addEventListener('change', function () {
			var out = input.parentNode.querySelector('.jf-drop__name');
			if (out) { out.textContent = input.files && input.files[0] ? input.files[0].name : ''; }
		});
	});
	var jfError = $('[data-jf-error]');
	if (jfError) { jfError.focus(); }
	var jfSent = document.getElementById('eob-job-success');
	if (jfSent) {
		track('job_application', 'job_form', { form: jfSent.getAttribute('data-eob-job') || '' });
		jfSent.focus();
		try {
			var jfUrl = new URL(window.location.href);
			['eob_job', 'eob_jk'].forEach(function (p) { jfUrl.searchParams.delete(p); });
			window.history.replaceState(window.history.state, '', jfUrl.pathname + jfUrl.search + jfUrl.hash);
		} catch (err) { /* old browser: nothing */ }
	}

	/* Review cards: the text is clamped to ~4 lines by CSS; a "Read more"
	   button is added only to the reviews that are longer (the full text is
	   always in the HTML). */
	// Checked again when the window size changes (rotating a phone, a wider
	// or narrower window): a text may become longer or shorter than 4 lines.
	var reviews = $$('.review').map(function (card) {
		var text = $('.review__text', card);
		if (!text) { return null; }
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'review__more';
		btn.hidden = true;
		btn.setAttribute('aria-expanded', 'false');
		btn.textContent = 'Read more';
		btn.addEventListener('click', function () {
			var open = card.classList.toggle('is-open');
			btn.setAttribute('aria-expanded', String(open));
			btn.textContent = open ? 'Read less' : 'Read more';
		});
		text.parentNode.insertBefore(btn, text.nextSibling);
		return { card: card, text: text, btn: btn };
	}).filter(Boolean);
	function checkReviews() {
		reviews.forEach(function (r) {
			if (r.card.classList.contains('is-open')) { return; } // Opened by the visitor: leave it.
			var long = r.text.scrollHeight > r.text.clientHeight + 8;
			r.text.classList.toggle('is-long', long);
			r.btn.hidden = !long;
		});
	}
	var reviewTimer;
	checkReviews();
	window.addEventListener('resize', function () {
		window.clearTimeout(reviewTimer);
		reviewTimer = window.setTimeout(checkReviews, 150);
	}, { passive: true });
	window.addEventListener('load', checkReviews); // After the fonts and photos.

	/* Home review ribbon (template-parts/reviews-ribbon.php): the button is in
	   the HTML; on a review of 4 lines or less it gets .is-hidden (invisible
	   but keeps its space, so the cards keep equal heights). */
	var ribbonCards = $$('.ribbon__card').map(function (card) {
		var text = $('.ribbon__text p', card);
		var btn = $('.ribbon__more', card);
		if (!text || !btn) { return null; }
		btn.addEventListener('click', function () {
			var open = card.classList.toggle('is-open');
			btn.setAttribute('aria-expanded', String(open));
			btn.textContent = open ? 'Read less' : 'Read more';
		});
		return { card: card, text: text, btn: btn };
	}).filter(Boolean);
	function checkRibbon() {
		ribbonCards.forEach(function (r) {
			if (r.card.classList.contains('is-open')) { return; }
			r.btn.classList.toggle('is-hidden', r.text.scrollHeight <= r.text.clientHeight + 4);
		});
	}
	if (ribbonCards.length) {
		var ribbonTimer;
		checkRibbon();
		window.addEventListener('resize', function () {
			window.clearTimeout(ribbonTimer);
			ribbonTimer = window.setTimeout(checkRibbon, 150);
		}, { passive: true });
		window.addEventListener('load', checkRibbon);
	}

	/* Review sliders ([data-rslider]): the track is a CSS scroll-snap row
	   (swipe on phones). < > move by one card, are disabled at the ends;
	   with the track focused, the Left / Right keys do the same. */
	$$('[data-rslider]').forEach(function (slider) {
		var track = $('.rslider__track', slider);
		var prev = $('[data-rslider-prev]', slider);
		var next = $('[data-rslider-next]', slider);
		if (!track || !prev || !next) { return; }
		function step() {
			var card = $('.review', track);
			var gap = parseFloat(window.getComputedStyle(track).columnGap) || 0;
			return card ? card.getBoundingClientRect().width + gap : track.clientWidth;
		}
		function update() {
			var max = track.scrollWidth - track.clientWidth - 2;
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft >= max;
			slider.classList.toggle('is-static', max <= 0); // Everything fits: no buttons needed.
		}
		prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
		next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
		track.addEventListener('keydown', function (e) {
			if (e.target !== track) { return; }
			if (e.key === 'ArrowRight') { e.preventDefault(); next.click(); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); prev.click(); }
		});
		track.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', update, { passive: true });
		update();
	});

	/* Category pages (inc/layout-category.php): the filter buttons show only
	   the cards of their group ("All" = every card). Buttons with
	   aria-pressed; without JS the buttons are hidden and every card shows. */
	$$('[data-cat-filter]').forEach(function (box) {
		var chips = $$('.cat-chips button[data-f]', box);
		var cards = $$('.cat-card[data-g]', box);
		chips.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var f = btn.getAttribute('data-f');
				chips.forEach(function (b) { b.setAttribute('aria-pressed', String(b === btn)); });
				cards.forEach(function (card) {
					card.hidden = !(f === 'all' || card.getAttribute('data-g') === f);
				});
			});
		});
	});

	/* Events text (inc/category-text.php): the "Our events" menu. A click
	   scrolls smoothly (CSS scroll-behavior; none with reduced motion); the
	   section being read gets .is-on + aria-current. On phones (chips row)
	   the row slides sideways to keep that chip visible. */
	var header = $('.site-header');
	function headH() {
		if (header) { root.style.setProperty('--eob-head-h', Math.round(header.getBoundingClientRect().height) + 'px'); }
	}
	$$('[data-ev-nav]').forEach(function (evNav) {
		var items = $$('a[href^="#"]', evNav).map(function (a) {
			return { a: a, s: document.getElementById(a.getAttribute('href').slice(1)) };
		}).filter(function (x) { return x.s; });
		if (!items.length) { return; }
		var current = null;
		var ticking = false;
		function check() {
			ticking = false;
			var line = (header ? header.getBoundingClientRect().height : 0) + window.innerHeight * 0.25;
			var cur = items[0];
			items.forEach(function (x) { if (x.s.getBoundingClientRect().top <= line) { cur = x; } });
			if (cur === current) { return; }
			current = cur;
			items.forEach(function (x) {
				x.a.classList.toggle('is-on', x === cur);
				if (x === cur) { x.a.setAttribute('aria-current', 'true'); } else { x.a.removeAttribute('aria-current'); }
			});
			if (evNav.scrollWidth > evNav.clientWidth + 2) { // Chips row: keep the chip in view (sideways only).
				evNav.scrollLeft = Math.max(0, cur.a.offsetLeft - evNav.offsetLeft - 16);
			}
		}
		headH();
		check();
		window.addEventListener('scroll', function () {
			if (!ticking) { ticking = true; window.requestAnimationFrame(check); }
		}, { passive: true });
		window.addEventListener('resize', function () { headH(); check(); }, { passive: true });
	});

	/* Events sub-pages: the review card over the video (inc/subpage.php,
	   eob_review_overlap_html()). The text is cut to 3 lines by CSS; "Read
	   more" appears only on a longer review and opens the full text in the
	   card. Several reviews: one at a time, ‹ › and dots. */
	$$('[data-rv]').forEach(function (box) {
		var slides = $$('.rv__slide', box);
		var dots = $$('[data-rv-dot]', box);
		var cur = 0;
		slides.forEach(function (slide) {
			var text = $('.rv__text', slide);
			var more = $('.rv__more', slide);
			if (!text || !more) { return; }
			more.addEventListener('click', function () {
				var open = slide.classList.toggle('is-open');
				more.setAttribute('aria-expanded', String(open));
				more.textContent = open ? 'Read less' : 'Read more';
			});
		});
		function check() {
			slides.forEach(function (slide) {
				var text = $('.rv__text', slide);
				var more = $('.rv__more', slide);
				if (!text || !more || slide.hidden || slide.classList.contains('is-open')) { return; }
				more.hidden = text.scrollHeight <= text.clientHeight + 4;
			});
		}
		function show(n) {
			cur = (n + slides.length) % slides.length;
			slides.forEach(function (slide, i) { slide.hidden = i !== cur; });
			dots.forEach(function (dot, i) {
				if (i === cur) { dot.setAttribute('aria-current', 'true'); } else { dot.removeAttribute('aria-current'); }
			});
			check();
		}
		if (slides.length > 1) {
			var prev = $('[data-rv-prev]', box);
			var next = $('[data-rv-next]', box);
			if (prev) { prev.addEventListener('click', function () { show(cur - 1); }); }
			if (next) { next.addEventListener('click', function () { show(cur + 1); }); }
			dots.forEach(function (dot, i) { dot.addEventListener('click', function () { show(i); }); });
		}
		show(0);
		var rvTimer;
		window.addEventListener('resize', function () {
			window.clearTimeout(rvTimer);
			rvTimer = window.setTimeout(check, 150);
		}, { passive: true });
		window.addEventListener('load', check); // After the fonts.
	});

	/* YouTube pictures (eob_yt_img(), v0.19.5: video cards, video page tops,
	   video posters): srcset offers the sharp "maxres" picture. Some old videos
	   have none: YouTube then sends a 120 px grey image; go back to the hq one. */
	function ytFallback(img) {
		if (img.complete && img.naturalWidth > 0 && img.naturalWidth <= 120 && img.hasAttribute('srcset')) {
			img.removeAttribute('srcset');
			img.src = img.getAttribute('data-yt-hq');
		}
	}
	$$('img[data-yt-hq]').forEach(function (img) {
		ytFallback(img); // Already loaded before this script ran.
		img.addEventListener('load', function () { ytFallback(img); });
	});

	/* Video gallery sub-pages (inc/video-gallery.php): filter buttons (one per
	   video group; the group headings and cards have data-g), and the pop-up
	   player: a click on a card opens youtube-nocookie.com (autoplay) in the
	   pop-up and sends "video_play"; the close button, Esc or a click outside
	   close it, the player is removed (the video stops) and the focus goes
	   back to the card. Without JS the card is a link to the video. */
	$$('[data-vg]').forEach(function (box) {
		var chips = $$('.vg-chips button[data-f]', box);
		var items = $$('.vg-grid > [data-g]', box);
		chips.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var f = btn.getAttribute('data-f');
				chips.forEach(function (b) { b.setAttribute('aria-pressed', String(b === btn)); });
				// data-g can hold several groups ("g9 g10": a heading above several groups).
				items.forEach(function (it) { it.hidden = !(f === 'all' || (' ' + it.getAttribute('data-g') + ' ').indexOf(' ' + f + ' ') > -1); });
			});
		});
	});
	var vgModal = $('[data-vg-modal]');
	if (vgModal) {
		var vgFrame = $('[data-vg-frame]', vgModal);
		var vgClose = $('[data-vg-close]', vgModal);
		var vgLast = null;
		var vgShut = function () {
			if (vgModal.hidden) { return; }
			vgModal.hidden = true;
			vgFrame.innerHTML = ''; // Removes the player: the video stops.
			root.classList.remove('vg-open');
			if (vgLast) { vgLast.focus(); }
		};
		document.addEventListener('click', function (e) {
			var card = e.target && e.target.closest ? e.target.closest('[data-vg-video]') : null;
			if (!card || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
			e.preventDefault();
			var id = card.getAttribute('data-vg-video');
			vgLast = card;
			track('video_play', locationOf(card), { video_id: id });
			var frame = document.createElement('iframe');
			frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0&playsinline=1';
			frame.title = card.getAttribute('aria-label') || 'YouTube video';
			frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
			frame.allowFullscreen = true;
			vgFrame.innerHTML = '';
			vgFrame.appendChild(frame);
			vgModal.hidden = false;
			root.classList.add('vg-open');
			vgClose.focus();
		});
		vgClose.addEventListener('click', vgShut);
		vgModal.addEventListener('click', function (e) { if (e.target === vgModal) { vgShut(); } });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { vgShut(); } });
		// Keyboard focus stays in the pop-up while it is open.
		document.addEventListener('focusin', function (e) {
			if (!vgModal.hidden && !vgModal.contains(e.target)) { vgClose.focus(); }
		});
	}

	/* 4. Click-to-play YouTube ([eob_video], inc/video.php) ----------------
	   The youtube-nocookie.com player loads only after the click (faster
	   pages); the click sends "video_play" with the video ID. Ctrl / Cmd /
	   Shift click keeps the link (opens YouTube). */
	// Home tiles: the round play button plays the tile's video inside the tile.
	document.addEventListener('click', function (e) {
		var btn = e.target && e.target.closest ? e.target.closest('.feat-play[data-video]') : null;
		var card = btn ? btn.closest('.feat-card') : null;
		if (!card || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
		e.preventDefault();
		var id = btn.getAttribute('data-video');
		track('video_play', locationOf(card), { video_id: id });
		var frame = document.createElement('iframe');
		frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0&playsinline=1';
		frame.title = btn.getAttribute('data-video-title') || 'YouTube video';
		frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		frame.allowFullscreen = true;
		card.classList.add('is-playing');
		btn.remove();
		card.appendChild(frame);
		frame.focus();
	});
	document.addEventListener('click', function (e) {
		var play = e.target && e.target.closest ? e.target.closest('.video__play') : null;
		var box = play ? play.closest('.video[data-video]') : null;
		if (!box || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
		e.preventDefault();
		var id = box.getAttribute('data-video');
		track('video_play', locationOf(box), { video_id: id });
		var frame = document.createElement('iframe');
		frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0&playsinline=1';
		frame.title = box.getAttribute('data-video-title') || 'YouTube video';
		frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		frame.allowFullscreen = true;
		box.innerHTML = '';
		box.appendChild(frame);
		frame.focus();
	});
})();
