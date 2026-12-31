// Apply the saved theme before first paint (no flash). Preference is
// light | dark | system (default system); data-theme holds the resolved value.
(function () {
    var pref = 'system';
    try { pref = localStorage.getItem('cil-theme') || 'system'; } catch (e) {}
    if (['light', 'dark', 'system'].indexOf(pref) === -1) pref = 'system';
    var dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
    document.documentElement.dataset.themePref = pref;
})();
