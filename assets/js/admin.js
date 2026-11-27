(function () {
	'use strict';

	function updatePreview() {
		var bar = document.getElementById('wpfh-sc-preview-bar');
		var btn = document.getElementById('wpfh-sc-preview-btn');
		if (!bar || !btn) {
			return;
		}
		var bg = document.getElementById('wpfh-sc-bg');
		var txt = document.getElementById('wpfh-sc-text');
		var btnBg = document.getElementById('wpfh-sc-btn-bg');
		var btnTxt = document.getElementById('wpfh-sc-btn-txt');
		var btnLabel = document.getElementById('wpfh-sc-btn-text');

		if (bg) {
			bar.style.background = bg.value;
		}
		if (txt) {
			bar.style.color = txt.value;
		}
		if (btnBg) {
			btn.style.background = btnBg.value;
		}
		if (btnTxt) {
			btn.style.color = btnTxt.value;
		}
		if (btnLabel && btnLabel.value.trim()) {
			btn.textContent = btnLabel.value;
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		['wpfh-sc-bg', 'wpfh-sc-text', 'wpfh-sc-btn-bg', 'wpfh-sc-btn-txt', 'wpfh-sc-btn-text'].forEach(function (id) {
			var el = document.getElementById(id);
			if (el) {
				el.addEventListener('input', updatePreview);
				el.addEventListener('change', updatePreview);
			}
		});
	});
})();
