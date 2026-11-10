<?php
/**
 * JSON-LD Product.
 * Requiere: $producto (fila products + 'imagenes'), $canonical (URL absoluta del detalle).
 * Opcional: $categoria (fila categories) para el campo category.
 * Sin aggregateRating. price/availability solo si el producto tiene precio.
 */
$ldProd = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $producto['nombre'],
    'sku' => (string) $producto['id'],
    'brand' => ['@type' => 'Brand', 'name' => 'Tacos Capital'],
];
$ldDesc = seo_trunc((string) ($producto['descripcion'] ?? ''), 500);
if ($ldDesc !== '') {
    $ldProd['description'] = $ldDesc;
}
if (!empty($categoria['nombre'])) {
    $ldProd['category'] = $categoria['nombre'];
}
$ldImgs = [];
foreach ($producto['imagenes'] ?? [] as $img) {
    $ldImgs[] = abs_url('/' . ltrim((string) $img['url'], '/'));
}
if ($ldImgs) {
    $ldProd['image'] = $ldImgs;
}
$ldOferta = ['@type' => 'Offer', 'url' => $canonical, 'priceCurrency' => 'COP'];
if (!empty($producto['precio'])) {
    $ldOferta['price'] = number_format((float) $producto['precio'], 2, '.', '');
    $ldOferta['availability'] = 'https://schema.org/InStock';
}
$ldProd['offers'] = $ldOferta;
echo ld_json($ldProd), "\n";
