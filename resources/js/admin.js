import $ from 'jquery';
import * as bootstrap from 'bootstrap';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

const settingsForm = document.getElementById('website-settings-form');
const firstInvalidSettingsField = settingsForm?.querySelector('.is-invalid');
const invalidSettingsPane = firstInvalidSettingsField?.closest('.tab-pane');
const invalidSettingsTab = invalidSettingsPane
    ? document.querySelector(`[data-bs-target="#${invalidSettingsPane.id}"]`)
    : null;

if (invalidSettingsTab) {
    bootstrap.Tab.getOrCreateInstance(invalidSettingsTab).show();
}

const desktopSidebarToggle = document.querySelector('[data-admin-sidebar-desktop-toggle]');
if (desktopSidebarToggle) {
    const collapsedPreference = localStorage.getItem('admin-sidebar-collapsed') === 'true';
    document.body.classList.toggle('admin-sidebar-collapsed', collapsedPreference);
    desktopSidebarToggle.setAttribute('aria-expanded', String(!collapsedPreference));
    desktopSidebarToggle.setAttribute('aria-label', collapsedPreference ? 'Open navigation' : 'Close navigation');
    desktopSidebarToggle.setAttribute('title', collapsedPreference ? 'Open navigation' : 'Close navigation');

    desktopSidebarToggle.addEventListener('click', () => {
        const isCollapsed = document.body.classList.toggle('admin-sidebar-collapsed');
        localStorage.setItem('admin-sidebar-collapsed', String(isCollapsed));
        desktopSidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
        desktopSidebarToggle.setAttribute('aria-label', isCollapsed ? 'Open navigation' : 'Close navigation');
        desktopSidebarToggle.setAttribute('title', isCollapsed ? 'Open navigation' : 'Close navigation');
    });
}

async function convertImageFileToWebp(file, maxDimension = 1600, quality = 0.82) {
    if (!file || !file.type?.startsWith('image/') || file.type === 'image/webp' || file.type === 'image/svg+xml') {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
        const targetWidth = Math.max(1, Math.round(bitmap.width * scale));
        const targetHeight = Math.max(1, Math.round(bitmap.height * scale));
        const canvas = document.createElement('canvas');
        canvas.width = targetWidth;
        canvas.height = targetHeight;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            bitmap.close?.();
            return file;
        }

        ctx.drawImage(bitmap, 0, 0, targetWidth, targetHeight);
        bitmap.close?.();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
        if (!blob || blob.size === 0 || blob.size >= file.size) {
            return file;
        }

        const baseName = file.name.replace(/\.[^.]+$/, '') || 'image';
        return new File([blob], `${baseName}.webp`, { type: 'image/webp', lastModified: Date.now() });
    } catch (_) {
        return file;
    }
}

function attachClientWebpOptimizer(input, maxDimension = 1600, onOptimized = null) {
    if (!input) return;

    input.addEventListener('change', async () => {
        const files = Array.from(input.files || []);
        if (!files.length || typeof DataTransfer === 'undefined') {
            onOptimized?.(files);
            return;
        }

        const form = input.closest('form');
        const submitButton = form?.querySelector('button[type="submit"]');
        const wasDisabled = Boolean(submitButton?.disabled);
        if (submitButton) submitButton.disabled = true;

        try {
            const optimized = await Promise.all(files.map((file) => convertImageFileToWebp(file, maxDimension)));
            const transfer = new DataTransfer();
            optimized.forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
            onOptimized?.(optimized);
        } finally {
            if (submitButton) submitButton.disabled = wasDisabled;
        }
    });
}

attachClientWebpOptimizer(document.getElementById('images'), 1600);
attachClientWebpOptimizer(document.getElementById('logo'), 800);

document.querySelectorAll('[data-category-image-input]').forEach((input) => {
    attachClientWebpOptimizer(input, 1600, (files) => {
        const file = files?.[0];
        const preview = input.closest('form')?.querySelector('[data-category-image-preview]');
        if (!file || !preview) {
            return;
        }

        let image = preview.querySelector('[data-category-image-preview-image]');
        if (!image) {
            image = document.createElement('img');
            image.dataset.categoryImagePreviewImage = '';
            preview.replaceChildren(image);
        }

        image.src = URL.createObjectURL(file);
        image.alt = `${file.name} category image preview`;
    });
});

function appendVariantRow(form) {
    const list = form?.querySelector('[data-variant-list]');
    const template = form?.querySelector('[data-variant-template]');
    if (!list || !template || list.querySelectorAll('[data-variant-row]').length >= 100) {
        return null;
    }

    const index = Number(list.dataset.nextIndex || 0);
    list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
    list.dataset.nextIndex = String(index + 1);

    return list.lastElementChild;
}

function updateVariantLabel(row) {
    const colour = row?.querySelector('input[name$="[colour]"]')?.value.trim();
    const size = row?.querySelector('input[name$="[size]"]')?.value.trim();
    const label = row?.querySelector('[data-variant-label]');

    if (label) {
        label.textContent = colour && size ? `${colour} / ${size}` : 'New colour / size variant';
    }
}

function commaSeparatedValues(input) {
    const values = input.split(',').map((value) => value.trim()).filter(Boolean);

    return values.filter((value, index) => (
        values.findIndex((candidate) => candidate.toLowerCase() === value.toLowerCase()) === index
    ));
}

function selectedVariantOptions(form, pickerSelector, customSelector) {
    const picker = form?.querySelector(pickerSelector);
    const selectedOptions = [...(picker?.querySelectorAll('input[type="checkbox"]:checked') || [])]
        .map((option) => option.value);
    const customOptions = commaSeparatedValues(picker?.querySelector(customSelector)?.value || '');

    return [...new Map([...selectedOptions, ...customOptions]
        .map((option) => [option.toLowerCase(), option])).values()];
}

function variantToken(value, fallback, limit) {
    const token = value.toString().toUpperCase().replace(/[^A-Z0-9]+/g, '').slice(0, limit);

    return token || fallback;
}

function randomDigits(length) {
    const values = new Uint8Array(length);
    crypto.getRandomValues(values);

    return [...values].map((value) => String(value % 10)).join('');
}

function generatedVariantIdentifiers(colour, size) {
    const sku = `GUR-${variantToken(size, 'SIZE', 12)}-${variantToken(colour, 'COLOUR', 12)}-${randomDigits(4)}`;

    return { sku, barcode: `GUR${randomDigits(12)}` };
}

function updateMultiselectSummary(picker) {
    const selectedCount = picker?.querySelectorAll('input[type="checkbox"]:checked').length || 0;
    const customCount = commaSeparatedValues(picker?.querySelector('input[data-variant-colours], input[data-variant-sizes]')?.value || '').length;
    const totalCount = selectedCount + customCount;
    const summary = picker?.querySelector('[data-multiselect-summary]');

    if (summary) {
        const optionName = picker.matches('[data-variant-colour-picker]') ? 'colour' : 'size';
        summary.textContent = totalCount > 0
            ? `${totalCount} ${optionName}${totalCount === 1 ? '' : 's'} selected`
            : `Choose ${optionName}s`;
    }
}

document.querySelectorAll('.variant-multiselect').forEach(updateMultiselectSummary);

function filterDashboardRows(container, storeCode) {
    const activePanel = [...container.querySelectorAll('[data-dashboard-panel]')]
        .find((panel) => !panel.hidden);
    const rows = activePanel?.querySelectorAll('[data-dashboard-store-row]') || [];
    let visibleRows = 0;

    rows.forEach((row) => {
        const isVisible = storeCode === 'all' || row.dataset.dashboardStoreRow === storeCode;
        row.hidden = !isVisible;
        visibleRows += isVisible ? 1 : 0;
    });

    const filteredEmptyState = activePanel?.querySelector('[data-dashboard-filter-empty]');
    if (filteredEmptyState) {
        filteredEmptyState.hidden = rows.length === 0 || visibleRows > 0;
    }
}

document.addEventListener('click', (event) => {
    const dashboardTab = event.target.closest('[data-dashboard-tab]');
    if (dashboardTab) {
        const container = dashboardTab.closest('[data-dashboard-inventory]');
        const selectedPanel = dashboardTab.dataset.dashboardTab;

        container?.querySelectorAll('[data-dashboard-tab]').forEach((tab) => {
            const isActive = tab === dashboardTab;
            tab.classList.toggle('active', isActive);
            tab.setAttribute('aria-selected', String(isActive));
        });
        container?.querySelectorAll('[data-dashboard-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.dashboardPanel !== selectedPanel;
        });

        const activeFilter = container?.querySelector('[data-dashboard-store-filter].active');
        filterDashboardRows(container, activeFilter?.dataset.dashboardStoreFilter || 'all');

        return;
    }

    const dashboardStoreFilter = event.target.closest('[data-dashboard-store-filter]');
    if (dashboardStoreFilter) {
        const container = dashboardStoreFilter.closest('[data-dashboard-inventory]');

        container?.querySelectorAll('[data-dashboard-store-filter]').forEach((filter) => {
            const isActive = filter === dashboardStoreFilter;
            filter.classList.toggle('active', isActive);
            filter.setAttribute('aria-pressed', String(isActive));
        });
        filterDashboardRows(container, dashboardStoreFilter.dataset.dashboardStoreFilter);

        return;
    }

    const addAddressButton = event.target.closest('[data-add-address]');
    if (addAddressButton) {
        const form = addAddressButton.closest('form');
        const list = form?.querySelector('[data-address-list]');
        const template = form?.querySelector('[data-address-template]');
        if (!list || !template || list.querySelectorAll('[data-address-row]').length >= 10) {
            return;
        }

        const index = Number(list.dataset.nextIndex || 0);
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
        list.dataset.nextIndex = String(index + 1);
        form.querySelector('[data-address-empty]')?.setAttribute('hidden', '');
        list.lastElementChild?.querySelector('input:not([type="hidden"])')?.focus();

        return;
    }

    const removeAddressButton = event.target.closest('[data-remove-address]');
    if (removeAddressButton) {
        const form = removeAddressButton.closest('form');
        const list = form?.querySelector('[data-address-list]');
        removeAddressButton.closest('[data-address-row]')?.remove();

        if (list && list.querySelectorAll('[data-address-row]').length === 0) {
            form?.querySelector('[data-address-empty]')?.removeAttribute('hidden');
        }

        return;
    }

    const addButton = event.target.closest('[data-add-variant]');
    if (addButton) {
        const form = addButton.closest('form');
        appendVariantRow(form)?.querySelector('input')?.focus();

        return;
    }

    const generateButton = event.target.closest('[data-generate-variants]');
    if (generateButton) {
        const form = generateButton.closest('form');
        const colours = selectedVariantOptions(form, '[data-variant-colour-picker]', '[data-variant-colours]');
        const sizes = selectedVariantOptions(form, '[data-variant-size-picker]', '[data-variant-sizes]');
        const feedback = form?.querySelector('[data-variant-generator-feedback]');

        if (colours.length === 0 || sizes.length === 0) {
            if (feedback) {
                feedback.className = 'small mt-2 text-danger';
                feedback.textContent = 'Enter at least one colour and one size.';
            }

            return;
        }

        form.querySelectorAll('[data-variant-row]').forEach((row) => {
            const hasExistingId = Boolean(row.querySelector('input[name$="[id]"]'));
            const identityValues = ['sku', 'barcode', 'colour', 'size'].map(
                (field) => row.querySelector(`input[name$="[${field}]"]`)?.value.trim() || '',
            );
            const hasQuantity = [...row.querySelectorAll('input[name*="[quantities]"]')]
                .some((input) => Number(input.value) > 0);

            if (!hasExistingId && identityValues.every((value) => value === '') && !hasQuantity) {
                row.remove();
            }
        });

        const existingCombinations = new Set(
            [...form.querySelectorAll('[data-variant-row]')].map((row) => {
                const colour = row.querySelector('input[name$="[colour]"]')?.value.trim().toLowerCase() || '';
                const size = row.querySelector('input[name$="[size]"]')?.value.trim().toLowerCase() || '';

                return `${colour}|${size}`;
            }),
        );
        let createdCount = 0;
        let firstCreatedRow = null;

        colours.forEach((colour) => {
            sizes.forEach((size) => {
                const combination = `${colour.toLowerCase()}|${size.toLowerCase()}`;
                if (existingCombinations.has(combination)) {
                    return;
                }

                const row = appendVariantRow(form);
                if (!row) {
                    return;
                }

                row.querySelector('input[name$="[colour]"]').value = colour;
                row.querySelector('input[name$="[size]"]').value = size;
                const identifiers = generatedVariantIdentifiers(colour, size);
                row.querySelector('input[name$="[sku]"]').value = identifiers.sku;
                row.querySelector('input[name$="[barcode]"]').value = identifiers.barcode;
                updateVariantLabel(row);
                existingCombinations.add(combination);
                firstCreatedRow ??= row;
                createdCount += 1;
            });
        });

        if (feedback) {
            feedback.className = `small mt-2 ${createdCount > 0 ? 'text-success' : 'text-admin-muted'}`;
            feedback.textContent = createdCount > 0
                ? `${createdCount} colour and size combination${createdCount === 1 ? '' : 's'} added.`
                : 'All requested combinations already exist.';
        }
        firstCreatedRow?.querySelector('input[name$="[sku]"]')?.focus();

        return;
    }

    const removeButton = event.target.closest('[data-remove-variant]');
    if (removeButton) {
        removeButton.closest('[data-variant-row]')?.remove();
    }
});

document.addEventListener('input', (event) => {
    const customVariantOption = event.target.closest('[data-variant-colours], [data-variant-sizes]');
    if (customVariantOption) {
        updateMultiselectSummary(customVariantOption.closest('.variant-multiselect'));
    }

    const variantField = event.target.closest('input[name$="[colour]"], input[name$="[size]"]');
    if (variantField) {
        updateVariantLabel(variantField.closest('[data-variant-row]'));
    }
});

document.addEventListener('change', (event) => {
    const selectAllProducts = event.target.closest('[data-product-select-all]');
    if (selectAllProducts) {
        const form = selectAllProducts.form;
        document.querySelectorAll(`[data-product-select][form="${form?.id}"]`).forEach((checkbox) => {
            checkbox.checked = selectAllProducts.checked;
        });

        return;
    }

    const productSelection = event.target.closest('[data-product-select]');
    if (productSelection) {
        const form = productSelection.form;
        const selectAll = document.querySelector(`[data-product-select-all][form="${form?.id}"]`);
        const checkboxes = [...document.querySelectorAll(`[data-product-select][form="${form?.id}"]`)];
        const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;

        if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
            selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
        }

        return;
    }

    const variantOption = event.target.closest('.variant-multiselect input[type="checkbox"]');
    if (variantOption) {
        updateMultiselectSummary(variantOption.closest('.variant-multiselect'));
    }

    const defaultAddress = event.target.closest(
        'input[name$="[is_default_billing]"], input[name$="[is_default_shipping]"]',
    );

    if (!defaultAddress?.checked) {
        return;
    }

    const form = defaultAddress.closest('form');
    const fieldName = defaultAddress.name.endsWith('[is_default_billing]')
        ? 'is_default_billing'
        : 'is_default_shipping';

    form?.querySelectorAll(`input[type="checkbox"][name$="[${fieldName}]"]`).forEach((checkbox) => {
        if (checkbox !== defaultAddress) {
            checkbox.checked = false;
        }
    });
});

document.querySelectorAll('[data-video-uploader]').forEach((uploader) => {
    const uploadUrl = uploader.dataset.uploadUrl;
    const fileInput = uploader.querySelector('[data-video-file-input]');
    const pathInput = uploader.querySelector('[data-video-path-input]');
    const progressWrap = uploader.querySelector('[data-video-progress-wrap]');
    const progressBar = uploader.querySelector('[data-video-progress-bar]');
    const statusEl = uploader.querySelector('[data-video-status]');
    const percentEl = uploader.querySelector('[data-video-percent]');
    const errorEl = uploader.querySelector('[data-video-error]');
    const previewWrap = uploader.querySelector('[data-video-preview-wrap]');
    const previewPlayer = uploader.querySelector('[data-video-preview-player]');
    const clearBtn = uploader.querySelector('[data-video-clear-btn]');
    const form = uploader.closest('form');
    const submitBtn = form?.querySelector('button[type="submit"]');
    const defaultSubmitHtml = submitBtn?.innerHTML || '';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const CHUNK_SIZE = Math.max(524288, Number(uploader.dataset.chunkSize) || 1048576);
    const MAX_BYTES = 52428800; // 50 MB
    const IS_LOCAL_DEV = ['127.0.0.1', 'localhost'].includes(window.location.hostname);
    // Built-in php artisan serve handles one request at a time; parallel sockets on localhost risk resets.
    const CONCURRENCY = IS_LOCAL_DEV ? 1 : 3;
    const MAX_CHUNK_RETRIES = 4;
    let activeUploadToken = 0;
    let localPreviewObjectUrl = null;

    const showError = (message) => {
        if (!errorEl) return;
        errorEl.textContent = message;
        errorEl.hidden = !message;
    };

    const setUploadingState = (isUploading) => {
        if (!submitBtn) return;
        submitBtn.disabled = isUploading;
        submitBtn.innerHTML = isUploading ? 'Uploading video...' : defaultSubmitHtml;
    };

    const updateProgress = (pct, statusText) => {
        if (progressWrap) progressWrap.hidden = false;
        if (progressBar) progressBar.style.width = `${pct}%`;
        if (percentEl) percentEl.textContent = `${pct}%`;
        if (statusEl) statusEl.textContent = statusText;
    };

    const revokeLocalPreviewUrl = () => {
        if (localPreviewObjectUrl) {
            URL.revokeObjectURL(localPreviewObjectUrl);
            localPreviewObjectUrl = null;
        }
    };

    const createUploadId = () => {
        if (window.crypto?.randomUUID) {
            return window.crypto.randomUUID();
        }
        return `${Date.now().toString(16)}-${Math.random().toString(16).slice(2)}-${Math.random().toString(16).slice(2)}`;
    };

    clearBtn?.addEventListener('click', () => {
        activeUploadToken += 1;
        revokeLocalPreviewUrl();
        if (pathInput) pathInput.value = '';
        if (fileInput) fileInput.value = '';
        if (previewPlayer) {
            previewPlayer.pause();
            previewPlayer.removeAttribute('src');
            previewPlayer.load();
        }
        if (previewWrap) previewWrap.hidden = true;
        if (progressWrap) progressWrap.hidden = true;
        showError('');
        setUploadingState(false);
    });

    fileInput?.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file || !uploadUrl) return;

        showError('');
        const extension = (file.name.split('.').pop() || '').toLowerCase();
        if (!['mp4', 'webm', 'mov'].includes(extension)) {
            showError('Please choose an MP4, WebM, or MOV video file.');
            fileInput.value = '';
            return;
        }
        if (file.size > MAX_BYTES) {
            showError('Video size must be 50 MB or less.');
            fileInput.value = '';
            return;
        }

        const currentToken = ++activeUploadToken;
        const uploadId = createUploadId();
        const totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
        let completedChunks = 0;
        let nextChunkIndex = 0;
        let finalPayload = null;

        revokeLocalPreviewUrl();
        localPreviewObjectUrl = URL.createObjectURL(file);
        if (previewPlayer) {
            previewPlayer.src = localPreviewObjectUrl;
        }
        if (previewWrap) previewWrap.hidden = false;

        setUploadingState(true);
        updateProgress(0, totalChunks > 1 ? 'Uploading video (0%)...' : 'Uploading video...');

        const uploadChunkWithRetry = async (chunkIndex, chunkBlob) => {
            let lastError = null;
            for (let attempt = 1; attempt <= MAX_CHUNK_RETRIES; attempt++) {
                if (currentToken !== activeUploadToken) return null;

                const body = new FormData();
                body.append('upload_id', uploadId);
                body.append('chunk_index', String(chunkIndex));
                body.append('total_chunks', String(totalChunks));
                body.append('extension', extension);
                body.append('chunk', chunkBlob, `${uploadId}.part`);

                let shouldRetry = false;
                try {
                    const response = await fetch(uploadUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body,
                        credentials: 'same-origin',
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (response.ok) {
                        return payload;
                    }

                    const retryableStatus = response.status === 429 || response.status >= 500;
                    lastError = new Error(payload.message || `Video upload failed (${response.status}). Please try again.`);
                    if (!retryableStatus || attempt === MAX_CHUNK_RETRIES) {
                        throw lastError;
                    }
                    shouldRetry = true;
                } catch (err) {
                    const isNetworkFailure = err instanceof TypeError;
                    lastError = isNetworkFailure
                        ? new Error('Connection interrupted while uploading video. Please try again.')
                        : err;
                    if (!isNetworkFailure || attempt === MAX_CHUNK_RETRIES) {
                        throw lastError;
                    }
                    shouldRetry = true;
                }

                if (shouldRetry) {
                    await new Promise((resolve) => setTimeout(resolve, attempt * 350));
                }
            }

            throw lastError || new Error('Video upload failed. Please try again.');
        };

        const uploadWorker = async () => {
            while (true) {
                if (currentToken !== activeUploadToken) return;
                const chunkIndex = nextChunkIndex++;
                if (chunkIndex >= totalChunks) return;

                const start = chunkIndex * CHUNK_SIZE;
                const end = Math.min(file.size, start + CHUNK_SIZE);
                const chunkBlob = file.slice(start, end);

                const payload = await uploadChunkWithRetry(chunkIndex, chunkBlob);
                if (!payload || currentToken !== activeUploadToken) return;

                completedChunks += 1;
                const pct = Math.round((completedChunks / totalChunks) * 100);
                updateProgress(pct, pct < 100 ? `Uploading video (${pct}%)...` : 'Video uploaded and ready to save.');

                if (payload.complete) {
                    finalPayload = payload;
                }
            }
        };

        try {
            const workerCount = Math.min(CONCURRENCY, totalChunks);
            await Promise.all(Array.from({ length: workerCount }, () => uploadWorker()));

            if (currentToken !== activeUploadToken) return;

            if (finalPayload?.path) {
                if (pathInput) pathInput.value = finalPayload.path;
                const removeCheckbox = form?.querySelector('#remove_video');
                if (removeCheckbox) removeCheckbox.checked = false;
            }
        } catch (err) {
            if (currentToken !== activeUploadToken) return;
            if (pathInput) pathInput.value = '';
            if (progressWrap) progressWrap.hidden = true;
            showError(err?.message || 'Unable to upload video right now.');
        } finally {
            if (currentToken === activeUploadToken) {
                setUploadingState(false);
            }
        }
    });
});
