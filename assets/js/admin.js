(function () {
	'use strict';

	const config = window.VelocityOptimizerAdmin || {};
	const strings = config.strings || {};
	let pendingConfirmation = null;

	function app() {
		return document.querySelector('.vo-app');
	}

	function buildRequest(action, data) {
		const params = new URLSearchParams();
		params.set('action', action);
		params.set('nonce', config.nonce || '');

		if (data instanceof FormData) {
			data.forEach(function (value, key) {
				params.append(key, value);
			});
		} else if (data && typeof data === 'object') {
			Object.keys(data).forEach(function (key) {
				if (data[key] !== undefined && data[key] !== null) {
					params.append(key, String(data[key]));
				}
			});
		}

		return params;
	}

	async function api(action, data) {
		let response;
		let payload;

		try {
			response = await fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
				body: buildRequest(action, data).toString()
			});
			payload = await response.json();
		} catch (error) {
			throw new Error(strings.genericError || 'The request could not be completed.');
		}

		if (!response.ok || !payload || !payload.success) {
			const message = payload && payload.data && payload.data.message
				? payload.data.message
				: (typeof payload.data === 'string' ? payload.data : strings.genericError);
			throw new Error(message || 'The request could not be completed.');
		}

		return payload.data;
	}

	function toast(message, type, title) {
		const region = document.querySelector('.vo-toast-region');
		if (!region) {
			return;
		}

		const node = document.createElement('div');
		node.className = 'vo-toast is-' + (type || 'info');
		const copy = document.createElement('div');
		const heading = document.createElement('strong');
		const text = document.createElement('span');
		heading.textContent = title || (type === 'error' ? 'Error' : type === 'success' ? 'Success' : 'Velocity Optimizer');
		text.textContent = message;
		copy.appendChild(heading);
		copy.appendChild(text);
		node.appendChild(copy);
		region.appendChild(node);

		window.setTimeout(function () {
			node.style.opacity = '0';
			node.style.transform = 'translateY(7px)';
			window.setTimeout(function () { node.remove(); }, 220);
		}, 5000);
	}

	function formatNumber(value) {
		return new Intl.NumberFormat().format(Number(value) || 0);
	}

	function formatBytes(bytes) {
		const value = Number(bytes) || 0;
		if (value <= 0) {
			return '0 B';
		}
		const units = ['B', 'KB', 'MB', 'GB', 'TB'];
		const power = Math.min(Math.floor(Math.log(value) / Math.log(1024)), units.length - 1);
		return (value / Math.pow(1024, power)).toLocaleString(undefined, {maximumFractionDigits: 2}) + ' ' + units[power];
	}

	function formatDuration(milliseconds) {
		const value = Number(milliseconds) || 0;
		return value < 1000 ? Math.round(value) + ' ms' : (value / 1000).toFixed(2) + ' s';
	}

	function numericText(node) {
		if (!node) {
			return 0;
		}
		return Number(String(node.textContent).replace(/[^0-9.-]/g, '')) || 0;
	}

	function setLoading(button, loading, label) {
		if (!button) {
			return;
		}

		if (loading) {
			if (!button.dataset.voOriginalHtml) {
				button.dataset.voOriginalHtml = button.innerHTML;
			}
			button.classList.add('is-loading');
			button.disabled = true;
			const text = button.querySelector('span');
			if (text && label) {
				text.textContent = label;
			}
		} else {
			button.classList.remove('is-loading');
			if (button.dataset.voOriginalHtml) {
				button.innerHTML = button.dataset.voOriginalHtml;
			}
			button.disabled = false;
		}
	}

	function setCardResult(card, count) {
		if (!card) {
			return;
		}

		const countNode = card.querySelector('[data-vo-count]');
		const status = card.querySelector('[data-vo-card-status]');
		const button = card.querySelector('.vo-clean-module');
		const clean = Number(count) <= 0;

		if (countNode) {
			countNode.textContent = formatNumber(count);
		}
		if (status) {
			status.className = 'vo-status ' + (clean ? 'is-clean' : 'is-ready');
			status.textContent = clean ? 'Clean' : 'Ready';
		}
		if (button) {
			button.disabled = clean || card.classList.contains('is-disabled');
		}
	}

	function showResults(cleaned, remaining, duration, bytes, message) {
		const panel = document.getElementById('vo-result-panel');
		if (!panel) {
			return;
		}

		panel.hidden = false;
		document.getElementById('vo-result-cleaned').textContent = formatNumber(cleaned);
		document.getElementById('vo-result-remaining').textContent = formatNumber(remaining);
		document.getElementById('vo-result-duration').textContent = formatDuration(duration);
		document.getElementById('vo-result-bytes').textContent = formatBytes(bytes);
		document.getElementById('vo-result-message').textContent = message || strings.complete || 'Optimisation complete.';
		panel.scrollIntoView({behavior: 'smooth', block: 'nearest'});
	}

	function updateProgress(current, total, label) {
		const panel = document.getElementById('vo-progress-panel');
		const bar = document.getElementById('vo-progress-bar');
		const copy = document.getElementById('vo-progress-label');
		const percentNode = document.getElementById('vo-progress-percent');
		const progress = total ? Math.round((current / total) * 100) : 0;

		if (!panel || !bar) {
			return;
		}

		panel.hidden = false;
		bar.style.width = progress + '%';
		bar.parentElement.setAttribute('aria-valuenow', String(progress));
		if (copy) {
			copy.textContent = label;
		}
		if (percentNode) {
			percentNode.textContent = progress + '%';
		}
	}

	function renderRecommendations(items) {
		const container = document.getElementById('vo-recommendations');
		if (!container || !Array.isArray(items)) {
			return;
		}

		container.innerHTML = '';
		items.forEach(function (item) {
			const row = document.createElement('div');
			const marker = document.createElement('span');
			const copy = document.createElement('div');
			const title = document.createElement('strong');
			const text = document.createElement('p');
			row.className = 'vo-recommendation vo-level-' + String(item.level || 'neutral').replace(/[^a-z-]/g, '');
			title.textContent = item.title || '';
			text.textContent = item.message || '';
			copy.appendChild(title);
			copy.appendChild(text);
			row.appendChild(marker);
			row.appendChild(copy);
			container.appendChild(row);
		});
	}

	function renderCacheLayers(layers) {
		const container = document.getElementById('vo-cache-layers');
		if (!container) {
			return;
		}

		container.innerHTML = '';
		const values = layers && typeof layers === 'object' ? Object.values(layers) : [];
		if (!values.length) {
			const empty = document.createElement('span');
			empty.className = 'vo-chip';
			empty.textContent = strings.noCacheDetected || 'No supported cache detected';
			container.appendChild(empty);
			return;
		}

		values.forEach(function (layer) {
			const chip = document.createElement('span');
			chip.className = 'vo-chip vo-chip-success';
			chip.textContent = layer.label;
			container.appendChild(chip);
		});
	}

	function renderSnapshot(snapshot) {
		if (!snapshot) {
			return;
		}

		['health_score', 'health_label', 'database_size_label', 'table_count', 'cache_count'].forEach(function (key) {
			const node = document.querySelector('[data-vo-summary="' + key + '"]');
			if (node && snapshot[key] !== undefined) {
				node.textContent = ['health_label', 'database_size_label'].includes(key) ? snapshot[key] : formatNumber(snapshot[key]);
			}
		});

		const issues = document.querySelector('[data-vo-summary="total_issues"]');
		if (issues) {
			issues.textContent = formatNumber(snapshot.total_issues);
		}

		if (snapshot.counts) {
			Object.keys(snapshot.counts).forEach(function (module) {
				setCardResult(document.querySelector('[data-module="' + module + '"]'), snapshot.counts[module]);
			});
		}

		renderRecommendations(snapshot.recommendations);
		renderCacheLayers(snapshot.cache_detected);
	}

	async function refreshSnapshot() {
		const snapshot = await api('velocity_optimizer_snapshot');
		renderSnapshot(snapshot);
		return snapshot;
	}

	function openConfirmation(callback, dangerous) {
		if (!config.backupReminder && !dangerous) {
			callback();
			return;
		}

		const modal = document.getElementById('vo-confirm-modal');
		const checkbox = document.getElementById('vo-confirm-backup');
		const confirm = document.getElementById('vo-confirm-action');
		const message = document.getElementById('vo-modal-message');
		if (!modal || !checkbox || !confirm) {
			callback();
			return;
		}

		pendingConfirmation = callback;
		checkbox.checked = false;
		confirm.disabled = true;
		message.textContent = (strings.confirmMessage || '') + (dangerous ? ' ' + (strings.dangerMessage || '') : '');
		modal.hidden = false;
		window.setTimeout(function () { checkbox.focus(); }, 20);
	}

	function closeConfirmation() {
		const modal = document.getElementById('vo-confirm-modal');
		if (modal) {
			modal.hidden = true;
		}
		pendingConfirmation = null;
	}

	async function cleanOne(card, button) {
		const module = card.dataset.module;
		setLoading(button, true, strings.working || 'Working…');

		try {
			const result = await api('velocity_optimizer_clean_module', {module: module, context: 'single'});
			setCardResult(card, result.remaining);
			showResults(result.cleaned, result.remaining, result.duration_ms, result.estimated_bytes, result.message);
			toast(result.message, 'success');
			await refreshSnapshot();
		} catch (error) {
			toast(error.message, 'error');
		} finally {
			setLoading(button, false);
			if (!button.closest('.vo-optimizer-card').classList.contains('is-disabled')) {
				button.disabled = numericText(card.querySelector('[data-vo-count]')) <= 0;
			}
		}
	}

	async function cleanEverything(button) {
		const cards = Array.from(document.querySelectorAll('.vo-optimizer-card:not(.is-disabled)'));
		const active = cards.filter(function (card) {
			return numericText(card.querySelector('[data-vo-count]')) > 0;
		});

		if (!cards.length) {
			toast(strings.noModules || 'Enable at least one module.', 'warning');
			return;
		}

		if (!active.length) {
			toast(strings.allClean || 'All enabled modules are already clean.', 'success');
			return;
		}

		setLoading(button, true, strings.working || 'Working…');
		let cleaned = 0;
		let remaining = 0;
		let duration = 0;
		let bytes = 0;
		const failures = [];

		for (let index = 0; index < active.length; index += 1) {
			const card = active[index];
			const moduleButton = card.querySelector('.vo-clean-module');
			const title = card.querySelector('h3') ? card.querySelector('h3').textContent : card.dataset.module;
			updateProgress(index, active.length, 'Cleaning ' + title + '…');
			setLoading(moduleButton, true, strings.working || 'Working…');

			try {
				const result = await api('velocity_optimizer_clean_module', {module: card.dataset.module, context: 'batch'});
				cleaned += Number(result.cleaned) || 0;
				remaining += Number(result.remaining) || 0;
				duration += Number(result.duration_ms) || 0;
				bytes += Number(result.estimated_bytes) || 0;
				setCardResult(card, result.remaining);
			} catch (error) {
				failures.push(title + ': ' + error.message);
			} finally {
				setLoading(moduleButton, false);
				moduleButton.disabled = numericText(card.querySelector('[data-vo-count]')) <= 0;
			}

			updateProgress(index + 1, active.length, index + 1 === active.length ? 'Finalising results…' : 'Completed ' + title);
		}

		if (config.autoCachePurge) {
			try {
				const cache = await api('velocity_optimizer_purge_cache', {source: 'cleanup'});
				duration += Number(cache.duration_ms) || 0;
			} catch (error) {
				failures.push('Cache: ' + error.message);
			}
		}

		try {
			await refreshSnapshot();
		} catch (error) {
			failures.push(error.message);
		}

		updateProgress(active.length, active.length, failures.length ? 'Completed with warnings' : 'Optimisation complete');
		const message = failures.length
			? 'Cleanup finished, but ' + failures.length + ' task(s) reported a warning.'
			: (strings.complete || 'Optimisation complete.');
		showResults(cleaned, remaining, duration, bytes, message);
		toast(message, failures.length ? 'warning' : 'success');
		setLoading(button, false);
	}

	async function purgeCache(button, source) {
		const buttons = Array.from(document.querySelectorAll('.vo-purge-cache'));
		buttons.forEach(function (item) { setLoading(item, true, strings.purging || 'Purging…'); });

		try {
			const result = await api('velocity_optimizer_purge_cache', {source: source || 'manual'});
			toast(result.message, result.status === 'partial' ? 'warning' : 'success');
			try { await refreshSnapshot(); } catch (ignore) {}
			return result;
		} catch (error) {
			toast(error.message, 'error');
			throw error;
		} finally {
			buttons.forEach(function (item) { setLoading(item, false); });
		}
	}

	function initialiseTheme() {
		const root = app();
		if (!root) {
			return;
		}

		let theme = 'light';
		try {
			theme = localStorage.getItem('velocityOptimizerTheme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
		} catch (ignore) {}
		function applyTheme(value) {
			root.dataset.voTheme = value;
			document.body.classList.toggle('vo-admin-dark', value === 'dark');
		}

		applyTheme(theme);

		const toggle = root.querySelector('.vo-theme-toggle');
		if (toggle) {
			toggle.addEventListener('click', function () {
				const next = root.dataset.voTheme === 'dark' ? 'light' : 'dark';
				applyTheme(next);
				try { localStorage.setItem('velocityOptimizerTheme', next); } catch (ignore) {}
			});
		}
	}

	function bindDashboard() {
		document.querySelectorAll('.vo-clean-module').forEach(function (button) {
			button.addEventListener('click', function () {
				const card = button.closest('.vo-optimizer-card');
				openConfirmation(function () { cleanOne(card, button); }, card.dataset.dangerous === '1');
			});
		});

		const cleanAll = document.getElementById('vo-clean-all');
		if (cleanAll) {
			cleanAll.addEventListener('click', function () {
				const hasDangerous = Boolean(document.querySelector('.vo-optimizer-card:not(.is-disabled)[data-dangerous="1"] [data-vo-count]'));
				openConfirmation(function () { cleanEverything(cleanAll); }, hasDangerous);
			});
		}

		document.querySelectorAll('.vo-purge-cache').forEach(function (button) {
			button.addEventListener('click', function () { purgeCache(button, 'manual').catch(function () {}); });
		});

		document.querySelectorAll('[data-vo-modal-close]').forEach(function (button) {
			button.addEventListener('click', closeConfirmation);
		});

		const checkbox = document.getElementById('vo-confirm-backup');
		const confirm = document.getElementById('vo-confirm-action');
		if (checkbox && confirm) {
			checkbox.addEventListener('change', function () { confirm.disabled = !checkbox.checked; });
			confirm.addEventListener('click', function () {
				const callback = pendingConfirmation;
				closeConfirmation();
				if (callback) { callback(); }
			});
		}

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') { closeConfirmation(); }
		});
	}

	function bindSettings() {
		const form = document.getElementById('vo-settings-form');
		if (form) {
			form.addEventListener('submit', async function (event) {
				event.preventDefault();
				const button = form.querySelector('[type="submit"]');
				setLoading(button, true, strings.working || 'Working…');
				try {
					const result = await api('velocity_optimizer_save_settings', new FormData(form));
					toast(result.message, 'success');
					window.setTimeout(function () { window.location.reload(); }, 600);
				} catch (error) {
					toast(error.message, 'error');
					setLoading(button, false);
				}
			});
		}

		const reset = document.getElementById('vo-reset-settings');
		if (reset) {
			reset.addEventListener('click', async function () {
				if (!window.confirm(strings.resetConfirm || 'Reset settings?')) { return; }
				setLoading(reset, true, strings.working || 'Working…');
				try {
					const result = await api('velocity_optimizer_reset_settings');
					toast(result.message, 'success');
					window.setTimeout(function () { window.location.reload(); }, 600);
				} catch (error) {
					toast(error.message, 'error');
					setLoading(reset, false);
				}
			});
		}

		const importer = document.getElementById('vo-import-settings');
		if (importer) {
			importer.addEventListener('click', async function () {
				const payload = document.getElementById('vo-import-payload').value.trim();
				if (!payload) { toast(strings.pastePayload || 'Paste a settings export first.', 'warning'); return; }
				setLoading(importer, true, strings.working || 'Working…');
				try {
					const result = await api('velocity_optimizer_import_settings', {payload: payload});
					toast(result.message, 'success');
					window.setTimeout(function () { window.location.reload(); }, 600);
				} catch (error) {
					toast(error.message, 'error');
					setLoading(importer, false);
				}
			});
		}

		const clearLogs = document.getElementById('vo-clear-logs');
		if (clearLogs) {
			clearLogs.addEventListener('click', async function () {
				if (!window.confirm(strings.clearLogsConfirm || 'Clear history?')) { return; }
				setLoading(clearLogs, true, strings.working || 'Working…');
				try {
					const result = await api('velocity_optimizer_clear_logs');
					const body = document.getElementById('vo-history-body');
					body.innerHTML = '<tr class="vo-empty-row"><td colspan="7">No cleanup history yet.</td></tr>';
					toast(result.message, 'success');
					setLoading(clearLogs, false);
					clearLogs.disabled = true;
				} catch (error) {
					toast(error.message, 'error');
					setLoading(clearLogs, false);
				}
			});
		}
	}

	function bindSystemInfo() {
		const copy = document.getElementById('vo-copy-system-info');
		if (!copy) {
			return;
		}

		copy.addEventListener('click', async function () {
			const source = document.getElementById('vo-system-copy-source');
			const value = source ? source.value : '';
			try {
				if (navigator.clipboard && window.isSecureContext) {
					await navigator.clipboard.writeText(value);
				} else {
					const fallback = document.createElement('textarea');
					fallback.value = value;
					fallback.style.position = 'fixed';
					fallback.style.opacity = '0';
					document.body.appendChild(fallback);
					fallback.select();
					document.execCommand('copy');
					fallback.remove();
				}
				toast(strings.copied || 'System information copied.', 'success');
			} catch (error) {
				toast(strings.copyFailed || 'System information could not be copied.', 'error');
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		if (!app()) {
			return;
		}
		initialiseTheme();
		bindDashboard();
		bindSettings();
		bindSystemInfo();
	});
}());
