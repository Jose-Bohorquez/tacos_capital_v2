# 02 - Casos de uso - Tacos Capital

Derivados de las rutas de `index.php`.

```mermaid
flowchart LR
  V([Visitante])
  A([Administrador])
  G([Buscador / Googlebot])
  subgraph Sitio publico
    CU1((CU-01 Ver inicio))
    CU2((CU-02 Explorar catálogo))
    CU3((CU-03 Buscar y filtrar))
    CU4((CU-04 Ver detalle de producto))
    CU5((CU-05 Contactar por WhatsApp))
    CU6((CU-06 Ver contacto y ubicación))
    CU7((CU-07 Redirección URL antigua))
    CU8((CU-08 Consultar sitemap.xml))
  end
  subgraph Panel admin
    CU9((CU-09 Iniciar sesión))
    CU10((CU-10 Ver panel))
    CU11((CU-11 Crear producto))
    CU12((CU-12 Editar producto))
    CU13((CU-13 Eliminar producto))
    CU14((CU-14 Marcar destacado))
    CU15((CU-15 Gestionar imágenes))
    CU16((CU-16 Cerrar sesión))
  end
  V --- CU1 & CU2 & CU3 & CU4 & CU5 & CU6 & CU7
  G --- CU7 & CU8
  A --- CU9 & CU10 & CU11 & CU12 & CU13 & CU14 & CU15 & CU16
  CU3 -. extiende .-> CU2
  CU11 -. incluye .-> CU15
  CU12 -. incluye .-> CU15
  CU10 -. incluye .-> CU9
```

## Casos de uso extendidos

| ID | Caso | Actor | Precondición | Flujo principal | Flujos alternos | Postcondición |
|---|---|---|---|---|---|---|
| CU-02/03 | Explorar, buscar y filtrar catálogo | Visitante | Ninguna | 1. Abre `/productos`. 2. Ve 24 productos por página. 3. Escribe en buscador o elige categoría (`?buscar=`, `?categoria=`). 4. Navega páginas. | Sin resultados: lista vacía. Página fuera de rango: se ajusta al rango válido. | Listado filtrado visible |
| CU-04 | Ver detalle | Visitante | Producto existe | 1. Abre `/producto/{slug}`. 2. Ve galería, descripción y precio. | Slug inexistente: página 404. Sin precio: se invita a consultar por WhatsApp. | Detalle mostrado |
| CU-05 | Contactar por WhatsApp | Visitante | Ve un producto | 1. Pulsa botón WhatsApp. 2. Se abre `wa.me` con el número configurado. | Sin WhatsApp instalado: usa WhatsApp Web. | Conversación iniciada (venta fuera del sistema) |
| CU-07 | Redirigir URL antigua | Visitante/Google | Existe fila en `legacy_slug_map` | 1. Solicita `/productos/detalle.php?id=<viejo>`. 2. Sistema responde 301 a `/producto/<nuevo>`. | Id vacío o sin mapeo: 404. | URL nueva servida |
| CU-09 | Iniciar sesión | Administrador | Cuenta en `admins` | 1. Abre `/admin/login`. 2. Envía usuario/clave con token CSRF. 3. Se regenera sesión y entra a `/admin`. | Credenciales incorrectas: mensaje de error y retardo de 300 ms. Token CSRF inválido: HTTP 419. Ya autenticado: redirige a `/admin`. | Sesión activa (expira a 30 min de inactividad o cambio de IP) |
| CU-11 | Crear producto | Administrador | Sesión activa | 1. Abre `/admin/productos/nuevo`. 2. Completa nombre (obligatorio), descripción, precio, categoría, destacado, imágenes. 3. Envía. 4. Sistema genera slug único y guarda. | Nombre vacío: error y retorno al formulario. Imagen inválida: se descarta y se registra en log; el producto se crea igual. | Producto y fotos WebP (1600 px y miniatura 500 px) guardados |
| CU-12 | Editar producto | Administrador | Sesión activa; producto existe | 1. Abre `/admin/productos/{id}/editar`. 2. Modifica campos. 3. Guarda. | Id inexistente: 404. | Producto actualizado (`updated_at`) |
| CU-13 | Eliminar producto | Administrador | Sesión activa | 1. Pulsa eliminar y confirma (SweetAlert2). 2. Se borra carpeta de imágenes y el registro (cascada en `product_images`). | Cancelar confirmación: no hay cambios. | Producto eliminado |
| CU-14 | Marcar destacado | Administrador | Sesión activa | 1. Pulsa estrella en `/admin/productos`. 2. Se invierte `destacado`. | Ninguno destacado: el home muestra los 8 más recientes. | Home actualizado |
| CU-15 | Gestionar imágenes | Administrador | Sesión activa en edición | Eliminar imagen, hacer principal, optimizar a WebP. | Fallo de conversión: mensaje de error. | Galería actualizada |
| CU-16 | Cerrar sesión | Administrador | Sesión activa | POST `/admin/logout`. | - | Sesión destruida |
