// Löschen ohne Nachfrage: der Eintrag verschwindet, Rückgängig holt ihn zurück,
// erst danach geht er wirklich weg.
import { showToast } from './toast.js';

const pending = new Map();

document.querySelectorAll('[data-more]').forEach((button) => {
    const panel = document.getElementById(button.getAttribute('aria-controls') || '');
    button.addEventListener('click', () => {
        if (!panel) {
            return;
        }
        const open = panel.hidden;
        panel.hidden = !open;
        button.setAttribute('aria-expanded', String(open));
    });
});

async function commit(form) {
    const timer = pending.get(form);
    if (timer) {
        window.clearTimeout(timer);
    }
    pending.delete(form);
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) {
            throw new Error('status');
        }
    } catch {
        const article = form.closest('article');
        if (article) {
            article.hidden = false;
        }
        showToast('Löschen hat nicht geklappt.');
    }
}

document.querySelectorAll('form[data-undo]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const article = form.closest('article');
        if (!article || pending.has(form)) {
            return;
        }
        article.hidden = true;
        const timer = window.setTimeout(() => commit(form), 6000);
        pending.set(form, timer);
        showToast('Gelöscht', {
            label: 'Rückgängig',
            run: () => {
                window.clearTimeout(timer);
                pending.delete(form);
                article.hidden = false;
            },
        });
    });
});

window.addEventListener('pagehide', () => {
    pending.forEach((timer, form) => {
        window.clearTimeout(timer);
        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            keepalive: true,
            headers: { Accept: 'application/json' },
        });
    });
    pending.clear();
});
