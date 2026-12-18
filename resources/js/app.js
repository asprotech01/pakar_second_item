import './theme-toggle';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

const showTilikNotification = (notification) => {
	const isDark = document.documentElement.classList.contains('dark');
	const iconColors = {
		success: '#10b981',
		error: '#ef4444',
		warning: '#f59e0b',
		info: '#38bdf8',
	};

	return Swal.fire({
		toast: false,
		position: 'center',
		icon: notification.icon,
		title: notification.title,
		text: notification.text,
		background: isDark ? '#111a24' : '#fffefa',
		color: isDark ? '#e8edf2' : '#26332d',
		iconColor: iconColors[notification.icon] ?? iconColors.info,
		showConfirmButton: false,
		showCloseButton: true,
		timer: 4500,
		timerProgressBar: true,
		customClass: {
			container: 'tilik-swal-container',
			popup: 'tilik-swal-popup',
			title: 'tilik-swal-title',
			htmlContainer: 'tilik-swal-text',
			timerProgressBar: 'tilik-swal-progress',
			closeButton: 'tilik-swal-close',
		},
		showClass: { popup: 'swal2-show tilik-swal-show' },
		hideClass: { popup: 'swal2-hide tilik-swal-hide' },
	});
};

const configurePurchasePriceAvailability = (form) => {
	const deviceInput = form.querySelector('[data-device-id]');
	const storageSelect = form.querySelector('[data-market-storage-select], [data-storage-select]');
	const manualPriceField = form.querySelector('[data-manual-price-field]');
	const purchasePriceInput = manualPriceField?.querySelector('[name="purchase_price"]');
	const status = form.querySelector('[data-market-value-status]');
	const submitButton = form.querySelector('button[type="submit"]');
	let activeRequest;
	let requestNumber = 0;

	const setStatus = (message, isError = false) => {
		if (!status) return;

		status.textContent = message;
		status.hidden = message === '';
		status.classList.toggle('is-error', isError);
	};

	const refresh = async () => {
		activeRequest?.abort();
		const currentRequest = ++requestNumber;
		const deviceId = deviceInput?.value;
		if (submitButton) {
			submitButton.disabled = false;
			submitButton.removeAttribute('aria-busy');
		}

		if (manualPriceField) manualPriceField.hidden = true;
		if (purchasePriceInput) purchasePriceInput.disabled = true;
		setStatus('');

		if (!deviceId) return;

		if (storageSelect?.required && !storageSelect.value) {
			setStatus('Pilih varian storage untuk memeriksa estimasi harga pasar.');
			return;
		}

		const url = new URL(form.dataset.marketValueUrl, window.location.origin);
		url.searchParams.set('device_id', deviceId);
		if (storageSelect && !storageSelect.disabled && storageSelect.value) {
			url.searchParams.set('storage_variant', storageSelect.value);
		}

		activeRequest = new AbortController();
		setStatus('Memeriksa estimasi harga pasar…');
		if (submitButton) {
			submitButton.disabled = true;
			submitButton.setAttribute('aria-busy', 'true');
		}

		try {
			const response = await fetch(url, {
				headers: { Accept: 'application/json' },
				signal: activeRequest.signal,
			});
			if (!response.ok) throw new Error('Market value lookup failed.');

			const payload = await response.json();
			if (currentRequest !== requestNumber) return;

			if (payload.available && payload.market_value) {
				const formatRupiah = (amount) => `Rp ${new Intl.NumberFormat('id-ID', {
					maximumFractionDigits: 2,
				}).format(Number(amount))}`;
				const storageLabel = storageSelect?.value ? ` untuk ${storageSelect.value}` : '';
				setStatus(
					`Estimasi harga pasar tersedia${storageLabel}: ${formatRupiah(payload.market_value.min)} – ${formatRupiah(payload.market_value.max)}.`,
				);
				if (purchasePriceInput) purchasePriceInput.value = '';
			} else {
				setStatus('');
				if (manualPriceField) manualPriceField.hidden = false;
				if (purchasePriceInput) purchasePriceInput.disabled = false;
			}
		} catch (error) {
			if (error.name !== 'AbortError' && currentRequest === requestNumber) {
				setStatus('Estimasi harga pasar belum dapat diperiksa. Pemeriksaan teknis tetap dapat dilanjutkan.', true);
			}
		} finally {
			if (currentRequest === requestNumber && submitButton) {
				submitButton.disabled = false;
				submitButton.removeAttribute('aria-busy');
			}
		}
	};

	storageSelect?.addEventListener('change', refresh);

	return {
		refresh,
		reset(clearPrice = false) {
			activeRequest?.abort();
			requestNumber += 1;
			if (submitButton) {
				submitButton.disabled = false;
				submitButton.removeAttribute('aria-busy');
			}
			if (manualPriceField) manualPriceField.hidden = true;
			if (purchasePriceInput) {
				purchasePriceInput.disabled = true;
				if (clearPrice) purchasePriceInput.value = '';
			}
			setStatus('');
		},
	};
};

document.addEventListener('DOMContentLoaded', () => {
	const notificationPayload = document.querySelector('[data-swal-payload]');
	if (notificationPayload) {
		try {
			showTilikNotification(JSON.parse(notificationPayload.dataset.swalPayload));
		} catch {
			// Ignore malformed flash data rather than interrupting page interactions.
		}
		notificationPayload.remove();
	}

	document.querySelectorAll('form[data-loading-form]').forEach((form) => {
		form.addEventListener('submit', (event) => {
			if (form.dataset.submitting === 'true') {
				event.preventDefault();
				return;
			}

			form.dataset.submitting = 'true';
			form.querySelectorAll('button[type="submit"]').forEach((button) => {
				button.disabled = true;
				button.setAttribute('aria-busy', 'true');
				const label = button.querySelector('[data-submit-label]');
				if (label && button.dataset.loadingLabel) label.textContent = button.dataset.loadingLabel;
				button.querySelector('[data-submit-spinner]')?.removeAttribute('hidden');
			});

			form.querySelector('[data-ai-loading-panel]')?.removeAttribute('hidden');
		});
	});

	document.querySelectorAll('[data-password-toggle]').forEach((button) => {
		const input = document.getElementById(button.getAttribute('aria-controls'));
		if (!input) return;
		const label = document.querySelector(`label[for="${input.id}"]`)?.textContent ?? 'Password';
		button.addEventListener('click', () => {
			const visible = input.type === 'password';
			input.type = visible ? 'text' : 'password';
			button.textContent = visible ? 'Sembunyikan' : 'Lihat';
			button.setAttribute('aria-pressed', String(visible));
			button.setAttribute('aria-label', `${visible ? 'Sembunyikan' : 'Tampilkan'} ${label}`);
		});
	});
	document.addEventListener('click', (event) => {
		const openButton = event.target.closest('[data-open-device-preview]');
		if (openButton) {
			document.getElementById(openButton.dataset.openDevicePreview)?.showModal();
			return;
		}

		const closeButton = event.target.closest('[data-close-device-preview]');
		if (closeButton) {
			closeButton.closest('dialog')?.close();
			return;
		}

		if (event.target instanceof HTMLDialogElement
			&& event.target.classList.contains('catalog-preview-dialog')) {
			event.target.close();
		}
	});

	document.querySelectorAll('.catalog-assessment-form[data-market-value-url]').forEach((form) => {
		configurePurchasePriceAvailability(form).refresh();
	});

	const workspaceForm = document.querySelector('[data-workspace-assessment]');

	if (workspaceForm) {
		const purchasePriceAvailability = configurePurchasePriceAvailability(workspaceForm);
		const searchInput = workspaceForm.querySelector('[data-device-search]');
		const deviceIdInput = workspaceForm.querySelector('[data-device-id]');
		const resultsList = workspaceForm.querySelector('[data-device-results]');
		const searchStatus = workspaceForm.querySelector('[data-search-status]');
		const selectedDevice = workspaceForm.querySelector('[data-selected-device]');
		const selectedName = workspaceForm.querySelector('[data-selected-name]');
		const selectedManufacturer = workspaceForm.querySelector('[data-selected-manufacturer]');
		const selectedStorage = workspaceForm.querySelector('[data-selected-storage]');
		const storageField = workspaceForm.querySelector('[data-storage-field]');
		const storageSelect = workspaceForm.querySelector('[data-storage-select]');
		const endpoint = workspaceForm.dataset.autocompleteUrl;
		let searchTimer;
		let activeRequest;

		const storageVariants = (values) => {
			const flattened = [];
			const collectValues = (value) => {
				if (Array.isArray(value)) {
					value.forEach(collectValues);
				} else if (typeof value === 'string' || typeof value === 'number') {
					String(value).split(',').forEach((variant) => {
						const canonicalValue = variant.trim();
						if (canonicalValue && !flattened.includes(canonicalValue)) flattened.push(canonicalValue);
					});
				}
			};

			collectValues(values);
			return flattened;
		};

		const clearSelectedDevice = () => {
			purchasePriceAvailability.reset(true);
			deviceIdInput.value = '';
			selectedDevice.hidden = true;
			selectedName.textContent = '';
			selectedManufacturer.textContent = '';
			selectedStorage.textContent = '';
			storageField.hidden = true;
			storageSelect.replaceChildren(new Option('Pilih storage', ''));
			storageSelect.disabled = true;
			storageSelect.required = false;
			searchInput.setCustomValidity('');
		};

		const selectDevice = (device) => {
			const variants = storageVariants(device.storage_variants);
			deviceIdInput.value = device.id;
			searchInput.value = device.name;
			searchInput.setCustomValidity('');
			selectedName.textContent = device.name;
			selectedManufacturer.textContent = device.manufacturer_name || 'Merek tidak tersedia';
			selectedStorage.textContent = variants.length ? variants.join(' · ') : 'Informasi storage tidak tersedia';
			selectedDevice.hidden = false;
			resultsList.replaceChildren();
			resultsList.hidden = true;
			searchInput.setAttribute('aria-expanded', 'false');
			storageField.hidden = variants.length === 0;
			storageSelect.replaceChildren(new Option('Pilih storage', ''));

			variants.forEach((variant) => storageSelect.add(new Option(variant, variant)));
			storageSelect.disabled = variants.length === 0;
			storageSelect.required = variants.length > 0;
			if (variants.length === 1) storageSelect.value = variants[0];
			searchStatus.textContent = 'Perangkat dipilih. Pastikan profil pemeriksaan sesuai dengan perangkat.';
			purchasePriceAvailability.refresh();
		};

		const renderDevices = (devices) => {
			resultsList.replaceChildren();
			resultsList.removeAttribute('aria-busy');

			devices.forEach((device) => {
				const variants = storageVariants(device.storage_variants);
				const option = document.createElement('button');
				const title = document.createElement('strong');
				const details = document.createElement('span');
				const storage = document.createElement('small');

				option.type = 'button';
				option.className = 'workspace-device-option';
				option.setAttribute('role', 'option');
				option.setAttribute('aria-selected', 'false');
				title.textContent = device.name;
				details.textContent = device.manufacturer_name || 'Merek tidak tersedia';
				storage.textContent = variants.length ? variants.join(' · ') : 'Storage tidak tersedia';
				option.append(title, details, storage);
				option.addEventListener('click', () => selectDevice(device));
				resultsList.append(option);
			});

			resultsList.hidden = devices.length === 0;
			searchInput.setAttribute('aria-expanded', String(devices.length > 0));
			searchStatus.textContent = devices.length ? `${devices.length} perangkat ditemukan.` : 'Perangkat tidak ditemukan. Coba nama atau merek lain.';
		};

		const initialDevice = workspaceForm.dataset.initialDevice;
		if (initialDevice) {
			try {
				const device = JSON.parse(initialDevice);
				selectDevice(device);
				const previousStorage = workspaceForm.dataset.initialStorage;
				if (previousStorage && Array.from(storageSelect.options).some((option) => option.value === previousStorage)) {
					storageSelect.value = previousStorage;
				}
				purchasePriceAvailability.refresh();
			} catch {
				searchStatus.textContent = 'Perangkat sebelumnya tidak dapat dipulihkan. Silakan cari dan pilih kembali.';
				clearSelectedDevice();
			}
		}

		searchInput.addEventListener('input', () => {
			clearTimeout(searchTimer);
			activeRequest?.abort();
			clearSelectedDevice();
			resultsList.replaceChildren();
			resultsList.removeAttribute('aria-busy');
			resultsList.hidden = true;
			searchInput.setAttribute('aria-expanded', 'false');

			const query = searchInput.value.trim();
			if (query.length < 2) {
				searchStatus.textContent = 'Ketik minimal 2 karakter untuk mencari perangkat tersimpan.';
				return;
			}

			searchStatus.textContent = 'Mencari perangkat tersimpan…';
			searchTimer = setTimeout(async () => {
				activeRequest = new AbortController();
				resultsList.replaceChildren();
				for (let index = 0; index < 3; index += 1) {
					const skeleton = document.createElement('div');
					skeleton.className = 'workspace-device-skeleton';
					skeleton.setAttribute('aria-hidden', 'true');
					skeleton.innerHTML = '<span></span><span></span><span></span>';
					resultsList.append(skeleton);
				}
				resultsList.hidden = false;
				resultsList.setAttribute('aria-busy', 'true');

				try {
					const response = await fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
						headers: { Accept: 'application/json' },
						signal: activeRequest.signal,
					});
					if (!response.ok) throw new Error('Device search request failed.');

					const payload = await response.json();
					renderDevices(Array.isArray(payload.devices) ? payload.devices : []);
				} catch (error) {
					if (error.name === 'AbortError') return;

					resultsList.replaceChildren();
					resultsList.hidden = true;
					resultsList.removeAttribute('aria-busy');
					searchInput.setAttribute('aria-expanded', 'false');
					searchStatus.textContent = 'Pencarian perangkat gagal. Silakan coba lagi.';
				}
			}, 250);
		});

		workspaceForm.addEventListener('submit', (event) => {
			if (!deviceIdInput.value) {
				event.preventDefault();
				searchInput.setCustomValidity('Pilih perangkat dari hasil pencarian sebelum memulai assessment.');
				searchInput.reportValidity();
				return;
			}

			const submitButton = workspaceForm.querySelector('button[type="submit"]');
			if (submitButton) {
				submitButton.disabled = true;
				submitButton.setAttribute('aria-busy', 'true');
				const label = submitButton.querySelector('[data-submit-label]');
				if (label && submitButton.dataset.loadingLabel) label.textContent = submitButton.dataset.loadingLabel;
				submitButton.querySelector('[data-submit-spinner]')?.removeAttribute('hidden');
			}
		});
	}

	const form = document.querySelector('[data-inspection-form]');

	if (!form) return;

	const steps = Array.from(form.querySelectorAll('[data-question-step]'));
	const previousButton = form.querySelector('[data-previous]');
	const nextButton = form.querySelector('[data-next]');
	const submitButton = form.querySelector('[data-submit-evaluation]');
	const controls = form.querySelector('[data-inspection-controls]');
	const countLabel = form.querySelector('[data-step-count]');
	const progressBar = form.querySelector('[data-progress-bar]');
	const progressTrack = progressBar?.parentElement;
	const progressStatus = form.querySelector('[data-progress-status]');
	const categoryItems = Array.from(form.querySelectorAll('[data-category-index]'));
	let activeIndex = 0;

	if (!steps.length || !controls) return;

	const selectedAnswer = (step) => step.querySelector('input[type="radio"]:checked');

	const syncEvidenceFields = (step) => {
		const selected = selectedAnswer(step);
		const sourceField = step.querySelector('.source-select');
		const sourceSelect = step.querySelector('.source-select select');
		const isUnknown = selected?.value === 'unknown';

		sourceField.hidden = isUnknown;
		sourceSelect.disabled = isUnknown;
		if (isUnknown) sourceSelect.value = 'UNKNOWN';
	};

	const showStep = (index) => {
		activeIndex = index;
		steps.forEach((step, stepIndex) => {
			step.hidden = stepIndex !== activeIndex;
			step.querySelectorAll('input[type="radio"]').forEach((input) => {
				input.required = stepIndex === activeIndex;
			});
			syncEvidenceFields(step);
		});

		const selected = selectedAnswer(steps[activeIndex]);
		const categoryName = steps[activeIndex].dataset.category;
		const completedCount = String(activeIndex + 1).padStart(2, '0');
		countLabel.textContent = completedCount;
		progressBar.style.width = `${((activeIndex + 1) / steps.length) * 100}%`;
		progressTrack?.setAttribute('aria-valuenow', String(activeIndex + 1));
		progressStatus.textContent = `Pemeriksaan ${activeIndex + 1} dari ${steps.length}`;
		categoryItems.forEach((item) => {
			item.classList.toggle('is-current', item.textContent.trim().includes(categoryName));
		});
		previousButton.disabled = activeIndex === 0;
		previousButton.hidden = activeIndex === 0;
		nextButton.hidden = activeIndex === steps.length - 1;
		nextButton.disabled = !selected;
		submitButton.hidden = activeIndex !== steps.length - 1;
		submitButton.disabled = !selected;
	};

	form.addEventListener('change', (event) => {
		const step = event.target.closest('[data-question-step]');
		if (!step) return;

		syncEvidenceFields(step);
		if (step === steps[activeIndex]) {
			const hasAnswer = Boolean(selectedAnswer(step));
			nextButton.disabled = !hasAnswer;
			submitButton.disabled = !hasAnswer;
		}
	});

	previousButton.addEventListener('click', () => showStep(Math.max(0, activeIndex - 1)));
	nextButton.addEventListener('click', () => {
		if (selectedAnswer(steps[activeIndex])) showStep(Math.min(steps.length - 1, activeIndex + 1));
	});

	form.addEventListener('submit', (event) => {
		const unansweredIndex = steps.findIndex((step) => !selectedAnswer(step));
		if (unansweredIndex !== -1) {
			event.preventDefault();
			showStep(unansweredIndex);
			steps[unansweredIndex].querySelector('input[type="radio"]')?.focus();
			return;
		}

		submitButton.disabled = true;
		submitButton.innerHTML = 'Menghitung hasil <span aria-hidden="true">…</span>';
	});

	controls.hidden = false;
	showStep(0);
});

// Admin interactive console logic
document.addEventListener('DOMContentLoaded', () => {
	// 1. Modal open/close dialog handlers
	document.addEventListener('click', (event) => {
		const openModalBtn = event.target.closest('[data-open-modal]');
		if (openModalBtn) {
			const modalId = openModalBtn.dataset.openModal;
			const modal = document.getElementById(modalId);
			if (modal && typeof modal.showModal === 'function') {
				modal.showModal();
			}
			return;
		}

		const closeModalBtn = event.target.closest('[data-close-modal]');
		if (closeModalBtn) {
			const modalId = closeModalBtn.dataset.closeModal;
			const modal = modalId ? document.getElementById(modalId) : closeModalBtn.closest('dialog');
			modal?.close();
			return;
		}

		// Close dialog when clicking directly on backdrop
		if (event.target.tagName === 'DIALOG' && event.target.classList.contains('admin-modal')) {
			const rect = event.target.getBoundingClientRect();
			const isInDialog = (
				rect.top <= event.clientY &&
				event.clientY <= rect.top + rect.height &&
				rect.left <= event.clientX &&
				event.clientX <= rect.left + rect.width
			);
			if (!isInDialog) {
				event.target.close();
			}
		}
	});

	// 2. Admin Tab Switcher with URL synchronization
	const tabButtons = document.querySelectorAll('.admin-tab-btn[data-tab-target]');
	const tabContents = document.querySelectorAll('.admin-tab-content');

	if (tabButtons.length && tabContents.length) {
		const switchTab = (targetId, updateUrl = true) => {
			tabButtons.forEach((btn) => {
				const isActive = btn.dataset.tabTarget === targetId;
				btn.classList.toggle('is-active', isActive);
			});
			tabContents.forEach((content) => {
				const isActive = content.id === targetId;
				content.classList.toggle('is-active', isActive);
			});

			if (updateUrl) {
				const tabKey = targetId.replace('tab-', '');
				const url = new URL(window.location.href);
				url.searchParams.set('tab', tabKey);
				window.history.replaceState({}, '', url);
			}
		};

		tabButtons.forEach((btn) => {
			btn.addEventListener('click', () => {
				switchTab(btn.dataset.tabTarget);
			});
		});

		// Check if URL has ?tab=...
		const urlParams = new URLSearchParams(window.location.search);
		const requestedTab = urlParams.get('tab');
		if (requestedTab) {
			const targetId = `tab-${requestedTab}`;
			if (document.getElementById(targetId)) {
				switchTab(targetId, false);
			}
		}
	}

	// 3. Instant client-side search in admin tables
	document.querySelectorAll('[data-table-search]').forEach((input) => {
		const targetTable = document.getElementById(input.dataset.tableSearch);
		if (!targetTable) return;

		input.addEventListener('input', () => {
			const term = input.value.toLowerCase().trim();
			const rows = targetTable.querySelectorAll('tbody tr');
			rows.forEach((row) => {
				if (row.querySelector('.empty-table-cell')) return;
				const text = row.textContent.toLowerCase();
				row.style.display = text.includes(term) ? '' : 'none';
			});
		});
	});
});

