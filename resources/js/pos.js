import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const formatCurrency = (amount) => new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
}).format(amount);

const escapeHTML = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
})[character]);

const products = [...document.querySelectorAll('[data-pos-product]')].map((card) => ({
    barcode: card.dataset.barcode,
    card,
    image: card.dataset.image,
    name: card.dataset.name,
    price: Number(card.dataset.price),
    sku: card.dataset.sku,
    stock: Number(card.dataset.stock),
    variantId: Number(card.dataset.variantId),
    variant: card.dataset.variant,
}));

const previousItems = (() => {
    try {
        return JSON.parse(document.querySelector('[data-sale-items]')?.value || '[]');
    } catch {
        return [];
    }
})();
const cart = previousItems.flatMap((previousItem) => {
    const product = products.find((item) => item.variantId === Number(previousItem.variant_id));
    const quantity = Number(previousItem.quantity);
    return product && Number.isInteger(quantity) && quantity > 0 && quantity <= product.stock
        ? [{ ...product, quantity }]
        : [];
});

let toastTimer;

const showToast = (message) => {
    const toast = document.querySelector('[data-pos-toast]');
    if (!toast) {
        return;
    }

    toast.textContent = message;
    toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('is-visible'), 2600);
};

const renderCart = () => {
    const container = document.querySelector('[data-cart-items]');
    const emptyState = document.querySelector('[data-empty-cart]');
    if (!container || !emptyState) {
        return;
    }

    emptyState.hidden = cart.length > 0;
    container.hidden = cart.length === 0;
    container.innerHTML = cart.map((item, index) => `
        <article class="pos-cart-item">
            <img src="${escapeHTML(item.image)}" alt="${escapeHTML(item.name)}" loading="lazy" decoding="async">
            <div>
                <h3>${escapeHTML(item.name)}</h3>
                <p>${escapeHTML(item.variant)}</p>
                <div class="pos-cart-line">
                    <div class="pos-quantity">
                        <button type="button" data-cart-decrease="${index}" aria-label="Decrease ${item.name}">−</button>
                        <span>${item.quantity}</span>
                        <button type="button" data-cart-increase="${index}" aria-label="Increase ${item.name}">+</button>
                    </div>
                    <strong>${formatCurrency(item.price * item.quantity)}</strong>
                </div>
            </div>
        </article>
    `).join('');

    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const discountType = document.querySelector('[data-discount-type]')?.value;
    const discountInput = document.querySelector('[data-discount-value]');
    let discountValue = Number(discountInput?.value || 0);
    if (cart.length === 0 && discountInput) {
        discountInput.value = '0';
        discountValue = 0;
    }

    if (discountInput) {
        discountInput.max = discountType === 'percentage' ? '100' : subtotal.toFixed(2);
        if (discountType !== 'percentage' && discountValue > subtotal) {
            discountInput.value = subtotal.toFixed(2);
            discountValue = subtotal;
        }
    }

    const discount = discountType === 'percentage'
        ? subtotal * Math.min(100, discountValue) / 100
        : Math.min(subtotal, discountValue);
    const total = Math.max(0, subtotal - discount);
    document.querySelector('[data-cart-subtotal]').textContent = formatCurrency(subtotal);
    document.querySelector('[data-cart-discount]').textContent = formatCurrency(discount);
    document.querySelector('[data-cart-total]').textContent = formatCurrency(total);
    document.querySelector('[data-pay-total]').textContent = formatCurrency(total);
    document.querySelector('[data-complete-sale]').disabled = cart.length === 0;
};

const addProduct = (product) => {
    const existing = cart.find((item) => item.variantId === product.variantId);
    if (existing) {
        if (existing.quantity >= product.stock) {
            showToast(`Only ${product.stock} units are available at this store.`);
            return;
        }

        existing.quantity += 1;
    } else {
        cart.push({ ...product, quantity: 1 });
    }

    renderCart();
    showToast(`${product.name} added to the cart.`);
};

const filterProducts = () => {
    const query = document.querySelector('[data-product-search]')?.value.trim().toLowerCase() || '';
    let visibleCount = 0;

    products.forEach((product) => {
        const matchesQuery = query === ''
            || product.name.toLowerCase().includes(query)
            || product.variant.toLowerCase().includes(query)
            || product.sku.toLowerCase().includes(query)
            || product.barcode.includes(query);
        const isVisible = matchesQuery;

        product.card.hidden = !isVisible;
        visibleCount += isVisible ? 1 : 0;
    });

    const noResults = document.querySelector('[data-no-results]');
    if (noResults) {
        noResults.hidden = visibleCount > 0;
    }
};

document.addEventListener('click', (event) => {
    const addButton = event.target.closest('[data-add-product]');
    if (addButton) {
        const product = products.find((item) => item.card === addButton.closest('[data-pos-product]'));
        if (product) {
            addProduct(product);
        }
        return;
    }

    const increaseButton = event.target.closest('[data-cart-increase]');
    if (increaseButton) {
        const item = cart[Number(increaseButton.dataset.cartIncrease)];
        if (item && item.quantity < item.stock) {
            item.quantity += 1;
            renderCart();
        } else if (item) {
            showToast(`Only ${item.stock} units are available at this store.`);
        }
        return;
    }

    const decreaseButton = event.target.closest('[data-cart-decrease]');
    if (decreaseButton) {
        const index = Number(decreaseButton.dataset.cartDecrease);
        if (cart[index]) {
            cart[index].quantity -= 1;
            if (cart[index].quantity <= 0) {
                cart.splice(index, 1);
            }
            renderCart();
        }
        return;
    }

    const clearButton = event.target.closest('[data-clear-cart]');
    if (clearButton) {
        cart.splice(0, cart.length);
        const discountValue = document.querySelector('[data-discount-value]');
        const discountType = document.querySelector('[data-discount-type]');
        if (discountValue) {
            discountValue.value = '0';
        }
        if (discountType) {
            discountType.value = 'fixed';
        }
        renderCart();
        showToast('Cart cleared.');
        return;
    }

    const paymentButton = event.target.closest('[data-payment-method]');
    if (paymentButton) {
        document.querySelector('[data-selected-payment]').value = paymentButton.dataset.paymentMethod;
        document.querySelectorAll('[data-payment-method]').forEach((button) => {
            button.classList.toggle('is-active', button === paymentButton);
        });
        return;
    }

    if (event.target.closest('[data-focus-search]')) {
        document.querySelector('[data-product-search]')?.focus();
        return;
    }

});

document.querySelector('[data-pos-sale-form]')?.addEventListener('submit', (event) => {
    if (cart.length === 0) {
        event.preventDefault();
        return;
    }

    document.querySelector('[data-sale-items]').value = JSON.stringify(cart.map((item) => ({
        variant_id: item.variantId,
        quantity: item.quantity,
    })));
    document.querySelector('[data-complete-sale]').disabled = true;
});

let productSearchTimer = null;
const debouncedFilterProducts = () => {
    window.clearTimeout(productSearchTimer);
    productSearchTimer = window.setTimeout(filterProducts, 150);
};

document.querySelector('[data-product-search]')?.addEventListener('input', debouncedFilterProducts);
document.querySelector('[data-product-search]')?.addEventListener('search', () => {
    window.clearTimeout(productSearchTimer);
    filterProducts();
});
document.querySelector('[data-discount-type]')?.addEventListener('change', renderCart);
document.querySelector('[data-discount-value]')?.addEventListener('input', renderCart);
document.addEventListener('keydown', (event) => {
    if (event.key === 'F2') {
        event.preventDefault();
        document.querySelector('[data-product-search]')?.focus();
    }
});
document.querySelector('[data-product-search]')?.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter') {
        return;
    }

    event.preventDefault();
    const barcode = event.currentTarget.value.trim();
    const product = products.find((item) => item.barcode === barcode);
    if (product) {
        addProduct(product);
        event.currentTarget.select();
    } else if (barcode !== '') {
        showToast(`No product found for barcode ${barcode}.`);
        event.currentTarget.select();
    }
});

const updateClock = () => {
    const clock = document.querySelector('[data-pos-clock]');
    if (clock) {
        clock.textContent = new Intl.DateTimeFormat('en-IN', {
            hour: '2-digit',
            minute: '2-digit',
        }).format(new Date());
        const date = document.querySelector('[data-pos-date]');
        if (date) {
            date.textContent = new Intl.DateTimeFormat('en-IN', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
            }).format(new Date());
        }
    }
};

renderCart();
updateClock();
setInterval(updateClock, 30000);
