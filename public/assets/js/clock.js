// Datum, Uhrzeit und ISO-Kalenderwoche in Europe/Berlin, minütlich.
// Die Kopfzeile zeigt die kompakte Zeile nur, wenn die Kontextspalte zu ist.
import { dayKeyOf, formatLongDay, formatTime, isoWeek, pad } from './time.js';

const bars = [...document.querySelectorAll('[data-clockbar]')];

if (bars.length > 0) {
    const weekday = new Intl.DateTimeFormat('de-DE', { timeZone: 'UTC', weekday: 'short' });
    const month = new Intl.DateTimeFormat('de-DE', { timeZone: 'UTC', month: 'short' });

    const renderBar = (bar) => {
        const now = Date.now();
        const key = dayKeyOf(now);
        const label = formatTime(now);
        const weekNo = pad(isoWeek(key).week);
        const time = bar.querySelector('[data-now]');
        const date = bar.querySelector('[data-now-date]');
        const week = bar.querySelector('[data-now-week]');
        const line = bar.matches('[data-now-line]') ? bar : bar.querySelector('[data-now-line]');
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

    const render = () => bars.forEach(renderBar);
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
