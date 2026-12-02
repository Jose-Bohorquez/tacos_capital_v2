<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#111827">
    <title><?= e($titulo ?? 'Admin') ?> - Tacos Capital</title>
    <link rel="icon" href="/assets/img/favicon.ico">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/app.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/admin.css')) ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.5/sweetalert2.all.min.js"></script>
</head>
<body class="adm adm-body">
<?php
$ruta = Request::path();
$esAdmin = Auth::esAdmin();
// [ruta, icono, texto, solo admin]
$menu = [
    ['/admin', 'gauge', 'Dashboard', false],
    ['/admin/productos', 'box', 'Productos', false],
    ['/admin/inventario', 'boxes-stacked', 'Inventario', true],
    ['/admin/ventas', 'sack-dollar', 'Ventas', false],
    ['/admin/compras', 'cart-shopping', 'Compras', true],
    ['/admin/servicios', 'screwdriver-wrench', 'Servicios', false],
];
$menu = array_values(array_filter($menu, fn($m) => $esAdmin || !$m[3]));
$activo = fn($r) => $r === '/admin' ? Request::path() === '/admin' : str_starts_with(Request::path(), $r);
?>
<div class="adm-layout">
    <!-- Sidebar: escritorio -->
    <aside class="adm-side">
        <div class="brand">Tacos Capital</div>
        <nav aria-label="Principal">
            <?php foreach ($menu as [$r, $ic, $tx]): ?>
            <a href="<?= $r ?>" <?= $activo($r) ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-<?= $ic ?>" aria-hidden="true"></i> <?= $tx ?></a>
            <?php endforeach; ?>
            <?php if ($esAdmin): ?><a href="/admin/reportes" <?= $activo('/admin/reportes') ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-chart-pie" aria-hidden="true"></i> Reportes</a><?php endif; ?>
            <?php if ($esAdmin): ?><a href="/admin/promociones" <?= $activo('/admin/promociones') ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-tags" aria-hidden="true"></i> Promociones</a><?php endif; ?>
            <a href="/" target="_blank" rel="noopener"><i class="fas fa-store" aria-hidden="true"></i> Ver tienda</a>
        </nav>
        <form action="/admin/logout" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="adm-out"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</button>
        </form>
    </aside>

    <div class="adm-wrap" style="flex:1;min-width:0">
        <!-- Barra superior: móvil -->
        <header class="adm-top">
            <strong><?= e($titulo ?? 'Admin') ?></strong>
            <span class="adm-top-acc">
                <a href="/" target="_blank" rel="noopener"><i class="fas fa-store" aria-hidden="true"></i> Tienda</a>
                <form action="/admin/logout" method="post"><?= csrf_field() ?><button type="submit" class="adm-top-out" aria-label="Cerrar sesión"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i></button></form>
            </span>
        </header>

        <main class="adm-main">
            <?php if ($mensaje = Session::flash('exito')): ?>
                <div class="adm-flash ok" role="status"><span><?= e($mensaje) ?></span><button type="button" class="js-flash-close" aria-label="Cerrar mensaje">&times;</button></div>
            <?php endif; ?>
            <?php if ($mensaje = Session::flash('error')): ?>
                <div class="adm-flash err" role="alert"><span><?= e($mensaje) ?></span><button type="button" class="js-flash-close" aria-label="Cerrar mensaje">&times;</button></div>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>

<!-- Barra inferior: móvil -->
<nav class="adm-nav" aria-label="Principal" style="grid-template-columns:repeat(<?= count($menu) ?>,1fr)">
    <?php foreach ($menu as [$r, $ic, $tx]): ?>
    <a href="<?= $r ?>" <?= $activo($r) ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-<?= $ic ?>" aria-hidden="true"></i><span><?= $r === '/admin' ? 'Inicio' : $tx ?></span></a>
    <?php endforeach; ?>
</nav>
<script src="<?= e(asset('/assets/js/admin.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/admin-confirm.js')) ?>"></script>
</body>
</html>
