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
$enDash = $ruta === '/admin';
$enProd = str_starts_with($ruta, '/admin/productos');
$enInv = str_starts_with($ruta, '/admin/inventario');
$enCom = str_starts_with($ruta, '/admin/compras');
?>
<div class="adm-layout">
    <!-- Sidebar: escritorio -->
    <aside class="adm-side">
        <div class="brand">Tacos Capital</div>
        <nav aria-label="Principal">
            <a href="/admin" <?= $enDash ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-gauge" aria-hidden="true"></i> Dashboard</a>
            <a href="/admin/productos" <?= $enProd ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-box" aria-hidden="true"></i> Productos</a>
            <a href="/admin/inventario" <?= $enInv ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-boxes-stacked" aria-hidden="true"></i> Inventario</a>
            <a href="/admin/compras" <?= $enCom ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-cart-shopping" aria-hidden="true"></i> Compras</a>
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
            <a href="/" target="_blank" rel="noopener"><i class="fas fa-store" aria-hidden="true"></i> Tienda</a>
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
<nav class="adm-nav" aria-label="Principal">
    <a href="/admin" <?= $enDash ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-gauge" aria-hidden="true"></i><span>Inicio</span></a>
    <a href="/admin/productos" <?= $enProd ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-box" aria-hidden="true"></i><span>Productos</span></a>
    <a href="/admin/inventario" <?= $enInv ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-boxes-stacked" aria-hidden="true"></i><span>Inventario</span></a>
    <a href="/admin/compras" <?= $enCom ? 'class="is-active" aria-current="page"' : '' ?>><i class="fas fa-cart-shopping" aria-hidden="true"></i><span>Compras</span></a>
    <form action="/admin/logout" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="adm-out"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Salir</span></button>
    </form>
</nav>
<script src="<?= e(asset('/assets/js/admin.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/admin-confirm.js')) ?>"></script>
</body>
</html>
