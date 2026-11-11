# 01 - BPMN del proceso de negocio - Tacos Capital

Fuente: `CLAUDE.md`, `private_tc/docs/FLUJO-TECNICO.md` sec. 1 ("catálogo -> WhatsApp -> venta manual; sin carrito/checkout"). El flujo de venta es manual y ocurre fuera del aplicativo (WhatsApp).

## Proceso 1. Consulta y venta de tacos de billar

```mermaid
flowchart LR
  subgraph Cliente
    A((Inicio: necesita taco o servicio)) --> B[Busca en Google o visita el sitio]
    B --> C[Explora catálogo / busca / filtra por categoría]
    C --> D[Ve detalle del producto y fotos]
    D --> E{¿Le interesa?}
    E -- No --> Z((Fin))
    E -- Sí --> F[Pulsa botón WhatsApp]
    F --> K[Acuerda pago y envío]
    K --> L[Paga y recibe producto]
    L --> Z2((Fin))
  end
  subgraph Tacos_Capital[Tacos Capital - vendedor]
    G[Recibe mensaje por WhatsApp] --> H[Confirma precio y disponibilidad]
    H --> I{¿Hay existencia?}
    I -- No --> J[Informa y ofrece alternativa] --> Z
    I -- Sí --> K2[Confirma pedido, pago y despacho a Colombia]
    K2 --> M[Despacha producto]
  end
  F --> G
  K2 --> K
  M --> L
```

## Proceso 2. Gestión del catálogo (administrador)

```mermaid
flowchart TD
  A((Inicio)) --> B[Inicia sesión en /admin/login]
  B --> C{¿Credenciales válidas?}
  C -- No --> B
  C -- Sí --> D[Panel: métricas de productos]
  D --> E{Acción}
  E -- Crear --> F[Completa nombre, descripción, precio, categoría, destacado y fotos]
  E -- Editar --> G[Modifica datos / gestiona imágenes]
  E -- Destacar --> H[Marca o desmarca destacado]
  E -- Eliminar --> I[Confirma y elimina producto y fotos]
  F --> J[Sistema convierte fotos a WebP y publica]
  G --> J
  H --> J
  I --> J
  J --> K((Catálogo público actualizado))
```

## Proceso 3. Servicios de reparación/personalización
El texto del home indica "Reparación, cambio de virolas y suelas, y personalización" (`HomeController`). El detalle operativo del taller (tiempos, tarifas, recepción) NO está en el código: PENDIENTE DE DATOS REALES (entrevista al dueño).
