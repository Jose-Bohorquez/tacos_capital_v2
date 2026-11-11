# 04 - Modelo de datos y clases

## Entidades (ER)

Fuente: `database/schema.sql` + `private_tc/docs/ARQUITECTURA.md` + modelos. IMPORTANTE: `database/schema.sql` está DESACTUALIZADO: no incluye la tabla `categories` ni las columnas `products.destacado` y `products.category_id`, que el código usa y `ARQUITECTURA.md` documenta (agregadas 2026-07-15/16). El diagrama refleja el esquema real descrito por el código.

```mermaid
erDiagram
  categories ||--o{ products : "clasifica (category_id, SET NULL)"
  products ||--o{ product_images : "tiene (CASCADE)"
  products ||..o| legacy_slug_map : "slug_nuevo (lógico, sin FK)"
  admins {
    int id PK
    varchar username UK
    varchar password_hash
    datetime created_at
  }
  categories {
    int id PK
    varchar nombre
    varchar slug
    int orden
  }
  products {
    int id PK
    varchar nombre
    varchar slug UK
    text descripcion
    decimal precio "nullable"
    tinyint destacado
    int category_id FK "nullable"
    datetime created_at
    datetime updated_at
  }
  product_images {
    int id PK
    int product_id FK
    varchar url
    varchar url_thumb
    int orden
    tinyint es_principal
  }
  legacy_slug_map {
    varchar slug_viejo PK
    varchar slug_nuevo
  }
```

## Clases (MVC)

```mermaid
classDiagram
  class Model { #db PDO }
  Model <|-- Product
  Model <|-- ProductImage
  Model <|-- Category
  Model <|-- Admin
  class Product { all() countAll() findBySlug() findById() destacados() create() update() toggleDestacado() delete() generarSlugUnico() }
  class ProductImage { agregarDesdeUpload() eliminar() hacerPrincipal() optimizarAWebp() eliminarCarpetaProducto() }
  class Category { all() findBySlug() findById() }
  class Admin { findByUsername() create() }
  class LegacyRedirect { resolver() }
  class Controller { render() redirect() notFound() }
  Controller <|-- HomeController
  Controller <|-- ProductController
  Controller <|-- ContactController
  Controller <|-- SitemapController
  Controller <|-- AdminAuthController
  Controller <|-- AdminDashboardController
  Controller <|-- AdminProductController
  class Auth { attempt() check() logout() }
  class AuthMiddleware { handle() }
  class CsrfMiddleware { verify() }
  AdminProductController ..> Product
  AdminProductController ..> ProductImage
  AdminProductController ..> AuthMiddleware
  AdminProductController ..> CsrfMiddleware
  ProductController ..> Product
  ProductController ..> Category
  ProductController ..> LegacyRedirect
  AdminAuthController ..> Auth
  Auth ..> Admin
  Product "1" --> "*" ProductImage
  Category "1" --> "*" Product
```
Clases de infraestructura (`app/Core`): Router, Request, View, Session, Database, Env, helpers.
