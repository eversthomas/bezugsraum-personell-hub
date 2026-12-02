// Kurzer Hinweis unten auf der Seite. Eine Aktion, zum Beispiel Rückgängig, ist optional.
const host = document.querySelector('[data-toast]');
let hideTimer = 0;

export function showToast(message, action) {
    if (!host) {
        return;
    }
    window.clearTimeout(hideTimer);
    host.replaceChildren();
    host.append(document.createTextNode(message));
    if (action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = action.label;
        button.addEventListener('click', () => {
            window.clearTimeout(hideTimer);
            host.hidden = true;
            action.run();
        });
        host.append(button);
    }
    host.hidden = false;
    hideTimer = window.setTimeout(() => {
        host.hidden = true;
    }, action ? 6000 : 2500);
}
