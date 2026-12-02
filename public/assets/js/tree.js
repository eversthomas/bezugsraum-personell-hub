// Baum in der Navigationsspalte. Ebenen, Aufklappen, aktiver Eintrag, Kontextmenü, Tastatur.
// Die heutigen Einträge sind flach. Notizbücher, Abschnitte und Seiten setzen später dieselben Attribute.
const tree = document.querySelector('[data-tree]');

if (tree) {
    const KEY = 'ph-tree';

    const stored = () => {
        try {
            const data = JSON.parse(window.localStorage.getItem(KEY) || '{}');
            return data && typeof data === 'object' ? data : {};
        } catch {
            return {};
        }
    };

    const save = (id, open) => {
        try {
            const data = stored();
            data[id] = open ? '1' : '0';
            window.localStorage.setItem(KEY, JSON.stringify(data));
        } catch {
            /* Speicher gesperrt */
        }
    };

    const groupOf = (toggle) => toggle.closest('li')?.querySelector(':scope > ul');

    const setOpen = (toggle, open, persist) => {
        toggle.setAttribute('aria-expanded', String(open));
        const group = groupOf(toggle);
        if (group) {
            group.hidden = !open;
        }
        if (persist && toggle.dataset.treeBranch) {
            save(toggle.dataset.treeBranch, open);
        }
    };

    const state = stored();
    tree.querySelectorAll('[data-tree-toggle]').forEach((toggle) => {
        const id = toggle.dataset.treeBranch;
        if (id && state[id] === '0') {
            setOpen(toggle, false, false);
        }
        toggle.addEventListener('click', () => setOpen(toggle, toggle.getAttribute('aria-expanded') !== 'true', true));
    });

    const visible = () => [...tree.querySelectorAll('[data-tree-item]')].filter((node) => node.offsetParent !== null);

    const focusAt = (index) => {
        const nodes = visible();
        if (nodes.length === 0) {
            return;
        }
        const next = nodes[(index + nodes.length) % nodes.length];
        nodes.forEach((node) => node.setAttribute('tabindex', node === next ? '0' : '-1'));
        next.focus();
    };

    visible().forEach((node, index) => node.setAttribute('tabindex', index === 0 ? '0' : '-1'));

    tree.addEventListener('keydown', (event) => {
        const current = event.target.closest('[data-tree-item]');
        if (!current || event.altKey || event.metaKey || event.ctrlKey) {
            return;
        }
        const nodes = visible();
        const index = nodes.indexOf(current);
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            focusAt(index + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            focusAt(index - 1);
        } else if (event.key === 'Home') {
            event.preventDefault();
            focusAt(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            focusAt(nodes.length - 1);
        } else if (event.key === 'ArrowRight' && current.hasAttribute('data-tree-toggle')) {
            event.preventDefault();
            if (current.getAttribute('aria-expanded') !== 'true') {
                setOpen(current, true, true);
            } else {
                focusAt(index + 1);
            }
        } else if (event.key === 'ArrowLeft' && current.hasAttribute('data-tree-toggle')) {
            event.preventDefault();
            setOpen(current, false, true);
        } else if ((event.key === 'Enter' || event.key === ' ') && current.hasAttribute('data-tree-toggle')) {
            event.preventDefault();
            setOpen(current, current.getAttribute('aria-expanded') !== 'true', true);
        }
    });

    const closeMenus = () => {
        tree.querySelectorAll('.tree__menu').forEach((menu) => {
            menu.hidden = true;
        });
    };

    tree.addEventListener('click', (event) => {
        const button = event.target.closest('[data-tree-menu]');
        if (!button) {
            if (!event.target.closest('.tree__menu')) {
                closeMenus();
            }
            return;
        }
        const menu = button.parentElement?.querySelector('.tree__menu');
        if (!menu) {
            return;
        }
        const open = menu.hidden;
        closeMenus();
        menu.hidden = !open;
        if (open) {
            menu.querySelector('button')?.focus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenus();
        }
    });
}
