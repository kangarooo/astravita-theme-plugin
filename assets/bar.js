/* AstraVita bar: refresh unread messages and notifications without reloading the page. */
(function () {
	'use strict';
	if (!window.AVTP || !document.getElementById('avtp-bar')) {
		return;
	}
	var badges = document.querySelectorAll('#avtp-bar [data-avtp-count]');
	if (!badges.length) {
		return;
	}
	var timer = null;

	function show(kind, count) {
		badges.forEach(function (el) {
			if (el.getAttribute('data-avtp-count') !== kind || count < 0) {
				return;
			}
			var text = count > 99 ? '99+' : String(count);
			var grew = count > (parseInt(el.getAttribute('data-value') || el.textContent, 10) || 0);
			el.textContent = text;
			el.setAttribute('data-value', String(count));
			el.hidden = count === 0;
			if (grew) {
				el.classList.remove('is-new');
				void el.offsetWidth; // restart the animation
				el.classList.add('is-new');
			}
		});
	}

	function refresh() {
		if (document.hidden) {
			return;
		}
		fetch(window.AVTP.counts, { credentials: 'same-origin', headers: { 'X-WP-Nonce': window.AVTP.nonce } })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (data) {
				if (data) {
					show('messages', data.messages);
					show('notifications', data.notifications);
				}
			})
			.catch(function () {});
	}

	function start() {
		stop();
		timer = setInterval(refresh, window.AVTP.interval || 30000);
	}
	function stop() {
		if (timer) {
			clearInterval(timer);
			timer = null;
		}
	}

	// Pause while the tab is hidden; refresh right away when it comes back.
	document.addEventListener('visibilitychange', function () {
		if (document.hidden) {
			stop();
		} else {
			refresh();
			start();
		}
	});
	start();
})();
