/*!
 * Jona Radio front-end.
 *
 * 1. Player: one global <audio> element (in the footer, outside the swapped area).
 *    It starts only after a user gesture, never claims "live" until the browser
 *    reports actual playback, retries a bounded number of times, then offers a
 *    manual retry.
 * 2. Navigation: internal links and GET forms load the next page with fetch and
 *    swap #jona-app, so playback continues. Any failure falls back to a normal
 *    page load.
 * 3. Page behaviours: mobile menu, schedule tabs, current-show highlight,
 *    now/next refresh, share/copy, contact form, analytics events.
 */
(function () {
	'use strict';

	var cfg = window.JonaRadio || {};
	var t = cfg.i18n || {};
	var root = document.documentElement;

	/* ------------------------------------------------------------ analytics */
	// Only event names and non-personal parameters. Never form contents.
	function track(name, params) {
		params = params || {};
		try {
			document.dispatchEvent(new CustomEvent('jona:track', { detail: { name: name, params: params } }));
			if (cfg.analytics && typeof window.gtag === 'function') {
				window.gtag('event', name, params);
			}
		} catch (e) { /* analytics must never break the site */ }
	}

	function announce(msg) {
		var el = document.getElementById('jona-announcer');
		if (!el) { return; }
		el.textContent = '';
		window.setTimeout(function () { el.textContent = msg; }, 60);
	}

	function fmt(str, value) { return String(str || '').replace('%s', value); }

	function apiGet(path) {
		return fetch((cfg.api || '/wp-json/jona/v1/') + path, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
			.then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); });
	}

	/* --------------------------------------------------------------- player */
	var Player = (function () {
		var audio = document.getElementById('jona-audio');
		var MAX_RETRIES = 3;
		var CONNECT_TIMEOUT = 15000;
		var state = 'idle';
		var mode = 'live';           // 'live' | 'item'
		var item = null;             // { src, title, kind, id }
		var retries = 0;
		var retryTimer = null;
		var connectTimer = null;
		var countdownTimer = null;
		var listenStart = 0;
		var userPaused = false;
		var scheduled = { current: null, next: null };
		var nowPlaying = null;

		if (!audio) { return null; }

		var stored = parseFloat(localStorage.getItem('jona-volume'));
		audio.volume = isNaN(stored) ? 0.8 : Math.min(1, Math.max(0, stored));
		audio.muted = localStorage.getItem('jona-muted') === '1';

		if (!cfg.streamUrl) { state = 'unavailable'; }

		function setState(next, detail) {
			state = next;
			root.setAttribute('data-jona-state', next);
			var player = document.getElementById('jona-player');
			if (player) { player.setAttribute('data-state', next); }
			render(detail);
		}

		function statusText() {
			if (state === 'live') { return t.live; }
			if (state === 'playing') { return t.playing; }
			if (state === 'connecting') { return t.connecting; }
			if (state === 'buffering') { return t.buffering; }
			if (state === 'paused') { return t.paused; }
			if (state === 'error') { return t.error; }
			if (state === 'offline') { return t.offline; }
			if (state === 'unavailable') { return t.unavailable; }
			return t.idle;
		}

		function isActive() { return ['live', 'playing', 'connecting', 'buffering'].indexOf(state) !== -1; }

		function subText() {
			if (mode === 'item' && item) { return cfg.stationName || ''; }
			if (nowPlaying && state === 'live') {
				return t.onAir + ' : ' + [nowPlaying.artist, nowPlaying.title].filter(Boolean).join(' — ');
			}
			if (scheduled.current && scheduled.current.program) {
				return scheduled.current.program.title + ' · ' + t.scheduled;
			}
			if (scheduled.next && scheduled.next.program) {
				return t.next + ' : ' + scheduled.next.program.title + ' (' + scheduled.next.local.start + ') · ' + t.scheduled;
			}
			return '';
		}

		// Updates every control on the page (player bar + any page controls).
		function render(detail) {
			var active = isActive();
			var label = active ? t.pause : (mode === 'item' && item ? t.playItem : t.play);
			document.querySelectorAll('[data-player-status]').forEach(function (el) {
				el.textContent = detail || statusText();
			});
			document.querySelectorAll('[data-player-title]').forEach(function (el) {
				el.textContent = mode === 'item' && item ? item.title : (cfg.stationName || '');
			});
			document.querySelectorAll('[data-player-sub]').forEach(function (el) { el.textContent = subText(); });
			document.querySelectorAll('[data-jona-play]').forEach(function (btn) {
				btn.setAttribute('aria-pressed', active && mode === 'live' ? 'true' : 'false');
				// Without a stream, only the player and the live card are disabled;
				// other "Écouter" buttons lead to /direct, which explains the situation.
				btn.disabled = !cfg.streamUrl && !!btn.closest('#jona-player, [data-live-card]');
				var txt = btn.querySelector('[data-play-text]');
				if (txt) { txt.textContent = active && mode === 'live' ? t.pause : t.play; }
				var sr = btn.querySelector('[data-play-label]');
				if (sr) { sr.textContent = label; }
				if (btn.classList.contains('player__play')) {
					btn.setAttribute('aria-pressed', active ? 'true' : 'false');
					btn.disabled = !cfg.streamUrl && !(mode === 'item' && item);
				}
			});
			document.querySelectorAll('[data-jona-play-item]').forEach(function (btn) {
				var playingThis = mode === 'item' && item && item.src === btn.getAttribute('data-src') && active;
				btn.setAttribute('aria-pressed', playingThis ? 'true' : 'false');
			});
			document.querySelectorAll('[data-jona-retry]').forEach(function (btn) {
				btn.hidden = !(state === 'error' || state === 'offline');
			});
			document.querySelectorAll('[data-player-help]').forEach(function (el) {
				if (state === 'error') { el.textContent = t.errorHelp; el.hidden = false; }
				else if (state === 'unavailable') { el.hidden = false; }
				else { el.hidden = true; }
			});
			document.querySelectorAll('[data-now-playing]').forEach(function (el) {
				if (nowPlaying && state === 'live') {
					el.textContent = t.onAir + ' : ' + [nowPlaying.artist, nowPlaying.title].filter(Boolean).join(' — ');
					el.hidden = false;
				} else { el.hidden = true; }
			});
			var mute = document.querySelector('[data-jona-mute]');
			if (mute) {
				mute.setAttribute('aria-pressed', audio.muted ? 'true' : 'false');
				var ml = mute.querySelector('[data-mute-label]');
				if (ml) { ml.textContent = audio.muted ? t.unmute : t.mute; }
			}
			var vol = document.querySelector('[data-jona-volume]');
			if (vol && document.activeElement !== vol) { vol.value = Math.round(audio.volume * 100); }
		}

		function clearTimers() {
			window.clearTimeout(retryTimer);
			window.clearTimeout(connectTimer);
			window.clearInterval(countdownTimer);
		}

		function source() {
			if (mode === 'item' && item) { return item.src; }
			// A fresh URL on each (re)connection avoids replaying a stale buffer.
			var sep = cfg.streamUrl.indexOf('?') === -1 ? '?' : '&';
			return cfg.streamUrl + sep + '_=' + Date.now();
		}

		function start() {
			if (mode === 'live' && !cfg.streamUrl) { setState('unavailable'); return; }
			if (!navigator.onLine) { setState('offline'); return; }
			clearTimers();
			userPaused = false;
			setState('connecting');
			audio.src = source();
			audio.load();
			connectTimer = window.setTimeout(function () { fail('timeout'); }, CONNECT_TIMEOUT);
			var p = audio.play();
			if (p && typeof p.catch === 'function') {
				p.catch(function (err) {
					// NotAllowedError: the browser refused autoplay; wait for another tap.
					if (err && err.name === 'NotAllowedError') { clearTimers(); setState('idle'); return; }
					if (err && err.name === 'AbortError') { return; }
					fail(err && err.name);
				});
			}
		}

		function stopListening() {
			if (listenStart) {
				var seconds = Math.round((Date.now() - listenStart) / 1000);
				listenStart = 0;
				if (seconds >= 5) { track('listening_duration', { seconds: seconds, mode: mode }); }
			}
		}

		function pause() {
			userPaused = true;
			clearTimers();
			stopListening();
			audio.pause();
			if (mode === 'live') {
				// Drop the connection so resuming returns to the live point.
				audio.removeAttribute('src');
				audio.load();
			}
			setState('paused');
			track(mode === 'live' ? 'radio_pause' : 'episode_pause', item ? { content_id: item.id } : {});
		}

		function fail(reason) {
			clearTimers();
			stopListening();
			if (userPaused) { return; }
			if (!navigator.onLine) { setState('offline'); return; }
			if (retries < MAX_RETRIES) {
				retries += 1;
				var wait = Math.pow(2, retries); // 2s, 4s, 8s
				var left = wait;
				setState('buffering', fmt(t.retrying, left));
				countdownTimer = window.setInterval(function () {
					left -= 1;
					if (left > 0) { render(fmt(t.retrying, left)); }
				}, 1000);
				retryTimer = window.setTimeout(start, wait * 1000);
				return;
			}
			audio.removeAttribute('src');
			audio.load();
			setState('error');
			announce(t.errorHelp);
			track('radio_error', { reason: String(reason || 'unknown').slice(0, 40), mode: mode });
		}

		audio.addEventListener('playing', function () {
			clearTimers();
			retries = 0;
			if (!listenStart) { listenStart = Date.now(); }
			// "Live" is shown only now: the browser is actually playing the stream.
			setState(mode === 'live' ? 'live' : 'playing');
			if (mode === 'live') { refreshLive(); }
		});
		audio.addEventListener('waiting', function () {
			if (isActive()) { setState('buffering'); }
		});
		audio.addEventListener('stalled', function () {
			if (state === 'live' || state === 'playing') {
				setState('buffering');
				window.clearTimeout(connectTimer);
				connectTimer = window.setTimeout(function () { fail('stalled'); }, CONNECT_TIMEOUT);
			}
		});
		audio.addEventListener('error', function () {
			if (!userPaused && audio.getAttribute('src')) { fail('media_error'); }
		});
		audio.addEventListener('ended', function () {
			if (mode === 'live') { fail('ended'); }
			else { stopListening(); setState('paused'); }
		});
		audio.addEventListener('volumechange', function () {
			localStorage.setItem('jona-volume', String(audio.volume));
			localStorage.setItem('jona-muted', audio.muted ? '1' : '0');
			render();
		});
		window.addEventListener('offline', function () {
			if (isActive()) { clearTimers(); stopListening(); setState('offline'); }
		});
		window.addEventListener('online', function () {
			if (state === 'offline' && !userPaused) { retries = 0; start(); }
		});
		window.addEventListener('pagehide', stopListening);

		function setMediaSession() {
			if (!('mediaSession' in navigator)) { return; }
			try {
				navigator.mediaSession.metadata = new window.MediaMetadata({
					title: mode === 'item' && item ? item.title : (cfg.stationName || ''),
					artist: mode === 'item' ? (cfg.stationName || '') : (cfg.slogan || ''),
					artwork: cfg.artwork ? [{ src: cfg.artwork, sizes: '512x512' }] : []
				});
				navigator.mediaSession.setActionHandler('play', function () { toggle(true); });
				navigator.mediaSession.setActionHandler('pause', function () { toggle(false); });
			} catch (e) { /* optional API */ }
		}

		function toggle(force) {
			var shouldPlay = typeof force === 'boolean' ? force : !isActive();
			if (shouldPlay) {
				retries = 0;
				start();
				setMediaSession();
				track(mode === 'live' ? 'radio_play' : 'episode_play', item ? { content_id: item.id, content_type: item.kind } : {});
			} else {
				pause();
			}
		}

		function playLive() {
			if (mode !== 'live') { stopListening(); mode = 'live'; item = null; audio.pause(); }
			toggle();
		}

		function playItem(next) {
			if (mode === 'item' && item && item.src === next.src) { toggle(); return; }
			stopListening();
			audio.pause();
			mode = 'item';
			item = next;
			toggle(true);
		}

		function refreshSchedule() {
			return apiGet('schedule/current').then(function (res) {
				scheduled = res.data || scheduled;
				render();
				return scheduled;
			}).catch(function () { return scheduled; });
		}

		function refreshLive() {
			if (mode !== 'live' || state !== 'live') { return; }
			apiGet('live').then(function (res) {
				var d = res.data || {};
				nowPlaying = d.source === 'stream_metadata' && d.now_playing ? d.now_playing : null;
				if (d.scheduled) { scheduled = { current: d.scheduled.current, next: d.scheduled.next }; }
				render();
			}).catch(function () { nowPlaying = null; });
		}

		window.setInterval(refreshSchedule, 60000);
		window.setInterval(refreshLive, 30000);

		root.setAttribute('data-jona-state', state);
		render();
		refreshSchedule();

		return {
			playLive: playLive,
			playItem: playItem,
			retry: function () { retries = 0; start(); },
			render: render,
			audio: audio,
			isActive: isActive,
			schedule: function () { return scheduled; },
			refreshSchedule: refreshSchedule
		};
	})();

	/* ---------------------------------------------------- delegated clicks */
	document.addEventListener('click', function (e) {
		var el;
		if ((el = e.target.closest('[data-jona-play]'))) {
			e.preventDefault();
			if (!cfg.streamUrl) {
				if (cfg.liveUrl && location.href.split('#')[0] !== cfg.liveUrl) { navigate(cfg.liveUrl); }
				return;
			}
			if (Player) { Player.playLive(); }
			return;
		}
		if ((el = e.target.closest('[data-jona-play-item]'))) {
			e.preventDefault();
			if (Player) {
				Player.playItem({
					src: el.getAttribute('data-src'),
					title: el.getAttribute('data-title') || '',
					kind: el.getAttribute('data-kind') || 'item',
					id: el.getAttribute('data-id') || ''
				});
			}
			return;
		}
		if ((el = e.target.closest('[data-jona-retry]'))) {
			e.preventDefault();
			if (Player) { Player.retry(); }
			return;
		}
		if ((el = e.target.closest('[data-jona-mute]'))) {
			if (Player) { Player.audio.muted = !Player.audio.muted; }
			return;
		}
		if ((el = e.target.closest('[data-copy-link]'))) {
			e.preventDefault();
			share(el);
			return;
		}
		if ((el = e.target.closest('.menu-toggle'))) {
			toggleMenu();
			return;
		}
		if ((el = e.target.closest('[data-track]'))) {
			track(el.getAttribute('data-track'), { network: el.getAttribute('data-network') || '' });
		}
	});

	document.addEventListener('input', function (e) {
		if (e.target.matches('[data-jona-volume]') && Player) {
			Player.audio.volume = Math.min(1, Math.max(0, e.target.value / 100));
			if (Player.audio.muted && Player.audio.volume > 0) { Player.audio.muted = false; }
		}
	});

	function share(el) {
		var url = el.getAttribute('data-copy-link');
		var title = el.getAttribute('data-share-title') || document.title;
		var status = el.parentElement ? el.parentElement.querySelector('.share__status') : null;
		track('social_click', { network: 'share' });
		if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
			navigator.share({ title: title, url: url }).catch(function () {});
			return;
		}
		var done = function () {
			if (status) { status.textContent = t.copied; window.setTimeout(function () { status.textContent = ''; }, 2500); }
			else { announce(t.copied); }
		};
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(url).then(done).catch(function () { window.prompt('', url); });
		} else {
			window.prompt('', url);
		}
	}

	/* ------------------------------------------------------------ mobile menu */
	function toggleMenu(force) {
		var btn = document.querySelector('.menu-toggle');
		var menu = document.getElementById('mobile-menu');
		if (!btn || !menu) { return; }
		var open = typeof force === 'boolean' ? force : btn.getAttribute('aria-expanded') !== 'true';
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		menu.hidden = !open;
		if (open) {
			var first = menu.querySelector('a');
			if (first) { first.focus(); }
		}
	}
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			var btn = document.querySelector('.menu-toggle[aria-expanded="true"]');
			if (btn) { toggleMenu(false); btn.focus(); }
		}
	});

	/* -------------------------------------------------------- schedule tabs */
	function initTabs(scope) {
		scope.querySelectorAll('[data-tabs]').forEach(function (box) {
			var tabs = Array.prototype.slice.call(box.querySelectorAll('[role="tab"]'));
			var panels = tabs.map(function (tab) { return document.getElementById(tab.getAttribute('aria-controls')); });
			function select(i, focus) {
				tabs.forEach(function (tab, j) {
					var on = i === j;
					tab.setAttribute('aria-selected', on ? 'true' : 'false');
					tab.tabIndex = on ? 0 : -1;
					if (panels[j]) { panels[j].hidden = !on; }
				});
				if (focus) { tabs[i].focus(); }
				tabs[i].scrollIntoView({ block: 'nearest', inline: 'nearest' });
			}
			var initial = tabs.findIndex(function (tab) { return tab.getAttribute('aria-selected') === 'true'; });
			box.classList.add('is-enhanced');
			select(initial < 0 ? 0 : initial, false);
			tabs.forEach(function (tab, i) {
				tab.addEventListener('click', function () { select(i, false); });
				tab.addEventListener('keydown', function (e) {
					var k = e.key;
					if (k === 'ArrowRight' || k === 'ArrowLeft' || k === 'Home' || k === 'End') {
						e.preventDefault();
						var n = k === 'Home' ? 0 : k === 'End' ? tabs.length - 1 : (i + (k === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
						select(n, true);
					}
				});
			});
		});
	}

	// Highlights the slot scheduled now, from UTC timestamps (works on cached pages).
	function highlightSlots(scope) {
		var now = Math.floor(Date.now() / 1000);
		scope.querySelectorAll('.slot[data-start]').forEach(function (slot) {
			var on = now >= +slot.getAttribute('data-start') && now < +slot.getAttribute('data-end');
			slot.classList.toggle('is-now', on);
			var badge = slot.querySelector('.slot__now');
			if (badge) { badge.hidden = !on; }
		});
	}
	window.setInterval(function () { highlightSlots(document); }, 60000);

	/* --------------------------------------------------------- now / next */
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function renderNowNext(scope, data) {
		var boxes = scope.querySelectorAll('[data-now-next]');
		if (!boxes.length || !data) { return; }
		boxes.forEach(function (box) {
			var items = box.querySelectorAll('.now-next__item');
			['current', 'next'].forEach(function (key, i) {
				var el = items[i];
				var occ = data[key];
				if (!el) { return; }
				var label = el.querySelector('.now-next__label');
				var html = label ? label.outerHTML : '';
				if (occ && occ.program) {
					html += '<p class="now-next__title"><a href="' + esc(occ.program.url) + '">' + esc(occ.program.title) + '</a></p>' +
						'<p class="now-next__time"><time datetime="' + esc(occ.start) + '">' + esc(occ.local.start) + '</time>–<time datetime="' + esc(occ.end) + '">' + esc(occ.local.end) + '</time>' +
						(occ.program.presenters && occ.program.presenters.length ? ' · ' + esc(occ.program.presenters.join(', ')) : '') + '</p>';
				} else {
					var empty = el.querySelector('.now-next__title--empty');
					html += empty ? empty.outerHTML : '<p class="now-next__title now-next__title--empty">—</p>';
				}
				el.innerHTML = html;
			});
		});
	}

	/* --------------------------------------------------------- contact form */
	function initContact(scope) {
		var form = scope.querySelector('[data-contact-form]');
		if (!form) { return; }
		var status = scope.querySelector('[data-form-status]');
		var subject = form.querySelector('[data-subject]');
		var prayer = scope.querySelector('[data-prayer-note]');
		function syncPrayer() { if (prayer && subject) { prayer.hidden = subject.value !== 'prayer'; } }
		if (subject) { subject.addEventListener('change', syncPrayer); syncPrayer(); }

		function showErrors(errors) {
			form.querySelectorAll('.field__error').forEach(function (p) { p.hidden = true; p.textContent = ''; });
			form.querySelectorAll('[aria-invalid]').forEach(function (f) { f.removeAttribute('aria-invalid'); f.removeAttribute('aria-describedby'); });
			var first = null;
			Object.keys(errors || {}).forEach(function (key) {
				var field = form.querySelector('[name="' + key + '"]:not([type="hidden"])');
				var msg = form.querySelector('#err-' + key);
				if (field) {
					field.setAttribute('aria-invalid', 'true');
					field.setAttribute('aria-describedby', 'err-' + key);
					if (!first) { first = field; }
				}
				if (msg) { msg.textContent = errors[key]; msg.hidden = false; }
			});
			return first;
		}
		function setStatus(kind, msg) {
			if (!status) { return; }
			status.hidden = false;
			status.className = 'form-status form-status--' + kind;
			status.textContent = msg;
		}

		form.addEventListener('submit', function (e) {
			if (!window.fetch || !window.FormData) { return; }
			e.preventDefault();
			var btn = form.querySelector('[type="submit"]');
			btn.disabled = true;
			setStatus('info', t.sending);
			fetch(form.action, {
				method: 'POST',
				body: new FormData(form),
				credentials: 'same-origin',
				headers: { Accept: 'application/json' }
			}).then(function (r) {
				return r.json().catch(function () { return { ok: false, message: t.sendError }; });
			}).then(function (res) {
				if (res.ok) {
					form.reset();
					showErrors({});
					syncPrayer();
					setStatus('ok', res.message);
					status.focus();
					// Track the submission only, never its contents.
					track('contact_submit', {});
				} else {
					var first = showErrors(res.errors);
					setStatus('error', res.message || t.sendError);
					if (first) { first.focus(); } else { status.focus(); }
				}
			}).catch(function () {
				setStatus('error', t.sendError);
				status.focus();
			}).then(function () { btn.disabled = false; });
		});
	}

	/* ---------------------------------------------------------- page init */
	function initPage(scope, isNavigation) {
		initTabs(scope);
		highlightSlots(scope);
		initContact(scope);
		if (Player) {
			Player.render();
			renderNowNext(scope, Player.schedule());
			if (isNavigation) { Player.refreshSchedule().then(function (d) { renderNowNext(document, d); }); }
		}
		var view = scope.querySelector('[data-track-view]');
		if (view) { track(view.getAttribute('data-track-view'), { content_id: view.getAttribute('data-track-id') }); }
	}

	/* ---------------------------------------------- audio-preserving nav */
	var SKIP = /\.(pdf|jpe?g|png|gif|webp|avif|svg|mp3|m4a|aac|ogg|wav|zip|docx?|xlsx?|pptx?|ics|xml|txt)$/i;

	function canSwap(url) {
		if (!window.fetch || !window.DOMParser || !history.pushState) { return false; }
		if (url.origin !== location.origin) { return false; }
		var path = url.pathname;
		if (/^\/(wp-admin|wp-login\.php|wp-json|feed)/.test(path) || /\/wp-admin\//.test(path) || /\/feed\/?$/.test(path)) { return false; }
		if (SKIP.test(path)) { return false; }
		if (/[?&](preview|customize_changeset_uuid|action)=/.test(url.search)) { return false; }
		return true;
	}

	var navController = null;

	function navigate(url, opts) {
		opts = opts || {};
		var target = new URL(url, location.href);
		if (navController) { navController.abort(); }
		navController = window.AbortController ? new AbortController() : null;
		root.classList.add('is-loading');
		fetch(target.href, {
			credentials: 'same-origin',
			headers: { 'X-Jona-Navigation': '1', Accept: 'text/html' },
			signal: navController ? navController.signal : undefined
		}).then(function (r) {
			var type = r.headers.get('content-type') || '';
			if (type.indexOf('text/html') === -1) { throw new Error('not html'); }
			return r.text().then(function (html) { return { html: html, url: r.url || target.href }; });
		}).then(function (res) {
			var doc = new DOMParser().parseFromString(res.html, 'text/html');
			var next = doc.getElementById('jona-app');
			var current = document.getElementById('jona-app');
			if (!next || !current) { throw new Error('no app root'); }
			if (opts.push !== false) {
				history.pushState({ jona: true }, '', res.url + (target.hash || ''));
			}
			lastPath = location.pathname + location.search;
			current.replaceWith(document.importNode(next, true));
			document.title = next.getAttribute('data-title') || doc.title;
			document.body.className = next.getAttribute('data-body-class') || doc.body.className;
			syncHead(doc);
			root.classList.remove('is-loading');
			var fresh = document.getElementById('jona-app');
			if (target.hash && document.getElementById(decodeURIComponent(target.hash.slice(1)))) {
				document.getElementById(decodeURIComponent(target.hash.slice(1))).scrollIntoView();
			} else if (opts.scroll !== false) {
				window.scrollTo(0, 0);
			}
			var main = document.getElementById('main');
			if (main && !target.hash) { main.focus({ preventScroll: true }); }
			announce(fmt(t.pageLoaded, document.title));
			initPage(fresh, true);
			if (cfg.analytics && typeof window.gtag === 'function') {
				window.gtag('event', 'page_view', { page_location: location.href, page_title: document.title });
			}
		}).catch(function (err) {
			if (err && err.name === 'AbortError') { return; }
			location.href = target.href; // Always fall back to a normal load.
		});
	}

	// Keep description/canonical/robots in step for sharing and assistive tech.
	function syncHead(doc) {
		['meta[name="description"]', 'link[rel="canonical"]', 'meta[name="robots"]'].forEach(function (sel) {
			var oldEl = document.head.querySelector(sel);
			var newEl = doc.head.querySelector(sel);
			if (oldEl && newEl) { oldEl.replaceWith(newEl.cloneNode(true)); }
			else if (oldEl) { oldEl.remove(); }
			else if (newEl) { document.head.appendChild(newEl.cloneNode(true)); }
		});
	}

	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
		var a = e.target.closest('a[href]');
		if (!a || a.hasAttribute('download') || a.hasAttribute('data-no-swap') || (a.target && a.target !== '_self')) { return; }
		if (a.closest('#wpadminbar')) { return; }
		var url = new URL(a.href, location.href);
		if (url.protocol !== 'http:' && url.protocol !== 'https:') { return; }
		if (url.pathname === location.pathname && url.search === location.search && url.hash) { return; } // in-page anchor
		if (!canSwap(url)) { return; }
		e.preventDefault();
		toggleMenu(false);
		navigate(url.href);
	});

	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (e.defaultPrevented || (form.method || 'get').toLowerCase() !== 'get' || form.hasAttribute('data-no-swap')) { return; }
		var url = new URL(form.action || location.href, location.href);
		if (!canSwap(url)) { return; }
		e.preventDefault();
		url.search = new URLSearchParams(new FormData(form)).toString();
		navigate(url.href);
	});

	var lastPath = location.pathname + location.search;
	window.addEventListener('popstate', function () {
		var path = location.pathname + location.search;
		if (path === lastPath) { return; } // hash-only change
		lastPath = path;
		navigate(location.href, { push: false, scroll: false });
	});
	if (history.replaceState) { history.replaceState({ jona: true }, ''); }

	initPage(document, false);
})();
