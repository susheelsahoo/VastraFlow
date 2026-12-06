import $ from 'jquery';
import * as bootstrap from 'bootstrap';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

document.addEventListener('click', (event) => {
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
