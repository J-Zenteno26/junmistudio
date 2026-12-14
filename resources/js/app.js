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

const adminSidebar = document.querySelector('[data-admin-sidebar]');

window.adminModal = (dialog) => ({
    opener: null,
    sync(open) {
        if (open && !dialog.open) {
            this.opener = document.activeElement;
            dialog.showModal();
            document.body.classList.add('admin-modal-open');
            this.$nextTick(() => (dialog.querySelector('input:not([type="hidden"]), textarea, select') ?? dialog.querySelector('button'))?.focus());
        } else if (!open && dialog.open) {
            dialog.close();
        }
    },
    onClose(wire, model, closeAction) {
        document.body.classList.remove('admin-modal-open');
        if (this.opener?.isConnected) {
            this.opener.focus();
        }

        if (wire[model]) {
            wire[closeAction]();
        }
    },
});

if (adminSidebar) {
    const menuToggle = document.querySelector('[data-admin-nav-toggle]');
    const menuClose = document.querySelector('[data-admin-nav-close]');
    const menuOverlay = document.querySelector('[data-admin-overlay]');
    const workspace = document.querySelector('[data-admin-workspace]');
    const userMenu = document.querySelector('[data-admin-user-menu]');
    const desktop = window.matchMedia('(min-width: 1024px)');

    const setMenuOpen = (open, returnFocus = false) => {
        const isOpen = open && !desktop.matches;
        adminSidebar.dataset.open = String(isOpen);
        adminSidebar.inert = !desktop.matches && !isOpen;
        adminSidebar.setAttribute('aria-hidden', String(!desktop.matches && !isOpen));
        workspace.inert = isOpen;
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
        menuOverlay.hidden = !isOpen;
        document.body.classList.toggle('admin-menu-open', isOpen);

        if (isOpen) {
            userMenu.open = false;
            requestAnimationFrame(() => menuClose.focus());
        } else if (returnFocus) {
            menuToggle.focus();
        }
    };

    setMenuOpen(false);
    menuToggle.addEventListener('click', () => setMenuOpen(adminSidebar.dataset.open !== 'true'));
    menuClose.addEventListener('click', () => setMenuOpen(false, true));
    menuOverlay.addEventListener('click', () => setMenuOpen(false, true));
    desktop.addEventListener('change', () => setMenuOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (adminSidebar.dataset.open === 'true') {
                setMenuOpen(false, true);
            }

            userMenu.open = false;
        }

        if (event.key === 'Tab' && adminSidebar.dataset.open === 'true') {
            const focusable = [...adminSidebar.querySelectorAll('a, button')];
            const first = focusable[0];
            const last = focusable.at(-1);

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    document.addEventListener('click', (event) => {
        if (!userMenu.contains(event.target)) {
            userMenu.open = false;
        }
    });
}
