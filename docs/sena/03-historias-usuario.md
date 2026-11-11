# 03 - Requerimientos e historias de usuario

Derivados del código (`index.php`, controladores, modelos, `.htaccess`). Las prioridades y estimaciones (puntos) NO se asignan: requieren acuerdo con el dueño/equipo (PENDIENTE).

## Requerimientos funcionales

| ID | Historia | Criterios de aceptación |
|---|---|---|
| RF-01 | Como visitante quiero ver una página de inicio con productos destacados para conocer lo principal de la tienda. | Muestra hasta 8 destacados; si no hay, los 8 más recientes. |
| RF-02 | Como visitante quiero explorar el catálogo paginado para ver todos los productos. | 24 por página; controles anterior/siguiente conservan filtros. |
| RF-03 | Como visitante quiero buscar por nombre para encontrar un producto rápido. | `?buscar=` filtra por coincidencia parcial en nombre. |
| RF-04 | Como visitante quiero filtrar por categoría para acotar mi búsqueda. | `?categoria=<slug>` filtra; combinable con búsqueda. |
| RF-05 | Como visitante quiero ver el detalle con galería de fotos, descripción y precio para decidir mi compra. | `/producto/{slug}` muestra galería; slug inexistente devuelve 404. |
| RF-06 | Como visitante quiero contactar al vendedor por WhatsApp desde el producto para cotizar y comprar. | Botón abre `wa.me` con el número configurado en `.env`. |
| RF-07 | Como visitante quiero ver ubicación, horario y redes en Contacto para llegar o escribir. | `/contacto` muestra mapa Google embebido. |
| RF-08 | Como dueño del sitio quiero que las URLs antiguas redirijan a las nuevas para no perder posicionamiento SEO. | `/productos/detalle.php?id=` responde 301 si hay mapeo. |
| RF-09 | Como administrador quiero iniciar sesión para acceder al panel. | Contraseña verificada con hash; sesión expira a 30 min; CSRF. |
| RF-10 | Como administrador quiero ver métricas (total, destacados, sin imágenes) para priorizar mi trabajo. | Dashboard `/admin` con 3 tarjetas. |
| RF-11 | Como administrador quiero crear productos con nombre, descripción, precio, categoría y fotos para publicarlos. | Nombre obligatorio; slug único autogenerado. |
| RF-12 | Como administrador quiero editar y eliminar productos para mantener el catálogo al día. | Eliminar borra imágenes y registro tras confirmar. |
| RF-13 | Como administrador quiero marcar productos como destacados para controlar el inicio. | Toggle desde listado y formulario. |
| RF-14 | Como administrador quiero gestionar imágenes (eliminar, principal, convertir a WebP) para mejorar la carga. | Acciones POST con CSRF. |
| RF-15 | Como buscador (Google) quiero un `sitemap.xml` y `robots.txt` para indexar el sitio. | `/sitemap.xml` lista páginas estáticas y productos. |

## Requerimientos no funcionales

| ID | Historia | Evidencia en código |
|---|---|---|
| RNF-01 Seguridad | Como dueño quiero que las credenciales y el código no sean accesibles por web. | `app/`, `.env`, `database/` fuera de `public_html/`. |
| RNF-02 Seguridad | Como administrador quiero contraseñas cifradas y protección ante ataques comunes. | `password_hash`, PDO preparado, CSRF, CSP, `X-Content-Type-Options`, bloqueo de bots maliciosos. |
| RNF-03 Seguridad | Como dueño quiero que solo se suban imágenes válidas. | Whitelist de extensión, MIME real, límite 8 MB. |
| RNF-04 Rendimiento | Como visitante móvil quiero que las páginas carguen rápido. | WebP, miniaturas, compresión deflate, caché de expiración. (Deuda: 323 fotos legadas sin optimizar, según `CLAUDE.md`). |
| RNF-05 SEO | Como dueño quiero buen posicionamiento. | Metadatos por página, canonical, datos estructurados, sitemap. |
| RNF-06 Usabilidad | Como visitante quiero usar el sitio en cualquier dispositivo. | Tailwind responsive; labels de accesibilidad. |
| RNF-07 Disponibilidad | HTTPS obligatorio. | Redirección a HTTPS en `.htaccess`. |
| RNF-08 Mantenibilidad | Como desarrollador quiero código organizado. | MVC propio (Core/Models/Controllers/Views). |
