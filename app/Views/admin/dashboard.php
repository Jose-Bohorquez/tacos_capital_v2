<h1 class="adm-h1">Panel de administración</h1>
<?php
$guia = [
    ['/admin/productos', 'box', 'Productos', 'Lo que el cliente ve en la tienda: nombre, precio, fotos y destacados. No maneja stock.', 'Llegó un taco nuevo: lo creas aquí con su foto y precio de venta para que aparezca en la web.', false],
    ['/admin/inventario', 'boxes-stacked', 'Inventario', 'Cuántas unidades hay de cada producto y el historial de entradas y salidas.', 'Hiciste el conteo físico y hay 3 tacos "Pro" en vez de 1: corriges el stock y queda registrado.', false],
    ['/admin/ventas', 'sack-dollar', 'Ventas', 'Registra cada venta de producto (web, tienda física o redes) y descuenta el stock solo.', 'Un cliente por WhatsApp compra un taco y una funda: registras la venta con canal "Redes" y el stock baja.', false],
    ['/admin/servicios', 'screwdriver-wrench', 'Servicios', 'Trabajos que haces con tus manos (no son productos): reparar, cambiar virola o suela, personalizar.', 'Un cliente trae un taco para cambio de suela: registras el servicio y se descuenta la suela usada.', false],
    ['/admin/compras', 'cart-shopping', 'Compras', 'Mercancía que le compras al proveedor. Suma stock y calcula cuánto te cuesta cada producto.', 'Compraste 10 tacos a tu proveedor: los registras y ya quedan en inventario con su costo.', true],
    ['/admin/promociones', 'tags', 'Promociones', 'Ofertas listas para elegir al vender: 2x1, descuento por cantidad, combos.', 'Combo "taco + estuche" a precio fijo en diciembre: lo creas una vez y lo eliges al vender.', true],
    ['/admin/reportes', 'chart-line', 'Reportes', 'Cuánto vendiste, cuánto ganaste y qué se mueve. Exporta a Excel o PDF.', 'Quieres saber si noviembre fue mejor que octubre y cuál taco deja más utilidad.', true],
];
$esAdminGuia = $finanzas !== null;
?>
<details class="adm-guia" open>
    <summary><i class="fas fa-circle-question" aria-hidden="true"></i> ¿Para qué sirve cada sección?</summary>
    <p class="adm-sub">Orden normal de trabajo: <strong>Compras</strong> (entra mercancía) → <strong>Inventario</strong> (qué hay) → <strong>Ventas / Servicios</strong> (sale) → <strong>Reportes</strong> (cuánto ganaste).</p>
    <div class="adm-guia-grid">
    <?php foreach ($guia as [$url, $ico, $titulo, $para, $ej, $soloAdmin]): if ($soloAdmin && !$esAdminGuia) { continue; } ?>
        <a class="adm-guia-item" href="<?= $url ?>">
            <strong><i class="fas fa-<?= $ico ?>" aria-hidden="true"></i> <?= e($titulo) ?></strong>
            <span><?= e($para) ?></span>
            <em>Ejemplo: <?= e($ej) ?></em>
        </a>
    <?php endforeach; ?>
    </div>
</details>

<?php if ($finanzas !== null):
    $cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.'); ?>
<h2 class="adm-h2">Este mes <a href="/admin/reportes" class="adm-sub underline" style="font-size:.9rem;margin-left:.5rem">Ver reportes</a></h2>
<div class="adm-cards">
    <div class="adm-card"><div><span class="lbl">Ventas</span><span class="num" style="display:block"><?= $cop($finanzas['ventas']['total']) ?></span><small><?= (int) $finanzas['ventas']['n'] ?> ventas</small></div><i class="fas fa-sack-dollar ico" aria-hidden="true"></i></div>
    <div class="adm-card"><div><span class="lbl">Utilidad bruta</span><span class="num" style="display:block"><?= $cop($finanzas['utilidad_bruta']) ?></span><small>Productos + servicios</small></div><i class="fas fa-chart-line ico" aria-hidden="true"></i></div>
    <div class="adm-card"><div><span class="lbl">Inventario al costo</span><span class="num" style="display:block"><?= $cop($inventario['valor_costo']) ?></span><small><?= (int) $inventario['unidades'] ?> unidades</small></div><i class="fas fa-boxes-stacked ico" aria-hidden="true"></i></div>
    <?php if ((int) $inventario['agotados'] + (int) $inventario['bajos'] > 0): ?>
    <a class="adm-card warn" href="/admin/inventario?f=agotados"><div><span class="lbl">Agotados / stock bajo</span><span class="num" style="display:block"><?= (int) $inventario['agotados'] ?> / <?= (int) $inventario['bajos'] ?></span><small>Revisar inventario</small></div><i class="fas fa-triangle-exclamation ico" aria-hidden="true"></i></a>
    <?php endif; ?>
</div>
<?php endif; ?>

<h2 class="adm-h2">Catálogo</h2>

<div class="adm-cards">
    <a class="adm-card" href="/admin/productos">
        <div><span class="lbl">Productos totales</span><span class="num" style="display:block"><?= (int) $totalProductos ?></span></div>
        <i class="fas fa-box ico" aria-hidden="true"></i>
    </a>
    <div class="adm-card">
        <div><span class="lbl">Destacados</span><span class="num" style="display:block"><?= (int) $totalDestacados ?></span></div>
        <i class="fas fa-star ico" style="color:#d97706" aria-hidden="true"></i>
    </div>
    <div class="adm-card <?= $sinImagenes > 0 ? 'warn' : '' ?>">
        <div>
            <span class="lbl">Sin imágenes</span>
            <span class="num" style="display:block"><?= (int) $sinImagenes ?></span>
            <?php if ($sinImagenes > 0): ?><small>Conviene agregarles foto</small><?php endif; ?>
        </div>
        <i class="fas fa-image ico" aria-hidden="true"></i>
    </div>
</div>

<h2 class="adm-h2">Visitas al sitio</h2>
<?php if ($visitas === null): ?>
    <p class="adm-sub">El contador aún no está activo (falta crear la tabla de visitas).</p>
<?php else: $max = max(1, ...array_column($visitas['dias'], 'n')); ?>
<div class="adm-cards">
    <div class="adm-card"><div><span class="lbl">Hoy</span><span class="num" style="display:block"><?= (int) $visitas['hoy'] ?></span><small><?= (int) $visitas['unicosHoy'] ?> visitantes</small></div><i class="fas fa-eye ico" aria-hidden="true"></i></div>
    <div class="adm-card"><div><span class="lbl">Últimos 7 días</span><span class="num" style="display:block"><?= (int) $visitas['sem'] ?></span></div><i class="fas fa-calendar-week ico" aria-hidden="true"></i></div>
    <div class="adm-card"><div><span class="lbl">Últimos 30 días</span><span class="num" style="display:block"><?= (int) $visitas['mes'] ?></span><small>Total: <?= (int) $visitas['total'] ?></small></div><i class="fas fa-chart-line ico" aria-hidden="true"></i></div>
</div>
<div class="adm-bars" role="img" aria-label="Visitas de los últimos 7 días">
    <?php foreach ($visitas['dias'] as $dia): ?>
        <div class="adm-bar"><span class="adm-bar-n"><?= (int) $dia['n'] ?></span><span class="adm-bar-fill" style="height:<?= max(4, (int) round($dia['n'] / $max * 100)) ?>%"></span><span class="adm-bar-d"><?= e(substr($dia['fecha'], 8, 2) . '/' . substr($dia['fecha'], 5, 2)) ?></span></div>
    <?php endforeach; ?>
</div>
<?php if (!empty($visitas['top'])): ?>
<h3 class="adm-h2" style="font-size:1rem">Lo más visto (30 días)</h3>
<ul class="adm-toplist">
    <?php foreach ($visitas['top'] as $t): ?>
        <li><span><?= e($t['nombre'] ?? $t['ruta']) ?></span><strong><?= (int) $t['c'] ?></strong></li>
    <?php endforeach; ?>
</ul>
<?php endif; endif; ?>

<h2 class="adm-h2">Accesos rápidos</h2>
<div class="adm-actions">
    <a href="/admin/productos/nuevo" class="adm-btn pri"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo producto</a>
    <a href="/admin/productos" class="adm-btn"><i class="fas fa-box" aria-hidden="true"></i> Ver productos</a>
    <a href="/" target="_blank" rel="noopener" class="adm-btn"><i class="fas fa-store" aria-hidden="true"></i> Ver tienda</a>
</div>
