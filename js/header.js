/*
Copyright 2017-2026 Jason D. McCormick
Licensed under the Apache 2.0 License - http://www.apache.org/licenses/LICENSE-2.0

Theme manager (Packet Warriors Carbon & Signal). Loaded in <head> so the
theme is applied before first paint. Keeps data-pw-theme and data-bs-theme
in sync and supports light, dark, and auto (follow the system setting).
*/
(() => {
    const key = "theme";
    const root = document.documentElement;
    const media = window.matchMedia("(prefers-color-scheme: dark)");
    const modes = ["light", "dark", "auto"];

    // Shown in a frame on another site (e.g. a QRZ.com page): the CSS hides
    // the station's menu, whose pages cannot be shown in a frame.
    let framed = true;
    try { framed = window.self !== window.top; } catch (e) {}
    if (framed) root.dataset.ffEmbedded = "true";
    let preference = "auto";

    try { preference = localStorage.getItem(key) || "auto"; } catch (e) {}
    if (!modes.includes(preference)) preference = "auto";

    function apply() {
        const mode = preference === "auto" ? (media.matches ? "dark" : "light") : preference;
        root.dataset.pwTheme = mode;
        root.dataset.bsTheme = mode;
        document.querySelectorAll("[data-theme-choice]").forEach((el) => {
            const active = el.dataset.themeChoice === preference;
            el.classList.toggle("active", active);
            el.setAttribute("aria-pressed", active ? "true" : "false");
        });
    }

    function set(mode) {
        if (!modes.includes(mode)) return;
        preference = mode;
        try { localStorage.setItem(key, mode); } catch (e) {}
        apply();
    }

    media.addEventListener("change", apply);
    apply();

    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll("[data-theme-choice]").forEach((el) => {
            el.addEventListener("click", () => set(el.dataset.themeChoice));
        });
        apply();
    });
})();
