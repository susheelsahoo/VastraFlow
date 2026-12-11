import $ from 'jquery';
import * as bootstrap from 'bootstrap';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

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

document.addEventListener('click', (event) => {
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
        const colours = commaSeparatedValues(form?.querySelector('[data-variant-colours]')?.value || '');
        const sizes = commaSeparatedValues(form?.querySelector('[data-variant-sizes]')?.value || '');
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
    const variantField = event.target.closest('input[name$="[colour]"], input[name$="[size]"]');
    if (variantField) {
        updateVariantLabel(variantField.closest('[data-variant-row]'));
    }
});

document.addEventListener('change', (event) => {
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
