# Graph Report - tacoscapital.online  (2026-11-09)

## Corpus Check
- 73 files · ~28,210,210 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 265 nodes · 296 edges · 58 communities (19 shown, 11 thin omitted)
- Extraction: 76% EXTRACTED · 24% INFERRED · 0% AMBIGUOUS · INFERRED: 70 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `0c452fb2`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Session
- Controller
- AdminProductController
- Request
- Product
- Model
- ProductImage
- helpers.php
- Router
- schema.sql
- View
- Tacos Capital — Flujo técnico (v2, MVC)
- Tacos Capital — Arquitectura técnica (v2, MVC)
- Tacos Capital
- 08 - Manual técnico
- 11 - Plan de instalación, respaldo, migración y capacitación
- 01 - BPMN del proceso de negocio - Tacos Capital
- 12 - Recolección de información y estadística descriptiva (PENDIENTE)
- Pendientes SENA - Tacos Capital
- 03 - Requerimientos e historias de usuario
- 04 - Modelo de datos y clases
- 07 - Manual de instalación
- 09 - Manual de usuario
- 02 - Casos de uso - Tacos Capital
- 05-diagrama-despliegue.md
- 06-api.md
- 10-modelo-calidad.md
- 13-costos-proveedores.PENDIENTE.md
- 14-mockups.PENDIENTE.md
- DOCUMENTACION_SENA_CHECKLIST.md

## God Nodes (most connected - your core abstractions)
1. `Product` - 27 edges
2. `Session` - 19 edges
3. `ProductImage` - 15 edges
4. `AdminProductController` - 13 edges
5. `AuthMiddleware` - 13 edges
6. `Controller` - 11 edges
7. `Env` - 10 edges
8. `CsrfMiddleware` - 10 edges
9. `Tacos Capital — Flujo técnico (v2, MVC)` - 10 edges
10. `Tacos Capital — Arquitectura técnica (v2, MVC)` - 9 edges

## Surprising Connections (you probably didn't know these)
- `whatsapp_link()` --calls--> `Env`  [INFERRED]
  app/Core/helpers.php → app/Core/Env.php
- `csrf_token()` --calls--> `Session`  [INFERRED]
  app/Core/helpers.php → app/Core/Session.php
- `AdminAuthController` --inherits--> `Controller`  [EXTRACTED]
  app/Controllers/Admin/AdminAuthController.php → app/Core/Controller.php
- `AdminProductController` --inherits--> `Controller`  [EXTRACTED]
  app/Controllers/Admin/AdminProductController.php → app/Core/Controller.php
- `Admin` --inherits--> `Model`  [EXTRACTED]
  app/Models/Admin.php → app/Core/Model.php

## Import Cycles
- None detected.

## Communities (58 total, 11 thin omitted)

### Community 0 - "Session"
Cohesion: 0.10
Nodes (4): AdminAuthController, Auth, Session, Admin

### Community 1 - "Controller"
Cohesion: 0.10
Nodes (7): AdminDashboardController, ContactController, HomeController, ProductController, SitemapController, Controller, Env

### Community 2 - "AdminProductController"
Cohesion: 0.17
Nodes (4): AdminProductController, AuthMiddleware, CsrfMiddleware, Category

### Community 3 - "Request"
Cohesion: 0.14
Nodes (4): Request, generarSlug(), parsearInfoTxt(), PDO

### Community 5 - "Model"
Cohesion: 0.17
Nodes (5): Database, PDO, Model, PDO, LegacyRedirect

### Community 7 - "helpers.php"
Cohesion: 0.29
Nodes (7): app_log(), csrf_field(), csrf_token(), csrf_verify(), e(), old(), whatsapp_link()

### Community 9 - "schema.sql"
Cohesion: 0.50
Nodes (4): admins, legacy_slug_map, product_images, products

### Community 39 - "Tacos Capital — Flujo técnico (v2, MVC)"
Cohesion: 0.18
Nodes (10): 1. Flujo de catálogo (visitante), 2. Redirects de URLs viejas (crítico para no perder SEO), 3. Flujo de imágenes (subida desde el admin), 3bis. Gestión de imágenes existentes (agregado 2026-07-16), 4. Login de administrador, 4bis. Productos destacados (home), 5. Migración de contenido (ya ejecutada, no repetir), 6. Bugs reales encontrados y corregidos durante el despliegue (2026-07-15) (+2 more)

### Community 40 - "Tacos Capital — Arquitectura técnica (v2, MVC)"
Cohesion: 0.20
Nodes (9): Acceso, Admin — UX/UI (ajustado 2026-07-16), ⚠️ CSP y JavaScript — lección aprendida (2026-07-15/16), Esquema de base de datos (`database/schema.sql`), Estructura de `app/`, Seguridad — qué cambió respecto al sitio viejo, SEO — qué se preservó y qué se confirmó real, Stack (+1 more)

### Community 41 - "Tacos Capital"
Cohesion: 0.29
Nodes (6): Arquitectura — dónde vive cada cosa (importante, no es obvio), Deuda técnica pendiente (real, no resuelta todavía), graphify, Reglas, Stack, Tacos Capital

### Community 42 - "08 - Manual técnico"
Cohesion: 0.29
Nodes (6): 08 - Manual técnico, Arquitectura, Estructura, Reglas de mantenimiento (de `CLAUDE.md`), Scripts, Seguridad

### Community 43 - "11 - Plan de instalación, respaldo, migración y capacitación"
Cohesion: 0.33
Nodes (5): 11 - Plan de instalación, respaldo, migración y capacitación, Capacitación, Instalación, Migración, Respaldo (propuesto)

### Community 44 - "01 - BPMN del proceso de negocio - Tacos Capital"
Cohesion: 0.40
Nodes (4): 01 - BPMN del proceso de negocio - Tacos Capital, Proceso 1. Consulta y venta de tacos de billar, Proceso 2. Gestión del catálogo (administrador), Proceso 3. Servicios de reparación/personalización

### Community 45 - "12 - Recolección de información y estadística descriptiva (PENDIENTE)"
Cohesion: 0.40
Nodes (4): 12 - Recolección de información y estadística descriptiva (PENDIENTE), Instrumento B: entrevista al dueño, Instrumento propuesto A: encuesta a clientes, Pendiente

### Community 46 - "Pendientes SENA - Tacos Capital"
Cohesion: 0.40
Nodes (4): NO CUMPLE, Notas, PARCIAL, Pendientes SENA - Tacos Capital

### Community 47 - "03 - Requerimientos e historias de usuario"
Cohesion: 0.50
Nodes (3): 03 - Requerimientos e historias de usuario, Requerimientos funcionales, Requerimientos no funcionales

### Community 48 - "04 - Modelo de datos y clases"
Cohesion: 0.50
Nodes (3): 04 - Modelo de datos y clases, Clases (MVC), Entidades (ER)

### Community 49 - "07 - Manual de instalación"
Cohesion: 0.50
Nodes (3): 07 - Manual de instalación, Pasos, Requisitos

### Community 50 - "09 - Manual de usuario"
Cohesion: 0.50
Nodes (3): 09 - Manual de usuario, Administrador, Visitante

## Knowledge Gaps
- **57 isolated node(s):** `admins`, `legacy_slug_map`, `Arquitectura — dónde vive cada cosa (importante, no es obvio)`, `Stack`, `Reglas` (+52 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 168 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **11 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Product` connect `Product` to `Controller`, `AdminProductController`, `Model`?**
  _High betweenness centrality (0.098) - this node is a cross-community bridge._
- **Why does `Env` connect `Controller` to `Request`, `Model`, `helpers.php`?**
  _High betweenness centrality (0.066) - this node is a cross-community bridge._
- **Why does `Session` connect `Session` to `AdminProductController`, `helpers.php`?**
  _High betweenness centrality (0.049) - this node is a cross-community bridge._
- **Are the 13 inferred relationships involving `Product` (e.g. with `.index()` and `.destroy()`) actually correct?**
  _`Product` has 13 INFERRED edges - model-reasoned connections that need verification._
- **Are the 11 inferred relationships involving `Session` (e.g. with `.login()` and `.destroy()`) actually correct?**
  _`Session` has 11 INFERRED edges - model-reasoned connections that need verification._
- **Are the 5 inferred relationships involving `ProductImage` (e.g. with `.destroy()` and `.destroyImage()`) actually correct?**
  _`ProductImage` has 5 INFERRED edges - model-reasoned connections that need verification._
- **Are the 11 inferred relationships involving `AuthMiddleware` (e.g. with `.index()` and `.create()`) actually correct?**
  _`AuthMiddleware` has 11 INFERRED edges - model-reasoned connections that need verification._