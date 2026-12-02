// Formulario de promociones: muestra solo los campos del tipo elegido y maneja los productos del combo (CSP: sin JS inline).
const tipo = document.getElementById('tipo-promo');
const cont = document.getElementById('lineas');
let contador = cont.querySelectorAll('[data-linea]').length;

const mostrar = () => document.querySelectorAll('[data-para]').forEach((el) => {
    el.hidden = !el.dataset.para.split(' ').includes(tipo.value);
});
tipo.addEventListener('change', mostrar);
cont.addEventListener('click', (e) => {
    const q = e.target.closest('[data-quitar]');
    if (q && cont.querySelectorAll('[data-linea]').length > 1) q.closest('[data-linea]').remove();
});
document.getElementById('agregar-linea').addEventListener('click', () => {
    cont.insertAdjacentHTML('beforeend', document.getElementById('tpl-linea').innerHTML.replaceAll('__i__', String(contador++)));
});
mostrar();
