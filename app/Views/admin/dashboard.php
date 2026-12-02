<h1 class="adm-h1">Panel de administración</h1>
<p class="adm-sub">Resumen del catálogo</p>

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
