# 07 - Manual de instalación

## Requisitos
- Apache con `mod_rewrite`, `mod_headers`, `mod_expires`, `mod_deflate`.
- PHP 8.x con extensiones PDO MySQL, GD (WebP), fileinfo, mbstring. Sin Composer.
- MySQL/MariaDB (InnoDB, utf8mb4).
- No se requiere Node/npm: el CSS Tailwind ya está compilado en `public_html/assets/css/app.css`.

## Pasos
1. Subir al dominio la estructura: `app/`, `database/`, `private_tc/`, `storage/`, `index.php` y `.env` en la carpeta del dominio; el contenido de `public_html/` como document root. Mantener `app/`, `.env`, `storage/`, `database/` FUERA de `public_html/`.
2. Crear una base de datos MySQL y un usuario desde el panel del hosting.
3. Crear `.env` (permisos 600) con las claves: `APP_URL`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `WHATSAPP_NUMERO` (valores propios; nunca versionar).
4. Importar el esquema: `mysql -u USUARIO -p BASE < database/schema.sql`. ATENCIÓN: `schema.sql` no incluye `categories`, `products.destacado` ni `products.category_id` (ver `04-diagrama-clases.md`); deben crearse según `private_tc/docs/ARQUITECTURA.md` o actualizar el script (PENDIENTE).
5. Crear administrador por CLI: `php database/create_admin.php <usuario> <clave de 10+ caracteres>`.
6. (Solo migración desde el sitio viejo) `php database/migrate_legacy.php /ruta/storage/productos`.
7. Asegurar escritura en `public_html/uploads/productos/` y `storage/logs/`.
8. Verificar: `php -l` sobre los archivos subidos; abrir `/`, `/productos`, `/admin/login`; comprobar que `/.env` y `/app/...` devuelven 403/404.
