<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<?php $cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.'); $anulada = $venta['estado'] === 'anulada'; $desc = max(0.0, (float) $venta["bruto"] - (float) $venta["total"]); ?>
<p class="adm-sub"><a href="/admin/ventas" class="underline">← Ventas</a></p>
<h1 class="adm-h1">Venta #<?= (int) $venta['id'] ?> <?= $anulada ? '<span class="ac-badge">Anulada</span>' : '' ?></h1>
<p class="adm-sub"><?= e($venta['fecha']) ?> · <?= e(Sale::CANALES[$venta['canal']]) ?> · <?= e(Sale::PAGOS[$venta['medio_pago']]) ?> · registrada por <?= e($venta['usuario'] ?? '—') ?> el <?= e($venta['created_at']) ?>
<?= $venta['reemplaza_id'] ? ' · corrige la <a class="underline" href="/admin/ventas/' . (int) $venta['reemplaza_id'] . '">#' . (int) $venta['reemplaza_id'] . '</a>' : '' ?></p>
<?php if ($venta['cliente_nombre'] || $venta['cliente_contacto']): ?><p class="adm-sub">Cliente: <?= e($venta['cliente_nombre']) ?> <?= e($venta['cliente_contacto']) ?></p><?php endif; ?>
<?php if ($venta['observaciones']): ?><p class="adm-sub">Obs.: <?= e($venta['observaciones']) ?></p><?php endif; ?>
<?php if ($anulada): ?><p class="adm-flash err">Anulada por <?= e($venta['anulo'] ?? '—') ?> el <?= e($venta['anulada_at']) ?>. Motivo: <?= e($venta['motivo_anulacion']) ?></p><?php endif; ?>

<div class="ai-lista">
<?php foreach ($venta['items'] as $it): $bruta = (float) $it['precio_original'] * (int) $it['cantidad']; ?>
    <div class="ai-fila ac-linea-ro">
        <div class="ai-nombre"><strong><?= e($it['nombre']) ?><?= !empty($it['variante']) ? ' · ' . e($it['variante']) : '' ?></strong>
            <small><?= (int) $it['cantidad'] ?> × <?= $cop($it['precio_original']) ?><?= (float) $it['descuento'] > 0 ? ' · descuento ' . $cop($it['descuento']) : '' ?><?= !empty($it['promo_nombre']) ? ' · promo: ' . e($it['promo_nombre']) : '' ?><?= $esAdmin ? ($it['costo_unitario'] !== null ? ' · costo ' . $cop($it['costo_unitario']) : ' · costo desconocido') : '' ?></small></div>
        <strong class="ac-total"><?= $cop($it['subtotal']) ?></strong>
    </div>
<?php endforeach; ?>
</div>

<div class="av-resumen">
    <div><span>Precio catálogo</span><strong><?= $cop($venta['bruto']) ?></strong></div>
    <div><span>Descuento total</span><strong><?= $cop($desc) ?></strong></div>
    <div class="av-total"><span>Total pagado</span><strong><?= $cop($venta['total']) ?></strong></div>
    <?php if ($esAdmin): ?><div><span>Utilidad</span><strong><?= $cop((float) $venta['total'] - (float) $venta['costo_total']) ?></strong></div><?php endif; ?>
</div>
<?php if ($desc > 0): ?><p class="adm-sub">Motivo del descuento: <?= e($venta['motivo_descuento'] ?? '—') ?><?= $venta['autorizo'] ? ' · autorizado por ' . e($venta['autorizo']) : '' ?></p><?php endif; ?>
<?php if ($esAdmin && (int) $venta['lineas_sin_costo'] > 0): ?><p class="adm-sub">⚠ <?= (int) $venta['lineas_sin_costo'] ?> línea(s) sin costo registrado: la utilidad está sobrestimada.</p><?php endif; ?>

<?php if ($esAdmin && !$anulada): ?>
<div class="ac-acciones">
    <a href="/admin/ventas/<?= (int) $venta['id'] ?>/editar" class="adm-btn"><i class="fas fa-pen" aria-hidden="true"></i> Corregir</a>
    <form method="post" action="/admin/ventas/<?= (int) $venta['id'] ?>/anular" class="ac-anular">
        <?= csrf_field() ?>
        <input type="text" name="motivo" required maxlength="200" placeholder="Motivo de la anulación" aria-label="Motivo de la anulación">
        <button type="submit" class="adm-btn ac-peligro" data-confirmar="¿Anular esta venta? Las unidades vuelven al inventario."><i class="fas fa-ban" aria-hidden="true"></i> Anular</button>
    </form>
</div>
<script src="<?= e(asset('/assets/js/admin-compras.js')) ?>"></script>
<?php endif; ?>
