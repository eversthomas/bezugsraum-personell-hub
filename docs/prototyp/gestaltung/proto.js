const root = document.documentElement;
const storedTheme = localStorage.getItem("ph-gestalt-theme");
if (storedTheme === "dark" || storedTheme === "light") {
    root.dataset.theme = storedTheme;
}
if (sessionStorage.getItem("ph-nav") === "closed") {
    document.body.dataset.nav = "closed";
}
if (sessionStorage.getItem("ph-context") === "closed") {
    document.body.dataset.context = "closed";
}

const INDEX = [
    { title: "Textauswahl November", path: "Lesekreis › Notizen › Textauswahl November", href: "notiz.html" },
    { title: "Offene Kanten", path: "Werkstattkalender › Notizen › Offene Kanten", href: "projekt.html" },
    { title: "Honorarnote abschicken", path: "Aufgaben › Lesekreis", href: "leitstand.html#handeln" },
    { title: "Fachbereichsrunde", path: "Heute · 11:00 · Arbeit", href: "kalender.html" },
    { title: "Brief an die Schule", path: "Projekte › wartet", href: "projekt.html" }
];

let toastTimer = 0;

function isDark() {
    return root.dataset.theme === "dark"
        || (root.dataset.theme !== "light" && window.matchMedia("(prefers-color-scheme: dark)").matches);
}

function paintTheme() {
    const button = document.querySelector("[data-action='theme']");
    if (button) {
        button.textContent = isDark() ? "Hell" : "Dunkel";
    }
}

function toast(message, undo) {
    let bar = document.querySelector(".toast");
    if (!bar) {
        bar = document.createElement("div");
        bar.className = "toast";
        bar.setAttribute("role", "status");
        document.body.append(bar);
    }
    bar.replaceChildren();
    const text = document.createElement("span");
    text.textContent = message;
    bar.append(text);
    if (undo) {
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = "Rückgängig";
        button.addEventListener("click", () => {
            undo();
            bar.hidden = true;
        });
        bar.append(button);
    }
    bar.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
        bar.hidden = true;
    }, 6000);
}

function closeLayers() {
    document.querySelectorAll(".panel, .scrim, .composer, .sheet").forEach((node) => {
        node.hidden = true;
    });
}

paintTheme();

document.addEventListener("click", (event) => {
    const trigger = event.target instanceof Element ? event.target.closest("[data-action]") : null;
    if (!trigger) {
        return;
    }
    const action = trigger.dataset.action;

    if (action === "theme") {
        const next = isDark() ? "light" : "dark";
        root.dataset.theme = next;
        localStorage.setItem("ph-gestalt-theme", next);
        paintTheme();
    }

    if (action === "toggle-nav") {
        const closed = document.body.dataset.nav === "closed";
        document.body.dataset.nav = closed ? "open" : "closed";
        sessionStorage.setItem("ph-nav", closed ? "open" : "closed");
    }

    if (action === "toggle-context") {
        const closed = document.body.dataset.context === "closed";
        document.body.dataset.context = closed ? "open" : "closed";
        sessionStorage.setItem("ph-context", closed ? "open" : "closed");
    }

    if (action === "capture") {
        const box = document.getElementById("composer");
        if (box) {
            box.hidden = false;
            const field = box.querySelector("textarea");
            if (field) {
                field.focus();
            }
        }
    }

    if (action === "close") {
        closeLayers();
    }

    if (action === "expand") {
        const target = document.getElementById(trigger.getAttribute("aria-controls") || "");
        if (target) {
            const open = trigger.getAttribute("aria-expanded") === "true";
            trigger.setAttribute("aria-expanded", open ? "false" : "true");
            target.hidden = open;
        }
    }

    if (action === "check") {
        const row = trigger.closest(".taskrow");
        const on = trigger.getAttribute("aria-pressed") !== "true";
        trigger.setAttribute("aria-pressed", on ? "true" : "false");
        if (row) {
            row.classList.toggle("is-done", on);
        }
        toast(on ? "Erledigt." : "Wieder offen.", () => {
            trigger.setAttribute("aria-pressed", on ? "false" : "true");
            if (row) {
                row.classList.toggle("is-done", !on);
            }
        });
    }

    if (action === "sort" || action === "remove") {
        const item = trigger.closest(".item");
        if (!item) {
            return;
        }
        item.hidden = true;
        const label = action === "remove" ? "Gelöscht." : (trigger.dataset.kind || "Einsortiert") + ".";
        toast(label, () => {
            item.hidden = false;
        });
    }

    if (action === "more") {
        const box = trigger.closest(".item") ? trigger.closest(".item").querySelector(".morebox") : null;
        if (box) {
            box.hidden = !box.hidden;
        }
    }

    if (action === "view") {
        const cal = document.querySelector(".cal");
        if (!cal) {
            return;
        }
        cal.dataset.view = trigger.dataset.view || "woche";
        document.querySelectorAll("[data-action='view']").forEach((button) => {
            button.setAttribute("aria-pressed", button === trigger ? "true" : "false");
        });
    }

    if (action === "event") {
        const panel = document.getElementById("termin");
        const scrim = document.querySelector(".scrim");
        const title = document.getElementById("termin-title");
        if (title) {
            title.textContent = trigger.dataset.title || "Termin";
        }
        if (panel) {
            panel.hidden = false;
        }
        if (scrim) {
            scrim.hidden = false;
        }
    }

    if (action === "note-for-event") {
        closeLayers();
        toast("Seite zum Termin liegt in Unsortiert. Annahme, noch nicht entschieden.");
    }

    if (action === "promote") {
        trigger.textContent = "Aufgabe angelegt";
        trigger.disabled = true;
        toast("Aufgabe ohne Fälligkeit angelegt.", () => {
            trigger.disabled = false;
            trigger.textContent = "Zur Aufgabe machen";
        });
    }

    if (action === "accept") {
        const where = document.querySelector("[data-where]");
        const previous = where instanceof HTMLInputElement ? where.value : "";
        if (where instanceof HTMLInputElement) {
            where.value = "Die Agenda auf schmalen Breiten ist ruhiger. Offen ist der Haken in der Wochenzeile.";
        }
        toast("Stand übernommen.", () => {
            if (where instanceof HTMLInputElement) {
                where.value = previous;
            }
        });
    }

    if (action === "sheet") {
        const sheet = document.getElementById("sheet");
        if (sheet) {
            sheet.hidden = !sheet.hidden;
        }
    }

    if (action === "page") {
        document.querySelectorAll("[data-page]").forEach((node) => {
            node.hidden = node.dataset.page !== trigger.dataset.target;
        });
        document.querySelectorAll("[data-action='page']").forEach((button) => {
            if (button.dataset.target === trigger.dataset.target) {
                button.setAttribute("aria-current", "page");
            } else {
                button.removeAttribute("aria-current");
            }
        });
    }
});

document.addEventListener("input", (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.matches("[data-search]")) {
        return;
    }
    const pop = document.getElementById("searchpop");
    if (!pop) {
        return;
    }
    const query = input.value.trim().toLowerCase();
    pop.replaceChildren();
    if (query.length < 2) {
        pop.hidden = true;
        return;
    }
    const hits = INDEX.filter((item) => (item.title + item.path).toLowerCase().includes(query));
    hits.forEach((item) => {
        const button = document.createElement("button");
        button.type = "button";
        const name = document.createElement("span");
        name.textContent = item.title;
        const path = document.createElement("small");
        path.textContent = item.path;
        button.append(name, path);
        button.addEventListener("click", () => {
            window.location.href = item.href;
        });
        pop.append(button);
    });
    if (hits.length === 0) {
        const empty = document.createElement("p");
        empty.className = "meta";
        empty.textContent = "Nichts gefunden.";
        pop.append(empty);
    }
    pop.hidden = false;
});

document.addEventListener("submit", (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    if (form.getAttribute("role") === "search") {
        event.preventDefault();
        return;
    }
    if (form.hasAttribute("data-capture") || form.id === "composer") {
        event.preventDefault();
        const field = form.querySelector("input, textarea");
        const value = field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement ? field.value.trim() : "";
        if (value === "") {
            return;
        }
        if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) {
            field.value = "";
        }
        const box = document.getElementById("composer");
        if (box) {
            box.hidden = true;
        }
        toast("In der Inbox, noch ohne Ablage.");
    }
});

document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
        closeLayers();
        const pop = document.getElementById("searchpop");
        if (pop) {
            pop.hidden = true;
        }
    }
});
