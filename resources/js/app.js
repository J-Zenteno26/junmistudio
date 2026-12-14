const passwordToggle = document.querySelector('[data-password-toggle]');
const passwordInput = document.querySelector('#password');

passwordToggle?.addEventListener('click', () => {
    const isVisible = passwordInput.type === 'password';
    passwordInput.type = isVisible ? 'text' : 'password';
    passwordToggle.textContent = isVisible ? 'Ocultar' : 'Mostrar';
    passwordToggle.setAttribute('aria-pressed', String(isVisible));
});

document.querySelector('[data-login-form]')?.addEventListener('submit', (event) => {
    if (!event.currentTarget.checkValidity()) {
        return;
    }

    const submitButton = event.currentTarget.querySelector('[data-submit-button]');
    submitButton.disabled = true;
    submitButton.querySelector('[data-submit-label]').textContent = 'Ingresando…';
});
