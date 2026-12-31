// Dark / Light / System dropdown selector. The pre-paint choice is applied by
// public/js/theme-init.js; this wires the header controls and live OS changes.
const KEY = 'cil-theme';
const ORDER = ['light', 'dark', 'system'];

function preference() {
    try {
        const saved = localStorage.getItem(KEY);
        return ORDER.includes(saved) ? saved : 'system';
    } catch {
        return 'system';
    }
}

function apply(pref) {
    const dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
    document.documentElement.dataset.themePref = pref;
    document.querySelectorAll('[data-theme-label]').forEach((el) => {
        el.textContent = pref[0].toUpperCase() + pref.slice(1);
    });
    document.querySelectorAll('[data-theme-option]').forEach((el) => {
        const active = el.dataset.themeOption === pref;
        el.classList.toggle('is-active', active);
        el.setAttribute('aria-checked', active ? 'true' : 'false');
        el.querySelector('[data-theme-check]')?.classList.toggle('hidden', !active);
    });
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', dark ? '#0a1120' : '#171717');
}

export function initTheme() {
    apply(preference());

    document.querySelectorAll('[data-theme-option]').forEach((button) => {
        button.addEventListener('click', () => {
            const pref = button.dataset.themeOption;
            try { localStorage.setItem(KEY, pref); } catch {}
            apply(pref);
        });
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (preference() === 'system') apply('system');
    });
}
