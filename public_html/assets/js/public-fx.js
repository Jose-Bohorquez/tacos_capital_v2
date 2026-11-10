// Efectos del sitio publico: reveal al scroll, header con sombra, parallax suave del hero.
(() => {
    const root = document.documentElement;
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const els = [...document.querySelectorAll('[data-reveal]')];
    const show = (el) => {
        el.classList.add('is-in');
        const d = Number(el.dataset.revealDelay) || 0;
        if (d) {
            el.style.transitionDelay = d * 80 + 'ms';
            // limpia el retraso para que los hover posteriores no lo hereden
            setTimeout(() => { el.style.transitionDelay = ''; }, d * 80 + 800);
        }
    };

    if (reduce || !('IntersectionObserver' in window)) {
        els.forEach((el) => el.classList.add('is-in'));
    } else {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((en) => {
                if (en.isIntersecting) { show(en.target); io.unobserve(en.target); }
            });
        }, { rootMargin: '0px 0px -6% 0px', threshold: 0 });
        els.forEach((el) => io.observe(el));
    }
    root.classList.add('fx-ready'); // el boot deja de temporizar el fallback

    // Header: sombra al hacer scroll (rAF, sin layout)
    const header = document.querySelector('.site-header');
    // Parallax del hero (solo escritorio, solo transform)
    const bg = reduce ? null : document.querySelector('[data-parallax]');
    let tick = false;
    const onScroll = () => {
        if (tick) return;
        tick = true;
        requestAnimationFrame(() => {
            tick = false;
            const y = window.scrollY;
            header?.classList.toggle('is-scrolled', y > 8);
            if (bg && y < 900 && innerWidth >= 640) {
                bg.style.transform = 'translate3d(0,' + (y * 0.08).toFixed(1) + 'px,0) scale(1.1)';
            }
        });
    };
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
})();
