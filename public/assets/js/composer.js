// Festhalten über der aktuellen Seite. Taste f, solange kein Feld fokussiert ist.
import { showToast } from './toast.js';

const form = document.querySelector('[data-capture-stay]');
const openers = document.querySelectorAll('[data-capture-open]');
const scrim = document.querySelector('[data-composer-scrim]');

if (form && openers.length > 0) {
    const text = form.querySelector('[data-capture-text]');
    let returnTo = null;

    const isOpen = () => !form.hidden;

    const close = () => {
        form.hidden = true;
        if (scrim) {
            scrim.hidden = true;
        }
        document.body.classList.remove('nav-locked');
        returnTo?.focus();
    };

    const open = (from) => {
        returnTo = from ?? document.activeElement;
        const status = form.querySelector('[data-capture-status]');
        if (status) {
            status.textContent = '';
        }
        form.hidden = false;
        if (scrim) {
            scrim.hidden = false;
        }
        document.body.classList.add('nav-locked');
        text?.focus();
    };

    openers.forEach((button) => button.addEventListener('click', () => open(button)));
    scrim?.addEventListener('click', close);

    form.addEventListener('capture-done', () => {
        close();
        showToast('In der Inbox');
    });

    document.addEventListener('keydown', (event) => {
        const typing = event.target instanceof HTMLElement
            && (event.target.closest('input, textarea, select, [contenteditable="true"]') !== null);
        const shortcut = document.documentElement.dataset.captureKey === 'on';
        if (shortcut && event.key === 'f' && !event.metaKey && !event.ctrlKey && !event.altKey && !typing && !isOpen()) {
            event.preventDefault();
            open(document.activeElement);
        } else if (event.key === 'Escape' && isOpen()) {
            event.preventDefault();
            close();
        }
    });
}
