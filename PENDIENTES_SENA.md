# Pendientes SENA - Tacos Capital

Ruta base propuesta: `docs/sena/` (crear en la raíz; no dentro de `public_html/`).

## PARCIAL
| Entregable | Qué falta | Acción | Ruta propuesta |
|---|---|---|---|
| I - Nombre/objetivos/problema/alcance/justificación | Objetivos, problema, pregunta, justificación | Redactar documento formal reutilizando `CLAUDE.md` | `docs/sena/01-objetivos.md` |
| II - Diagrama de clases/modelo de datos | Sin diagrama UML/ER | Generar ER de las 4 tablas de `database/schema.sql` (Mermaid/draw.io) | `docs/sena/modelo-datos.md` |
| V - Plan instalación/respaldo/migración/capacitación | Instalación, respaldo, capacitación | Documentar pasos, mysqldump + copia de uploads, guía para administrador | `docs/sena/plan-instalacion-respaldo.md` |
| V - Manuales | Instalación y usuario | Manual de instalación y de uso del panel `/admin` | `docs/sena/manual-instalacion.md`, `manual-usuario.md` |
| V - Despliegue UML | Sin diagrama | Diagrama de despliegue (Hostinger, Apache, PHP, MySQL, public_html vs app) | `docs/sena/diagrama-despliegue.md` |

## NO CUMPLE
| Entregable | Qué falta | Acción | Ruta propuesta |
|---|---|---|---|
| I - BPMN | Todo | BPMN de venta/consulta de tacos y gestión de catálogo | `docs/sena/bpmn-negocio.md` |
| I - Recolección de información | Todo | Encuesta/entrevista al dueño y clientes + estadística descriptiva | `docs/sena/recoleccion-informacion.md` |
| I - Requerimientos/historias Scrum | Todo | RF/RNF e historias con criterios de aceptación (derivar de rutas en `index.php`) | `docs/sena/requerimientos.md` |
| I - Casos de uso | Todo | Diagrama + casos extendidos (visitante, administrador) | `docs/sena/casos-de-uso.md` |
| I - Validación con mockups | Todo | Wireframes/capturas de las vistas principales | `docs/sena/mockups/` |
| II - Fichas/costos/proveedores | Todo | Costos hosting, dominio, desarrollo; comparar proveedores | `docs/sena/costos-proveedores.md` |
| II - Diagrama de despliegue | Todo | Ver fila de despliegue UML | `docs/sena/diagrama-despliegue.md` |
| III - API REST con seguridad | No hay API (rutas HTML) | Decisión de arquitectura: crear endpoints JSON (p. ej. `/api/productos`) con auth y CSRF/token; escalar antes de implementar | `app/Controllers/Api/` |
| IV - Front consume API REST | Depende de la API | Opcional: catálogo vía `fetch` a la API | `public_html/assets/js/catalogo.js` |
| IV - API documentada | Depende de la API | OpenAPI/Swagger tras crear la API | `docs/sena/openapi.yaml` |
| IV - Modelo de calidad | Todo | Aplicar ISO/IEC 25010 con checklist | `docs/sena/modelo-calidad.md` |
| V - Pruebas de software | Sin tests | Plan de pruebas + casos manuales o PHPUnit (dependencia nueva, requiere aprobación) | `docs/sena/plan-pruebas.md`, `tests/` |

## Notas
- CUMPLE con reservas: "FrontEnd con framework" usa Tailwind (CSS) sin framework JS; si el instructor exige Vue/React/Angular, pasa a PARCIAL.
- Control de versiones: solo 2 commits; conviene commits por entrega/trimestre.
- N/A: app móvil y metodología ágil móvil (sin cliente móvil ni PWA).
