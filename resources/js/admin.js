import $ from 'jquery';
import * as bootstrap from 'bootstrap';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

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
        const list = form?.querySelector('[data-variant-list]');
        const template = form?.querySelector('[data-variant-template]');
        if (!list || !template) {
            return;
        }

        const index = Number(list.dataset.nextIndex || 0);
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
        list.dataset.nextIndex = String(index + 1);
        list.lastElementChild?.querySelector('input')?.focus();

        return;
    }

    const removeButton = event.target.closest('[data-remove-variant]');
    if (removeButton) {
        removeButton.closest('[data-variant-row]')?.remove();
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
