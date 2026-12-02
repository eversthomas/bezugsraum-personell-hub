// Suche über Notizen, Aufgaben und Inbox. Ergebnisse nach Art, ohne innerHTML.
import { api } from './api.js';

const form = document.querySelector('[data-search]');

if (form) {
    const input = form.querySelector('[data-search-input]');
    const pop = form.querySelector('[data-search-pop]');
    let timer = 0;
    let request = 0;

    const clear = (node) => {
        while (node.firstChild) {
            node.removeChild(node.firstChild);
        }
    };

    const hide = () => {
        pop.hidden = true;
        clear(pop);
    };

    const show = (groups) => {
        clear(pop);
        const labels = [
            ['notes', 'Notizen'],
            ['tasks', 'Aufgaben'],
            ['inbox', 'Inbox'],
        ];
        let count = 0;
        labels.forEach(([key, label]) => {
            const rows = groups[key] || [];
            if (rows.length === 0) {
                return;
            }
            const heading = document.createElement('h3');
            heading.textContent = label;
            pop.append(heading);
            rows.forEach((row) => {
                const link = document.createElement('a');
                link.href = typeof row.href === 'string' ? row.href : '#';
                link.textContent = typeof row.title === 'string' && row.title !== '' ? row.title : 'Ohne Titel';
                pop.append(link);
                count += 1;
            });
        });
        if (count === 0) {
            const empty = document.createElement('p');
            empty.className = 'small muted';
            empty.textContent = 'Nichts gefunden.';
            pop.append(empty);
        }
        pop.hidden = false;
    };

    const run = () => {
        const query = input.value.trim();
        if (query.length < 2) {
            hide();
            return;
        }
        const current = ++request;
        api('/suche?q=' + encodeURIComponent(query))
            .then((data) => {
                if (current === request) {
                    show(data);
                }
            })
            .catch(() => {
                if (current === request) {
                    hide();
                }
            });
    };

    form.addEventListener('submit', (event) => event.preventDefault());
    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(run, 200);
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hide();
        } else if (event.key === 'ArrowDown') {
            const first = pop.querySelector('a');
            if (first) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    pop.addEventListener('keydown', (event) => {
        const links = [...pop.querySelectorAll('a')];
        const index = links.indexOf(document.activeElement);
        if (event.key === 'ArrowDown' && index >= 0) {
            event.preventDefault();
            links[Math.min(index + 1, links.length - 1)].focus();
        } else if (event.key === 'ArrowUp' && index >= 0) {
            event.preventDefault();
            (links[index - 1] || input).focus();
        } else if (event.key === 'Escape') {
            hide();
            input.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!form.contains(event.target)) {
            hide();
        }
    });
}
