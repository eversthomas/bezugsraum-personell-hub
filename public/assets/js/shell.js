// Icon-Leiste und Navigationsspalte: jede merkt ihren Zustand. Unter 900 px ein Off-Canvas.
const shell = document.querySelector('[data-shell]');

if (shell) {
    const scrim = shell.querySelector('[data-nav-scrim]');
    const opener = shell.querySelector('[data-nav-open]');
    const closer = shell.querySelector('[data-nav-close]');
    const panel = shell.querySelector('[data-nav-panel]');
    const main = shell.querySelector('[data-shell-main]');
    const wide = window.matchMedia('(min-width: 900px)');
    let open = false;

    const visible = (node) => {
        const style = window.getComputedStyle(node);
        return style.display !== 'none' && style.visibility !== 'hidden';
    };

    const focusable = () =>
        [...shell.querySelectorAll('.rail a, .nav a, .nav button')].filter(visible);

    function setOpen(next) {
        open = next && !wide.matches;
        shell.classList.toggle('is-open', open);
        if (scrim) {
            scrim.hidden = !open;
        }
        if (opener) {
            opener.setAttribute('aria-expanded', String(open));
        }
        if (main) {
            main.inert = open;
        }
        document.body.classList.toggle('nav-locked', open);
        if (open) {
            (closer && visible(closer) ? closer : focusable()[0] ?? panel)?.focus();
        } else if (opener && document.activeElement && (panel?.contains(document.activeElement) || shell.querySelector('.rail')?.contains(document.activeElement))) {
            opener.focus();
        }
    }

    opener?.addEventListener('click', () => setOpen(true));
    closer?.addEventListener('click', () => setOpen(false));
    scrim?.addEventListener('click', () => setOpen(false));
    wide.addEventListener('change', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (!open) {
            return;
        }
        if (event.key === 'Escape') {
            setOpen(false);
            return;
        }
        if (event.key !== 'Tab') {
            return;
        }
        const items = focusable();
        const first = items[0];
        const last = items[items.length - 1];
        if (!first || !last) {
            return;
        }
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    let startX = null;
    shell.querySelectorAll('.rail, .nav').forEach((column) => {
        column.addEventListener('touchstart', (event) => {
            startX = event.touches[0].clientX;
        }, { passive: true });
        column.addEventListener('touchend', (event) => {
            if (startX !== null && event.changedTouches[0].clientX - startX < -60) {
                setOpen(false);
            }
            startX = null;
        });
    });

    const apply = (name, closed) => {
        if (closed) {
            document.documentElement.setAttribute(name, 'closed');
        } else {
            document.documentElement.removeAttribute(name);
        }
        const keys = { 'data-nav': 'ph-nav', 'data-rail': 'ph-rail', 'data-context': 'ph-context' };
        try {
            window.localStorage.setItem(keys[name] || name, closed ? 'closed' : 'open');
        } catch {
            /* Speicher gesperrt */
        }
        shell.querySelectorAll(`[data-toggle="${name}"]`).forEach((button) => {
            button.setAttribute('aria-pressed', String(closed));
        });
    };

    shell.querySelectorAll('[data-toggle]').forEach((button) => {
        const name = button.dataset.toggle;
        button.setAttribute('aria-pressed', String(document.documentElement.getAttribute(name) === 'closed'));
        button.addEventListener('click', () => {
            apply(name, document.documentElement.getAttribute(name) !== 'closed');
        });
    });

    const contextWide = window.matchMedia('(min-width: 1280px)');
    const applyContextDefault = () => {
        let stored = null;
        try {
            stored = window.localStorage.getItem('ph-context');
        } catch {
            stored = null;
        }
        if (stored === 'open' || stored === 'closed') {
            return;
        }
        if (contextWide.matches) {
            document.documentElement.removeAttribute('data-context');
        } else {
            document.documentElement.setAttribute('data-context', 'closed');
        }
        shell.querySelectorAll('[data-toggle="data-context"]').forEach((button) => {
            button.setAttribute('aria-pressed', String(document.documentElement.getAttribute('data-context') === 'closed'));
        });
    };
    contextWide.addEventListener('change', applyContextDefault);

    if (window.location.hash === '#erfassen') {
        document.querySelector('[data-capture-text]')?.focus();
    }
}
