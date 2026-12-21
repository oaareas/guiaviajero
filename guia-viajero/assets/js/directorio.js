/* Directorio Guía Viajero: filtros sin recargar, «Cargar más», copiar/compartir y medición de Meta.
   Todo funciona sin JavaScript (formulario y paginación normales); esto solo mejora la experiencia. */
(function () {
	'use strict';

	var cfg = window.gvdConfig || { i18n: {} };
	var t = cfg.i18n || {};
	document.documentElement.classList.add('gvd-js');

	function fmt(str) {
		var args = Array.prototype.slice.call(arguments, 1);
		return String(str).replace(/%(\d)\$s/g, function (m, n) { return args[n - 1]; });
	}

	function uid() {
		return 'gvd-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
	}

	function cookie(name) {
		var m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
		return m ? decodeURIComponent(m[1]) : '';
	}

	/* ---------- Medición (Pixel + API de Conversiones) ---------- */
	var STANDARD = ['Contact', 'FindLocation', 'Schedule', 'Search', 'ViewContent'];

	function track(event, data) {
		if (!cfg.tracking) { return; }
		var eventId = uid();
		data = data || {};
		if (typeof window.fbq === 'function') {
			window.fbq(STANDARD.indexOf(event) > -1 ? 'track' : 'trackCustom', event, data, { eventID: eventId });
		}
		if (cfg.endpoint) {
			var body = JSON.stringify({
				event: event,
				event_id: eventId,
				post_id: data.content_ids ? Number(data.content_ids[0]) : 0,
				action: data.action || '',
				search: data.search_string || '',
				url: location.href,
				fbp: cookie('_fbp'),
				fbc: cookie('_fbc')
			});
			if (navigator.sendBeacon) {
				navigator.sendBeacon(cfg.endpoint, new Blob([body], { type: 'application/json' }));
			} else {
				fetch(cfg.endpoint, { method: 'POST', body: body, headers: { 'Content-Type': 'application/json' }, keepalive: true }).catch(function () {});
			}
		}
	}

	track('PageView');
	if (window.gvdView) { track('ViewContent', window.gvdView); }

	document.addEventListener('click', function (e) {
		var a = e.target.closest('[data-gvd-event]');
		if (!a) { return; }
		track(a.getAttribute('data-gvd-event'), {
			content_ids: [a.getAttribute('data-gvd-id')],
			content_type: 'establecimiento',
			action: a.getAttribute('data-gvd-action')
		});
	});

	/* ---------- Archivo: filtros y «Cargar más» ---------- */
	var form = document.querySelector('[data-gvd-filters]');
	var grid = document.querySelector('[data-gvd-grid]');

	function swap(doc, append) {
		var newGrid = doc.querySelector('[data-gvd-grid]');
		var newMore = doc.querySelector('[data-gvd-more]');
		var oldMore = document.querySelector('[data-gvd-more]');
		var count = document.querySelector('.gvd-count');
		var newCount = doc.querySelector('.gvd-count');
		var added = [];
		if (!newGrid) { return added; }
		if (append) {
			Array.prototype.forEach.call(newGrid.querySelectorAll('.gvd-card'), function (card) {
				added.push(card);
				grid.appendChild(document.importNode(card, true));
			});
		} else {
			grid.innerHTML = newGrid.innerHTML;
			if (count && newCount) { count.innerHTML = newCount.innerHTML; }
		}
		if (oldMore && newMore) {
			if (append) {
				var shown = grid.querySelectorAll('.gvd-card').length;
				var status = newMore.querySelector('[data-gvd-status]');
				var total = status ? Number(status.getAttribute('data-total')) : shown;
				if (status) { status.textContent = fmt(t.showing || '%1$s / %2$s', shown, total); }
				var bar = newMore.querySelector('.gvd-bar i');
				if (bar) { bar.style.width = Math.round(shown / total * 100) + '%'; }
			}
			oldMore.replaceWith(document.importNode(newMore, true));
		} else if (oldMore && !newMore) {
			oldMore.remove();
		} else if (!oldMore && newMore) {
			grid.after(document.importNode(newMore, true));
		}
		return added;
	}

	function load(url, append) {
		grid.setAttribute('aria-busy', 'true');
		return fetch(url, { credentials: 'same-origin' })
			.then(function (r) { return r.text(); })
			.then(function (html) {
				var doc = new DOMParser().parseFromString(html, 'text/html');
				var added = swap(doc, append);
				grid.removeAttribute('aria-busy');
				return added;
			})
			.catch(function () {
				grid.removeAttribute('aria-busy');
				location.href = url;
			});
	}

	if (form && grid) {
		var timer;
		var lastUrl = '';
		var refresh = function () {
			var params = new URLSearchParams(new FormData(form));
			Array.from(params.keys()).forEach(function (k) { if (!params.get(k)) { params.delete(k); } });
			var url = form.action + (params.toString() ? '?' + params.toString() : '');
			if (url === lastUrl) { return; }
			lastUrl = url;
			history.replaceState(null, '', url);
			load(url, false);
			track('Search', { search_string: params.toString() });
		};
		form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); refresh(); });
		form.addEventListener('change', function (e) { if (e.target.tagName === 'SELECT') { refresh(); } });
		form.addEventListener('input', function (e) {
			if (e.target.type === 'search') { clearTimeout(timer); timer = setTimeout(refresh, 400); }
		});

		document.addEventListener('click', function (e) {
			var more = e.target.closest('[data-gvd-loadmore]');
			if (!more) { return; }
			e.preventDefault();
			var first = grid.querySelectorAll('.gvd-card').length;
			more.setAttribute('aria-disabled', 'true');
			more.textContent = t.loading || '…';
			load(more.href, true).then(function () {
				var link = grid.querySelectorAll('.gvd-card .gvd-card-title a')[first];
				if (link) { link.focus(); }
			});
		});
	}

	/* ---------- Ficha: copiar y compartir ---------- */
	var status = document.querySelector('.gvd-copy-status');
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-gvd-copy]');
		if (!btn) { return; }
		var input = document.getElementById(btn.getAttribute('data-gvd-copy'));
		var done = function (ok) { if (status) { status.textContent = ok ? t.copied : t.copyFail; } };
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(input.value).then(function () { done(true); }, function () { input.select(); done(false); });
		} else {
			input.select();
			try { done(document.execCommand('copy')); } catch (err) { done(false); }
		}
		track('Share', { content_ids: [btn.getAttribute('data-gvd-id')], action: 'copiar' });
	});

	var native = document.querySelector('[data-gvd-native]');
	if (native && navigator.share) {
		native.hidden = false;
		native.addEventListener('click', function () {
			navigator.share({ title: native.getAttribute('data-title'), url: native.getAttribute('data-url') }).catch(function () {});
		});
	}
})();
