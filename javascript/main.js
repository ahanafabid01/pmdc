/* Menus, and nothing else. They are <details>, so they also work without this file. */
(() => {
    const nav = document.getElementById('nav'), btn = document.querySelector('.menu-btn');
    const shut = except => nav.querySelectorAll('details[open]').forEach(d => { if (d !== except) d.open = false; });
    btn.addEventListener('click', () => btn.setAttribute('aria-expanded', nav.classList.toggle('is-open')));
    document.addEventListener('click', e => { if (!e.target.closest('.nav details')) shut(); });
    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        const open = nav.querySelector('details[open]');
        if (open) { open.open = false; open.querySelector('summary').focus(); }
        else if (nav.classList.contains('is-open')) { btn.click(); btn.focus(); }
    });
    nav.addEventListener('toggle', e => { if (e.target.open) shut(e.target); }, true);
})();
