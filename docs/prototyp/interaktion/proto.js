const root = document.documentElement;
const stored = localStorage.getItem("ph-proto-theme");
if (stored === "dark" || stored === "light") {
    root.dataset.theme = stored;
}

let toastTimer = 0;

function themeLabel() {
    const dark = root.dataset.theme === "dark"
        || (root.dataset.theme !== "light" && window.matchMedia("(prefers-color-scheme: dark)").matches);
    return dark ? "Hell" : "Dunkel";
}

function paintThemeButton() {
    const button = document.querySelector("[data-action='theme']");
    if (button) {
        button.textContent = themeLabel();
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

function closePanel() {
    document.querySelectorAll(".panel, .scrim").forEach((node) => {
        node.hidden = true;
    });
}

paintThemeButton();

document.addEventListener("click", (event) => {
    const trigger = event.target instanceof Element ? event.target.closest("[data-action]") : null;
    if (!trigger) {
        return;
    }
    const action = trigger.dataset.action;

    if (action === "theme") {
        const dark = themeLabel() === "Hell";
        root.dataset.theme = dark ? "light" : "dark";
        localStorage.setItem("ph-proto-theme", root.dataset.theme);
        paintThemeButton();
        return;
    }

    if (action === "expand") {
        const target = document.getElementById(trigger.getAttribute("aria-controls") || "");
        if (!target) {
            return;
        }
        const open = trigger.getAttribute("aria-expanded") === "true";
        trigger.setAttribute("aria-expanded", open ? "false" : "true");
        target.hidden = open;
        return;
    }

    if (action === "check") {
        const row = trigger.closest("li, .row, .sentence");
        if (!row) {
            return;
        }
        const done = row.classList.toggle("is-done");
        trigger.setAttribute("aria-pressed", done ? "true" : "false");
        toast(done ? "Erledigt." : "Wieder offen.", () => {
            row.classList.toggle("is-done", !done);
            trigger.setAttribute("aria-pressed", !done ? "true" : "false");
        });
        return;
    }

    if (action === "panel") {
        const panel = document.getElementById(trigger.dataset.panel || "");
        const scrim = document.querySelector(".scrim");
        if (panel) {
            panel.hidden = false;
        }
        if (scrim) {
            scrim.hidden = false;
        }
        return;
    }

    if (action === "close") {
        closePanel();
        return;
    }

    if (action === "snooze") {
        closePanel();
        toast("Auf morgen gelegt.", () => {
            toast("Wieder bei heute.");
        });
        return;
    }

    if (action === "sort") {
        const item = trigger.closest(".item");
        if (!item) {
            return;
        }
        const kind = trigger.dataset.kind || "Aufgabe";
        const priority = item.querySelector("[data-action='priority'][aria-pressed='true']");
        const label = priority ? priority.textContent : "Normal";
        item.classList.add("gone");
        toast(kind + ", Priorität " + (label || "Normal") + ".", () => {
            item.classList.remove("gone");
        });
        return;
    }

    if (action === "priority") {
        const group = trigger.closest(".choice");
        if (!group) {
            return;
        }
        group.querySelectorAll("[data-action='priority']").forEach((button) => {
            button.setAttribute("aria-pressed", button === trigger ? "true" : "false");
        });
        return;
    }

    if (action === "move") {
        const name = trigger.dataset.notebook || "Notizbuch";
        document.querySelectorAll("[data-action='move']").forEach((button) => {
            button.setAttribute("aria-pressed", button === trigger ? "true" : "false");
        });
        const here = document.querySelector("[data-home]");
        if (here) {
            here.textContent = name;
        }
        toast("Liegt jetzt in " + name + ".", () => {
            if (here) {
                here.textContent = "Lesekreis";
            }
            document.querySelectorAll("[data-action='move']").forEach((button) => {
                button.setAttribute("aria-pressed", button.dataset.notebook === "Lesekreis" ? "true" : "false");
            });
        });
        return;
    }

    if (action === "checklist") {
        const list = document.getElementById("checks");
        if (!list) {
            return;
        }
        const show = list.hidden;
        list.hidden = !show;
        trigger.setAttribute("aria-pressed", show ? "true" : "false");
        return;
    }

    if (action === "promote") {
        trigger.textContent = "Aufgabe angelegt";
        trigger.disabled = true;
        toast("Aufgabe angelegt, ohne Fälligkeit.", () => {
            trigger.disabled = false;
            trigger.textContent = "Zur Aufgabe machen";
        });
        return;
    }

    if (action === "accept") {
        const where = document.querySelector("[data-where]");
        const previous = where ? where.textContent : "";
        if (where) {
            where.textContent = "Die Agenda auf schmalen Breiten ist ruhiger. Offen ist der Haken in der Wochenzeile.";
        }
        toast("Stand übernommen.", () => {
            if (where) {
                where.textContent = previous;
            }
        });
        return;
    }

    if (action === "focus") {
        const key = trigger.dataset.focus;
        document.querySelectorAll("[data-action='focus']").forEach((button) => {
            button.setAttribute("aria-pressed", button === trigger ? "true" : "false");
        });
        document.querySelectorAll("[data-focus-panel]").forEach((panel) => {
            panel.hidden = panel.dataset.focusPanel !== key;
        });
    }
});

document.addEventListener("submit", (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute("data-capture")) {
        return;
    }
    event.preventDefault();
    const input = form.querySelector("input");
    const value = input instanceof HTMLInputElement ? input.value.trim() : "";
    if (value === "") {
        return;
    }
    if (input instanceof HTMLInputElement) {
        input.value = "";
    }
    const status = form.parentElement ? form.parentElement.querySelector("[data-status]") : null;
    if (status) {
        status.textContent = "Festgehalten: " + value;
    }
    toast("In der Inbox, noch ohne Ablage.");
});
