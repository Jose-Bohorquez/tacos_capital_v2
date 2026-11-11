<?php
/** Landing /tacos-de-billar-bogota. Requiere: $categorias, $breadcrumbs (los entrega LandingController). */
$waMensaje = 'Hola, estoy buscando un taco de billar en Bogotá. ¿Me pueden orientar?';
?>
<link rel="stylesheet" href="<?= e(asset('/assets/css/landing.css')) ?>">
<?php require __DIR__ . '/../partials/jsonld-breadcrumb.php'; ?>
<article class="lp-wrap">
    <nav class="lp-crumbs" aria-label="Ruta"><a href="/">Inicio</a> / Tacos de billar en Bogotá</nav>
    <h1>Tacos de billar en Bogotá</h1>
    <p class="lp-lead">En Tacos Capital vendemos tacos de billar en Bogotá para quien está empezando y para quien ya juega con regularidad, y enviamos a toda Colombia. Esta guía resume qué conviene mirar antes de comprar y cómo hacer el pedido sin complicaciones.</p>

    <section class="lp-sec" data-reveal>
    <h2>Qué considerar al elegir tu taco</h2>
    <ul>
        <li><strong>Tu nivel y tu juego:</strong> si estás empezando, un taco sencillo y cómodo es suficiente; si juegas seguido, vale la pena fijarte más en el equilibrio y en cómo se siente en la mano.</li>
        <li><strong>Peso y largo:</strong> prueba qué peso te da control. Si no puedes venir al local, cuéntanos el que usas hoy y lo tomamos como referencia.</li>
        <li><strong>Tipo de juego:</strong> no es lo mismo jugar pool, carambola o tres bandas; dinos cuál practicas para orientarte.</li>
        <li><strong>Virola y suela:</strong> son las piezas que más se desgastan. Revisa su estado y, si hace falta, mira nuestras <a class="lp-link" href="/virolas-y-suelas-de-billar">virolas y suelas</a>.</li>
        <li><strong>Presupuesto:</strong> define un rango antes de escribirnos; así te mostramos opciones que de verdad te sirvan.</li>
    </ul>
    </section>
    <section class="lp-sec" data-reveal>
    <h2>Cómo pedir por WhatsApp</h2>
    <p>Entra al <a class="lp-link" href="/productos">catálogo</a>, abre el producto que te interesa y escríbenos desde el botón de WhatsApp. Dinos qué modelo viste, tu ciudad y, si lo tienes, el tipo de juego y el presupuesto. Te confirmamos disponibilidad y precio por el mismo chat. Si prefieres, también puedes visitarnos: la dirección está en la página de <a class="lp-link" href="/contacto">contacto</a>.</p>
    </section>
    <aside class="lp-mid" data-reveal>
        <p><strong>¿Prefieres que te orientemos?</strong> Cuéntanos qué necesitas por WhatsApp.</p>
        <a class="lp-cta" href="<?= e(whatsapp_link($waMensaje)) ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> Escribir por WhatsApp</a>
    </aside>
    <section class="lp-sec" data-reveal>
    <h2>Envíos a toda Colombia</h2>
    <p>Despachamos desde Bogotá a otras ciudades del país. El costo y el tiempo de entrega dependen del destino y de la transportadora, así que te los confirmamos al momento del pedido.</p>
    </section>
    <section class="lp-sec" data-reveal>
    <h2>Reparación y mantenimiento</h2>
    <p>Si ya tienes un taco y solo necesita cambio de virola, de suela o un ajuste de rosca, escríbenos antes de comprar uno nuevo: muchas veces una reparación es suficiente. También puedes pedir una <a class="lp-link" href="/personalizacion-de-tacos-de-billar">personalización</a> a tu gusto.</p>
    </section>

    <?php require __DIR__ . '/_pie.php'; ?>
</article>
