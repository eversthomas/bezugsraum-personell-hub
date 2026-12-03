// Kontextspalte: Mini-Monat und der heutige Tag aus dem Termin-Cache, alle fünf Minuten.
import { api } from './api.js';
import { addDays, dayKeyOf, formatMonthYear, formatTime, midnightMs, weekdayOf } from './time.js';

const monthHost = document.querySelector('[data-context-month]');
const todayHost = document.querySelector('[data-context-today]');
const REFRESH_MS = 5 * 60 * 1000;

if (monthHost && todayHost) {
    const weekdays = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];

    const monthStart = (key) => `${key.slice(0, 8)}01`;

    const nextMonth = (key) => {
        const [year, month] = key.split('-').map(Number);
        const nextYear = month === 12 ? year + 1 : year;
        const next = month === 12 ? 1 : month + 1;
        return `${nextYear}-${String(next).padStart(2, '0')}-01`;
    };

    const covers = (event, key) => {
        if (event.allDay) {
            return event.start.slice(0, 10) <= key && event.end.slice(0, 10) > key;
        }
        const start = Date.parse(event.start);
        const end = Date.parse(event.end);
        if (Number.isNaN(start) || Number.isNaN(end)) {
            return false;
        }
        return start < midnightMs(addDays(key, 1)) && end > midnightMs(key);
    };

    const clear = (node) => {
        while (node.firstChild) {
            node.removeChild(node.firstChild);
        }
    };

    const render = (payload, today) => {
        const sources = new Map((payload.sources || []).map((source) => [source.id, source]));
        const events = payload.events || [];
        const start = monthStart(today);
        const end = nextMonth(today);
        clear(monthHost);
        const grid = document.createElement('div');
        grid.className = 'context__month';
        const caption = document.createElement('p');
        caption.className = 'context__caption';
        caption.textContent = formatMonthYear(start);
        monthHost.append(caption);
        weekdays.forEach((name) => {
            const cell = document.createElement('span');
            cell.className = 'context__weekday';
            cell.textContent = name;
            grid.append(cell);
        });
        for (let i = 0; i < weekdayOf(start); i += 1) {
            grid.append(document.createElement('span'));
        }
        for (let key = start; key < end; key = addDays(key, 1)) {
            const link = document.createElement('a');
            link.className = 'context__daynum';
            link.href = `/kalender?tag=${key}`;
            link.textContent = String(Number(key.slice(8)));
            if (key === today) {
                link.classList.add('is-today');
                link.setAttribute('aria-current', 'date');
            }
            if (events.some((event) => covers(event, key))) {
                link.classList.add('has-events');
            }
            grid.append(link);
        }
        monthHost.append(grid);

        clear(todayHost);
        const now = Date.now();
        const rows = events
            .filter((event) => covers(event, today))
            .map((event) => ({
                event,
                start: event.allDay ? 0 : Date.parse(event.start),
            }))
            .sort((a, b) => a.start - b.start);
        rows.forEach(({ event, start: startMs }) => {
            const source = sources.get(event.source);
            const item = document.createElement('li');
            item.className = `context__item${source?.class ? ` ${source.class}` : ''}`;
            const endMs = event.allDay ? null : Date.parse(event.end);
            if (!event.allDay && startMs <= now && endMs > now) {
                item.classList.add('is-now');
            }
            const time = document.createElement('span');
            time.className = 'tnum';
            const startLabel = event.allDay ? 'ganztägig' : formatTime(startMs);
            const endLabel = event.allDay ? '' : formatTime(endMs);
            time.textContent = event.allDay || startLabel === endLabel ? startLabel : `${startLabel}–${endLabel}`;
            const dot = document.createElement('span');
            dot.className = 'context__dot';
            dot.setAttribute('aria-hidden', 'true');
            const title = document.createElement('span');
            title.textContent = event.title || '';
            item.append(time, dot, title);
            todayHost.append(item);
        });
    };

    const load = () => {
        const today = dayKeyOf(Date.now());
        const from = monthStart(today);
        const to = nextMonth(today);
        api(`/calendar/events?from=${from}&to=${to}`)
            .then((payload) => render(payload, today))
            .catch(() => {
                /* Der Cache bleibt, wie er ist. Kein Hinweis in der Spalte. */
            });
    };

    load();
    window.setInterval(load, REFRESH_MS);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            load();
        }
    });
}
