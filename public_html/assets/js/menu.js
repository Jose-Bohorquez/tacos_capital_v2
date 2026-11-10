const toggle = document.getElementById('menu-toggle');
const menu = document.getElementById('mobile-menu');
const icon = toggle?.querySelector('i');
const setOpen = (abierto) => {
    if (!menu || !toggle) return;
    menu.classList.toggle('is-open', abierto);
    toggle.setAttribute('aria-expanded', String(abierto));
    toggle.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
    icon?.classList.toggle('fa-bars', !abierto);
    icon?.classList.toggle('fa-xmark', abierto);
};
toggle?.addEventListener('click', () => setOpen(!menu.classList.contains('is-open')));
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menu?.classList.contains('is-open')) {
        setOpen(false);
        toggle?.focus();
    }
});
document.addEventListener('click', (e) => {
    if (menu?.classList.contains('is-open') && !menu.contains(e.target) && !toggle.contains(e.target)) setOpen(false);
});
menu?.addEventListener('click', (e) => { if (e.target.closest('a')) setOpen(false); });
