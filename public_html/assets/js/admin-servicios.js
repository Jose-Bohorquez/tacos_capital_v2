// Formulario de servicio: tipo/precio sugerido, insumos dinámicos y totales en vivo (el servidor valida todo; CSP: sin JS inline).
const cop = (n) => '$' + Math.round(n).toLocaleString('es-CO');
const $ = (id) => document.getElementById(id);
const form = $('form-servicio');
const cont = $('lineas');
const esAdmin = form.dataset.admin === '1';
const limite = parseFloat(form.dataset.limite);
let contador = cont.querySelectorAll('[data-linea]').length;

const tipoCambio = () => {
    const otro = $('tipo-servicio').value === 'otro';
    $('caja-nombre').hidden = !otro;
    $('nombre-servicio').required = otro;
};
$('tipo-servicio').addEventListener('change', () => {
    tipoCambio();
    const sugerido = $('tipo-servicio').selectedOptions[0]?.dataset.precio;
    if (sugerido) $('precio').value = sugerido; // solo rellena: el precio sigue siendo editable
    calcular();
});

const calcular = () => {
    const precio = Math.max(0, parseFloat($('precio').value) || 0);
    const modo = $('modo').value;
    const valor = Math.max(0, parseFloat($('valor').value) || 0);
    $('valor').disabled = modo === 'ninguno';
    const desc = modo === 'valor' ? Math.min(valor, precio) : modo === 'porcentaje' ? precio * Math.min(valor, 100) / 100 : 0;
    const recibido = precio - desc;

    let costo = 0, sinStock = false;
    cont.querySelectorAll('[data-linea]').forEach((l) => {
        const opt = l.querySelector('[data-producto]').selectedOptions[0];
        const cant = parseInt(l.querySelector('[data-cant]').value, 10) || 0;
        const a = l.querySelector('[data-alerta]');
        if (esAdmin && opt && opt.dataset.costo) costo += parseFloat(opt.dataset.costo) * cant;
        const vs = l.querySelector('[data-variante]');
        const vopt = vs && !vs.disabled ? vs.selectedOptions[0] : null;
        const disp = vopt && vopt.dataset.stock !== undefined ? vopt.dataset.stock : (opt ? opt.dataset.stock : '0');
        const sobra = opt && opt.value && cant > parseInt(disp, 10);
        if (sobra) sinStock = true;
        a.hidden = !sobra;
        a.textContent = sobra ? '⚠ supera el stock (' + disp + ')' : '';
    });

    const pct = precio > 0 ? desc / precio * 100 : 0;
    $('r-precio').textContent = cop(precio);
    $('r-desc').textContent = cop(desc) + (pct > 0 ? ' (' + pct.toFixed(1) + ' %)' : '');
    $('r-total').textContent = cop(recibido);
    if (esAdmin) { $('r-costo').textContent = cop(costo); $('r-util').textContent = cop(recibido - costo); }

    const bajo = costo > 0 && recibido < costo - 0.005;
    const avisos = [];
    if (!esAdmin && pct > limite) avisos.push('Este descuento (' + pct.toFixed(1) + ' %) supera el ' + limite + ' % que puede dar un vendedor: lo rechazará el sistema.');
    if (desc > 0 && !$('motivo-desc').value.trim()) avisos.push('Falta el motivo del descuento.');
    if (bajo) avisos.push(esAdmin ? 'Cobras menos que el costo de los insumos: confirma con la casilla.' : 'Cobras menos que el costo de los insumos: requiere un admin.');
    $('aviso').hidden = avisos.length === 0;
    $('aviso').textContent = avisos.join(' ');
    if (esAdmin) { $('chk-bajo').hidden = !bajo; $('chk-stock').hidden = !sinStock; }
};

form.addEventListener('input', calcular);
form.addEventListener('change', calcular);
cont.addEventListener('click', (e) => {
    const q = e.target.closest('[data-quitar]');
    if (q) { q.closest('[data-linea]').remove(); calcular(); }
});
$('agregar-linea').addEventListener('click', () => {
    cont.insertAdjacentHTML('beforeend', $('tpl-linea').innerHTML.replaceAll('__i__', String(contador++)));
    calcular();
});
tipoCambio();
calcular();
