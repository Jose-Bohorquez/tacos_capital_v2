<?php

final class ProductController extends Controller
{
    public function index(): void
    {
        $productModel = new Product();
        $categoryModel = new Category();

        $busqueda = Request::query('buscar');
        $categoriaSlug = Request::query('categoria');
        $categoriaActual = $categoriaSlug !== '' ? $categoryModel->findBySlug($categoriaSlug) : null;

        $porPagina = 24;
        $totalProductos = $productModel->countAll($busqueda, $categoriaActual['id'] ?? null, true);
        $totalPaginas = max(1, (int) ceil($totalProductos / $porPagina));
        $pagina = max(1, min($totalPaginas, (int) Request::query('page', '1')));

        $productos = $productModel->all(
            $busqueda,
            $categoriaActual['id'] ?? null,
            $porPagina,
            ($pagina - 1) * $porPagina,
            true
        );

        // El layout añade " - Tacos Capital" (16 chars): títulos <= 43 para quedar < 60.
        $nombreCat = $categoriaActual['nombre'] ?? '';
        if ($busqueda !== '') {
            $titulo = seo_trunc('Resultados: ' . $busqueda, 43);
        } elseif ($categoriaActual) {
            $titulo = seo_trunc($nombreCat . ' de billar en Bogotá', 43);
        } else {
            $titulo = 'Catálogo de Tacos de Billar en Bogotá';
        }
        if ($pagina > 1 && $busqueda === '') {
            $titulo = seo_trunc($titulo, 34) . ' - Pág. ' . $pagina;
        }

        $descripcion = $categoriaActual
            ? seo_trunc("Mira {$nombreCat} de billar en Tacos Capital, Bogotá: precios y fotos de cada producto. Pide por WhatsApp y recibe en toda Colombia.", 160)
            : 'Catálogo de tacos de billar, virolas, suelas y accesorios de Tacos Capital en Bogotá. Mira fotos y precios, pide por WhatsApp y recibe en toda Colombia.';

        // Canonical limpio: sin ?buscar=, sin page=1.
        $params = [];
        if ($categoriaActual) {
            $params['categoria'] = $categoriaActual['slug'];
        }
        $urlPagina = static function (int $n) use ($params): string {
            $q = $params + ($n > 1 ? ['page' => $n] : []);
            return abs_url('/productos') . ($q ? '?' . http_build_query($q) : '');
        };
        $canonical = $busqueda !== '' ? $urlPagina(1) : $urlPagina($pagina);
        $prevUrl = $busqueda === '' && $pagina > 1 ? $urlPagina($pagina - 1) : null;
        $nextUrl = $busqueda === '' && $pagina < $totalPaginas ? $urlPagina($pagina + 1) : null;

        $breadcrumbs = [['nombre' => 'Inicio', 'url' => abs_url('/')], ['nombre' => 'Catálogo', 'url' => abs_url('/productos')]];
        if ($categoriaActual) {
            $breadcrumbs[] = ['nombre' => $nombreCat, 'url' => $urlPagina(1)];
        }

        $this->render('productos/index', [
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'canonical' => $canonical,
            'robots' => $busqueda !== '' ? 'noindex,follow' : null,
            'prevUrl' => $prevUrl,
            'nextUrl' => $nextUrl,
            'breadcrumbs' => $breadcrumbs,
            'productos' => $productos,
            'totalProductos' => $totalProductos,
            'busqueda' => $busqueda,
            'categorias' => $categoryModel->all(),
            'categoriaActual' => $categoriaActual,
            'pagina' => $pagina,
            'totalPaginas' => $totalPaginas,
        ]);
    }

    public function show(string $slug): void
    {
        $productModel = new Product();
        $producto = $productModel->findBySlug($slug);

        if (!$producto || !(int) $producto['publicado']) {
            $this->notFound();
        }

        $categoria = !empty($producto['category_id']) ? (new Category())->findById((int) $producto['category_id']) : null;
        $relacionados = $categoria ? $productModel->relacionados((int) $categoria['id'], (int) $producto['id'], 4) : [];

        $tituloProducto = mb_convert_case($producto['nombre'], MB_CASE_TITLE, 'UTF-8');
        $titulo = seo_trunc($tituloProducto, 43);
        if (mb_strlen($tituloProducto . ' en Bogotá') <= 43) {
            $titulo = $tituloProducto . ' en Bogotá';
        }

        // 120-160 chars: nombre + categoría + ciudad + descripción propia, completado con cierre fijo si queda corta.
        $cat = $categoria ? ' (' . mb_strtolower($categoria['nombre']) . ')' : '';
        $descripcion = "{$tituloProducto}{$cat} en Tacos Capital, Bogotá. " . trim((string) ($producto['descripcion'] ?? ''));
        $descripcion = seo_trunc($descripcion, 158);
        if (mb_strlen($descripcion) < 120) {
            $descripcion = seo_trunc(rtrim($descripcion, '. ') . '. Consulta precio y disponibilidad por WhatsApp y recibe en toda Colombia.', 160);
        }

        $canonical = abs_url('/producto/' . $producto['slug']);
        $breadcrumbs = [['nombre' => 'Inicio', 'url' => abs_url('/')], ['nombre' => 'Catálogo', 'url' => abs_url('/productos')]];
        if ($categoria) {
            $breadcrumbs[] = ['nombre' => $categoria['nombre'], 'url' => abs_url('/productos?categoria=' . rawurlencode($categoria['slug']))];
        }
        $breadcrumbs[] = ['nombre' => $tituloProducto, 'url' => $canonical];

        $this->render('productos/show', [
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'canonical' => $canonical,
            'ogImage' => !empty($producto['imagenes'])
                ? abs_url('/' . ltrim($producto['imagenes'][0]['url'], '/'))
                : null,
            'producto' => $producto,
            'categoria' => $categoria,
            'relacionados' => $relacionados,
            'breadcrumbs' => $breadcrumbs,
            'ocultarWhatsappFlotante' => true,
        ]);
    }

    /**
     * Redirige las URLs viejas (?id=<slug-de-carpeta>) hacia /producto/<slug>
     * usando el mapeo generado por database/migrate_legacy.php,
     * para no perder el rastreo/indexación que Google ya validó.
     */
    public function redirectLegacy(): void
    {
        $idViejo = Request::query('id');
        if ($idViejo === '') {
            $this->notFound();
        }

        $productModel = new Product();
        $mapeo = LegacyRedirect::resolver($idViejo);

        if ($mapeo === null) {
            $this->notFound();
        }

        header('Location: /producto/' . $mapeo, true, 301);
        exit;
    }
}
