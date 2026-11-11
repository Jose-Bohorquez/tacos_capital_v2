# 05 - Diagrama de despliegue

Fuente: `CLAUDE.md` (sección Arquitectura), `.htaccess`. No hay Docker: hosting compartido Hostinger.

```mermaid
flowchart LR
  U[Navegador cliente / Googlebot] -- HTTPS --> D
  U -- enlace wa.me --> W[WhatsApp]
  U -- iframe --> GM[Google Maps]
  U -- scripts/CSS --> CDN[cdnjs.cloudflare.com: DataTables, SweetAlert2, Font Awesome]
  subgraph Hostinger[Hostinger - hosting compartido]
    D[Apache + mod_rewrite + .htaccess CSP] --> PR
    subgraph DOM[domains/tacoscapital.online]
      subgraph PR[public_html - único document root]
        FC[index.php front controller]
        AS[assets: css Tailwind compilado, js]
        UP[uploads/productos]
      end
      APP[app: Core, Models, Controllers, Views, Middleware - NO público]
      ENV[.env - NO público]
      ST[storage/logs - NO público]
      DB_[database: schema.sql, scripts CLI - NO público]
    end
    FC --> APP
    APP --> ENV
    APP --> ST
    APP -- PDO --> M[(MySQL/MariaDB u682531786_tc)]
    APP --> UP
  end
```

Nodos: Apache/PHP 8.x, MySQL/MariaDB, sistema de archivos (uploads), servicios externos (CDN, Maps, WhatsApp). DNS/dominio: `tacoscapital.online`.
