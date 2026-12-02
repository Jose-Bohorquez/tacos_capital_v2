// Botón "Imprimir / PDF": el navegador guarda como PDF desde el diálogo de impresión (CSP: sin JS inline).
document.getElementById('imprimir')?.addEventListener('click', () => window.print());
