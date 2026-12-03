<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<?php $cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.'); $anulado = $s['estado'] === 'anulada'; ?>
<p class="adm-sub"><a href="/admin/servicios" class="underline">← Servicios</a></p>
<h1 class="adm-h1">Servicio #<?= (int) $s['id'] ?> · <?= e($s['nombre']) ?> <?= $anulado ? '<span class="ac-badge">Anulado</span>' : '' ?></h1>
<p class="adm-sub"><?= e($s['fecha']) ?> · <?= e(Sale::CANALES[$s['canal']]) ?> · <?= e(Sale::PAGOS[$s['medio_pago']]) ?> · registrado por <?= e($s['usuario'] ?? '—') ?> el <?= e($s['created_at']) ?>
<?= $s['reemplaza_id'] ? ' · corrige el <a class="underline" href="/admin/servicios/' . (int) $s['reemplaza_id'] . '">#' . (int) $s['reemplaza_id'] . '</a>' : '' ?></p>
<?php if ($s['descripcion']): ?><p class="adm-sub"><?= e($s['descripcion']) ?></p><?php endif; ?>
<?php if ($s['cliente_nombre'] || $s['cliente_contacto']): ?><p class="adm-sub">Cliente: <?= e($s['cliente_nombre']) ?> <?= e($s['cliente_contacto']) ?></p><?php endif; ?>
<?php if ($s['observaciones']): ?><p class="adm-sub">Obs.: <?= e($s['observaciones']) ?></p><?php endif; ?>
<?php if ($anulado): ?><p class="adm-flash err">Anulado por <?= e($s['anulo'] ?? '—') ?> el <?= e($s['anulada_at']) ?>. Motivo: <?= e($s['motivo_anulacion']) ?></p><?php endif; ?>

<div class="av-resumen">
    <div><span>Precio</span><strong><?= $cop($s['precio']) ?></strong></div>
    <div><span>Descuento</span><strong><?= $cop($s['descuento']) ?></strong></div>
    <div class="av-total"><span>Valor recibido</span><strong><?= $cop($s['valor_recibido']) ?></strong></div>
    <?php if ($esAdmin): ?><div><span>Costo de insumos</span><strong><?= $cop($s['costo_insumos']) ?></strong></div><div><span>Utilidad</span><strong><?= $cop((float) $s['valor_recibido'] - (float) $s['costo_insumos']) ?></strong></div><?php endif; ?>
</div>
<?php if ((float) $s['descuento'] > 0): ?><p class="adm-sub">Motivo del descuento: <?= e($s['motivo_descuento'] ?? '—') ?><?= $s['autorizo'] ? ' · autorizado por ' . e($s['autorizo']) : '' ?></p><?php endif; ?>

<?php if ($s['insumos']): ?>
<h2 class="adm-h2">Insumos usados</h2>
<div class="ai-lista">
<?php foreach ($s['insumos'] as $i): ?>
    <div class="ai-fila ac-linea-ro"><div class="ai-nombre"><strong><?= e($i['nombre']) ?><?= !empty($i['variante']) ? ' · ' . e($i['variante']) : '' ?></strong>
        <small><?= (int) $i['cantidad'] ?> unid.<?= $esAdmin ? ($i['costo_unitario'] !== null ? ' · costo ' . $cop($i['costo_unitario']) . ' c/u' : ' · costo desconocido') : '' ?></small></div></div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($esAdmin && !$anulado): ?>
<div class="ac-acciones">
    <a href="/admin/servicios/<?= (int) $s['id'] ?>/editar" class="adm-btn"><i class="fas fa-pen" aria-hidden="true"></i> Corregir</a>
    <form method="post" action="/admin/servicios/<?= (int) $s['id'] ?>/anular" class="ac-anular">
        <?= csrf_field() ?>
        <input type="text" name="motivo" required maxlength="200" placeholder="Motivo de la anulación" aria-label="Motivo de la anulación">
        <button type="submit" class="adm-btn ac-peligro" data-confirmar="¿Anular este servicio? Los insumos vuelven al inventario."><i class="fas fa-ban" aria-hidden="true"></i> Anular</button>
    </form>
</div>
<script src="<?= e(asset('/assets/js/admin-compras.js')) ?>"></script>
<?php endif; ?>
