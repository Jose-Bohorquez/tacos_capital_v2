# 11 - Plan de instalación, respaldo, migración y capacitación

## Instalación
Ver `07-manual-instalacion.md`.

## Respaldo (propuesto)
| Qué | Cómo | Frecuencia sugerida |
|---|---|---|
| Base de datos | `mysqldump --single-transaction -u USUARIO -p BASE > respaldo_AAAAMMDD.sql` (o backups del panel Hostinger) | Semanal y antes de cambios |
| Imágenes | Copia de `public_html/uploads/productos/` (aprox. 379 MB reportados en `CLAUDE.md`) | Semanal/mensual |
| Código | Repositorio git (`main`) | Por entrega |
| Configuración | Copia segura de `.env` (fuera de git) | Al cambiar |
Almacenar respaldos fuera del hosting. Frecuencias son propuestas: confirmar con el dueño.

## Migración
Ya ejecutada 2026-09-27 (dominio `tacoscapital.com` -> `tacoscapital.online`) con `database/migrate_legacy.php` y `legacy_slug_map` (redirects 301). Procedimiento documentado en `private_tc/docs/FLUJO-TECNICO.md`. Restauración: importar `.sql` + restaurar `uploads/` + `.env`.

## Capacitación
Dirigida al administrador (dueño): login, crear/editar/eliminar productos, destacados, imágenes (ver `09-manual-usuario.md`), buenas prácticas de contraseña y respaldo. Sesión práctica sugerida; fecha, asistentes y registro de asistencia: PENDIENTE DE DATOS REALES.
