(() => {
    const account = document.querySelector('[data-kh-account]');
    if (account) {
        const toggle = account.querySelector('.kh-account__toggle');
        const sidebar = account.querySelector('.kh-account__sidebar');
        const compact = matchMedia('(max-width: 767px)');

        const setExpanded = (open) => {
            sidebar.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
        };
        const sync = () => {
            const focusInSidebar = sidebar.contains(document.activeElement);
            if (!compact.matches && document.activeElement === toggle) {
                setExpanded(true);
                const target = sidebar.querySelector('[aria-current="page"]') || sidebar.querySelector('a');
                if (target) target.focus();
            }
            toggle.hidden = !compact.matches;
            if (compact.matches && focusInSidebar) toggle.focus();
            setExpanded(!compact.matches);
        };

        toggle.addEventListener('click', () => setExpanded(sidebar.hidden));
        account.addEventListener('keydown', (event) => {
            if (event.defaultPrevented || event.key !== 'Escape' || !compact.matches || sidebar.hidden) return;
            if (event.target !== toggle && !sidebar.contains(event.target)) return;
            setExpanded(false);
            toggle.focus();
        });
        compact.addEventListener('change', sync);
        sync();
    }

    const pending = new Map();
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('.woocommerce-account .woocommerce form:is(.woocommerce-form-login, .woocommerce-form-register, .woocommerce-EditAccountForm, .woocommerce-ResetPassword), .kh-account__content form:has([name="save_address"])')) return;
        if (pending.has(form)) {
            event.preventDefault();
            return;
        }
        queueMicrotask(() => {
            if (event.defaultPrevented) return;
            form.setAttribute('aria-busy', 'true');
            const button = event.submitter;
            if (button) button.dataset.khPending = '';
            pending.set(form, button);
        });
    });
    window.addEventListener('pageshow', () => {
        for (const [form, button] of pending) {
            form.removeAttribute('aria-busy');
            if (button) delete button.dataset.khPending;
        }
        pending.clear();
    });
})();
