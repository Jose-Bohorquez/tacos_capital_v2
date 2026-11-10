// Escapa el nombre antes de meterlo en el HTML de SweetAlert (evita XSS por nombre de producto).
const esc = (t) => t.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

document.querySelectorAll('.js-confirm-delete-producto').forEach((form) => {
    form.addEventListener('submit', (evento) => {
        evento.preventDefault();
        const nombre = esc(form.dataset.nombre || 'este producto');

        Swal.fire({
            title: '¿Eliminar producto?',
            html: `<strong>${nombre}</strong> se eliminará junto con todas sus imágenes.<br>Esta acción no se puede deshacer.`,
            icon: 'warning',
            showCancelButton: true,
            focusCancel: true,
            reverseButtons: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#b91c1c',
        }).then((r) => {
            if (r.isConfirmed) {
                form.submit();
            }
        });
    });
});

document.querySelectorAll('.js-confirm-delete-imagen').forEach((form) => {
    form.addEventListener('submit', (evento) => {
        evento.preventDefault();

        Swal.fire({
            title: '¿Eliminar esta imagen?',
            icon: 'warning',
            showCancelButton: true,
            focusCancel: true,
            reverseButtons: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#b91c1c',
        }).then((resultado) => {
            if (resultado.isConfirmed) {
                form.submit();
            }
        });
    });
});
