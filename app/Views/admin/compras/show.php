<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<?php $cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.'); $anulada = $compra['estado'] === 'anulada'; ?>
<p class="adm-sub"><a href="/admin/compras" class="underline">← Compras</a></p>
<h1 class="adm-h1">Compra #<?= (int) $compra['id'] ?> <?= $anulada ? '<span class="ac-badge">Anulada</span>' : '' ?></h1>
<p class="adm-sub"><?= e($compra['fecha']) ?> · <?= e($compra['proveedor'] ?: 'Sin proveedor') ?> · registrada por <?= e($compra['usuario'] ?? '—') ?> el <?= e($compra['created_at']) ?>
<?= $compra['reemplaza_id'] ? ' · corrige la <a class="underline" href="/admin/compras/' . (int) $compra['reemplaza_id'] . '">#' . (int) $compra['reemplaza_id'] . '</a>' : '' ?></p>
<?php if ($compra['observaciones']): ?><p class="adm-sub">Obs.: <?= e($compra['observaciones']) ?></p><?php endif; ?>
<?php if ($anulada): ?><p class="adm-flash err">Anulada por <?= e($compra['anulo'] ?? '—') ?> el <?= e($compra['anulada_at']) ?>. Motivo: <?= e($compra['motivo_anulacion']) ?></p><?php endif; ?>

<div class="ai-lista">
<?php foreach ($compra['items'] as $it): ?>
    <div class="ai-fila ac-linea-ro">
        <div class="ai-nombre"><strong><?= e($it['nombre']) ?><?= !empty($it['variante']) ? ' · ' . e($it['variante']) : '' ?></strong>
            <small><?= (int) $it['cantidad'] ?> × <?= $cop($it['costo_unitario']) ?><?= $it['precio_venta'] ? ' · venta sugerida ' . $cop($it['precio_venta']) : '' ?></small></div>
        <strong class="ac-total"><?= $cop($it['subtotal']) ?></strong>
    </div>
<?php endforeach; ?>
    <div class="ai-fila ac-linea-ro"><div class="ai-nombre"><strong>Total</strong></div><strong class="ac-total"><?= $cop($compra['total']) ?></strong></div>
</div>

<?php if (!$anulada): ?>
<div class="ac-acciones">
    <a href="/admin/compras/<?= (int) $compra['id'] ?>/editar" class="adm-btn"><i class="fas fa-pen" aria-hidden="true"></i> Corregir</a>
    <form method="post" action="/admin/compras/<?= (int) $compra['id'] ?>/anular" class="ac-anular">
        <?= csrf_field() ?>
        <input type="text" name="motivo" required maxlength="200" placeholder="Motivo de la anulación" aria-label="Motivo de la anulación">
        <button type="submit" class="adm-btn ac-peligro" data-confirmar="¿Anular esta compra? Se resta lo comprado del inventario."><i class="fas fa-ban" aria-hidden="true"></i> Anular</button>
    </form>
</div>
<?php endif; ?>
<script src="<?= e(asset('/assets/js/admin-compras.js')) ?>"></script>
