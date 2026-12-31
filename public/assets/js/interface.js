(() => {
    'use strict';
    const root = document.documentElement;
    const themeButtons = document.querySelectorAll('[data-theme-toggle]');
    function syncTheme() {
        const dark = root.dataset.theme === 'dark';
        themeButtons.forEach(button => {
            button.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
            button.title = button.getAttribute('aria-label');
            const icon = button.querySelector('[data-theme-icon]');
            if (icon) icon.textContent = dark ? '☀' : '☾';
        });
    }
    themeButtons.forEach(button => button.addEventListener('click', () => {
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('fleettrack-theme', root.dataset.theme); } catch (_) {}
        syncTheme();
        document.dispatchEvent(new Event('fleettrack:theme'));
    }));
    syncTheme();

    const shell = document.querySelector('.app-shell');
    const toggle = document.querySelector('[data-menu-toggle]');
    const sidebar = document.getElementById('ft-sidebar');
    const scrim = document.querySelector('[data-close-sidebar]');
    if (shell && toggle && sidebar && scrim) {
        const mobile = window.matchMedia('(max-width: 850px)');
        function syncMenu() {
            const open = mobile.matches ? shell.classList.contains('nav-open') : !shell.classList.contains('nav-collapsed');
            toggle.setAttribute('aria-expanded', String(open));
            sidebar.inert = mobile.matches && !open;
            scrim.hidden = !(mobile.matches && open);
            if (mobile.matches && open) sidebar.querySelector('a')?.focus();
        }
        function closeMobile() {
            shell.classList.remove('nav-open');
            syncMenu();
            toggle.focus();
        }
        toggle.addEventListener('click', () => {
            if (mobile.matches) shell.classList.toggle('nav-open');
            else shell.classList.toggle('nav-collapsed');
            syncMenu();
        });
        mobile.addEventListener('change', () => {
            shell.classList.remove('nav-open');
            syncMenu();
        });
        scrim.addEventListener('click', closeMobile);
        sidebar.querySelector('[data-close-menu]')?.addEventListener('click', closeMobile);
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && mobile.matches && shell.classList.contains('nav-open')) closeMobile();
        });
        syncMenu();
    }

    // Filter only loaded rows, without changing server-side pagination or request parameters.
    document.querySelectorAll('table[id]').forEach(table => {
        const input = document.querySelector('[data-table-filter="' + table.id + '"]');
        const status = document.querySelector('[data-status-filter="' + table.id + '"]');
        if (!input && !status) return;
        const feedback = document.querySelector('[data-filter-count="' + table.id + '"]');
        function filter() {
            let count = 0;
            const query = input ? input.value.trim().toLowerCase() : '';
            const rows = [...table.querySelectorAll('tbody tr[data-record]')];
            for (const row of rows) {
                const visible = row.textContent.toLowerCase().includes(query) &&
                    (!status || !status.value || row.dataset.status === status.value);
                row.hidden = !visible;
                if (visible) count++;
            }
            if (feedback) feedback.textContent = count + ' of ' + rows.length + ' loaded records';
            const empty = table.querySelector('[data-filter-empty]');
            if (empty) empty.hidden = count !== 0;
        }
        input?.addEventListener('input', filter);
        status?.addEventListener('change', filter);
        filter();
    });

    const reveal = document.querySelector('[data-password-toggle]');
    if (reveal) reveal.addEventListener('click', () => {
        const password = document.getElementById('password');
        if (!password) return;
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        reveal.textContent = show ? 'Hide' : 'Show';
        reveal.setAttribute('aria-pressed', String(show));
    });

    const copy = document.querySelector('[data-copy-key]');
    if (copy) copy.addEventListener('click', async () => {
        const field = document.getElementById('apiKey');
        const feedback = document.getElementById('key-feedback');
        try {
            await navigator.clipboard.writeText(field.value);
            feedback.textContent = 'Key copied. Store it securely.';
        } catch (_) {
            field.select();
            feedback.textContent = 'Copy the selected key manually.';
        }
    });
})();
