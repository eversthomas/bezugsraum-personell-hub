// Setzt das gemerkte Farbschema vor dem ersten Zeichnen (kein Aufblitzen).
(function () {
    var theme = 'auto';
    try {
        var stored = window.localStorage.getItem('ph-theme');
        if (stored === 'light' || stored === 'dark') {
            theme = stored;
        }
    } catch (e) {
        /* Speicher gesperrt: Auto bleibt */
    }
    try {
        var nav = window.localStorage.getItem('ph-nav');
        if (nav !== 'open' && nav !== 'closed' && window.localStorage.getItem('ph-nav-collapsed') === '1') {
            nav = 'closed';
        }
        var pages = document.documentElement.getAttribute('data-pages') === 'open';
        var narrow = window.innerWidth < 1440 && window.innerWidth >= 900;
        if (nav === 'closed' || (nav !== 'open' && pages && narrow)) {
            document.documentElement.setAttribute('data-nav', 'closed');
        }
        if (window.localStorage.getItem('ph-rail') === 'closed') {
            document.documentElement.setAttribute('data-rail', 'closed');
        }
        var context = window.localStorage.getItem('ph-context');
        if (context === 'closed' || (context !== 'open' && window.innerWidth < 1280)) {
            document.documentElement.setAttribute('data-context', 'closed');
        }
    } catch (e) {
        /* Speicher gesperrt */
    }
    if (theme !== 'auto') {
        document.documentElement.setAttribute('data-theme', theme);
    }
})();
