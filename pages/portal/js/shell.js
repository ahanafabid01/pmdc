/* Shared portal behaviour: menu, confirmations, double-submit guard. */
(function () {
    const side = document.getElementById('sidebar'), over = document.getElementById('sidebarOverlay');
    const set = open => { side?.classList.toggle('open', open); over?.classList.toggle('active', open); };
    document.getElementById('menuToggle')?.addEventListener('click', e => { e.stopPropagation(); set(true); });
    document.getElementById('closeSidebar')?.addEventListener('click', () => set(false));
    over?.addEventListener('click', () => set(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') set(false); });
    document.querySelector('.ps-link.is-active')?.scrollIntoView({ block: 'nearest' });

    document.addEventListener('submit', e => {
        const f = e.target;
        if (f.dataset.confirm && !confirm(f.dataset.confirm)) { e.preventDefault(); return; }
        if (f.method === 'post' && !e.defaultPrevented) setTimeout(() => f.querySelectorAll('button[type=submit]').forEach(b => b.disabled = true));
    });
    window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
    document.querySelectorAll('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));
    document.querySelectorAll('[data-print]').forEach(el => el.addEventListener('click', () => window.print()));
})();
