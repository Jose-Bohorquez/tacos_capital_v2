# 10 - Modelo de calidad ISO/IEC 25010

| Característica | Subcaracterística | Evidencia real | Estado |
|---|---|---|---|
| Adecuación funcional | Completitud | Catálogo, detalle, búsqueda, filtro, contacto, CRUD admin | Cumple parcial (sin carrito/pagos, por diseño) |
| Eficiencia de desempeño | Comportamiento temporal | WebP + miniaturas, deflate, expires, paginación 24 | Parcial: 323 fotos legadas sin optimizar (`CLAUDE.md`) |
| Compatibilidad | Interoperabilidad | WhatsApp, Google Maps, sitemap | Cumple |
| Usabilidad | Accesibilidad, operabilidad | Labels `sr-only`, diseño responsive, confirmaciones | Parcial: sin auditoría formal |
| Fiabilidad | Disponibilidad, tolerancia a fallos | Hosting Hostinger, 404 controlado, logs de error | Parcial: sin monitoreo ni pruebas de carga |
| Seguridad | Confidencialidad, integridad, autenticidad | Hash de clave, PDO, CSRF, CSP, `.env` fuera de web, validación de uploads | Cumple (sin pentest formal) |
| Mantenibilidad | Modularidad, analizabilidad | MVC, docs técnicas, git | Parcial: sin pruebas automatizadas |
| Portabilidad | Instalabilidad | `.env` configurable, scripts CLI | Parcial: `schema.sql` desactualizado |

Mediciones (resultados de pruebas, Lighthouse, etc.) PENDIENTES: requieren ejecución real; no se fabrican.
