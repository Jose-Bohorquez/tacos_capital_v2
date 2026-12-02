// Formulario de venta: líneas, descuentos, totales y avisos en vivo (el servidor recalcula y valida todo; CSP: sin JS inline).
const cop = (n) => '$' + Math.round(n).toLocaleString('es-CO');
const form = document.getElementById('form-venta');
const cont = document.getElementById('lineas');
const esAdmin = form.dataset.admin === '1';
const limite = parseFloat(form.dataset.limite);
const tpl = document.getElementById('tpl-linea');
let contador = cont.querySelectorAll('[data-linea]').length;
const $ = (id) => document.getElementById(id);

const calcular = () => {
    let bruto = 0, sub = 0, costo = 0, sinStockAviso = false;
    const lineas = [];
    cont.querySelectorAll('[data-linea]').forEach((l) => {
        const opt = l.querySelector('[data-producto]').selectedOptions[0];
        const cant = parseInt(l.querySelector('[data-cant]').value, 10) || 0;
        const modo = l.querySelector('[data-modo]').value;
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
        l.querySelector('[data-valor]').disabled = modo === 'ninguno';
        l.querySelector('[data-sub]').textContent = cop(s);
        bruto += gross; sub += s;
        lineas.push({ l, s, costoU, cant, stock: opt ? parseInt(opt.dataset.stock, 10) : 0 });
    });

    const mg = $('modo-global').value;
    const vg = Math.max(0, parseFloat($('valor-global').value) || 0);
    $('valor-global').disabled = mg === 'ninguno';
    const dg = mg === 'valor' ? Math.min(vg, sub) : mg === 'porcentaje' ? sub * Math.min(vg, 100) / 100 : 0;
    const total = sub - dg;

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
    if (!esAdmin && pct > limite) avisos.push('Este descuento (' + pct.toFixed(1) + ' %) supera el ' + limite + ' % que puede dar un vendedor: lo rechazará el sistema.');
    if (pct > 0 && !$('motivo-desc').value.trim()) avisos.push('Falta el motivo del descuento.');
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
calcular();
