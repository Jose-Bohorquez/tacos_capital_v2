# Checklist SENA (ADSO) - Tacos Capital

- **Proyecto:** Tacos Capital (catálogo/e-commerce de tacos de billar, Bogotá)
- **Ruta:** /home/jose/proyectos/hostinger/tacoscapital.online
- **Stack:** PHP 8 plano con MVC propio (sin composer), MySQL/MariaDB vía PDO, Tailwind CSS compilado, JS vanilla + DataTables/SweetAlert2 (cdnjs), CSP activo, Apache `.htaccess`. Hosting Hostinger.
- **Fecha:** 2026-10-14
- Nota: solo se evaluó el código actual; `uploads/` y `public_html_legacy_20260715/` no se exploraron.

| Eje | Entregable | Estado | Evidencia |
|---|---|---|---|
| I | Nombre, objetivo general, objetivos específicos, planteamiento del problema y pregunta, alcance, justificación | PARCIAL | `CLAUDE.md` y `private_tc/docs/ARQUITECTURA.md` dan nombre y alcance; faltan objetivos, problema, pregunta y justificación |
| I | Mapa de procesos del negocio (BPMN) | CUMPLE | `docs/sena/01-bpmn-proceso-negocio.md` (3 procesos Mermaid, inferidos del código) |
| I | Técnicas de recolección de información y estadística descriptiva | PARCIAL | `docs/sena/12-recoleccion-estadistica.PENDIENTE.md`: solo instrumento propuesto; faltan datos de campo reales |
| I | Requerimientos funcionales/no funcionales con historias de usuario (Scrum) | CUMPLE | `docs/sena/03-historias-usuario.md` (15 RF + 8 RNF con criterios); sin estimación/prioridad (requiere acuerdo) |
| I | Diagrama de casos de uso + casos de uso extendidos | CUMPLE | `docs/sena/02-casos-de-uso.md` (diagrama + 10 casos extendidos) |
| I | Validación de requerimientos (mockups/wireframes) | PARCIAL | `docs/sena/14-mockups.PENDIENTE.md` referencia las vistas reales; faltan capturas/validación con el dueño |
| I | Entregas del trimestre por control de versiones | CUMPLE | `.git` rama `main`, 2 commits (0c452fb, ea0759b) |
| II | Fichas técnicas, costos SW/HW, comparativo de proveedores | PARCIAL | `docs/sena/13-costos-proveedores.PENDIENTE.md`: plantilla vacía; requiere cotizaciones reales |
| II | Diagrama de clases UML o modelado de datos | CUMPLE | `docs/sena/04-diagrama-clases.md` (ER + classDiagram). Aviso: `database/schema.sql` desactualizado respecto al código |
| II | Diagrama de despliegue UML | CUMPLE | `docs/sena/05-diagrama-despliegue.md` |
| II | Prototipo navegable (HTML/CSS con framework) | CUMPLE | `app/Views/` (home, productos, contacto, admin) + Tailwind en `public_html/assets/css/app.css` |
| II | Entregas del trimestre por control de versiones | CUMPLE | `.git` (2 commits) |
| III | BD con Schema Validation (esquema equivalente) | CUMPLE | MySQL/MariaDB: `database/schema.sql` (NOT NULL, UNIQUE, FK ON DELETE CASCADE, InnoDB) + `database/migrate_legacy.php` |
| III | BD con CRUD y agregaciones/consultas | CUMPLE | PDO en `app/Core/Database.php`, `app/Models/Product.php`, `ProductImage.php`, `Category.php`, `Admin.php` |
| III | Seguridad de BD: passwords y prácticas | CUMPLE | `password_hash`/`password_verify` (`app/Core/Auth.php`, `database/schema.sql`), PDO, CSRF (`app/Middleware/CsrfMiddleware.php`), `session_regenerate_id`, `.env` fuera de `public_html`, CSP en `.htaccess` |
| III | FrontEnd con framework conectado a BD, 50% requisitos | CUMPLE | Vistas MVC en `app/Views/` + Tailwind, datos desde BD; sin framework JS (ver pendientes) |
| III | API REST con seguridad | NO CUMPLE | Sin API REST; rutas HTML server-rendered en `index.php` |
| III | Entregas del trimestre por control de versiones | CUMPLE | `.git` (2 commits) |
| IV | Front web consume API REST, 80% | NO CUMPLE | Front renderizado en servidor, no consume API |
| IV | Consumo de API REST desde app móvil | N/A | No hay app móvil ni PWA (sin manifest/service worker) |
| IV | API REST documentada | NO CUMPLE | `docs/sena/06-api.md`: "No aplica", no hay API; sin OpenAPI |
| IV | Aplicación de un modelo de calidad | CUMPLE | `docs/sena/10-modelo-calidad.md` (ISO/IEC 25010 con evidencia; mediciones pendientes) |
| IV | Metodología ágil en proyecto móvil | N/A | Proyecto no móvil |
| IV | Entregas del trimestre por control de versiones | CUMPLE | `.git` (2 commits) |
| V | Codificación al 100% | CUMPLE | `app/`, `index.php`, `public_html/`; en producción en tacoscapital.online |
| V | Técnica de pruebas de software aplicada | NO CUMPLE | No hay tests ni plan de pruebas |
| V | Plan de instalación, respaldo, migración y capacitación | CUMPLE | `docs/sena/11-plan-instalacion-respaldo-migracion-capacitacion.md`; fechas/registro de capacitación pendientes |
| V | Manuales de instalación, técnico y de usuario | CUMPLE | `docs/sena/07-manual-instalacion.md`, `08-manual-tecnico.md`, `09-manual-usuario.md` + `private_tc/docs/` |
| V | Despliegue según arquitectura UML | CUMPLE | `docs/sena/05-diagrama-despliegue.md` |
| V | Entregas del trimestre por control de versiones | CUMPLE | `.git` (2 commits) |

Resumen: CUMPLE 20, N/A 2, PARCIAL 4, NO CUMPLE 4.

Avance: 74.29% (criterio: (CUMPLE + 0,2 x PARCIAL) / (total - N/A) = (20 + 0,8) / 28; mismo criterio que arroja el 43% anterior).

Actualización 2026-10-14: artefactos generados en `docs/sena/` (01-14). Pendientes que dependen de datos reales o decisiones: objetivos/problema/justificación (sin redactar), encuestas, costos, capturas, API REST (decisión de arquitectura), pruebas de software.
