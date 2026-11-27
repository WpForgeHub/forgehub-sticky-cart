(function () {
	'use strict';

	var cfg = window.wpfhScConfig || {};

	function updateVisibility(bar) {
		var offset = parseInt(cfg.scrollOffset, 10);
		if (isNaN(offset)) {
			offset = 280;
		}
		if (window.scrollY >= offset) {
			bar.classList.add('wpfh-sc-visible');
		} else {
			bar.classList.remove('wpfh-sc-visible');
		}
	}

	function initCountdown(bar) {
		var el = bar.querySelector('.wpfh-sc-countdown');
		if (!el) {
			return;
		}
		var endTs = parseInt(el.getAttribute('data-end-ts'), 10);
		var out = el.querySelector('.wpfh-sc-countdown-time');
		if (!endTs || !out) {
			return;
		}
		function tick() {
			var diff = endTs - Math.floor(Date.now() / 1000);
			if (diff <= 0) {
				el.style.display = 'none';
				return;
			}
			var hrs = Math.floor(diff / 3600);
			var mins = Math.floor((diff % 3600) / 60);
			var secs = diff % 60;
			out.textContent = String(hrs).padStart(2, '0') + 'h '
				+ String(mins).padStart(2, '0') + 'm '
				+ String(secs).padStart(2, '0') + 's';
		}
		tick();
		window.setInterval(tick, 1000);
	}

	function matchVariation(bar) {
		var wrap = bar.querySelector('.wpfh-sc-variations');
		if (!wrap) {
			return null;
		}
		var raw = wrap.getAttribute('data-variations');
		if (!raw) {
			return null;
		}
		var variations = [];
		try {
			variations = JSON.parse(raw);
		} catch (err) {
			return null;
		}

		var selected = {};
		var selects = wrap.querySelectorAll('.wpfh-sc-var-select');
		var allChosen = true;
		selects.forEach(function (sel) {
			var k = sel.getAttribute('data-attr-name');
			var v = sel.value;
			if (!v) {
				allChosen = false;
			}
			selected[k] = v;
		});
		if (!allChosen) {
			return null;
		}

		for (var i = 0; i < variations.length; i++) {
			var vObj = variations[i];
			var attrs = vObj.attributes || {};
			var match = true;
			Object.keys(attrs).forEach(function (key) {
				if (attrs[key] && attrs[key] !== selected[key]) {
					match = false;
				}
			});
			if (match) {
				return { variation: vObj, attributes: selected };
			}
		}
		return null;
	}

	document.addEventListener('DOMContentLoaded', function () {
		var bar = document.getElementById('wpfh-sticky-cart-bar');
		if (!bar) {
			return;
		}

		updateVisibility(bar);
		window.addEventListener('scroll', function () {
			updateVisibility(bar);
		}, { passive: true });

		initCountdown(bar);

		var btn = bar.querySelector('.wpfh-sc-atc-btn');
		var statusEl = bar.querySelector('.wpfh-sc-status');
		var priceEl = bar.querySelector('.wpfh-sc-price');

		var selects = bar.querySelectorAll('.wpfh-sc-var-select');
		selects.forEach(function (sel) {
			sel.addEventListener('change', function () {
				var res = matchVariation(bar);
				if (res && res.variation) {
					btn.setAttribute('data-variation-id', String(res.variation.variation_id));
					if (res.variation.price_html && priceEl) {
						priceEl.textContent = res.variation.price_html;
					}
				} else {
					btn.setAttribute('data-variation-id', '0');
				}
			});
		});

		if (btn) {
			btn.addEventListener('click', function () {
				var isVariable = btn.getAttribute('data-is-variable') === '1';
				var hasInline = bar.getAttribute('data-has-inline-variations') === '1';
				var productId = btn.getAttribute('data-product-id') || '0';
				var variationId = parseInt(btn.getAttribute('data-variation-id') || '0', 10);

				if (isVariable && !hasInline) {
					var form = document.querySelector('form.variations_form, form.cart');
					if (form && form.scrollIntoView) {
						form.scrollIntoView({ behavior: 'smooth', block: 'center' });
					}
					return;
				}

				var attrs = {};
				if (isVariable && hasInline) {
					var matched = matchVariation(bar);
					if (!matched || !matched.variation) {
						if (statusEl) {
							statusEl.textContent = cfg.selectOption || 'Select options';
						}
						return;
					}
					variationId = matched.variation.variation_id;
					attrs = matched.attributes;
				}

				var origLabel = btn.textContent;
				btn.disabled = true;
				btn.textContent = cfg.addingText || 'Adding...';

				var fd = new FormData();
				fd.append('action', 'wpfh_sc_add_to_cart');
				fd.append('nonce', cfg.nonce || '');
				fd.append('product_id', productId);
				fd.append('variation_id', String(variationId));
				fd.append('quantity', '1');
				Object.keys(attrs).forEach(function (k) {
					fd.append('attributes[' + k + ']', attrs[k]);
				});

				fetch(cfg.ajaxUrl || '', {
					method: 'POST',
					credentials: 'same-origin',
					body: fd
				})
					.then(function (r) { return r.json(); })
					.then(function (data) {
						btn.disabled = false;
						if (data && data.success) {
							btn.textContent = cfg.addedText || 'Added!';
							if (statusEl) {
								statusEl.textContent = (data.data && data.data.message) ? data.data.message : 'Added!';
							}
							if (window.jQuery) {
								window.jQuery(document.body).trigger('wc_fragment_refresh');
							}
							window.setTimeout(function () {
								btn.textContent = origLabel;
							}, 1800);
						} else {
							btn.textContent = origLabel;
							if (statusEl) {
								statusEl.textContent = (data && data.data && data.data.message) ? data.data.message : 'Error';
							}
						}
					})
					.catch(function () {
						btn.disabled = false;
						btn.textContent = origLabel;
					});
			});
		}
	});
})();
