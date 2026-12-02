<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<?php $cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.'); ?>
<div class="ac-head">
    <div><h1 class="adm-h1">Promociones</h1><p class="adm-sub">2x1, segunda unidad, descuento por cantidad y combos. Se eligen al registrar una venta.</p></div>
    <a href="/admin/promociones/nueva" class="adm-btn pri"><i class="fas fa-plus" aria-hidden="true"></i> Nueva promoción</a>
</div>
<div class="ai-lista">
<?php foreach ($promos as $p):
    $vigente = Promotion::vigente($p, $hoy);
    $estado = !(int) $p['activo'] ? 'Inactiva' : ($vigente ? 'Vigente' : 'Fuera de fechas'); ?>
    <div class="ai-fila ap-fila<?= $vigente ? '' : ' anulada' ?>">
        <div class="ai-nombre">
            <strong><?= e($p['nombre']) ?> · <?= e(Promotion::etiqueta($p)) ?></strong>
            <small><?= $p['tipo'] === 'combo' ? 'Combo' : e($p['producto'] ?? 'Cualquier producto') ?><?= $p['desde'] || $p['hasta'] ? ' · ' . e($p['desde'] ?: '…') . ' → ' . e($p['hasta'] ?: '…') : '' ?> · <?= $estado ?></small>
            <small>Usada en <?= (int) $p['usos'] ?> venta(s) · descontó <?= $cop($p['descontado']) ?></small>
        </div>
        <div class="ac-acc">
            <a class="adm-btn" href="/admin/promociones/<?= (int) $p['id'] ?>/editar"><i class="fas fa-pen" aria-hidden="true"></i> Editar</a>
            <form method="post" action="/admin/promociones/<?= (int) $p['id'] ?>/activar"><?= csrf_field() ?>
                <input type="hidden" name="activo" value="<?= (int) $p['activo'] ? '0' : '1' ?>">
                <button class="adm-btn" type="submit"><?= (int) $p['activo'] ? 'Desactivar' : 'Activar' ?></button></form>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$promos): ?><p class="adm-sub">Todavía no hay promociones. Crea la primera.</p><?php endif; ?>
</div>
