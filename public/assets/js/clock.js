// Kopfzeile: Datum, Uhrzeit und ISO-Kalenderwoche in Europe/Berlin, minütlich.
import { dayKeyOf, formatLongDay, formatTime, isoWeek, pad } from './time.js';

const bar = document.querySelector('[data-clockbar]');

if (bar) {
    const time = bar.querySelector('[data-now]');
    const date = bar.querySelector('[data-now-date]');
    const week = bar.querySelector('[data-now-week]');

    const line = bar.matches('[data-now-line]') ? bar : bar.querySelector('[data-now-line]');
    const weekday = new Intl.DateTimeFormat('de-DE', { timeZone: 'UTC', weekday: 'short' });
    const month = new Intl.DateTimeFormat('de-DE', { timeZone: 'UTC', month: 'short' });

    const render = () => {
        const now = Date.now();
        const key = dayKeyOf(now);
        const label = formatTime(now);
        const weekNo = pad(isoWeek(key).week);
        if (time) {
            time.textContent = label;
            time.dateTime = `${key}T${label}`;
        }
        if (date) {
            date.textContent = formatLongDay(key);
        }
        if (week) {
            week.textContent = `KW ${weekNo}`;
        }
        if (line) {
            const [year, monthNo, day] = key.split('-').map(Number);
            const stamp = new Date(Date.UTC(year, monthNo - 1, day));
            const dayName = weekday.format(stamp).replace('.', '');
            const monthName = month.format(stamp).replace('.', '');
            line.textContent = `${dayName} ${day}. ${monthName} · KW ${weekNo} · ${label}`;
            line.dateTime = `${key}T${label}`;
        }
    };

    render();
    const untilNextMinute = 60000 - (Date.now() % 60000);
    setTimeout(() => {
        render();
        setInterval(render, 60000);
    }, untilNextMinute);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            render();
        }
    });
}
