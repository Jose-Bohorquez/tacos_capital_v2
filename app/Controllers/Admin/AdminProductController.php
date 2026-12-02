<?php

final class AdminProductController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::handle();

        $productModel = new Product();
        $this->render('admin/productos/index', [
            'titulo' => 'Productos',
            'productos' => $productModel->all(),
        ], layout: 'layouts/admin');
    }

    public function create(): void
    {
        AuthMiddleware::handle();
        $this->render('admin/productos/form', [
            'titulo' => 'Agregar producto',
            'producto' => null,
            'categorias' => (new Category())->all(),
        ], layout: 'layouts/admin');
    }

    public function store(): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();

        $nombre = Request::input('nombre');
        $descripcion = Request::input('descripcion');
        $precioRaw = Request::input('precio');
        $precio = $precioRaw !== '' ? (float) $precioRaw : null;
        $destacado = Request::input('destacado') === '1';
        $categoryIdRaw = Request::input('category_id');
        $categoryId = $categoryIdRaw !== '' ? (int) $categoryIdRaw : null;

        if ($nombre === '') {
            Session::flash('error', 'El nombre del producto es obligatorio.');
            $this->redirect('/admin/productos/nuevo');
        }

        $productModel = new Product();
        $slug = $productModel->generarSlugUnico($nombre);
        $id = $productModel->create($nombre, $slug, $descripcion, $precio, $destacado, $categoryId);

        $this->guardarImagenes($id);
        $errorVar = $this->guardarVariantesForm($id);
        if ($errorVar !== null) {
            Session::flash('error', 'Producto creado, pero las variantes no se guardaron: ' . $errorVar);
            $this->redirect('/admin/productos/' . $id . '/editar');
        }

        Session::flash('exito', 'Producto creado correctamente.');
        $this->redirect('/admin/productos');
    }

    public function edit(string $id): void
    {
        AuthMiddleware::handle();

        $productModel = new Product();
        $producto = $productModel->findById((int) $id);

        if (!$producto) {
            $this->notFound();
        }

        $this->render('admin/productos/form', [
            'titulo' => 'Editar producto',
            'producto' => $producto,
            'categorias' => (new Category())->all(),
        ], layout: 'layouts/admin');
    }

    public function update(string $id): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();

        $productModel = new Product();
        $producto = $productModel->findById((int) $id);
        if (!$producto) {
            $this->notFound();
        }

        $nombre = Request::input('nombre');
        $descripcion = Request::input('descripcion');
        $precioRaw = Request::input('precio');
        $precio = $precioRaw !== '' ? (float) $precioRaw : null;
        $destacado = Request::input('destacado') === '1';
        $categoryIdRaw = Request::input('category_id');
        $categoryId = $categoryIdRaw !== '' ? (int) $categoryIdRaw : null;

        $productModel->update((int) $id, $nombre, $descripcion, $precio, $destacado, $categoryId);
        $this->guardarImagenes((int) $id);
        $errorVar = $this->guardarVariantesForm((int) $id);
        if ($errorVar !== null) {
            Session::flash('error', 'Producto actualizado, pero las variantes no se guardaron: ' . $errorVar);
            $this->redirect('/admin/productos/' . $id . '/editar');
        }

        Session::flash('exito', 'Producto actualizado correctamente.');
        $this->redirect('/admin/productos');
    }

    public function destroyImage(string $id, string $imagenId): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();

        (new ProductImage())->eliminar((int) $imagenId, (int) $id);

        Session::flash('exito', 'Imagen eliminada.');
        $this->redirect('/admin/productos/' . $id . '/editar');
    }

    public function setImagenPrincipal(string $id, string $imagenId): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();

        (new ProductImage())->hacerPrincipal((int) $imagenId, (int) $id);

        Session::flash('exito', 'Imagen principal actualizada.');
        $this->redirect('/admin/productos/' . $id . '/editar');
    }

    public function optimizarImagen(string $id, string $imagenId): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();

        $ok = (new ProductImage())->optimizarAWebp((int) $imagenId, (int) $id);
        Session::flash($ok ? 'exito' : 'error', $ok
            ? 'Imagen convertida a WebP correctamente.'
            : 'No se pudo convertir la imagen a WebP.');

        $this->redirect('/admin/productos/' . $id . '/editar');
    }

    public function toggleDestacado(string $id): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();

        (new Product())->toggleDestacado((int) $id);
        $this->redirect('/admin/productos');
    }

    public function destroy(string $id): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();

        $productId = (int) $id;
        try {
            (new Product())->delete($productId);
        } catch (PDOException $e) {
            // FK: el producto ya tiene compras, ventas, servicios o es parte de un combo. No se borra nada (ni sus fotos).
            Session::flash('error', 'No se puede eliminar: el producto tiene movimientos (compras, ventas o combos). Quita "En la web" en Inventario para ocultarlo.');
            $this->redirect('/admin/productos');
        }
        (new ProductImage())->eliminarCarpetaProducto($productId);

        Session::flash('exito', 'Producto eliminado.');
        $this->redirect('/admin/productos');
    }

    private function guardarImagenes(int $productId): void
    {
        $archivos = Request::file('imagenes');
        if (!$archivos || empty($archivos['name'][0])) {
            return;
        }

        $imageModel = new ProductImage();
        $productModel = new Product();
        $existente = $productModel->findById($productId);
        $orden = $existente ? count($existente['imagenes']) : 0;

        foreach ($archivos['tmp_name'] as $indice => $tmpName) {
            if (($archivos['error'][$indice] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }

            $archivo = [
                'name' => $archivos['name'][$indice],
                'tmp_name' => $tmpName,
                'size' => $archivos['size'][$indice],
                'error' => $archivos['error'][$indice],
            ];

            $imageModel->agregarDesdeUpload($productId, $archivo, $orden);
            $orden++;
        }
    }

    /** Lee las variantes del formulario (con fotos nuevas opcionales por fila) y las guarda. Devuelve el error o null. */
    private function guardarVariantesForm(int $productId): ?string
    {
        $tipo = Request::input('tiene_variantes') === '1' ? Request::input('variante_tipo') : null;
        $filas = [];
        $crudas = isset($_POST['variantes']) && is_array($_POST['variantes']) ? $_POST['variantes'] : [];
        $imageModel = new ProductImage();
        $orden = count((new Product())->findById($productId)['imagenes'] ?? []);
        $subidas = $_FILES['variante_foto'] ?? null;
        foreach ($crudas as $k => $v) {
            if (!is_array($v)) { continue; }
            $imgId = (int) ($v['image_id'] ?? 0) ?: null;
            if ($tipo !== null && $subidas && ($subidas['error'][$k] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $nueva = $imageModel->agregarDesdeUpload($productId, [
                    'name' => $subidas['name'][$k], 'tmp_name' => $subidas['tmp_name'][$k],
                    'size' => $subidas['size'][$k], 'error' => $subidas['error'][$k],
                ], $orden);
                if ($nueva !== null) { $imgId = $nueva['id']; $orden++; }
            }
            if ($tipo === null) { continue; }
            $filas[] = ['id' => (int) ($v['id'] ?? 0), 'etiqueta' => (string) ($v['etiqueta'] ?? ''), 'image_id' => $imgId];
        }
        try {
            (new Product())->guardarVariantes($productId, $tipo, $filas);
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }
        return null;
    }
}
