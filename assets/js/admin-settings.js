(() => {
    const root = document.querySelector('.kh-settings');
    if (!root) return;

    const tabs = Array.from(root.querySelectorAll('[data-settings-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-settings-panel]'));
    const show = (key, updateUrl = false) => {
        tabs.forEach(tab => {
            if (tab.dataset.settingsTab === key) tab.setAttribute('aria-current', 'location');
            else tab.removeAttribute('aria-current');
        });
        panels.forEach(panel => { panel.hidden = panel.dataset.settingsPanel !== key; });

        if (!updateUrl) return;
        const url = new URL(window.location.href);
        url.searchParams.set('section', key);
        if (url.searchParams.get('settings-updated')) url.searchParams.delete('settings-updated');
        url.searchParams.delete('khaghani_transfer');
        url.hash = '';
        window.history.replaceState(null, '', url);
    };

    tabs.forEach(tab => {
        tab.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
            event.preventDefault();
            show(tab.dataset.settingsTab, true);
        });
    });

    const fromHash = () => panels.find(panel => '#' + panel.id === window.location.hash);
    show(fromHash()?.dataset.settingsPanel || root.dataset.section);
    window.addEventListener('hashchange', () => {
        const panel = fromHash();
        if (panel) show(panel.dataset.settingsPanel);
    });

    let revealingInvalid = false;
    root.addEventListener('invalid', event => {
        if (revealingInvalid) return;
        revealingInvalid = true;
        queueMicrotask(() => { revealingInvalid = false; });
        const panel = event.target.closest('[data-settings-panel]');
        if (panel?.hidden) show(panel.dataset.settingsPanel, true);
    }, true);

    root.addEventListener('submit', event => {
        const referer = event.target.querySelector('input[name="_wp_http_referer"]');
        if (!referer) return;
        const url = new URL(window.location.href);
        const current = tabs.find(tab => tab.hasAttribute('aria-current'));
        if (current) url.searchParams.set('section', current.dataset.settingsTab);
        url.searchParams.delete('settings-updated');
        url.searchParams.delete('khaghani_transfer');
        referer.value = url.pathname + url.search;
    });
})();
