# 06 - API

No aplica: el proyecto no expone API REST.

Todas las rutas definidas en `index.php` devuelven HTML renderizado en servidor (vistas PHP), redirecciones o XML (`/sitemap.xml`). No hay endpoints JSON, ni OpenAPI/Swagger. Crear una API es una decisión de arquitectura pendiente (ver `PENDIENTES_SENA.md`).

Para referencia, rutas HTTP reales:

| Método | Ruta | Auth | Salida |
|---|---|---|---|
| GET | `/`, `/productos`, `/producto/{slug}`, `/contacto` | No | HTML |
| GET | `/productos/detalle.php?id=` | No | 301 |
| GET | `/sitemap.xml` | No | XML |
| GET/POST | `/admin/login`, POST `/admin/logout` | Login: No | HTML/redirección |
| GET | `/admin`, `/admin/productos`, `/admin/productos/nuevo`, `/admin/productos/{id}/editar` | Sesión admin | HTML |
| POST | `/admin/productos`, `/admin/productos/{id}`, `.../eliminar`, `.../destacado`, `.../imagenes/{imagenId}/(eliminar|principal|optimizar)` | Sesión admin + CSRF | Redirección |
