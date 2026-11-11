<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-productos.css')) ?>">
<?php
$precioTxt = fn($p) => $p ? '$' . number_format((float) $p, 0, ',', '.') : null;
$thumb = fn($p) => !empty($p['imagenes']) ? '/' . e($p['imagenes'][0]['url_thumb'] ?? $p['imagenes'][0]['url']) : null;
?>
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
    <h1 class="text-xl sm:text-2xl font-bold">Productos <span class="text-gray-500 font-normal text-base">(<?= count($productos) ?>)</span></h1>
    <a href="/admin/productos/nuevo" class="ap-btn ap-btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> Agregar producto</a>
</div>

<?php if (empty($productos)): ?>
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-600">
        Todavía no hay productos. <a href="/admin/productos/nuevo" class="text-blue-700 underline">Agrega el primero</a>.
    </div>
<?php else: ?>

<div class="ap-search">
    <i class="fas fa-search" aria-hidden="true"></i>
    <input type="search" id="buscador-productos" placeholder="Buscar producto por nombre…" aria-label="Buscar producto" autocomplete="off">
</div>
<p id="buscador-sin-resultados" class="ap-empty-search ap-hidden" role="status">
    Sin resultados para "<span id="buscador-termino"></span>". <button type="button" id="buscador-limpiar" class="text-blue-700 underline">Limpiar búsqueda</button>
</p>

<!-- Tarjetas: solo móvil -->
<div class="ap-list" id="tarjetas-productos">
    <?php foreach ($productos as $producto): $img = $thumb($producto); $pt = $precioTxt($producto['precio']); $n = count($producto['imagenes']); ?>
    <div class="ap-card tarjeta-producto" data-nombre="<?= e(mb_strtolower($producto['nombre'])) ?>">
        <div class="ap-card-top">
            <?php if ($img): ?><img class="ap-thumb" src="<?= $img ?>" alt="" loading="lazy"><?php else: ?><span class="ap-thumb ap-thumb-empty"><i class="fas fa-image" aria-hidden="true"></i></span><?php endif; ?>
            <div class="ap-card-info">
                <p class="ap-name"><?= e($producto['nombre']) ?></p>
                <p class="ap-meta"><span class="ap-price"><?= $pt ?? 'Sin precio' ?></span> · <?= $n ?> <?= $n === 1 ? 'imagen' : 'imágenes' ?></p>
            </div>
            <form method="post" action="/admin/productos/<?= (int) $producto['id'] ?>/destacado">
                <?= csrf_field() ?>
                <?php $dest = !empty($producto['destacado']); ?>
                <button type="submit" class="ap-btn ap-btn-star<?= $dest ? ' on' : '' ?>" aria-pressed="<?= $dest ? 'true' : 'false' ?>" aria-label="<?= $dest ? 'Quitar de destacados' : 'Marcar como destacado' ?>"><i class="<?= $dest ? 'fas' : 'far' ?> fa-star" aria-hidden="true"></i></button>
            </form>
        </div>
        <div class="ap-card-actions">
            <a href="/admin/productos/<?= (int) $producto['id'] ?>/editar" class="ap-btn ap-btn-ghost"><i class="fas fa-pen" aria-hidden="true"></i> Editar</a>
            <form method="post" action="/admin/productos/<?= (int) $producto['id'] ?>/eliminar" class="js-confirm-delete-producto" data-nombre="<?= e($producto['nombre']) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="ap-btn ap-btn-danger"><i class="fas fa-trash" aria-hidden="true"></i> Eliminar</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tabla: sm y superior (DataTables) -->
<div class="ap-table-wrap">
    <table id="tabla-productos">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio</th>
                <th>Imágenes</th>
                <th>Destacado</th>
                <th data-orderable="false"><span class="sr-only">Acciones</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): $img = $thumb($producto); $dest = !empty($producto['destacado']); ?>
            <tr>
                <td><div class="ap-cell-name">
                    <?php if ($img): ?><img class="ap-thumb" src="<?= $img ?>" alt="" loading="lazy"><?php else: ?><span class="ap-thumb ap-thumb-empty"><i class="fas fa-image" aria-hidden="true"></i></span><?php endif; ?>
                    <span class="ap-name"><?= e($producto['nombre']) ?></span></div></td>
                <td data-order="<?= (float) ($producto['precio'] ?? 0) ?>"><?= $precioTxt($producto['precio']) ?? '—' ?></td>
                <td><?= count($producto['imagenes']) ?></td>
                <td data-order="<?= $dest ? 1 : 0 ?>">
                    <form method="post" action="/admin/productos/<?= (int) $producto['id'] ?>/destacado">
                        <?= csrf_field() ?>
                        <button type="submit" class="ap-btn ap-btn-star<?= $dest ? ' on' : '' ?>" aria-pressed="<?= $dest ? 'true' : 'false' ?>" aria-label="<?= $dest ? 'Quitar de destacados' : 'Marcar como destacado' ?>"><i class="<?= $dest ? 'fas' : 'far' ?> fa-star" aria-hidden="true"></i></button>
                    </form>
                </td>
                <td><div class="ap-row-actions">
                    <a href="/admin/productos/<?= (int) $producto['id'] ?>/editar" class="ap-btn ap-btn-ghost">Editar</a>
                    <form method="post" action="/admin/productos/<?= (int) $producto['id'] ?>/eliminar" class="js-confirm-delete-producto" data-nombre="<?= e($producto['nombre']) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="ap-btn ap-btn-danger">Eliminar</button>
                    </form>
                </div></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if (!empty($productos)): ?>
<!-- DataTables cargado solo en esta vista, desde cdnjs.cloudflare.com (único host externo
     permitido por el CSP del sitio; jsdelivr.net está bloqueado). El JS de inicialización vive
     en un archivo aparte porque el CSP bloquea script-src inline. -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/datatables.net-dt/3.1.2/css/dataTables.dataTables.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<!-- "datatables.net" es el motor (define $.fn.DataTable); "datatables.net-dt" (arriba/abajo) es
     solo el paquete de estilo/CSS — cargar únicamente el de estilo deja $.fn.DataTable sin
     definir y la tabla nunca se inicializa. -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/datatables.net/3.1.2/dataTables.min.js"></script>
<script src="<?= e(asset('/assets/js/admin-productos.js')) ?>"></script>
<?php endif; ?>
