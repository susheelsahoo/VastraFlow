import $ from 'jquery';
import * as bootstrap from 'bootstrap';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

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

document.querySelectorAll('[data-category-image-input]').forEach((input) => {
    input.addEventListener('change', () => {
        const file = input.files?.[0];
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
