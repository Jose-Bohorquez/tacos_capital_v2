<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<?php
$edit = $compra !== null;
// Una línea del formulario. $i = índice (o __i__ en la plantilla), $it = datos previos.
$linea = function (string $i, ?array $it) use ($productos, $categorias) { ?>
    <div class="ai-fila ac-linea" data-linea>
        <div class="ac-prod av-prodcol">
        <label>Producto
            <select name="items[<?= $i ?>][producto]" required data-producto>
                <option value="">Elegir…</option>
                <option value="nuevo">➕ Producto nuevo (aún no está en el catálogo)</option>
                <?php foreach ($productos as $p): ?><option value="<?= (int) $p['id'] ?>"<?= Inventory::attrsVariantes($p) ?> <?= $it && (int) $it['product_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?>
            </select></label>
        <label data-var-wrap hidden><span data-var-tipo>Variante</span>
            <select name="items[<?= $i ?>][variante]" data-variante data-sel="<?= $it ? (int) ($it['variant_id'] ?? 0) : 0 ?>" disabled></select></label>
        </div>
        <div class="ac-nuevo" data-nuevo hidden>
            <label>Nombre del producto nuevo<input type="text" name="items[<?= $i ?>][nombre]" maxlength="180"></label>
            <label>Categoría<select name="items[<?= $i ?>][category_id]"><option value="">Sin categoría</option>
                <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select></label>
            <small>Se crea en el inventario sin publicar en la web.</small>
        </div>
        <label>Cantidad<input type="number" min="1" step="1" inputmode="numeric" required name="items[<?= $i ?>][cantidad]" value="<?= $it ? (int) $it['cantidad'] : '' ?>" data-cant></label>
        <label>Costo unitario<input type="number" min="1" step="1" inputmode="numeric" required name="items[<?= $i ?>][costo]" value="<?= $it ? (int) $it['costo_unitario'] : '' ?>" data-costo></label>
        <label>Precio venta (opc.)<input type="number" min="0" step="1" inputmode="numeric" name="items[<?= $i ?>][precio_venta]" value="<?= $it && $it['precio_venta'] ? (int) $it['precio_venta'] : '' ?>"></label>
        <div class="ac-sub"><span>Subtotal: <strong data-sub>$0</strong></span><button type="button" class="adm-btn" data-quitar aria-label="Quitar línea"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
    </div>
<?php };
?>
<p class="adm-sub"><a href="<?= $edit ? '/admin/compras/' . (int) $compra['id'] : '/admin/compras' ?>" class="underline">← Volver</a></p>
<h1 class="adm-h1"><?= e($titulo) ?></h1>
<?php if ($edit): ?><p class="adm-sub">Al guardar, la compra original queda anulada (su stock se revierte) y se registra una nueva con estos datos.</p><?php endif; ?>

<form method="post" action="<?= $edit ? '/admin/compras/' . (int) $compra['id'] : '/admin/compras' ?>" class="ac-form" id="form-compra">
    <?= csrf_field() ?>
    <div class="ai-fila ac-cab">
        <label>Fecha<input type="date" name="fecha" required value="<?= e($compra['fecha'] ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>"></label>
        <label>Proveedor (opcional)<input type="text" name="proveedor" maxlength="120" list="lista-prov" value="<?= e($compra['proveedor'] ?? '') ?>"></label>
        <datalist id="lista-prov"><?php foreach ($proveedores as $pv): ?><option value="<?= e($pv) ?>"><?php endforeach; ?></datalist>
        <label class="ac-obs">Observaciones<input type="text" name="observaciones" maxlength="500" value="<?= e($compra['observaciones'] ?? '') ?>"></label>
        <?php if ($edit): ?><label class="ac-obs">Motivo de la corrección<input type="text" name="motivo" required maxlength="200"></label><?php endif; ?>
    </div>

    <div class="ai-lista" id="lineas">
        <?php if ($edit) { foreach ($compra['items'] as $n => $it) { $linea((string) $n, $it); } } else { $linea('0', null); } ?>
    </div>
    <template id="tpl-linea"><?php $linea('__i__', null); ?></template>

    <div class="ai-barra">
        <button type="button" class="adm-btn" id="agregar-linea"><i class="fas fa-plus" aria-hidden="true"></i> Otro producto</button>
        <strong class="ac-total-form">Total: <span id="total-compra">$0</span></strong>
        <button type="submit" class="adm-btn pri"><i class="fas fa-floppy-disk" aria-hidden="true"></i> <?= $edit ? 'Guardar corrección' : 'Registrar compra' ?></button>
    </div>
</form>
<script src="<?= e(asset('/assets/js/admin-variante-linea.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/admin-compras.js')) ?>"></script>
