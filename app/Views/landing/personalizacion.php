<?php
/** Landing /personalizacion-de-tacos-de-billar. Requiere: $categorias, $breadcrumbs (los entrega LandingController). */
$waMensaje = 'Hola, quiero personalizar un taco de billar. ¿Me cuentan cómo es el proceso?';
?>
<link rel="stylesheet" href="<?= e(asset('/assets/css/landing.css')) ?>">
<?php require __DIR__ . '/../partials/jsonld-breadcrumb.php'; ?>
<article class="lp-wrap">
    <nav class="lp-crumbs" aria-label="Ruta"><a href="/">Inicio</a> / Personalización de tacos</nav>
    <h1>Personalización de tacos de billar</h1>
    <p class="lp-lead">Un taco personalizado es el que se ajusta a tu forma de jugar y a tu gusto. En Tacos Capital, en Bogotá, personalizamos tacos a medida: conversamos contigo, revisamos qué es posible hacer y te decimos con claridad opciones, precio y tiempo antes de empezar.</p>

    <section class="lp-sec" data-reveal>
    <h2>Qué puedes definir</h2>
    <ul>
        <li><strong>Características de juego:</strong> peso, largo y tipo de punta según si juegas pool, carambola o tres bandas.</li>
        <li><strong>Piezas:</strong> virola y suela a tu elección, entre las que tengamos disponibles. Mira las opciones de <a class="lp-link" href="/virolas-y-suelas-de-billar">virolas y suelas</a>.</li>
        <li><strong>Estética:</strong> acabados y detalles que quieras en tu taco. Las posibilidades dependen del taco de partida y del material, por eso las confirmamos contigo caso por caso.</li>
        <li><strong>Sobre un taco que ya tienes:</strong> también podemos trabajar sobre tu taco actual, siempre que su estado lo permita.</li>
    </ul>
    </section>
    <section class="lp-sec" data-reveal>
    <h2>Cómo es el proceso</h2>
    <ol class="lp-steps">
        <li><strong>Cuéntanos:</strong> escríbenos por WhatsApp con lo que buscas, tu tipo de juego y tu presupuesto. Si tienes una referencia o foto, mejor.</li>
        <li><strong>Revisamos contigo:</strong> te decimos qué se puede hacer, con qué piezas y qué diferencias tiene cada opción.</li>
        <li><strong>Acordamos:</strong> te damos precio y tiempo estimado y, si estás de acuerdo, definimos la forma de pago.</li>
        <li><strong>Entrega:</strong> lo recoges en Bogotá o te lo enviamos a donde estés en Colombia.</li>
    </ol>
    </section>
    <aside class="lp-mid" data-reveal>
        <p><strong>¿Prefieres que te orientemos?</strong> Cuéntanos qué necesitas por WhatsApp.</p>
        <a class="lp-cta" href="<?= e(whatsapp_link($waMensaje)) ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> Escribir por WhatsApp</a>
    </aside>
    <section class="lp-sec" data-reveal>
    <h2>Antes de escribirnos</h2>
    <p>Dinos si buscas un taco nuevo o trabajar sobre el tuyo, y qué es lo que más te importa: control, comodidad o apariencia. Si aún no sabes qué taco te conviene, empieza por nuestra guía de <a class="lp-link" href="/tacos-de-billar-bogota">tacos de billar en Bogotá</a> o revisa el <a class="lp-link" href="/productos">catálogo</a> para ver modelos de referencia.</p>
    </section>

    <?php require __DIR__ . '/_pie.php'; ?>
</article>
