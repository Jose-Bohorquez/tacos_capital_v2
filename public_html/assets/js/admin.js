// Cerrar mensajes flash
document.querySelectorAll('.js-flash-close').forEach((b) => {
    b.addEventListener('click', () => b.closest('.adm-flash')?.remove());
});
// Mostrar/ocultar contraseña
document.querySelectorAll('.js-toggle-pw').forEach((b) => {
    b.addEventListener('click', () => {
        const input = document.getElementById(b.dataset.target);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        b.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
        b.setAttribute('aria-pressed', show ? 'true' : 'false');
        b.querySelector('i')?.classList.toggle('fa-eye', !show);
        b.querySelector('i')?.classList.toggle('fa-eye-slash', show);
    });
});
