// Buscador + DataTables de la vista admin/productos/index.php.
// Vive en un archivo aparte (no inline) porque el CSP del sitio bloquea la ejecución de
// scripts inline (script-src sin 'unsafe-inline') — solo permite 'self' y cdnjs.cloudflare.com.
document.addEventListener('DOMContentLoaded', function () {
    // --- Formulario crear/editar: vista previa de imágenes nuevas y validación visible ---
    var inputImgs = document.getElementById('imagenes');
    var previews = document.getElementById('previews');
    if (inputImgs && previews) {
        inputImgs.addEventListener('change', function () {
            previews.querySelectorAll('img').forEach(function (i) { URL.revokeObjectURL(i.src); });
            previews.textContent = '';
            Array.prototype.forEach.call(inputImgs.files, function (f) {
                if (!f.type.startsWith('image/')) return;
                var fig = document.createElement('figure');
                var img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.alt = '';
                var cap = document.createElement('figcaption');
                cap.textContent = f.name;
                fig.appendChild(img);
                fig.appendChild(cap);
                previews.appendChild(fig);
            });
        });
    }
    document.querySelectorAll('.ap-form [required]').forEach(function (el) {
        el.addEventListener('blur', function () { el.classList.add('touched'); });
    });
    var formProd = document.querySelector('.ap-form');
    if (formProd) {
        formProd.addEventListener('submit', function (ev) {
            var bad = formProd.querySelector(':invalid');
            if (bad) {
                ev.preventDefault();
                formProd.querySelectorAll('[required]').forEach(function (el) { el.classList.add('touched'); });
                bad.scrollIntoView({ block: 'center' });
                bad.focus();
            }
        });
    }

    var tablaEl = document.getElementById('tabla-productos');
    if (!tablaEl || typeof jQuery === 'undefined' || !jQuery.fn.DataTable) {
        return;
    }

    var $tabla = jQuery(tablaEl).DataTable({
        dom: "t<'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2'lip>",
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todos']],
        order: [[0, 'asc']],
        columnDefs: [{ targets: 4, orderable: false }],
        language: {
            search: 'Buscar:',
            lengthMenu: 'Mostrar _MENU_ productos',
            info: 'Mostrando _START_–_END_ de _TOTAL_ productos',
            infoEmpty: 'Sin productos',
            infoFiltered: '(filtrado de _MAX_ en total)',
            zeroRecords: 'Sin resultados',
            paginate: { first: '«', previous: '‹', next: '›', last: '»' },
        },
    });

    var buscador = document.getElementById('buscador-productos');
    var tarjetas = document.querySelectorAll('.tarjeta-producto');
    var sinResultadosBox = document.getElementById('buscador-sin-resultados');
    var terminoSpan = document.getElementById('buscador-termino');

    function aplicarBusqueda(valor) {
        var termino = valor.trim().toLowerCase();
        $tabla.search(termino).draw();

        var visibles = 0;
        tarjetas.forEach(function (tarjeta) {
            var coincide = !termino || tarjeta.dataset.nombre.includes(termino);
            tarjeta.classList.toggle('ap-hidden', !coincide);
            if (coincide) visibles++;
        });

        // El aviso "sin resultados" solo aplica a la vista de tarjetas (móvil); en la tabla
        // DataTables ya muestra su propio "Sin resultados" (zeroRecords).
        var mostrarAviso = termino !== '' && visibles === 0 && window.innerWidth < 640;
        terminoSpan.textContent = termino;
        sinResultadosBox.classList.toggle('ap-hidden', !mostrarAviso);
    }

    buscador.addEventListener('input', function () { aplicarBusqueda(this.value); });

    var btnLimpiar = document.getElementById('buscador-limpiar');
    if (btnLimpiar) {
        btnLimpiar.addEventListener('click', function () {
            buscador.value = '';
            aplicarBusqueda('');
            buscador.focus();
        });
    }

    // Si el usuario rota el dispositivo o cambia de tamaño de ventana cruzando el breakpoint
    // sm, DataTables necesita recalcular anchos (estaba oculto vía `hidden sm:block`).
    window.addEventListener('resize', function () { $tabla.columns.adjust(); });
});
