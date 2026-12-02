// Formulario de compras: líneas dinámicas, producto nuevo, totales y confirmación de anulación (CSP: sin JS inline).
const cop = (n) => '$' + Math.round(n).toLocaleString('es-CO');

document.querySelectorAll('[data-confirmar]').forEach((btn) => {
    btn.addEventListener('click', (ev) => {
        ev.preventDefault();
        const form = btn.closest('form');
        if (!form.reportValidity()) return;
        Swal.fire({ title: btn.dataset.confirmar, icon: 'warning', showCancelButton: true, focusCancel: true, reverseButtons: true,
            confirmButtonText: 'Sí, anular', cancelButtonText: 'Cancelar', confirmButtonColor: '#b91c1c' })
            .then((r) => { if (r.isConfirmed) form.submit(); });
    });
});

const contenedor = document.getElementById('lineas');
if (contenedor) {
    const tpl = document.getElementById('tpl-linea');
    let contador = contenedor.querySelectorAll('[data-linea]').length;

    const recalcular = () => {
        let total = 0;
        contenedor.querySelectorAll('[data-linea]').forEach((l) => {
            const sub = (parseFloat(l.querySelector('[data-cant]').value) || 0) * (parseFloat(l.querySelector('[data-costo]').value) || 0);
            l.querySelector('[data-sub]').textContent = cop(sub);
            total += sub;
        });
        document.getElementById('total-compra').textContent = cop(total);
    };

    const estadoNuevo = (l) => {
        const nuevo = l.querySelector('[data-producto]').value === 'nuevo';
        const caja = l.querySelector('[data-nuevo]');
        caja.hidden = !nuevo;
        caja.querySelector('input').required = nuevo;
    };

    contenedor.addEventListener('input', recalcular);
    contenedor.addEventListener('change', (e) => { if (e.target.matches('[data-producto]')) estadoNuevo(e.target.closest('[data-linea]')); });
    contenedor.addEventListener('click', (e) => {
        const q = e.target.closest('[data-quitar]');
        if (!q) return;
        if (contenedor.querySelectorAll('[data-linea]').length > 1) { q.closest('[data-linea]').remove(); recalcular(); }
    });
    document.getElementById('agregar-linea').addEventListener('click', () => {
        contenedor.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__i__', String(contador++)));
    });
    contenedor.querySelectorAll('[data-linea]').forEach(estadoNuevo);
    recalcular();
}
