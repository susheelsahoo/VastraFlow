document.querySelector('[data-toggle-password]')?.addEventListener('click', (event) => {
    const password = document.getElementById('password');
    const isVisible = password.type === 'text';

    password.type = isVisible ? 'password' : 'text';
    event.currentTarget.textContent = isVisible ? 'Show' : 'Hide';
    event.currentTarget.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
});
