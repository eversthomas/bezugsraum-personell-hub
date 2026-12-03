// Leitstand: Termine, Inbox und Aufgaben nachladen, ohne das Erfassungsfeld anzufassen.
import { api } from './api.js';

const root = document.querySelector('[data-home]');
const dataNode = document.querySelector('#home-data');

if (root && dataNode) {
    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    };

    const eventRow = (event) => {
        const row = el('li', `home-row ${event.class}`);
        const text = el('span', 'home-row__text');
        text.append(el('span', 'home-row__title clamp-2', `${event.time} · ${event.title}`));
        const meta = event.location ? `${event.source} · ${event.location}` : event.source;
        text.append(el('span', 'home-row__meta muted', meta));
        row.append(text);
        return row;
    };

    const events = (items, empty, grouped) => {
        if (items.length === 0) {
            return el('p', 'muted', empty);
        }
        const wrap = el('div', 'home-days');
        let list = null;
        let lastDay = '';
        for (const event of items) {
            const day = grouped ? (event.day || '') : '';
            if (list === null || (day !== '' && day !== lastDay)) {
                if (day !== '') {
                    wrap.append(el('p', 'home-day', day));
                    lastDay = day;
                }
                list = el('ul', 'home-list');
                wrap.append(list);
            }
            list.append(eventRow(event));
        }
        return wrap;
    };

    const inbox = (data) => {
        const heading = root.querySelector('#home-inbox');
        heading.textContent = data.inboxCount > 0 ? `Inbox · ${data.inboxCount}` : 'Inbox';
        if (data.inbox.length === 0) {
            return el('p', 'muted', 'Die Inbox ist leer.');
        }
        const list = el('ul', 'home-list');
        for (const item of data.inbox) {
            const row = el('li', 'home-row');
            const text = el('span', 'home-row__text');
            text.append(el('span', 'home-row__title clamp-2', item.title));
            text.append(el('span', 'home-row__meta muted tnum', item.when));
            row.append(text);
            list.append(row);
        }
        return list;
    };

    const tasks = (data) => {
        if (data.items.length === 0) {
            return el('p', 'muted', 'Keine fälligen Aufgaben.');
        }
        const list = el('ul', 'tasks');
        for (const task of data.items) {
            const row = el('li', 'task');
            const check = el('button', 'task__check');
            check.type = 'button';
            check.dataset.taskId = String(task.id);
            check.setAttribute('aria-label', `Erledigt: ${task.title}`);
            check.addEventListener('click', async () => {
                check.disabled = true;
                try {
                    await api(`/tasks/${task.id}/complete`, { method: 'POST', body: {} });
                    await refresh();
                } catch {
                    check.disabled = false;
                }
            });
            const link = el('a', 'task__title clamp-2', task.title);
            link.href = `/aufgaben/${task.id}`;
            row.append(check, link);
            list.append(row);
        }
        return list;
    };

    const paint = (data) => {
        root.querySelector('[data-home-today]').replaceChildren(
            events(data.today, 'Heute keine Termine.', false),
        );
        root.querySelector('[data-home-next]').replaceChildren(
            events(data.upcoming, 'Keine weiteren Termine in den nächsten 7 Tagen.', true),
        );
        root.querySelector('[data-home-inbox]').replaceChildren(inbox(data));
        root.querySelector('[data-home-tasks]').replaceChildren(tasks(data.tasks));
    };

    async function refresh() {
        try {
            paint(await api('/home'));
        } catch {
            /* Der letzte Stand bleibt stehen, der Entwurf im Feld auch. */
        }
    }

    paint(JSON.parse(dataNode.textContent));
    window.setInterval(refresh, 5 * 60 * 1000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            refresh();
        }
    });
}
