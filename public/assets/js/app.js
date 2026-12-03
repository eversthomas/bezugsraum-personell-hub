import './shell.js';
import './tree.js';
import './search.js';
import './clock.js';
import './capture.js';
import './composer.js';
import './inbox.js';
import './context.js';
import { initThemeSwitch } from './theme-switch.js';

initThemeSwitch();

const assetVersion = document.documentElement.dataset.assets || '';
if ('serviceWorker' in navigator && assetVersion !== '') {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js?v=' + encodeURIComponent(assetVersion)).catch(() => {
            /* ohne Service Worker bleibt alles nutzbar, nur nicht installierbar */
        });
    });
}
