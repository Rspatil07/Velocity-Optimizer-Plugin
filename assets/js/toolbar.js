(function () {
	'use strict';

	const config = window.VelocityOptimizerToolbar || {};

	function showToast(message, isError) {
		const old = document.querySelector('.vo-toolbar-toast');
		if (old) { old.remove(); }
		const node = document.createElement('div');
		node.className = 'vo-toolbar-toast' + (isError ? ' is-error' : '');
		node.setAttribute('role', 'status');
		node.textContent = message;
		document.body.appendChild(node);
		window.setTimeout(function () { node.remove(); }, 5000);
	}

	async function purge(event) {
		event.preventDefault();
		const parent = document.getElementById('wp-admin-bar-velocity-optimizer');
		const link = event.currentTarget;
		const original = link.textContent;
		parent && parent.classList.add('vo-is-working');
		link.textContent = config.strings && config.strings.working ? config.strings.working : 'Purging cache…';

		const params = new URLSearchParams();
		params.set('action', 'velocity_optimizer_purge_cache');
		params.set('nonce', config.nonce || '');
		params.set('source', 'toolbar');

		try {
			const response = await fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
				body: params.toString()
			});
			const payload = await response.json();
			if (!response.ok || !payload.success) {
				throw new Error(payload && payload.data && payload.data.message ? payload.data.message : 'Cache purge failed.');
			}
			showToast(payload.data.message, false);
		} catch (error) {
			showToast(error.message || (config.strings && config.strings.error) || 'Cache purge failed.', true);
		} finally {
			parent && parent.classList.remove('vo-is-working');
			link.textContent = original;
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		const link = document.querySelector('#wp-admin-bar-velocity-optimizer-purge > .ab-item');
		if (link) {
			link.addEventListener('click', purge);
		}
	});
}());

