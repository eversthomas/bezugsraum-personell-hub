// Löschen markiert den Eintrag sofort. Rückgängig hebt die Markierung auf.
// Endgültig entfernt ihn später der Cron, Fotos eingeschlossen.
import { showToast } from './toast.js';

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

async function post(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        body,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });
    if (!response.ok) {
        throw new Error('status');
    }
}

document.querySelectorAll('form[data-undo]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const article = form.closest('article');
        if (!article) {
            return;
        }
        try {
            await post(form.action, new FormData(form));
        } catch {
            showToast('Löschen hat nicht geklappt.');
            return;
        }
        article.hidden = true;
        const restoreUrl = form.action.replace(/\/loeschen$/, '/wiederherstellen');
        showToast('Gelöscht', {
            label: 'Rückgängig',
            run: () => {
                article.hidden = false;
                post(restoreUrl, new FormData(form)).catch(() => {
                    article.hidden = true;
                    showToast('Rückgängig hat nicht geklappt.');
                });
            },
        });
    });
});
