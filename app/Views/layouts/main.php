<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <script src="<?= e(asset('/assets/js/public-fx-boot.js')) ?>"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($titulo ?? 'Tacos Capital') ?> - Tacos Capital</title>
    <meta name="description" content="<?= e($descripcion ?? '') ?>">
    <?php if (!empty($robots)): ?>
    <meta name="robots" content="<?= e($robots) ?>">
    <?php endif; ?>
    <?php if (!empty($prevUrl)): ?><link rel="prev" href="<?= e($prevUrl) ?>"><?php endif; ?>
    <?php if (!empty($nextUrl)): ?><link rel="next" href="<?= e($nextUrl) ?>"><?php endif; ?>
    <?php if (!empty($canonical)): ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
    <?php endif; ?>

    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($titulo ?? '') ?> - Tacos Capital">
    <meta property="og:description" content="<?= e($descripcion ?? '') ?>">
    <meta property="og:url" content="<?= e($canonical ?? '') ?>">
    <meta property="og:image" content="<?= e($ogImage ?? Env::get('APP_URL') . '/assets/img/og-image.jpg') ?>">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="/assets/img/favicon.ico">
    <link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/public.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/productos.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <?php require __DIR__ . '/../partials/jsonld-localbusiness.php'; ?>
</head>
<body class="min-h-screen flex flex-col bg-gray-50 text-gray-900 antialiased">
<a href="#contenido" class="skip-link">Saltar al contenido</a>

<?php
$rutaActual = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';
$actual = static fn(string $r): string => ($rutaActual === $r || ($r !== '/' && str_starts_with($rutaActual, $r))) ? ' aria-current="page"' : '';
$mapsUrl = 'https://www.google.com/maps/search/?api=1&amp;query=Tacos+Capital+Cra.+71g+%235-19+local+102+Bogot%C3%A1';
?>
<header class="site-header">
    <nav class="tc-container" aria-label="Principal">
        <div class="site-header__bar">
            <a href="/" class="brand">Tacos <span>Capital</span></a>
            <div class="nav-desktop">
                <a href="/" class="nav-link"<?= $actual('/') ?>>Inicio</a>
                <a href="/productos" class="nav-link"<?= $actual('/productos') ?>>Catálogo</a>
                <a href="/contacto" class="nav-link"<?= $actual('/contacto') ?>>Contacto</a>
            </div>
            <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="btn btn--wa nav-cta">
                <i class="fab fa-whatsapp" aria-hidden="true"></i> Contáctanos
            </a>
            <button id="menu-toggle" class="menu-btn" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-menu">
                <i class="fas fa-bars text-xl" aria-hidden="true"></i>
            </button>
        </div>
        <div id="mobile-menu" class="mobile-menu">
            <a href="/"<?= $actual('/') ?>>Inicio</a>
            <a href="/productos"<?= $actual('/productos') ?>>Catálogo</a>
            <a href="/contacto"<?= $actual('/contacto') ?>>Contacto</a>
            <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="mm-wa">
                <i class="fab fa-whatsapp mr-2" aria-hidden="true"></i> WhatsApp
            </a>
            <a href="tel:+<?= e(Env::get('WHATSAPP_NUMERO')) ?>"><i class="fas fa-phone mr-2" aria-hidden="true"></i> Llamar +<?= e(Env::get('WHATSAPP_NUMERO')) ?></a>
            <a href="<?= $mapsUrl ?>" target="_blank" rel="noopener"><i class="fas fa-route mr-2" aria-hidden="true"></i> Cómo llegar</a>
        </div>
    </nav>
</header>

<main id="contenido" class="flex-1">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="tc-container footer-grid">
        <div>
            <p class="footer-brand">Tacos Capital</p>
            <p class="footer-note">Especialistas en tacos de billar de alta calidad. Venta, reparación y personalización.</p>
            <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="btn btn--wa">
                <i class="fab fa-whatsapp" aria-hidden="true"></i> Escríbenos por WhatsApp
            </a>
        </div>
        <div>
            <h3 class="footer-title">Enlaces</h3>
            <ul class="footer-list">
                <li><a href="/productos" class="footer-link">Catálogo</a></li>
                <li><a href="/tacos-de-billar-bogota" class="footer-link">Tacos de billar en Bogotá</a></li>
                <li><a href="/virolas-y-suelas-de-billar" class="footer-link">Virolas y suelas</a></li>
                <li><a href="/personalizacion-de-tacos-de-billar" class="footer-link">Personalización</a></li>
                <li><a href="/contacto" class="footer-link">Contacto</a></li>
            </ul>
        </div>
        <div>
            <h3 class="footer-title">Contacto</h3>
            <ul class="footer-list">
                <li><a href="tel:+<?= e(Env::get('WHATSAPP_NUMERO')) ?>" class="footer-link"><i class="fas fa-phone mr-2" aria-hidden="true"></i>+<?= e(Env::get('WHATSAPP_NUMERO')) ?></a></li>
                <li><a href="<?= $mapsUrl ?>" target="_blank" rel="noopener" class="footer-link"><i class="fas fa-map-marker-alt mr-2" aria-hidden="true"></i>Cra. 71g #5-19 local 102, Bogotá</a></li>
            </ul>
            <div class="footer-social">
                <a href="https://facebook.com/tacoscapital" target="_blank" rel="noopener" class="tap-icon" aria-label="Facebook">
                    <i class="fab fa-facebook-square" aria-hidden="true"></i>
                </a>
                <a href="https://instagram.com/tacoscapital" target="_blank" rel="noopener" class="tap-icon" aria-label="Instagram">
                    <i class="fab fa-instagram" aria-hidden="true"></i>
                </a>
                <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="tap-icon" aria-label="WhatsApp">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="footer-legal">
        &copy; <?= date('Y') ?> Tacos Capital.
        <a href="/admin/login" class="footer-link">Administración</a>
    </div>
</footer>

<?php if (empty($ocultarWhatsappFlotante)): ?>
<a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"
   class="wa-float" aria-label="Escribir por WhatsApp (se abre en otra pestaña)">
    <i class="fab fa-whatsapp text-white text-2xl" aria-hidden="true"></i>
</a>
<?php endif; ?>

<script src="<?= e(asset('/assets/js/menu.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/galeria.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/variantes.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/catalogo.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/public-fx.js')) ?>" defer></script>
</body>
</html>
