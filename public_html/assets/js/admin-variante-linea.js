// Formularios de venta, compra y servicio: al elegir un producto con variantes aparece el selector de variante.
// Datos en el <option> del producto: data-variantes='[{"id":1,"e":"ROJO","s":3}]' y data-vtipo="Color".
(function () {
    function sincronizar(fila, avisar) {
        var prod = fila.querySelector('[data-producto]');
        var vs = fila.querySelector('[data-variante]');
        if (!prod || !vs) return;
        var wrap = vs.closest('[data-var-wrap]');
        var opt = prod.selectedOptions[0];
        var lista = [];
        try { lista = opt && opt.dataset.variantes ? JSON.parse(opt.dataset.variantes) : []; } catch (e) { lista = []; }
        if (!lista.length) {
            vs.textContent = '';
            vs.disabled = true;
            vs.required = false;
            wrap.hidden = true;
            return;
        }
        var elegido = vs.value || vs.dataset.sel || '';
        vs.dataset.sel = '';
        vs.textContent = '';
        var vacio = document.createElement('option');
        vacio.value = '';
        vacio.textContent = 'Elegir…';
        vs.appendChild(vacio);
        lista.forEach(function (v) {
            var o = document.createElement('option');
            o.value = v.id;
            o.dataset.stock = v.s;
            o.textContent = v.e + ' (stock ' + v.s + ')';
            if (String(v.id) === String(elegido)) o.selected = true;
            vs.appendChild(o);
        });
        wrap.querySelector('[data-var-tipo]').textContent = opt.dataset.vtipo || 'Variante';
        vs.disabled = false;
        vs.required = true;
        wrap.hidden = false;
        if (avisar) vs.dispatchEvent(new Event('change', { bubbles: true }));
    }
    document.addEventListener('change', function (e) {
        if (e.target.matches && e.target.matches('[data-producto]')) {
            var vs = e.target.closest('.ai-fila').querySelector('[data-variante]');
            if (vs) vs.value = '';
            sincronizar(e.target.closest('.ai-fila'), true);
        }
    });
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.ai-fila').forEach(function (f) { sincronizar(f, false); });
    });
})();
