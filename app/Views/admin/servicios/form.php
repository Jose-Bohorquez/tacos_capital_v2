<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<?php
$edit = $s !== null;
$v = $s ?? [];
$limite = Sale::LIMITE_DESCUENTO_VENDEDOR;
$sel = fn($a, $b) => (string) $a === (string) $b ? 'selected' : '';
$linea = function (string $i, ?array $it) use ($productos, $esAdmin) { ?>
    <div class="ai-fila av-insumo" data-linea>
        <div class="ac-prod av-prodcol">
        <label>Insumo del inventario
            <select name="insumos[<?= $i ?>][producto]" data-producto>
                <option value="">Elegir…</option>
                <?php foreach ($productos as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" data-stock="<?= (int) $p['stock'] ?>"<?= Inventory::attrsVariantes($p) ?><?= $esAdmin ? ' data-costo="' . ($p['costo'] !== null ? (float) $p['costo'] : '') . '"' : '' ?> <?= $it && (int) $it['product_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?> (stock <?= (int) $p['stock'] ?>)</option>
                <?php endforeach; ?>
            </select></label>
        <label data-var-wrap hidden><span data-var-tipo>Variante</span>
            <select name="insumos[<?= $i ?>][variante]" data-variante data-sel="<?= $it ? (int) ($it['variant_id'] ?? 0) : 0 ?>" disabled></select></label>
        </div>
        <label>Cantidad<input type="number" min="1" step="1" inputmode="numeric" name="insumos[<?= $i ?>][cantidad]" value="<?= $it ? (int) $it['cantidad'] : 1 ?>" data-cant></label>
        <div class="ac-sub"><em class="av-alerta" data-alerta hidden></em><button type="button" class="adm-btn" data-quitar aria-label="Quitar insumo"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
    </div>
<?php };
?>
<p class="adm-sub"><a href="<?= $edit ? '/admin/servicios/' . (int) $s['id'] : '/admin/servicios' ?>" class="underline">← Volver</a></p>
<h1 class="adm-h1"><?= e($titulo) ?></h1>
<?php if ($edit): ?><p class="adm-sub">Al guardar, el servicio original queda anulado (sus insumos se reingresan) y se registra uno nuevo con estos datos.</p><?php endif; ?>

<form method="post" action="<?= $edit ? '/admin/servicios/' . (int) $s['id'] : '/admin/servicios' ?>" class="ac-form" id="form-servicio" data-limite="<?= $limite ?>" data-admin="<?= $esAdmin ? '1' : '0' ?>">
    <?= csrf_field() ?>
    <div class="ai-fila ac-cab av-cab">
        <label class="ac-obs">Servicio
            <select name="tipo_id" id="tipo-servicio" required>
                <option value="">Elegir…</option>
                <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" data-precio="<?= $t['precio'] !== null ? (int) $t['precio'] : '' ?>" <?= $sel($v['service_type_id'] ?? '', $t['id']) ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
                <option value="otro" <?= $edit && empty($v['service_type_id']) ? 'selected' : '' ?>>Otro (escribir nombre)…</option>
            </select></label>
        <label class="ac-obs" id="caja-nombre" hidden>Nombre del servicio<input type="text" name="nombre" id="nombre-servicio" maxlength="120" value="<?= e(empty($v['service_type_id']) ? ($v['nombre'] ?? '') : '') ?>"></label>
        <label class="ac-obs">Descripción (opcional)<input type="text" name="descripcion" maxlength="500" value="<?= e($v['descripcion'] ?? '') ?>"></label>
        <label>Fecha<input type="date" name="fecha" required value="<?= e($v['fecha'] ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>"></label>
        <label>Canal
            <select name="canal" required><?php foreach (Sale::CANALES as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['canal'] ?? 'fisico', $k) ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
        <label>Medio de pago
            <select name="medio_pago" required><?php foreach (Sale::PAGOS as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['medio_pago'] ?? 'efectivo', $k) ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
        <label>Cliente (opcional)<input type="text" name="cliente_nombre" maxlength="120" value="<?= e($v['cliente_nombre'] ?? '') ?>"></label>
        <label>Contacto (opcional)<input type="text" name="cliente_contacto" maxlength="120" value="<?= e($v['cliente_contacto'] ?? '') ?>"></label>
        <label class="ac-obs">Observaciones<input type="text" name="observaciones" maxlength="500" value="<?= e($v['observaciones'] ?? '') ?>"></label>
        <?php if ($edit): ?><label class="ac-obs">Motivo de la corrección<input type="text" name="motivo" required maxlength="200"></label><?php endif; ?>
    </div>

    <div class="ai-fila av-global">
        <label>Precio del servicio<input type="number" min="1" step="1" inputmode="numeric" required name="precio" id="precio" value="<?= isset($v['precio']) ? (int) $v['precio'] : '' ?>"></label>
        <label>Descuento
            <select name="modo" id="modo"><option value="ninguno">Sin descuento</option>
                <option value="valor" <?= !empty($v['descuento']) ? 'selected' : '' ?>>Valor $</option><option value="porcentaje">Porcentaje %</option></select></label>
        <label>Valor<input type="number" min="0" step="any" inputmode="decimal" name="valor" id="valor" value="<?= !empty($v['descuento']) ? (float) $v['descuento'] : '' ?>"></label>
        <label class="ac-obs">Motivo del descuento (obligatorio si hay descuento)<input type="text" name="motivo_descuento" id="motivo-desc" maxlength="255" value="<?= e($v['motivo_descuento'] ?? '') ?>"></label>
        <?php if (!$esAdmin): ?><p class="av-nota ac-obs">Como vendedor puedes dar hasta <?= $limite ?> % de descuento. Más requiere un admin.</p><?php endif; ?>
    </div>

    <h2 class="adm-h2">Insumos usados (opcional)</h2>
    <p class="adm-sub">Lo que se gaste del inventario para este servicio se descuenta automáticamente.</p>
    <div class="ai-lista" id="lineas">
        <?php if ($edit) { foreach ($s['insumos'] as $n => $it) { $linea((string) $n, $it); } } ?>
    </div>
    <template id="tpl-linea"><?php $linea('__i__', null); ?></template>
    <button type="button" class="adm-btn" id="agregar-linea"><i class="fas fa-plus" aria-hidden="true"></i> Agregar insumo</button>

    <div class="av-resumen" id="resumen" role="status" aria-live="polite">
        <div><span>Precio</span><strong id="r-precio">$0</strong></div>
        <div><span>Descuento</span><strong id="r-desc">$0</strong></div>
        <div class="av-total"><span>Valor a cobrar</span><strong id="r-total">$0</strong></div>
        <?php if ($esAdmin): ?><div><span>Costo de insumos</span><strong id="r-costo">$0</strong></div><div><span>Utilidad estimada</span><strong id="r-util">$0</strong></div><?php endif; ?>
    </div>
    <p class="av-aviso" id="aviso" hidden></p>
    <?php if ($esAdmin): ?>
    <label class="av-chk" id="chk-bajo" hidden><input type="checkbox" name="bajo_costo" value="1"> Confirmo cobrar menos que el costo de los insumos</label>
    <label class="av-chk" id="chk-stock" hidden><input type="checkbox" name="sin_stock" value="1"> Autorizo usar más insumo del que hay en stock</label>
    <?php endif; ?>

    <div class="ai-barra">
        <button type="submit" class="adm-btn pri"><i class="fas fa-floppy-disk" aria-hidden="true"></i> <?= $edit ? 'Guardar corrección' : 'Registrar servicio' ?></button>
    </div>
</form>
<script src="<?= e(asset('/assets/js/admin-variante-linea.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/admin-servicios.js')) ?>"></script>
