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
        const workspace = document.querySelector('.workspace');
        const skip = document.querySelector('.skip-link');
        function syncMenu() {
            const open = mobile.matches ? shell.classList.contains('nav-open') : !shell.classList.contains('nav-collapsed');
            const modal = mobile.matches && open;
            toggle.setAttribute('aria-expanded', String(open));
            sidebar.inert = mobile.matches && !open;
            if (workspace) workspace.inert = modal;
            if (skip) skip.inert = modal;
            scrim.hidden = !modal;
            if (modal) {
                sidebar.setAttribute('role', 'dialog');
                sidebar.setAttribute('aria-modal', 'true');
            } else {
                sidebar.removeAttribute('role');
                sidebar.removeAttribute('aria-modal');
            }
        }
        function closeMobile() {
            shell.classList.remove('nav-open');
            syncMenu();
            toggle.focus({preventScroll: true});
        }
        toggle.addEventListener('click', () => {
            if (mobile.matches) {
                shell.classList.toggle('nav-open');
                syncMenu();
                if (shell.classList.contains('nav-open')) sidebar.querySelector('[data-close-menu]')?.focus();
            } else {
                shell.classList.toggle('nav-collapsed');
                syncMenu();
            }
        });
        mobile.addEventListener('change', () => {
            const wasOpen = shell.classList.contains('nav-open');
            shell.classList.remove('nav-open');
            syncMenu();
            if (wasOpen || (mobile.matches && sidebar.contains(document.activeElement))) toggle.focus({preventScroll: true});
        });
        scrim.addEventListener('click', closeMobile);
        sidebar.querySelector('[data-close-menu]')?.addEventListener('click', closeMobile);
        document.addEventListener('keydown', event => {
            if (!mobile.matches || !shell.classList.contains('nav-open')) return;
            if (event.key === 'Escape') { event.preventDefault(); closeMobile(); }
            if (event.key !== 'Tab') return;
            const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex="0"]')]
                .filter(node => node.getClientRects().length);
            const first = focusable[0], last = focusable[focusable.length - 1];
            if (!first) return;
            const inside = sidebar.contains(document.activeElement);
            if (event.shiftKey && (!inside || document.activeElement === first)) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && (!inside || document.activeElement === last)) { event.preventDefault(); first.focus(); }
        });
        syncMenu();
    }

    // Only overflowed tables enter the keyboard tab order. Preserve native table semantics.
    document.querySelectorAll('.table-wrap, .trip-table-wrap').forEach((wrap, index) => {
        const table = wrap.querySelector('table');
        if (!table) return;
        const hint = document.createElement('p');
        hint.className = 'table-scroll-hint';
        hint.id = 'table-scroll-hint-' + index;
        hint.textContent = 'Scroll horizontally to see more columns.';
        hint.hidden = true;
        wrap.after(hint);
        wrap.setAttribute('role', 'region');
        wrap.setAttribute('aria-label', 'Table: ' + [...table.querySelectorAll('thead th')].map(th => th.textContent.trim()).join(', '));
        wrap.setAttribute('aria-describedby', hint.id);
        function measure() {
            const overflow = wrap.scrollWidth > wrap.clientWidth + 1;
            hint.hidden = !overflow;
            if (overflow) wrap.tabIndex = 0;
            else wrap.removeAttribute('tabindex');
        }
        measure();
        if (typeof ResizeObserver !== 'undefined') {
            const observer = new ResizeObserver(measure);
            observer.observe(wrap);
            observer.observe(table);
        } else window.addEventListener('resize', measure);
    });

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
