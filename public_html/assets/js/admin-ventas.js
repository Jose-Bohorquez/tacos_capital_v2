// Formulario de venta: líneas, descuentos, totales y avisos en vivo (el servidor recalcula y valida todo; CSP: sin JS inline).
const cop = (n) => '$' + Math.round(n).toLocaleString('es-CO');
const form = document.getElementById('form-venta');
const cont = document.getElementById('lineas');
const esAdmin = form.dataset.admin === '1';
const limite = parseFloat(form.dataset.limite);
const tpl = document.getElementById('tpl-linea');
let contador = cont.querySelectorAll('[data-linea]').length;
const $ = (id) => document.getElementById(id);

const promoDescuento = (o, precio, cant) => {
    if (o.dataset.tipo === 'nxm') { const L = parseInt(o.dataset.lleva, 10), P = parseInt(o.dataset.paga, 10); return Math.floor(cant / L) * (L - P) * precio; }
    if (o.dataset.tipo === 'segunda_pct') return Math.floor(cant / 2) * precio * parseFloat(o.dataset.pct) / 100;
    if (o.dataset.tipo === 'cantidad') return cant >= parseInt(o.dataset.min, 10) ? cant * precio * parseFloat(o.dataset.pct) / 100 : 0;
    return 0;
};

const calcular = () => {
    let bruto = 0, sub = 0, costo = 0, sinStockAviso = false, descManual = 0;
    const lineas = [];
    cont.querySelectorAll('[data-linea]').forEach((l) => {
        const opt = l.querySelector('[data-producto]').selectedOptions[0];
        const cant = parseInt(l.querySelector('[data-cant]').value, 10) || 0;
        const modoSel = l.querySelector('[data-modo]');
        // Solo se ofrecen las promociones que aplican al producto elegido.
        modoSel.querySelectorAll('option[data-promo]').forEach((o) => {
            const ok = !parseInt(o.dataset.producto, 10) || (opt && parseInt(o.dataset.producto, 10) === parseInt(opt.value, 10));
            o.hidden = !ok; o.disabled = !ok;
        });
        if (modoSel.selectedOptions[0].disabled) modoSel.value = 'ninguno';
        const modoOpt = modoSel.selectedOptions[0];
        const esPromo = modoOpt.hasAttribute('data-promo');
        const modo = esPromo ? 'promo' : modoSel.value;
        const valor = Math.max(0, parseFloat(l.querySelector('[data-valor]').value) || 0);
        const precio = opt && opt.dataset.precio !== '' && opt.dataset.precio !== undefined ? parseFloat(opt.dataset.precio) : null;
        const costoU = esAdmin && opt && opt.dataset.costo ? parseFloat(opt.dataset.costo) : null;
        l.querySelector('[data-precio-txt]').value = !opt || !opt.value ? '—' : (precio === null ? 'Sin precio' : cop(precio));
        const original = precio ?? (modo === 'precio_final' ? valor : 0);
        const gross = original * cant;
        let s = gross;
        if (modo === 'valor') s = gross - Math.min(valor, gross);
        else if (modo === 'porcentaje') s = gross - gross * Math.min(valor, 100) / 100;
        else if (modo === 'precio_final') s = valor * cant;
        else if (modo === 'promo') s = gross - promoDescuento(modoOpt, original, cant);
        l.querySelector('[data-valor]').disabled = modo === 'ninguno' || modo === 'promo';
        l.querySelector('[data-sub]').textContent = cop(s);
        bruto += gross; sub += s;
        if (modo !== 'promo') descManual += gross - s;
        const vs = l.querySelector('[data-variante]');
        const vopt = vs && !vs.disabled ? vs.selectedOptions[0] : null;
        lineas.push({ l, s, costoU, cant, stock: vopt && vopt.dataset.stock !== undefined ? parseInt(vopt.dataset.stock, 10) : (opt ? parseInt(opt.dataset.stock, 10) : 0) });
    });

    document.querySelectorAll('[data-combo]').forEach((c) => {
        const o = c.querySelector('[data-combo-sel]').selectedOptions[0];
        const n = Math.max(1, parseInt(c.querySelector('[data-combo-cant]').value, 10) || 1);
        bruto += parseFloat(o.dataset.catalogo) * n;
        sub += parseFloat(o.dataset.precio) * n;
        if (esAdmin && o.dataset.costo) costo += parseFloat(o.dataset.costo) * n;
    });

    const mg = $('modo-global').value;
    const vg = Math.max(0, parseFloat($('valor-global').value) || 0);
    $('valor-global').disabled = mg === 'ninguno';
    const dg = mg === 'valor' ? Math.min(vg, sub) : mg === 'porcentaje' ? sub * Math.min(vg, 100) / 100 : 0;
    const total = sub - dg;
    descManual += dg;

    const bajos = [];
    lineas.forEach(({ l, s, costoU, cant, stock }) => {
        const a = l.querySelector('[data-alerta]');
        const neto = s - (sub > 0 ? dg * s / sub : 0);
        const msgs = [];
        if (costoU !== null) { costo += costoU * cant; if (neto < costoU * cant - 0.005) { msgs.push('bajo el costo'); bajos.push(l); } }
        if (cant > stock) { msgs.push('supera el stock (' + stock + ')'); sinStockAviso = true; }
        a.hidden = msgs.length === 0;
        a.textContent = msgs.length ? '⚠ ' + msgs.join(' · ') : '';
        a.classList.toggle('mal', msgs.length > 0);
    });

    const pct = bruto > 0 ? Math.max(0, (bruto - total) / bruto * 100) : 0;
    $('r-bruto').textContent = cop(bruto);
    $('r-desc').textContent = cop(bruto - total) + (pct > 0 ? ' (' + pct.toFixed(1) + ' %)' : '');
    $('r-total').textContent = cop(total);
    if (esAdmin) $('r-util').textContent = cop(total - costo);

    const avisos = [];
    const pctManual = bruto > 0 ? descManual / bruto * 100 : 0;
    if (!esAdmin && pctManual > limite) avisos.push('Este descuento (' + pctManual.toFixed(1) + ' %) supera el ' + limite + ' % que puede dar un vendedor: lo rechazará el sistema.');
    if (descManual > 0.005 && !$('motivo-desc').value.trim()) avisos.push('Falta el motivo del descuento.');
    if (bajos.length) avisos.push(esAdmin ? 'Hay productos por debajo del costo: confirma con la casilla.' : 'Hay productos por debajo del costo: requiere un admin.');
    $('aviso').hidden = avisos.length === 0;
    $('aviso').textContent = avisos.join(' ');
    if (esAdmin) { $('chk-bajo').hidden = bajos.length === 0; $('chk-stock').hidden = !sinStockAviso; }
};

form.addEventListener('input', calcular);
form.addEventListener('change', calcular);
cont.addEventListener('click', (e) => {
    const q = e.target.closest('[data-quitar]');
    if (q && cont.querySelectorAll('[data-linea]').length > 1) { q.closest('[data-linea]').remove(); calcular(); }
});
$('agregar-linea').addEventListener('click', () => {
    cont.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__i__', String(contador++)));
    calcular();
});
const cmb = $('combos');
if (cmb) {
    let cj = 0;
    $('agregar-combo').addEventListener('click', () => {
        cmb.insertAdjacentHTML('beforeend', $('tpl-combo').innerHTML.replaceAll('__j__', String(cj++)));
        calcular();
    });
    cmb.addEventListener('click', (e) => { const q = e.target.closest('[data-quitar-combo]'); if (q) { q.closest('[data-combo]').remove(); calcular(); } });
}
calcular();
