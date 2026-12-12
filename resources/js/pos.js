import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const formatCurrency = (amount) => new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    maximumFractionDigits: 0,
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
    category: card.dataset.category,
    image: card.dataset.image,
    name: card.dataset.name,
    price: Number(card.dataset.price),
    sku: card.dataset.sku,
    stock: Number(card.dataset.stock),
    variant: card.dataset.variant,
}));

const cart = [];

let activeCategory = 'All';
let selectedPaymentMethod = 'Cash';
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
            <img src="${escapeHTML(item.image)}" alt="${escapeHTML(item.name)}">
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

    const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    document.querySelector('[data-cart-subtotal]').textContent = formatCurrency(total);
    document.querySelector('[data-cart-total]').textContent = formatCurrency(total);
    document.querySelector('[data-pay-total]').textContent = formatCurrency(total);
};

const addProduct = (product) => {
    const existing = cart.find((item) => item.barcode === product.barcode);
    if (existing) {
        if (existing.quantity >= product.stock) {
            showToast(`Only ${product.stock} preview units are available.`);
            return;
        }

        existing.quantity += 1;
    } else {
        cart.push({ ...product, quantity: 1 });
    }

    renderCart();
    showToast(`${product.name} added to the preview cart.`);
};

const filterProducts = () => {
    const query = document.querySelector('[data-product-search]')?.value.trim().toLowerCase() || '';
    let visibleCount = 0;

    products.forEach((product) => {
        const matchesCategory = activeCategory === 'All' || product.category === activeCategory;
        const matchesQuery = query === ''
            || product.name.toLowerCase().includes(query)
            || product.variant.toLowerCase().includes(query)
            || product.sku.toLowerCase().includes(query)
            || product.barcode.includes(query);
        const isVisible = matchesCategory && matchesQuery;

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

    const categoryButton = event.target.closest('[data-category]');
    if (categoryButton) {
        activeCategory = categoryButton.dataset.category;
        document.querySelectorAll('[data-category]').forEach((button) => {
            button.classList.toggle('is-active', button === categoryButton);
        });
        filterProducts();
        return;
    }

    const increaseButton = event.target.closest('[data-cart-increase]');
    if (increaseButton) {
        const item = cart[Number(increaseButton.dataset.cartIncrease)];
        if (item && item.quantity < item.stock) {
            item.quantity += 1;
            renderCart();
        } else if (item) {
            showToast(`Only ${item.stock} preview units are available.`);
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
        renderCart();
        showToast('Preview cart cleared.');
        return;
    }

    const paymentButton = event.target.closest('[data-payment-method]');
    if (paymentButton) {
        selectedPaymentMethod = paymentButton.dataset.paymentMethod;
        document.querySelectorAll('[data-payment-method]').forEach((button) => {
            button.classList.toggle('is-active', button === paymentButton);
        });
        return;
    }

    if (event.target.closest('[data-complete-sale]')) {
        showToast(`Preview only: ${selectedPaymentMethod} payment and sale were not submitted.`);
        return;
    }

    const previewAction = event.target.closest('[data-preview-action]');
    if (previewAction) {
        showToast(previewAction.dataset.previewAction);
    }
});

document.querySelector('[data-product-search]')?.addEventListener('input', filterProducts);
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
    }
});

const updateClock = () => {
    const clock = document.querySelector('[data-pos-clock]');
    if (clock) {
        clock.textContent = new Intl.DateTimeFormat('en-IN', {
            hour: '2-digit',
            minute: '2-digit',
        }).format(new Date());
    }
};

renderCart();
updateClock();
setInterval(updateClock, 30000);
