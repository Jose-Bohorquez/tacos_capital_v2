<?php

final class SitemapController extends Controller
{
    private static function x(string $v): string
    {
        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public function index(): void
    {
        header('Content-Type: application/xml; charset=utf-8');

        // Todos los productos de la tabla se consideran activos (no existe columna de estado).
        $productos = (new Product())->all('', null, 0, 0, true);

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $estaticas = [
            ['/', '1.0', 'weekly'],
            ['/productos', '0.9', 'weekly'],
            ['/tacos-de-billar-bogota', '0.8', 'monthly'],
            ['/virolas-y-suelas-de-billar', '0.7', 'monthly'],
            ['/personalizacion-de-tacos-de-billar', '0.7', 'monthly'],
            ['/contacto', '0.5', 'yearly'],
        ];
        foreach ($estaticas as [$ruta, $prioridad, $frecuencia]) {
            echo '  <url><loc>' . self::x(abs_url($ruta)) . "</loc><changefreq>{$frecuencia}</changefreq><priority>{$prioridad}</priority></url>\n";
        }

        foreach ($productos as $producto) {
            $ts = strtotime((string) ($producto['updated_at'] ?? $producto['created_at'] ?? ''));
            echo '  <url><loc>' . self::x(abs_url('/producto/' . rawurlencode($producto['slug']))) . '</loc>';
            if ($ts) {
                echo '<lastmod>' . date('Y-m-d', $ts) . '</lastmod>';
            }
            echo '<changefreq>monthly</changefreq><priority>0.6</priority>';
            foreach (array_slice($producto['imagenes'] ?? [], 0, 5) as $img) {
                echo '<image:image><image:loc>' . self::x(abs_url('/' . ltrim((string) $img['url'], '/'))) . '</image:loc></image:image>';
            }
            echo "</url>\n";
        }

        echo '</urlset>';
    }
}
