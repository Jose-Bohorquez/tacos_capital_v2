<?php if (!empty($breadcrumbs)) { require __DIR__ . '/../partials/jsonld-breadcrumb.php'; } ?>
<section class="pc-wrap">
    <header class="pc-head" data-reveal>
        <h1 class="pc-title"><?= $categoriaActual ? e($categoriaActual['nombre']) : 'Catálogo de tacos de billar en Bogotá' ?></h1>
        <p class="pc-lead">Tacos de billar profesionales y para principiantes, desarmables y de una pieza, además de virolas, suelas y accesorios. Consulta precio y disponibilidad de cualquier producto por WhatsApp.</p>
    </header>

    <form method="get" action="/productos" class="pc-filters" role="search" data-reveal data-reveal-delay="1">
        <div class="pc-search">
            <label for="buscar-producto" class="sr-only">Buscar producto</label>
            <input type="search" id="buscar-producto" name="buscar" value="<?= e($busqueda) ?>" placeholder="Buscar producto...">
            <button type="submit"><i class="fas fa-search" aria-hidden="true"></i><span class="sr-only">Buscar</span></button>
        </div>
        <label for="filtro-categoria" class="sr-only">Filtrar por categoría</label>
        <select name="categoria" id="filtro-categoria">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= e($categoria['slug']) ?>" <?= ($categoriaActual['slug'] ?? '') === $categoria['slug'] ? 'selected' : '' ?>>
                    <?= e($categoria['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="pc-btn-ghost">Filtrar</button></noscript>
    </form>

    <p class="pc-meta" role="status">
        <span><strong><?= (int) $totalProductos ?></strong> producto<?= $totalProductos === 1 ? '' : 's' ?><?= ($categoriaActual || $busqueda !== '') ? ' encontrado' . ($totalProductos === 1 ? '' : 's') : '' ?></span>
        <?php if ($categoriaActual || $busqueda !== ''): ?>
            <a href="/productos" class="pc-clear">Quitar filtros</a>
        <?php endif; ?>
    </p>

    <?php if (empty($productos)): ?>
        <div class="pc-empty" data-reveal>
            <div class="pc-empty__icon"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></div>
            <h2>No se encontraron productos<?= $busqueda !== '' ? ' para "' . e($busqueda) . '"' : '' ?></h2>
            <p>Prueba con otra búsqueda o pregúntanos por WhatsApp.</p>
            <div class="pc-empty__actions">
                <a href="/productos" class="pc-btn-ghost">Limpiar filtros</a>
                <a href="<?= e(whatsapp_link('Hola, busco en el catálogo' . ($busqueda !== '' ? ': ' . $busqueda : '') . ' y no lo encontré.')) ?>" target="_blank" rel="noopener" class="btn-wa btn-wa--sm pc-btn-wa">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i> Preguntar por WhatsApp
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="pc-grid">
            <?php foreach ($productos as $indiceCard => $producto): ?>
                <?php include __DIR__ . '/_card.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPaginas > 1): ?>
            <?php
                $parametrosPagina = [];
                if ($busqueda !== '') {
                    $parametrosPagina['buscar'] = $busqueda;
                }
                if ($categoriaActual) {
                    $parametrosPagina['categoria'] = $categoriaActual['slug'];
                }
            ?>
            <nav class="pc-pager" aria-label="Paginación de resultados">
                <?php if ($pagina > 1): ?>
                    <a href="/productos?<?= e(http_build_query($parametrosPagina + ['page' => $pagina - 1])) ?>" class="pc-pager__btn" rel="prev" aria-label="Página anterior">
                        <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        <span class="pc-pager__label">Anterior</span>
                    </a>
                <?php endif; ?>

                <span class="pc-pager__info">Página <?= $pagina ?> de <?= $totalPaginas ?></span>

                <?php if ($pagina < $totalPaginas): ?>
                    <a href="/productos?<?= e(http_build_query($parametrosPagina + ['page' => $pagina + 1])) ?>" class="pc-pager__btn" rel="next" aria-label="Página siguiente">
                        <span class="pc-pager__label">Siguiente</span>
                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
