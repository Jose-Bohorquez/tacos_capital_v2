<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../storage/logs/php_errors.log');

require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
date_default_timezone_set('America/Bogota'); // el servidor está en UTC: sin esto las fechas por defecto saltan al día siguiente tras las 7 pm

spl_autoload_register(function (string $class): void {
    $prefijos = [
        __DIR__ . '/../app/Core/',
        __DIR__ . '/../app/Middleware/',
        __DIR__ . '/../app/Models/',
        __DIR__ . '/../app/Controllers/',
        __DIR__ . '/../app/Controllers/Admin/',
    ];

    foreach ($prefijos as $ruta) {
        $archivo = $ruta . $class . '.php';
        if (is_file($archivo)) {
            require $archivo;
            return;
        }
    }
});

require __DIR__ . '/../app/Core/helpers.php';

Session::start();

$router = new Router();

$router->get('/', [HomeController::class, 'index']);
$router->get('/productos', [ProductController::class, 'index']);
$router->get('/producto/{slug}', [ProductController::class, 'show']);
$router->get('/productos/detalle.php', [ProductController::class, 'redirectLegacy']);
$router->get('/contacto', [ContactController::class, 'index']);
$router->get('/sitemap.xml', [SitemapController::class, 'index']);
$router->get('/tacos-de-billar-bogota', [LandingController::class, 'tacosBogota']);
$router->get('/virolas-y-suelas-de-billar', [LandingController::class, 'virolasSuelas']);
$router->get('/personalizacion-de-tacos-de-billar', [LandingController::class, 'personalizacion']);

$router->get('/admin/login', [AdminAuthController::class, 'showLogin']);
$router->post('/admin/login', [AdminAuthController::class, 'login']);
$router->post('/admin/logout', [AdminAuthController::class, 'logout']);
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/productos', [AdminProductController::class, 'index']);
$router->get('/admin/productos/nuevo', [AdminProductController::class, 'create']);
$router->post('/admin/productos', [AdminProductController::class, 'store']);
$router->get('/admin/productos/{id}/editar', [AdminProductController::class, 'edit']);
$router->post('/admin/productos/{id}', [AdminProductController::class, 'update']);
$router->post('/admin/productos/{id}/eliminar', [AdminProductController::class, 'destroy']);
$router->post('/admin/productos/{id}/destacado', [AdminProductController::class, 'toggleDestacado']);
$router->get('/admin/inventario', [AdminInventarioController::class, 'index']);
$router->post('/admin/inventario', [AdminInventarioController::class, 'guardar']);
$router->get('/admin/inventario/movimientos', [AdminInventarioController::class, 'movimientos']);
$router->get('/admin/compras', [AdminCompraController::class, 'index']);
$router->get('/admin/compras/nueva', [AdminCompraController::class, 'create']);
$router->post('/admin/compras', [AdminCompraController::class, 'store']);
$router->get('/admin/compras/{id}', [AdminCompraController::class, 'show']);
$router->get('/admin/compras/{id}/editar', [AdminCompraController::class, 'edit']);
$router->post('/admin/compras/{id}/anular', [AdminCompraController::class, 'anular']);
$router->post('/admin/compras/{id}', [AdminCompraController::class, 'update']);
$router->get('/admin/ventas', [AdminVentaController::class, 'index']);
$router->get('/admin/ventas/nueva', [AdminVentaController::class, 'create']);
$router->post('/admin/ventas', [AdminVentaController::class, 'store']);
$router->get('/admin/ventas/{id}', [AdminVentaController::class, 'show']);
$router->get('/admin/ventas/{id}/editar', [AdminVentaController::class, 'edit']);
$router->post('/admin/ventas/{id}/anular', [AdminVentaController::class, 'anular']);
$router->post('/admin/ventas/{id}', [AdminVentaController::class, 'update']);
$router->get('/admin/servicios', [AdminServicioController::class, 'index']);
$router->get('/admin/servicios/nuevo', [AdminServicioController::class, 'create']);
$router->get('/admin/servicios/tipos', [AdminServicioController::class, 'tipos']);
$router->post('/admin/servicios/tipos', [AdminServicioController::class, 'guardarTipos']);
$router->post('/admin/servicios', [AdminServicioController::class, 'store']);
$router->get('/admin/servicios/{id}', [AdminServicioController::class, 'show']);
$router->get('/admin/servicios/{id}/editar', [AdminServicioController::class, 'edit']);
$router->post('/admin/servicios/{id}/anular', [AdminServicioController::class, 'anular']);
$router->post('/admin/servicios/{id}', [AdminServicioController::class, 'update']);
$router->get('/admin/promociones', [AdminPromocionController::class, 'index']);
$router->get('/admin/promociones/nueva', [AdminPromocionController::class, 'create']);
$router->post('/admin/promociones', [AdminPromocionController::class, 'store']);
$router->get('/admin/promociones/{id}/editar', [AdminPromocionController::class, 'edit']);
$router->post('/admin/promociones/{id}/activar', [AdminPromocionController::class, 'activar']);
$router->post('/admin/promociones/{id}', [AdminPromocionController::class, 'update']);
$router->get('/admin/reportes', [AdminReporteController::class, 'index']);
$router->get('/admin/reportes/exportar', [AdminReporteController::class, 'exportar']);
$router->post('/admin/productos/{id}/imagenes/{imagenId}/eliminar', [AdminProductController::class, 'destroyImage']);
$router->post('/admin/productos/{id}/imagenes/{imagenId}/principal', [AdminProductController::class, 'setImagenPrincipal']);
$router->post('/admin/productos/{id}/imagenes/{imagenId}/optimizar', [AdminProductController::class, 'optimizarImagen']);

Visit::registrar(Request::method(), Request::path());
$router->dispatch(Request::method(), Request::path());
