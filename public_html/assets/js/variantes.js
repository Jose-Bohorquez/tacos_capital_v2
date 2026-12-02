// Ficha de producto: elegir variante (color/tamaño) → cambia la foto y el mensaje de WhatsApp.
document.addEventListener('DOMContentLoaded', function () {
    var box = document.querySelector('[data-variantes]');
    if (!box) return;
    var tipo = box.dataset.tipo || 'Opción';
    var actual = box.querySelector('[data-var-actual]');
    var ops = Array.prototype.slice.call(box.querySelectorAll('.pc-var__op'));
    var links = Array.prototype.slice.call(document.querySelectorAll('[data-wa-var]'));
    links.forEach(function (a) { a.dataset.base = a.getAttribute('href'); });

    function elegir(op) {
        ops.forEach(function (o) {
            var on = o === op;
            o.classList.toggle('is-active', on);
            o.setAttribute('aria-checked', on ? 'true' : 'false');
            o.tabIndex = on || (!ops.some(function (x) { return x.classList.contains('is-active'); })) ? 0 : -1;
        });
        actual.textContent = op.dataset.var;
        links.forEach(function (a) { a.setAttribute('href', a.dataset.base + encodeURIComponent(' (' + tipo + ': ' + op.dataset.var + ')')); });
        var i = parseInt(op.dataset.imagen, 10);
        if (i >= 0) document.dispatchEvent(new CustomEvent('galeria:mostrar', { detail: i }));
    }
    ops.forEach(function (op, n) {
        op.addEventListener('click', function () { elegir(op); });
        op.addEventListener('keydown', function (e) {
            var d = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : e.key === 'ArrowLeft' || e.key === 'ArrowUp' ? -1 : 0;
            if (!d) return;
            e.preventDefault();
            var sig = ops[(n + d + ops.length) % ops.length];
            sig.focus();
            elegir(sig);
        });
    });
});
