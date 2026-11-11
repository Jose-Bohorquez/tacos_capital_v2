# 08 - Manual técnico

Documentación técnica detallada ya existente: `private_tc/docs/ARQUITECTURA.md` y `private_tc/docs/FLUJO-TECNICO.md`. Resumen:

## Arquitectura
MVC propio en PHP 8 sin framework. Front controller `public_html/index.php` / `index.php` -> autoload por carpetas -> `Router` (`get`/`post` con parámetros `{slug}`, `{id}`) -> Controller -> Model (PDO) -> View (layouts `main`, `admin`, `admin-guest`).

## Estructura
`app/Core` (Router, Request, View, Session, Database, Env, Auth, helpers), `app/Controllers` (+`Admin/`), `app/Models`, `app/Middleware`, `app/Views`, `database/`, `storage/logs`, `public_html/assets`, `public_html/uploads`.

## Seguridad
PDO con sentencias preparadas; `password_hash/verify`; `session_regenerate_id`; sesión con timeout 30 min y ligada a IP; CSRF en POST (HTTP 419); CSP y cabeceras en `.htaccess`; validación de imágenes (extensión, MIME real, tamaño); `.env` fuera del document root; errores a `storage/logs/php_errors.log`.

## Reglas de mantenimiento (de `CLAUDE.md`)
- Tailwind es estático: no hay clases nuevas sin recompilar; usar CSS plano si hace falta.
- Todo script externo debe estar permitido por la CSP (cdnjs).
- No mover `app/`, `.env`, `storage/`, `database/` a `public_html/`.

## Scripts
`database/create_admin.php`, `database/migrate_legacy.php` (solo CLI).

Diagramas: `04-diagrama-clases.md`, `05-diagrama-despliegue.md`.
