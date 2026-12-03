(function () {
	'use strict';

	var toggle = document.querySelector('.menu-toggle');
	var navigation = document.querySelector('.primary-navigation');

	if (!toggle || !navigation) {
		return;
	}

	toggle.addEventListener('click', function () {
		var isOpen = toggle.getAttribute('aria-expanded') === 'true';
		toggle.setAttribute('aria-expanded', String(!isOpen));
		navigation.classList.toggle('is-open', !isOpen);
	});

	navigation.addEventListener('click', function (event) {
		if (event.target.closest('a')) {
			toggle.setAttribute('aria-expanded', 'false');
			navigation.classList.remove('is-open');
		}
	});
})();
