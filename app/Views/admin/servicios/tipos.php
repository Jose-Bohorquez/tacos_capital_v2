<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<p class="adm-sub"><a href="/admin/servicios" class="underline">← Servicios</a></p>
<h1 class="adm-h1">Tipos de servicio y precios</h1>
<p class="adm-sub">El precio es el sugerido al registrar un servicio (se puede cambiar en cada uno). Desactiva un tipo para ocultarlo sin perder su historial.</p>
<form method="post" action="/admin/servicios/tipos" class="ac-form">
    <?= csrf_field() ?>
    <div class="ai-lista">
    <?php foreach ($tipos as $t): $id = (int) $t['id']; ?>
        <div class="ai-fila av-tipo">
            <label class="ac-obs">Nombre<input type="text" name="tipo[<?= $id ?>][nombre]" required maxlength="120" value="<?= e($t['nombre']) ?>"></label>
            <label>Precio<input type="number" min="0" step="1" inputmode="numeric" name="tipo[<?= $id ?>][precio]" value="<?= $t['precio'] !== null ? (int) $t['precio'] : '' ?>" placeholder="sin precio"></label>
            <label class="av-chk"><input type="checkbox" name="tipo[<?= $id ?>][activo]" value="1" <?= $t['activo'] ? 'checked' : '' ?>> Activo</label>
            <label class="ac-obs">Descripción<input type="text" name="tipo[<?= $id ?>][descripcion]" maxlength="255" value="<?= e($t['descripcion'] ?? '') ?>"></label>
        </div>
    <?php endforeach; ?>
        <div class="ai-fila av-tipo">
            <strong class="ac-obs">Agregar tipo nuevo</strong>
            <label class="ac-obs">Nombre<input type="text" name="nuevo[nombre]" maxlength="120"></label>
            <label>Precio<input type="number" min="0" step="1" inputmode="numeric" name="nuevo[precio]"></label>
            <label class="ac-obs">Descripción<input type="text" name="nuevo[descripcion]" maxlength="255"></label>
        </div>
    </div>
    <div class="ai-barra"><button type="submit" class="adm-btn pri"><i class="fas fa-floppy-disk" aria-hidden="true"></i> Guardar</button></div>
</form>
