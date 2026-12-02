// Formulario de producto: mostrar/ocultar variantes, agregar y quitar filas. Sin JS inline (CSP).
document.addEventListener('DOMContentLoaded', function () {
    var chk = document.getElementById('tiene_variantes');
    var campos = document.getElementById('variantes-campos');
    var lista = document.getElementById('variantes-lista');
    var tpl = document.getElementById('variante-tpl');
    var tipo = document.getElementById('variante_tipo');
    if (!chk || !campos || !lista || !tpl) return;

    var ejemplos = { color: 'Ej: AZUL', talla: 'Ej: M', otro: 'Ej: 11MM' };
    var siguiente = lista.children.length;

    function placeholders() {
        lista.querySelectorAll('input[name$="[etiqueta]"]').forEach(function (i) { i.placeholder = ejemplos[tipo.value] || ''; });
    }
    function agregar() {
        var div = document.createElement('div');
        div.innerHTML = tpl.innerHTML.replace(/__I__/g, 'n' + (siguiente++));
        var fila = div.firstElementChild;
        lista.appendChild(fila);
        placeholders();
        var campo = fila.querySelector('input[type="text"]');
        if (campo) campo.focus();
    }
    chk.addEventListener('change', function () {
        campos.hidden = !chk.checked;
        if (chk.checked && !lista.children.length) agregar();
    });
    tipo.addEventListener('change', placeholders);
    document.getElementById('variante-add').addEventListener('click', agregar);
    lista.addEventListener('click', function (e) {
        var b = e.target.closest('[data-var-del]');
        if (b) b.closest('.ap-var-fila').remove();
    });
    placeholders();
});
