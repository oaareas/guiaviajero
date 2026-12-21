/* Guía Viajero: menú móvil accesible. */
(function () {
	'use strict';

	var toggle = document.querySelector('.gv-menu-toggle');
	var nav = document.getElementById('gv-nav');
	if (!toggle || !nav) {
		return;
	}

	function setOpen(open) {
		toggle.setAttribute('aria-expanded', String(open));
		nav.classList.toggle('is-open', open);
	}

	toggle.addEventListener('click', function () {
		setOpen(toggle.getAttribute('aria-expanded') !== 'true');
	});

	nav.addEventListener('click', function (event) {
		if (event.target.closest('a')) {
			setOpen(false);
		}
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
			setOpen(false);
			toggle.focus();
		}
	});

	window.matchMedia('(min-width: 981px)').addEventListener('change', function (mq) {
		if (mq.matches) {
			setOpen(false);
		}
	});
})();
