(function () {
	'use strict';

	function ajax(action, data, callback) {
		var formData = new FormData();
		formData.append('action', action);
		formData.append('nonce', bmlAdmin.nonce);

		if (data) {
			Object.keys(data).forEach(function (key) {
				formData.append(key, data[key]);
			});
		}

		var xhr = new XMLHttpRequest();
		xhr.open('POST', bmlAdmin.ajaxUrl, true);
		xhr.onreadystatechange = function () {
			if (xhr.readyState !== 4) return;
			var resp;
			try {
				resp = JSON.parse(xhr.responseText);
			} catch (e) {
				resp = { success: false, data: { message: 'Szerverhiba.' } };
			}
			callback(resp);
		};
		xhr.send(formData);
	}

	function showNotice(container, message, type) {
		container.innerHTML = '<div class="bml-notice bml-notice--' + type + '">' + message + '</div>';
		setTimeout(function () { container.innerHTML = ''; }, 5000);
	}

	document.addEventListener('DOMContentLoaded', function () {
		var verifyBtn = document.getElementById('bml-verify-btn');
		var apiKeyInput = document.getElementById('bml-api-key');
		var apiStatus = document.getElementById('bml-api-status');
		var verifySpinner = document.getElementById('bml-verify-spinner');
		var verifyNotice = document.getElementById('bml-verify-notice');
		var infoSection = document.getElementById('bml-info-section');
		var groupsSection = document.getElementById('bml-groups-section');
		var fieldsSection = document.getElementById('bml-fields-section');
		var groupsList = document.getElementById('bml-groups-list');
		var refreshBtn = document.getElementById('bml-refresh-groups-btn');
		var refreshSpinner = document.getElementById('bml-refresh-spinner');

		// Verify API Key
		verifyBtn.addEventListener('click', function () {
			var key = apiKeyInput.value.trim();
			if (!key) {
				apiStatus.className = 'bml-badge bml-badge--error';
				apiStatus.textContent = 'Üres kulcs';
				return;
			}

			verifyBtn.disabled = true;
			verifySpinner.classList.add('is-active');
			apiStatus.className = 'bml-badge';
			apiStatus.textContent = '';
			verifyNotice.innerHTML = '';

			ajax('bml_verify_api_key', { api_key: key }, function (resp) {
				verifyBtn.disabled = false;
				verifySpinner.classList.remove('is-active');

				if (resp.success) {
					apiStatus.className = 'bml-badge bml-badge--success';
					apiStatus.textContent = 'Érvényes';
					infoSection.style.display = '';
					groupsSection.style.display = '';
					fieldsSection.style.display = '';

					if (resp.data.groups_html) {
						groupsList.innerHTML = resp.data.groups_html;
					}

					showNotice(verifyNotice, resp.data.message, 'success');
				} else {
					apiStatus.className = 'bml-badge bml-badge--error';
					apiStatus.textContent = 'Érvénytelen';
					infoSection.style.display = 'none';
					groupsSection.style.display = 'none';
					fieldsSection.style.display = 'none';
					showNotice(verifyNotice, resp.data.message || 'Hiba', 'error');
				}
			});
		});

		// Refresh Groups
		refreshBtn.addEventListener('click', function () {
			refreshBtn.disabled = true;
			refreshSpinner.classList.add('is-active');

			ajax('bml_refresh_groups', {}, function (resp) {
				refreshBtn.disabled = false;
				refreshSpinner.classList.remove('is-active');

				if (resp.success) {
					groupsList.innerHTML = resp.data.groups_html;
					showNotice(verifyNotice, resp.data.message, 'success');
				} else {
					showNotice(verifyNotice, resp.data.message || 'Hiba a csoportok lekérésekor.', 'error');
				}
			});
		});

		// Click-to-copy on group IDs
		document.addEventListener('click', function (e) {
			if (e.target.classList.contains('bml-copyable')) {
				var text = e.target.textContent;
				navigator.clipboard.writeText(text).then(function () {
					var orig = e.target.textContent;
					e.target.textContent = 'Másolva!';
					e.target.classList.add('bml-copied');
					setTimeout(function () {
						e.target.textContent = orig;
						e.target.classList.remove('bml-copied');
					}, 1500);
				});
			}
		});
	});
})();
