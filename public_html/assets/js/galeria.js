document.addEventListener('DOMContentLoaded', () => {
    const galeria = document.getElementById('galeria');
    if (!galeria) return;

    const imagenes = Array.from(galeria.querySelectorAll('[data-galeria-imagen]'));
    const miniaturas = Array.from(document.querySelectorAll('[data-galeria-thumb]'));
    const contador = galeria.querySelector('[data-galeria-actual]');
    let actual = 0;

    function mostrar(indice) {
        actual = (indice + imagenes.length) % imagenes.length;
        imagenes.forEach((img, i) => img.classList.toggle('is-active', i === actual));
        miniaturas.forEach((btn, i) => {
            btn.classList.toggle('is-active', i === actual);
            btn.setAttribute('aria-current', i === actual ? 'true' : 'false');
        });
        if (contador) contador.textContent = actual + 1;
        miniaturas[actual]?.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
    }

    // Otros scripts (selector de variantes) piden mostrar una foto por su índice.
    document.addEventListener('galeria:mostrar', (e) => {
        const i = e.detail;
        if (Number.isInteger(i) && i >= 0 && i < imagenes.length) mostrar(i);
    });

    miniaturas.forEach((btn) => {
        btn.addEventListener('click', () => mostrar(parseInt(btn.dataset.indice, 10)));
    });

    // Swipe tactil
    let x0 = null;
    galeria.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    galeria.addEventListener('touchend', (e) => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0;
        x0 = null;
        if (Math.abs(dx) > 40 && imagenes.length > 1) mostrar(actual + (dx < 0 ? 1 : -1));
    });

    // Zoom con raton: el origen sigue al puntero (CSS escala en :hover)
    galeria.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        const r = galeria.getBoundingClientRect();
        galeria.style.setProperty('--zx', ((e.clientX - r.left) / r.width * 100) + '%');
        galeria.style.setProperty('--zy', ((e.clientY - r.top) / r.height * 100) + '%');
    });

    document.addEventListener('keydown', (e) => {
        if (/^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName) || imagenes.length < 2) return;
        if (e.key === 'ArrowLeft') mostrar(actual - 1);
        if (e.key === 'ArrowRight') mostrar(actual + 1);
    });
    galeria.querySelector('[data-galeria-prev]')?.addEventListener('click', () => mostrar(actual - 1));
    galeria.querySelector('[data-galeria-next]')?.addEventListener('click', () => mostrar(actual + 1));
});
