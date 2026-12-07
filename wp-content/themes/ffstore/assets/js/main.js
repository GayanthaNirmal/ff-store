/**
 * FF Store front-end: smooth scroll (Lenis), GSAP animations, header, search,
 * mobile nav, reviews slider, lazy videos.
 */
(function () {
	'use strict';

	var root = document.documentElement;
	var cfg = window.FFSTORE || {};
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var lenis = null;

	/* ---------------- Smooth scroll ---------------- */
	function initLenis() {
		if (reduceMotion || !cfg.smoothScroll || typeof window.Lenis !== 'function') {
			return;
		}
		lenis = new window.Lenis({ lerp: 0.1, smoothWheel: true, wheelMultiplier: 1 });

		if (window.gsap && window.ScrollTrigger) {
			lenis.on('scroll', window.ScrollTrigger.update);
			window.gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
			window.gsap.ticker.lagSmoothing(0);
		} else {
			var raf = function (time) { lenis.raf(time); requestAnimationFrame(raf); };
			requestAnimationFrame(raf);
		}

		// Same-page anchor links scroll smoothly.
		document.addEventListener('click', function (e) {
			var link = e.target.closest('a[href*="#"]');
			if (!link) { return; }
			var url = new URL(link.href, window.location.href);
			if (url.pathname !== window.location.pathname || !url.hash || url.hash.length < 2) { return; }
			var target = document.getElementById(decodeURIComponent(url.hash.slice(1)));
			if (!target) { return; }
			e.preventDefault();
			lenis.scrollTo(target, { offset: -70 });
			history.pushState(null, '', url.hash);
		});
	}

	function stopScroll() { if (lenis) { lenis.stop(); } else { document.body.style.overflow = 'hidden'; } }
	function startScroll() { if (lenis) { lenis.start(); } else { document.body.style.overflow = ''; } }

	/* ---------------- Header hide/show ---------------- */
	function initHeader() {
		var header = document.querySelector('[data-header]');
		if (!header) { return; }
		var last = 0;
		var onScroll = function () {
			var y = window.scrollY || 0;
			var menuOpen = header.querySelector('[data-mobile-nav]:not([hidden])');
			if (y > 160 && y > last + 4 && !menuOpen) {
				header.classList.add('is-hidden');
			} else if (y < last - 4 || y < 160) {
				header.classList.remove('is-hidden');
			}
			last = y;
		};
		window.addEventListener('scroll', onScroll, { passive: true });
	}

	/* ---------------- Mobile nav ---------------- */
	function initMobileNav() {
		var toggle = document.querySelector('[data-nav-toggle]');
		var panel = document.querySelector('[data-mobile-nav]');
		if (!toggle || !panel) { return; }
		var gsap = window.gsap;
		var isOpen = !panel.hidden;
		var tween = null;

		var setOpen = function (open) {
			isOpen = open;
			toggle.setAttribute('aria-expanded', String(open));

			if (reduceMotion || !gsap) {
				panel.hidden = !open;
				return;
			}
			if (tween) { tween.kill(); }

			if (open) {
				panel.hidden = false;
				gsap.set(panel, { clearProps: 'height,paddingTop,paddingBottom,opacity,overflow' });
				var cs = window.getComputedStyle(panel);
				tween = gsap.fromTo(panel,
					{ height: 0, paddingTop: 0, paddingBottom: 0, opacity: 0, overflow: 'hidden' },
					{
						height: 'auto', paddingTop: cs.paddingTop, paddingBottom: cs.paddingBottom, opacity: 1,
						duration: 0.55, ease: 'power3.out',
						onComplete: function () { gsap.set(panel, { clearProps: 'height,paddingTop,paddingBottom,opacity,overflow' }); }
					});
			} else {
				tween = gsap.to(panel, {
					height: 0, paddingTop: 0, paddingBottom: 0, opacity: 0, overflow: 'hidden',
					duration: 0.4, ease: 'power2.inOut',
					onComplete: function () {
						panel.hidden = true;
						gsap.set(panel, { clearProps: 'height,paddingTop,paddingBottom,opacity,overflow' });
					}
				});
			}
		};

		toggle.addEventListener('click', function () { setOpen(!isOpen); });
	}

	/* ---------------- Search overlay ---------------- */
	function initSearch() {
		var overlay = document.querySelector('[data-search-overlay]');
		var openers = document.querySelectorAll('[data-search-open]');
		if (!overlay || !openers.length) { return; }
		var input = overlay.querySelector('[data-search-input]');
		var closer = overlay.querySelector('[data-search-close]');
		var lastFocus = null;

		var open = function (e) {
			lastFocus = e.currentTarget;
			overlay.hidden = false;
			openers.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
			stopScroll();
			if (window.gsap && !reduceMotion) {
				window.gsap.fromTo(overlay.firstElementChild, { y: -24, opacity: 0 }, { y: 0, opacity: 1, duration: 0.5, ease: 'expo.out' });
			}
			setTimeout(function () { if (input) { input.focus(); } }, 30);
		};
		var close = function () {
			overlay.hidden = true;
			openers.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
			startScroll();
			if (lastFocus) { lastFocus.focus(); }
		};

		openers.forEach(function (b) { b.addEventListener('click', open); });
		if (closer) { closer.addEventListener('click', close); }
		overlay.addEventListener('click', function (e) { if (e.target === overlay) { close(); } });
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !overlay.hidden) { close(); }
			if (e.key === '/' && overlay.hidden && !/input|textarea|select/i.test(document.activeElement.tagName)) {
				e.preventDefault();
				openers[0].click();
			}
		});
	}

	/* ---------------- Reviews slider ---------------- */
	function initReviews() {
		var track = document.querySelector('[data-reviews-track]');
		if (!track) { return; }
		var step = function (dir) {
			var card = track.querySelector('.review-card');
			var width = card ? card.getBoundingClientRect().width + 12 : track.clientWidth;
			track.scrollBy({ left: dir * width, behavior: reduceMotion ? 'auto' : 'smooth' });
		};
		var prev = document.querySelector('[data-reviews-prev]');
		var next = document.querySelector('[data-reviews-next]');
		if (prev) { prev.addEventListener('click', function () { step(-1); }); }
		if (next) { next.addEventListener('click', function () { step(1); }); }
	}

	/* ---------------- Videos: lazy load + pause off-screen ---------------- */
	function initVideos() {
		var videos = document.querySelectorAll('.media-pill__video');
		if (!videos.length || !('IntersectionObserver' in window)) { return; }
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				var v = entry.target;
				if (entry.isIntersecting) {
					if (v.hasAttribute('data-lazy-video')) {
						v.querySelectorAll('source[data-src]').forEach(function (s) { s.src = s.getAttribute('data-src'); s.removeAttribute('data-src'); });
						v.removeAttribute('data-lazy-video');
						v.load();
					}
					if (!reduceMotion) {
						var p = v.play();
						if (p && p.catch) { p.catch(function () {}); }
					}
				} else {
					v.pause();
				}
			});
		}, { rootMargin: '120px' });
		videos.forEach(function (v) { io.observe(v); });
		if (reduceMotion) { videos.forEach(function (v) { v.removeAttribute('autoplay'); v.pause(); }); }
	}

	/* ---------------- GSAP animations ---------------- */
	function splitChars(el) {
		if (window.SplitText) {
			return window.SplitText.create(el, { type: 'words,chars', mask: 'chars', wordsClass: 'word', charsClass: 'char' }).chars;
		}
		return [el];
	}

	function initAnimations() {
		var gsap = window.gsap;
		var ST = window.ScrollTrigger;
		if (!gsap || !ST) { root.classList.remove('js-motion'); return; }
		gsap.registerPlugin(ST);
		if (window.SplitText) { gsap.registerPlugin(window.SplitText); }

		var mm = gsap.matchMedia();

		// Hero intro.
		var hero = document.querySelector('.hero');
		if (hero) {
			var tl = gsap.timeline({ defaults: { ease: 'expo.out' } });
			var heroChars = [];
			hero.querySelectorAll('[data-split]').forEach(function (el) { heroChars = heroChars.concat(splitChars(el)); });

			tl.from(hero.querySelectorAll('.corner'), { scale: 0, duration: 0.6, stagger: 0.05 }, 0)
				.fromTo('[data-hero-dot]', { opacity: 0, letterSpacing: '0.3em' }, { opacity: 1, letterSpacing: '0.02em', duration: 1.4 }, 0.1)
				.from(heroChars, { yPercent: 110, duration: 1.1, stagger: 0.035 }, 0.2)
				.from(hero.querySelectorAll('[data-pill]'), { scale: 0, rotate: -8, duration: 1, ease: 'back.out(1.6)' }, 0.55)
				.fromTo('[data-hero-sub]', { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: 0.9 }, 0.8)
				.from('.hero__side', { opacity: 0, duration: 1.2, ease: 'power2.out' }, 0.3);

			gsap.to('.hero__title', {
				yPercent: 14, ease: 'none',
				scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true }
			});
		}

		// Section headline char reveals (outside hero).
		document.querySelectorAll('[data-split]').forEach(function (el) {
			if (el.closest('.hero')) { return; }
			var chars = splitChars(el);
			gsap.from(chars, {
				yPercent: 110, duration: 1, ease: 'expo.out', stagger: 0.022,
				scrollTrigger: { trigger: el, start: 'top 88%', once: true }
			});
		});

		// Shop count bubble pops in.
		var countPop = document.querySelector('[data-count-pop]');
		if (countPop) {
			gsap.from(countPop, { scale: 0, rotate: -20, duration: 0.9, delay: 0.35, ease: 'back.out(2)' });
		}

		// Inline media pills grow in.
		document.querySelectorAll('[data-pill]').forEach(function (pill) {
			if (pill.closest('.hero')) { return; }
			gsap.from(pill, {
				scale: 0, rotate: 6, duration: 1, ease: 'back.out(1.5)',
				scrollTrigger: { trigger: pill, start: 'top 88%', once: true }
			});
		});

		// Generic reveals.
		gsap.set('[data-reveal]', { y: 28 });
		ST.batch('[data-reveal]', {
			start: 'top 90%',
			once: true,
			onEnter: function (batch) {
				gsap.to(batch, { opacity: 1, y: 0, duration: 0.9, ease: 'expo.out', stagger: 0.08, overwrite: true });
			}
		});

		// Image strip parallax (desktop only).
		mm.add('(min-width: 641px)', function () {
			document.querySelectorAll('[data-parallax]').forEach(function (el) {
				var speed = parseFloat(el.getAttribute('data-parallax')) || 0;
				gsap.fromTo(el, { yPercent: speed * 100 }, {
					yPercent: speed * -100, ease: 'none',
					scrollTrigger: { trigger: '.strip', start: 'top bottom', end: 'bottom top', scrub: true }
				});
			});
		});
		gsap.from('.strip__item', {
			clipPath: 'inset(100% 0% 0% 0% round 14px)', duration: 1.3, ease: 'expo.out', stagger: 0.08,
			scrollTrigger: { trigger: '.strip', start: 'top 92%', once: true }
		});

		// Count-up numbers.
		document.querySelectorAll('[data-count]').forEach(function (el) {
			var target = parseFloat(el.getAttribute('data-count')) || 0;
			if (!target) { return; }
			var obj = { v: 0 };
			gsap.to(obj, {
				v: target, duration: 2, ease: 'power3.out',
				scrollTrigger: { trigger: el, start: 'top 90%', once: true },
				onUpdate: function () { el.textContent = Math.round(obj.v).toLocaleString(); }
			});
		});

		// Floating badge cards.
		var badges = document.querySelector('[data-badges]');
		if (badges) {
			var cards = badges.querySelectorAll('[data-badge]');
			cards.forEach(function (card) {
				gsap.set(card, { rotate: parseFloat(card.getAttribute('data-badge')) || 0 });
			});
			gsap.from(cards, {
				y: 160, opacity: 0, rotate: 0, duration: 1.2, ease: 'expo.out', stagger: 0.1,
				scrollTrigger: { trigger: badges, start: 'top 75%', once: true }
			});
			gsap.fromTo('.badges__giant', { xPercent: -42 }, {
				xPercent: -58, ease: 'none',
				scrollTrigger: { trigger: badges, start: 'top bottom', end: 'bottom top', scrub: true }
			});
		}

		// How it works cards.
		var how = document.querySelector('.how__inner');
		if (how) {
			gsap.from(how, {
				clipPath: 'inset(8% 6% 8% 6% round 26px)', duration: 1.4, ease: 'expo.out',
				scrollTrigger: { trigger: how, start: 'top 85%', once: true }
			});
			gsap.from(how.querySelectorAll('[data-how-card]'), {
				opacity: 0, scale: 0.85, y: 30, duration: 1, ease: 'expo.out', stagger: 0.12,
				scrollTrigger: { trigger: how, start: 'top 60%', once: true }
			});
		}

		// Footer giant brand drifts sideways.
		var giant = document.querySelector('[data-marquee]');
		if (giant) {
			gsap.fromTo(giant, { xPercent: 6 }, {
				xPercent: -6, ease: 'none',
				scrollTrigger: { trigger: giant, start: 'top bottom', end: 'bottom bottom', scrub: true }
			});
		}

		window.FFSTORE_MOTION_READY = true;
		window.addEventListener('load', function () { ST.refresh(); });
	}

	/* ---------------- Single product gallery + lightbox + video ---------------- */
	function initProductGallery() {
		var gallery = document.querySelector('[data-pp-gallery]');
		if (!gallery) { return; }

		var slides = Array.prototype.slice.call(gallery.querySelectorAll('[data-pp-slide]'));
		var total = slides.length;
		var index = 0;
		var stage = gallery.querySelector('.pp-media__stage');
		var thumbs = document.querySelectorAll('[data-pp-thumb]');
		var currents = document.querySelectorAll('[data-pp-current]');
		var progress = document.querySelector('[data-pp-progress]');
		var gsap = window.gsap;
		var pad = function (n) { return (n < 9 ? '0' : '') + (n + 1); };

		function show(next, dir) {
			if (!total) { return; }
			next = (next + total) % total;
			if (next === index) { return; }
			var from = slides[index];
			var to = slides[next];
			from.classList.remove('is-active');
			from.setAttribute('aria-hidden', 'true');
			to.classList.add('is-active');
			to.removeAttribute('aria-hidden');
			var img = to.querySelector('img');
			if (img && img.loading === 'lazy') { img.loading = 'eager'; }

			if (gsap && !reduceMotion) {
				gsap.killTweensOf([from, to]);
				gsap.set(from, { opacity: 1, visibility: 'visible' });
				gsap.to(from, { opacity: 0, x: dir * -40, duration: 0.45, ease: 'power2.in', onComplete: function () { gsap.set(from, { clearProps: 'all' }); } });
				gsap.fromTo(to, { opacity: 0, x: dir * 60 }, { opacity: 1, x: 0, duration: 0.7, ease: 'expo.out', clearProps: 'transform' });
			}
			index = next;
			update();
		}

		function update() {
			currents.forEach(function (el) { el.textContent = pad(index); });
			if (progress) { progress.style.transform = 'scaleX(' + ((index + 1) / total) + ')'; }
			thumbs.forEach(function (t) {
				var on = parseInt(t.getAttribute('data-pp-thumb'), 10) === index;
				t.classList.toggle('is-active', on);
				if (on) { t.setAttribute('aria-current', 'true'); } else { t.removeAttribute('aria-current'); }
			});
			// Preload the next screenshot.
			var n = slides[(index + 1) % total];
			var nimg = n && n.querySelector('img');
			if (nimg && nimg.loading === 'lazy') { nimg.loading = 'eager'; }
		}

		thumbs.forEach(function (t) {
			t.addEventListener('click', function () {
				var i = parseInt(t.getAttribute('data-pp-thumb'), 10);
				show(i, i > index ? 1 : -1);
			});
		});
		document.querySelectorAll('[data-pp-prev]').forEach(function (b) { b.addEventListener('click', function () { show(index - 1, -1); }); });
		document.querySelectorAll('[data-pp-next]').forEach(function (b) { b.addEventListener('click', function () { show(index + 1, 1); }); });

		stage.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') { e.preventDefault(); show(index + 1, 1); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); show(index - 1, -1); }
			if (e.key === 'Enter') { openLightbox(index); }
		});

		// Swipe (touch / pen / mouse drag).
		var startX = null;
		stage.addEventListener('pointerdown', function (e) { startX = e.clientX; });
		stage.addEventListener('pointerup', function (e) {
			if (startX === null) { return; }
			var dx = e.clientX - startX;
			startX = null;
			if (Math.abs(dx) > 40) {
				show(index + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1);
			} else if (!e.target.closest('button')) {
				openLightbox(index);
			}
		});

		/* Lightbox */
		var lb = document.querySelector('[data-pp-lightbox]');
		var lbMedia = lb ? lb.querySelector('[data-pp-lightbox-media]') : null;
		var lbCount = lb ? lb.querySelector('[data-pp-lb-current]') : null;
		var lbArrows = lb ? lb.querySelector('.pp-lightbox__arrows') : null;
		var lbIndex = 0;
		var lastFocus = null;

		function lbShow(i) {
			lbIndex = (i + total) % total;
			var src = slides[lbIndex].getAttribute('data-full');
			lbMedia.innerHTML = '';
			var img = document.createElement('img');
			img.src = src;
			img.alt = '';
			lbMedia.appendChild(img);
			if (lbCount) { lbCount.textContent = pad(lbIndex); }
			if (lbArrows) { lbArrows.hidden = total < 2; }
			if (gsap && !reduceMotion) { gsap.fromTo(img, { opacity: 0, scale: 0.97 }, { opacity: 1, scale: 1, duration: 0.5, ease: 'expo.out' }); }
		}

		function lbOpen() {
			lastFocus = document.activeElement;
			lb.hidden = false;
			stopScroll();
			var close = lb.querySelector('[data-pp-lb-close]');
			if (close) { close.focus(); }
		}

		function openLightbox(i) {
			if (!lb || !total) { return; }
			lbShow(i);
			lbOpen();
		}

		function openVideo(type, src) {
			if (!lb) { return; }
			lbMedia.innerHTML = '';
			if (type === 'youtube') {
				var f = document.createElement('iframe');
				f.src = src;
				f.title = 'Account video';
				f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
				f.allowFullscreen = true;
				f.referrerPolicy = 'strict-origin-when-cross-origin';
				lbMedia.appendChild(f);
			} else {
				var v = document.createElement('video');
				v.src = src;
				v.controls = true;
				v.autoplay = true;
				v.playsInline = true;
				lbMedia.appendChild(v);
			}
			if (lbCount) { lbCount.textContent = 'Video'; }
			if (lbArrows) { lbArrows.hidden = true; }
			lbOpen();
		}

		function lbClose() {
			if (!lb) { return; }
			lb.hidden = true;
			lbMedia.innerHTML = ''; // stops any playing video
			startScroll();
			if (lastFocus) { lastFocus.focus(); }
		}

		document.querySelectorAll('[data-pp-open]').forEach(function (b) {
			b.addEventListener('click', function (e) {
				e.stopPropagation();
				var v = b.getAttribute('data-pp-open');
				openLightbox(v === 'current' ? index : parseInt(v, 10) || 0);
			});
		});
		document.querySelectorAll('[data-pp-video]').forEach(function (b) {
			b.addEventListener('click', function () { openVideo(b.getAttribute('data-type'), b.getAttribute('data-src')); });
		});

		if (lb) {
			lb.querySelector('[data-pp-lb-prev]').addEventListener('click', function () { lbShow(lbIndex - 1); });
			lb.querySelector('[data-pp-lb-next]').addEventListener('click', function () { lbShow(lbIndex + 1); });
			lb.querySelector('[data-pp-lb-close]').addEventListener('click', lbClose);
			lb.addEventListener('click', function (e) { if (e.target === lb || e.target === lbMedia) { lbClose(); } });
			document.addEventListener('keydown', function (e) {
				if (lb.hidden) { return; }
				if (e.key === 'Escape') { lbClose(); }
				if (e.key === 'ArrowRight' && !lbArrows.hidden) { lbShow(lbIndex + 1); }
				if (e.key === 'ArrowLeft' && !lbArrows.hidden) { lbShow(lbIndex - 1); }
				if (e.key === 'Tab') {
					var f = lb.querySelectorAll('button:not([hidden]), iframe, video');
					var list = Array.prototype.filter.call(f, function (el) { return el.offsetParent !== null; });
					if (!list.length) { return; }
					var first = list[0];
					var last = list[list.length - 1];
					if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
					else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
				}
			});
		}

		// "Back" goes back in history when the visitor came from this site.
		var back = document.querySelector('[data-pp-back]');
		if (back && document.referrer && document.referrer.indexOf(window.location.origin) === 0 && window.history.length > 1) {
			back.addEventListener('click', function (e) { e.preventDefault(); window.history.back(); });
		}

		update();
	}

	/* ---------------- Cart drawer (WooCommerce mini-cart) ---------------- */
	function initCartDrawer() {
		var drawer = document.querySelector('[data-cart-drawer]');
		var lastFocus = null;
		var closeTimer = null;

		function inCartIds() {
			var ids = {};
			document.querySelectorAll('.widget_shopping_cart_content .remove_from_cart_button[data-product_id]').forEach(function (a) {
				ids[a.getAttribute('data-product_id')] = true;
			});
			return ids;
		}

		// Buttons show "In cart" for accounts already in the cart (sold one at a time).
		function syncButtons() {
			if (!drawer) { return; }
			var ids = inCartIds();
			document.querySelectorAll('a.ffs-atc[data-product_id]').forEach(function (b) {
				var on = !!ids[b.getAttribute('data-product_id')];
				b.classList.toggle('is-in-cart', on);
				b.classList.remove('loading');
				if (!on) { b.classList.remove('added'); }
			});
		}

		function open() {
			if (!drawer || !drawer.hidden && drawer.classList.contains('is-open')) { return; }
			clearTimeout(closeTimer);
			lastFocus = document.activeElement;
			drawer.hidden = false;
			// Next frame so the slide-in transition runs.
			requestAnimationFrame(function () {
				requestAnimationFrame(function () { drawer.classList.add('is-open'); });
			});
			stopScroll();
			var closeBtn = drawer.querySelector('.cart-drawer__close');
			if (closeBtn) { setTimeout(function () { closeBtn.focus(); }, 60); }
		}

		function close() {
			if (!drawer || drawer.hidden) { return; }
			drawer.classList.remove('is-open');
			startScroll();
			closeTimer = setTimeout(function () { drawer.hidden = true; }, reduceMotion ? 0 : 450);
			if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
		}

		if (drawer) {
			// Header cart icon opens the drawer (link still works without JS).
			document.querySelectorAll('[data-cart-open]').forEach(function (a) {
				a.addEventListener('click', function (e) { e.preventDefault(); open(); });
			});
			drawer.addEventListener('click', function (e) {
				if (e.target.closest('[data-cart-close]')) { close(); }
			});
			document.addEventListener('keydown', function (e) {
				if (drawer.hidden) { return; }
				if (e.key === 'Escape') { close(); }
				if (e.key === 'Tab') {
					var items = Array.prototype.filter.call(
						drawer.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'),
						function (el) { return el.offsetParent !== null; }
					);
					if (!items.length) { return; }
					var first = items[0];
					var last = items[items.length - 1];
					if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
					else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
				}
			});

			// An account that is already in the cart can't be added twice:
			// open the drawer instead of sending a request WooCommerce would reject.
			document.addEventListener('click', function (e) {
				var btn = e.target.closest('a.ffs-atc.is-in-cart');
				if (!btn) { return; }
				e.preventDefault();
				e.stopImmediatePropagation();
				open();
			}, true);
		}

		// WooCommerce events (jQuery).
		var $ = window.jQuery;
		if ($) {
			$(document.body)
				.on('added_to_cart', function (e, fragments, hash, $button) {
					syncButtons();
					if ($button && $button.length) { $button.addClass('is-in-cart'); }
					open();
				})
				.on('removed_from_cart wc_fragments_refreshed wc_fragments_loaded', syncButtons)
				.on('ajax_request_not_sent.adding_to_cart', function (e, f, h, $button) {
					if ($button && $button.length) { $button.removeClass('loading'); }
				});
		}

		syncButtons();
	}

	/* ---------------- Store reviews: drawer + reviews page ---------------- */
	function initReviewsDrawer() {
		var cfg = window.FFSTORE_REVIEWS || {};
		var t = cfg.i18n || {};
		var drawer = document.querySelector('[data-rv-drawer]');
		var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
		var starSvg = '<svg class="icon icon--star" width="12" height="12" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>';
		var stars = function (n) {
			var out = '<span class="stars" role="img" aria-label="' + n + ' ' + esc(t.stars || 'out of 5 stars') + '">';
			for (var i = 1; i <= 5; i++) { out += '<span class="' + (i <= n ? 'is-on' : '') + '">' + starSvg + '</span>'; }
			return out + '</span>';
		};
		var initials = function (name) {
			return String(name).trim().split(/\s+/).slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || '?';
		};
		var fetchPage = function (page, perPage) {
			return fetch(cfg.api + '?page=' + page + '&per_page=' + perPage, { credentials: 'same-origin' }).then(function (r) {
				if (!r.ok) { throw new Error('http ' + r.status); }
				return r.json();
			});
		};

		/* Reviews page: load more */
		var grid = document.querySelector('[data-rp-grid]');
		var rpMore = document.querySelector('[data-rp-more]');
		if (grid && rpMore && cfg.api) {
			rpMore.addEventListener('click', function () {
				var next = parseInt(grid.getAttribute('data-page'), 10) + 1;
				rpMore.disabled = true;
				fetchPage(next, 9).then(function (data) {
					data.items.forEach(function (r) {
						var fig = document.createElement('figure');
						fig.className = 'review-card';
						fig.innerHTML = '<div class="review-card__top"><span class="avatar" aria-hidden="true">' + esc(initials(r.name)) + '</span>' + stars(r.rating) +
							(r.verified ? '<span class="chip chip--sm">' + esc(t.verified) + '</span>' : '') + '</div>' +
							'<blockquote class="review-card__text">' + esc(r.text) + '</blockquote>' +
							(r.reply ? '<div class="review-card__reply"><strong>' + esc(t.reply) + '</strong> ' + esc(r.reply) + '</div>' : '') +
							'<figcaption class="review-card__name">' + esc(r.name) + '</figcaption>';
						grid.appendChild(fig);
					});
					grid.setAttribute('data-page', String(next));
					rpMore.disabled = false;
					if (next >= data.pages) { rpMore.parentElement.hidden = true; }
				}).catch(function () { rpMore.disabled = false; });
			});
		}

		if (!drawer) { return; }

		var list = drawer.querySelector('[data-rv-list]');
		var more = drawer.querySelector('[data-rv-more]');
		var writeBox = drawer.querySelector('[data-rv-write]');
		var writeBtn = drawer.querySelector('[data-rv-write-toggle]');
		var form = drawer.querySelector('[data-rv-form]');
		var page = 0;
		var pages = 1;
		var loaded = false;
		var lastFocus = null;
		var closeTimer = null;

		function renderItems(items, append) {
			if (!append) { list.innerHTML = ''; }
			if (!items.length && !append) {
				list.innerHTML = '<li class="rv-empty">' + esc(t.empty) + '</li>';
				return;
			}
			items.forEach(function (r) {
				var li = document.createElement('li');
				li.className = 'rv-item';
				li.innerHTML = '<div class="rv-item__top"><span class="avatar" aria-hidden="true">' + esc(initials(r.name)) + '</span>' +
					'<span><span class="rv-item__name">' + esc(r.name) + '</span><br>' + stars(r.rating) + '</span>' +
					(r.verified ? '<span class="chip chip--sm">' + esc(t.verified) + '</span>' : '') + '</div>' +
					'<p class="rv-item__text">' + esc(r.text) + '</p>' +
					(r.reply ? '<div class="rv-item__reply"><strong>' + esc(t.reply) + '</strong>' + esc(r.reply) + '</div>' : '');
				list.appendChild(li);
			});
		}

		function load(next) {
			if (!cfg.api) { return; }
			if (!next) { list.innerHTML = '<li class="rv-skel"></li><li class="rv-skel"></li><li class="rv-skel"></li>'; }
			more.disabled = true;
			fetchPage(next ? page + 1 : 1, 8).then(function (data) {
				page = next ? page + 1 : 1;
				pages = data.pages || 1;
				renderItems(data.items || [], !!next);
				more.hidden = page >= pages;
				more.disabled = false;
				loaded = true;
			}).catch(function () {
				if (!next) { list.innerHTML = '<li class="rv-empty">' + esc(t.error) + '</li>'; }
				more.disabled = false;
			});
		}

		function loadMine() {
			if (!form || !cfg.loggedIn) { return; }
			fetch(cfg.api + '/me', { credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } })
				.then(function (r) { return r.ok ? r.json() : null; })
				.then(function (mine) {
					var note = form.querySelector('[data-rv-mine]');
					if (!mine || !mine.exists || !note) { return; }
					note.hidden = false;
					note.textContent = mine.status === 'approved' ? t.approved : t.pending;
					var radio = form.querySelector('input[name="rating"][value="' + mine.rating + '"]');
					if (radio) { radio.checked = true; }
					var ta = form.querySelector('textarea');
					if (ta && !ta.value) { ta.value = mine.text; ta.dispatchEvent(new Event('input')); }
				}).catch(function () {});
		}

		function toggleWrite(show) {
			if (!writeBox) { return; }
			show = typeof show === 'boolean' ? show : writeBox.hidden;
			writeBox.hidden = !show;
			if (writeBtn) { writeBtn.setAttribute('aria-expanded', String(show)); }
			if (show) {
				var focusEl = writeBox.querySelector('textarea, input:not([type=hidden]):not([tabindex="-1"])');
				if (focusEl) { setTimeout(function () { focusEl.focus(); }, 80); }
			}
		}

		function open(mode) {
			clearTimeout(closeTimer);
			lastFocus = document.activeElement;
			drawer.hidden = false;
			requestAnimationFrame(function () { requestAnimationFrame(function () { drawer.classList.add('is-open'); }); });
			stopScroll();
			if (!loaded) { load(false); loadMine(); }
			if (mode === 'write') { toggleWrite(true); }
			else { var c = drawer.querySelector('.rv-drawer__close'); if (c) { setTimeout(function () { c.focus(); }, 60); } }
		}

		function close() {
			if (drawer.hidden) { return; }
			drawer.classList.remove('is-open');
			startScroll();
			closeTimer = setTimeout(function () { drawer.hidden = true; }, reduceMotion ? 0 : 450);
			if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
		}

		document.addEventListener('click', function (e) {
			var opener = e.target.closest('[data-rv-open]');
			if (opener) { e.preventDefault(); open(opener.getAttribute('data-rv-open')); }
		});
		drawer.addEventListener('click', function (e) {
			if (e.target.closest('[data-rv-close]')) { close(); }
		});
		document.addEventListener('keydown', function (e) {
			if (drawer.hidden) { return; }
			if (e.key === 'Escape') { close(); }
			if (e.key === 'Tab') {
				var items = Array.prototype.filter.call(
					drawer.querySelectorAll('a[href], button:not([disabled]), input:not([type=hidden]):not([tabindex="-1"]), textarea, select'),
					function (el) { return el.offsetParent !== null; }
				);
				if (!items.length) { return; }
				if (e.shiftKey && document.activeElement === items[0]) { e.preventDefault(); items[items.length - 1].focus(); }
				else if (!e.shiftKey && document.activeElement === items[items.length - 1]) { e.preventDefault(); items[0].focus(); }
			}
		});
		if (writeBtn) { writeBtn.addEventListener('click', function () { toggleWrite(); }); }
		if (more) { more.addEventListener('click', function () { load(true); }); }

		// Login / register tabs.
		drawer.querySelectorAll('[data-rv-tab]').forEach(function (tab) {
			tab.addEventListener('click', function () {
				drawer.querySelectorAll('[data-rv-tab]').forEach(function (x) {
					var on = x === tab;
					x.classList.toggle('is-active', on);
					x.setAttribute('aria-selected', on ? 'true' : 'false');
					var panel = document.getElementById(x.getAttribute('data-rv-tab'));
					if (panel) { panel.hidden = !on; }
				});
			});
		});

		// Write form.
		if (form) {
			var ta = form.querySelector('textarea');
			var count = form.querySelector('[data-rv-count]');
			var msg = form.querySelector('[data-rv-msg]');
			var submit = form.querySelector('[type="submit"]');
			ta.addEventListener('input', function () { count.textContent = ta.value.length + ' / ' + cfg.maxLen; });

			form.addEventListener('submit', function (e) {
				e.preventDefault();
				var text = ta.value.trim();
				var ratingEl = form.querySelector('input[name="rating"]:checked');
				msg.className = 'rv-form__msg';
				if (text.length < cfg.minLen) {
					msg.classList.add('is-err');
					msg.textContent = 'Please write at least ' + cfg.minLen + ' characters.';
					ta.focus();
					return;
				}
				submit.disabled = true;
				fetch(cfg.api, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
					body: JSON.stringify({
						rating: ratingEl ? parseInt(ratingEl.value, 10) : 5,
						text: text,
						website: (form.querySelector('[name="website"]') || {}).value || ''
					})
				}).then(function (r) {
					return r.json().then(function (body) { return { ok: r.ok, body: body }; });
				}).then(function (res) {
					submit.disabled = false;
					if (!res.ok) {
						msg.classList.add('is-err');
						msg.textContent = (res.body && res.body.message) || t.error;
						return;
					}
					msg.classList.add('is-ok');
					msg.textContent = res.body.message || t.pending;
					var note = form.querySelector('[data-rv-mine]');
					if (note) { note.hidden = false; note.textContent = t.pending; }
				}).catch(function () {
					submit.disabled = false;
					msg.classList.add('is-err');
					msg.textContent = t.error;
				});
			});
		}

		// Open automatically: ?reviews=open|write, or after a failed sign-in in the drawer.
		var params = new URLSearchParams(window.location.search);
		var auto = params.get('reviews') || drawer.getAttribute('data-rv-autoopen');
		if (auto) {
			open(auto === 'write' ? 'write' : '');
			if (params.get('reviews') && window.history.replaceState) {
				params.delete('reviews');
				var qs = params.toString();
				window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
			}
		}
	}

	/* ---------------- Shop filter drawer ---------------- */
	function initFilterDrawer() {
		var drawer = document.querySelector('[data-filter-drawer]');
		if (!drawer) { return; }
		var form = drawer.querySelector('[data-filter-form]');
		var lastFocus = null;
		var timer = null;

		function open(e) {
			if (e) { e.preventDefault(); }
			clearTimeout(timer);
			lastFocus = document.activeElement;
			drawer.hidden = false;
			requestAnimationFrame(function () { requestAnimationFrame(function () { drawer.classList.add('is-open'); }); });
			stopScroll();
			var first = drawer.querySelector('.cart-drawer__close');
			if (first) { setTimeout(function () { first.focus(); }, 60); }
		}
		function close() {
			if (drawer.hidden) { return; }
			drawer.classList.remove('is-open');
			startScroll();
			timer = setTimeout(function () { drawer.hidden = true; }, reduceMotion ? 0 : 450);
			if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
		}

		document.querySelectorAll('[data-filter-open]').forEach(function (b) { b.addEventListener('click', open); });
		drawer.addEventListener('click', function (e) { if (e.target.closest('[data-filter-close]')) { close(); } });
		document.addEventListener('keydown', function (e) { if (!drawer.hidden && e.key === 'Escape') { close(); } });

		// Short, shareable URLs: ffs_bundle=a,b and no empty fields.
		if (form && window.URLSearchParams && window.FormData) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				var data = new FormData(form);
				var out = new URLSearchParams();
				var multi = {};
				data.forEach(function (value, name) {
					value = String(value).trim();
					if (!value) { return; }
					if (name.slice(-2) === '[]') {
						name = name.slice(0, -2);
						(multi[name] = multi[name] || []).push(value);
					} else {
						out.set(name, value);
					}
				});
				Object.keys(multi).forEach(function (k) { out.set(k, multi[k].join(',')); });
				var qs = out.toString();
				window.location.href = form.getAttribute('action').split('?')[0] + (qs ? '?' + qs : '');
			});
		}
	}

	/* ---------------- Account login card: show / copy ---------------- */
	function initDelivery() {
		document.addEventListener('click', function (e) {
			var show = e.target.closest('[data-ffs-show]');
			if (show) {
				var field = document.getElementById(show.getAttribute('data-ffs-show'));
				if (!field) { return; }
				var visible = field.type === 'text';
				field.type = visible ? 'password' : 'text';
				show.setAttribute('aria-pressed', visible ? 'false' : 'true');
				var label = show.querySelector('span');
				if (label) { label.textContent = visible ? 'Show' : 'Hide'; }
				return;
			}
			var copy = e.target.closest('[data-ffs-copy]');
			if (!copy) { return; }
			var input = document.getElementById(copy.getAttribute('data-ffs-copy'));
			if (!input) { return; }
			var done = function () {
				copy.classList.add('is-done');
				var span = copy.querySelector('span');
				var old = span ? span.textContent : '';
				if (span) { span.textContent = 'Copied'; }
				setTimeout(function () { copy.classList.remove('is-done'); if (span) { span.textContent = old; } }, 1600);
			};
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(input.value).then(done).catch(function () {});
			} else {
				var type = input.type;
				input.type = 'text';
				input.select();
				try { document.execCommand('copy'); done(); } catch (err) { /* user can still select the text */ }
				input.type = type;
				window.getSelection().removeAllRanges();
			}
		});
	}

	/* ---------------- Boot ---------------- */
	function boot() {
		initLenis();
		initHeader();
		initMobileNav();
		initSearch();
		initReviews();
		initVideos();
		initProductGallery();
		initCartDrawer();
		initReviewsDrawer();
		initFilterDrawer();
		initDelivery();

		if (reduceMotion || !window.gsap) {
			root.classList.remove('js-motion');
			return;
		}
		var start = function () {
			try {
				initAnimations();
			} catch (err) {
				root.classList.remove('js-motion');
				if (window.console) { window.console.error(err); }
			}
		};
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(start);
		} else {
			start();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
